<?php

namespace Tests\Feature;

use App\Models\MataKuliah;
use App\Models\Soal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ExcelImageImportTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(): User
    {
        return User::create([
            'username' => 'admin01',
            'name' => 'Admin Utama',
            'role' => 'admin',
            'password' => 'password',
        ]);
    }

    private function buatPngTemp(string $name, int $r, int $g, int $b): string
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $name . '_' . uniqid() . '.png';
        $im = imagecreatetruecolor(40, 40);
        $col = imagecolorallocate($im, $r, $g, $b);
        imagefilledrectangle($im, 0, 0, 40, 40, $col);
        imagepng($im, $path);
        imagedestroy($im);

        return $path;
    }

    private function sematkanGambar($sheet, string $imgPath, string $coord, string $name): void
    {
        $drawing = new Drawing;
        $drawing->setName($name);
        $drawing->setPath($imgPath);
        $drawing->setCoordinates($coord);
        $drawing->setHeight(35);
        $drawing->setWorksheet($sheet);
    }

    public function test_import_kuliah_pg_extracts_embedded_question_and_option_images(): void
    {
        $admin = $this->buatAdmin();
        $mk = MataKuliah::create(['kode' => 'FIG-XLS', 'nama' => 'Figural Excel', 'sks' => 2, 'kategori' => 'kuliah']);

        $imgQ = $this->buatPngTemp('q', 200, 30, 30);
        $imgA = $this->buatPngTemp('a', 30, 200, 30);
        $imgB = $this->buatPngTemp('b', 30, 30, 200);
        $imgC = $this->buatPngTemp('c', 200, 200, 30);
        $imgD = $this->buatPngTemp('d', 30, 200, 200);
        $xlsxPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'soal_gambar_' . uniqid() . '.xlsx';

        $createdUploads = [];
        try {
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet();

            // Header di baris 1
            $headers = ['pertanyaan', 'gambar', 'a', 'gambar_a', 'b', 'gambar_b', 'c', 'gambar_c', 'd', 'gambar_d', 'e', 'kunci', 'bobot'];
            foreach ($headers as $i => $h) {
                $sheet->setCellValue([$i + 1, 1], $h);
            }

            // Baris 2: pertanyaan teks + gambar di kolom 'gambar' (B2), opsi A-D MURNI GAMBAR (D2, F2, H2, J2)
            $sheet->setCellValue('A2', 'Pilih pola gambar lanjutan yang benar:');
            $sheet->setCellValue('L2', 'B');
            $sheet->setCellValue('M2', 5);
            $this->sematkanGambar($sheet, $imgQ, 'B2', 'Soal1');
            $this->sematkanGambar($sheet, $imgA, 'D2', 'OpsiA');
            $this->sematkanGambar($sheet, $imgB, 'F2', 'OpsiB');
            $this->sematkanGambar($sheet, $imgC, 'H2', 'OpsiC');
            $this->sematkanGambar($sheet, $imgD, 'J2', 'OpsiD');

            // Baris 3: gambar langsung ditaruh di sel kolom 'pertanyaan' (A3) dan langsung di kolom 'a'..'d' (C3,E3,G3,I3)
            $sheet->setCellValue('A3', 'Soal kedua dengan gambar langsung di sel:');
            $sheet->setCellValue('L3', 'A');
            $sheet->setCellValue('M3', 10);
            $this->sematkanGambar($sheet, $imgQ, 'A3', 'Soal2');
            $this->sematkanGambar($sheet, $imgA, 'C3', 'Opsi2A');
            $this->sematkanGambar($sheet, $imgB, 'E3', 'Opsi2B');
            $this->sematkanGambar($sheet, $imgC, 'G3', 'Opsi2C');
            $this->sematkanGambar($sheet, $imgD, 'I3', 'Opsi2D');

            (new Xlsx($spreadsheet))->save($xlsxPath);

            $upload = new UploadedFile(
                $xlsxPath,
                'soal_gambar.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $this->actingAs($admin)->post(route('admin.soal.import'), [
                'mata_kuliah_id' => $mk->id,
                'tipe' => 'pg',
                'file' => $upload,
            ])->assertSessionHas('success');

            $soalList = Soal::where('mata_kuliah_id', $mk->id)->orderBy('id')->get();
            $this->assertCount(2, $soalList);

            foreach ($soalList as $soal) {
                $this->assertNotNull($soal->gambar);
                $this->assertFileExists(public_path($soal->gambar));
                $createdUploads[] = public_path($soal->gambar);

                foreach (['A', 'B', 'C', 'D'] as $opt) {
                    $rel = $soal->gambarOpsi($opt);
                    $this->assertNotNull($rel, "Gambar opsi {$opt} harus tersimpan");
                    $this->assertFileExists(public_path($rel));
                    $createdUploads[] = public_path($rel);
                }
            }

            // Pastikan tampil di preview admin
            $this->actingAs($admin)->get(route('admin.soal.preview', $soalList[0]))
                ->assertOk()
                ->assertSee($soalList[0]->gambar, false)
                ->assertSee($soalList[0]->gambarOpsi('B'), false);
        } finally {
            foreach ([$imgQ, $imgA, $imgB, $imgC, $imgD, $xlsxPath, ...$createdUploads] as $f) {
                if (File::exists($f)) {
                    File::delete($f);
                }
            }
        }
    }

    public function test_import_paket_extracts_images_and_cleans_up_on_validation_failure(): void
    {
        $admin = $this->buatAdmin();
        $paket = MataKuliah::create([
            'kode' => 'KPU-IMG',
            'nama' => 'Paket Gambar',
            'sks' => 1,
            'kategori' => 'kepemiluan',
            'aturan' => [['nama' => 'Umum', 'jumlah' => 2, 'ambang' => null]],
            'durasi_bawaan' => 60,
        ]);

        $imgQ = $this->buatPngTemp('pq', 100, 100, 200);
        $imgA = $this->buatPngTemp('pa', 200, 100, 100);
        $xlsxOk = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'paket_ok_' . uniqid() . '.xlsx';
        $xlsxBad = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'paket_bad_' . uniqid() . '.xlsx';
        $createdUploads = [];

        try {
            // File valid: 1 soal dengan gambar pertanyaan + opsi A gambar saja
            $sp1 = new Spreadsheet;
            $sh1 = $sp1->getActiveSheet();
            foreach (['subtes', 'pertanyaan', 'a', 'b', 'c', 'd', 'e', 'kunci', 'bobot', 'gambar', 'gambar_a'] as $i => $h) {
                $sh1->setCellValue([$i + 1, 1], $h);
            }
            $sh1->fromArray(['Umum', 'Perhatikan gambar:', '', 'B', 'C', 'D', '', 'A', 1, '', ''], null, 'A2');
            $this->sematkanGambar($sh1, $imgQ, 'J2', 'PQ');
            $this->sematkanGambar($sh1, $imgA, 'K2', 'PA');
            (new Xlsx($sp1))->save($xlsxOk);

            $this->actingAs($admin)->post(route('admin.soal.import'), [
                'mata_kuliah_id' => $paket->id,
                'tipe' => 'paket',
                'file' => new UploadedFile($xlsxOk, 'paket_ok.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
            ])->assertSessionHas('success');

            $soal = Soal::where('mata_kuliah_id', $paket->id)->firstOrFail();
            $this->assertNotNull($soal->gambar);
            $this->assertNotNull($soal->gambarOpsi('A'));
            $createdUploads[] = public_path($soal->gambar);
            $createdUploads[] = public_path($soal->gambarOpsi('A'));

            // File tidak valid (baris kedua subtes salah) -> tidak boleh menyimpan soal maupun file gambar baru
            $beforeFiles = array_merge(
                File::exists(public_path('uploads/soal')) ? File::files(public_path('uploads/soal')) : [],
                File::exists(public_path('uploads/soal/opsi')) ? File::files(public_path('uploads/soal/opsi')) : []
            );

            $sp2 = new Spreadsheet;
            $sh2 = $sp2->getActiveSheet();
            foreach (['subtes', 'pertanyaan', 'a', 'b', 'c', 'd', 'e', 'kunci', 'bobot', 'gambar'] as $i => $h) {
                $sh2->setCellValue([$i + 1, 1], $h);
            }
            $sh2->fromArray(['Umum', 'Baris valid dengan gambar', 'A', 'B', 'C', 'D', '', 'A', 1, ''], null, 'A2');
            $sh2->fromArray(['SUBTES_SALAH', 'Baris salah', 'A', 'B', 'C', 'D', '', 'A', 1, ''], null, 'A3');
            $this->sematkanGambar($sh2, $imgQ, 'J2', 'ShouldClean');
            (new Xlsx($sp2))->save($xlsxBad);

            $this->actingAs($admin)->post(route('admin.soal.import'), [
                'mata_kuliah_id' => $paket->id,
                'tipe' => 'paket',
                'file' => new UploadedFile($xlsxBad, 'paket_bad.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
            ])->assertSessionHasErrors();

            $this->assertSame(1, Soal::where('mata_kuliah_id', $paket->id)->count());

            $afterFiles = array_merge(
                File::exists(public_path('uploads/soal')) ? File::files(public_path('uploads/soal')) : [],
                File::exists(public_path('uploads/soal/opsi')) ? File::files(public_path('uploads/soal/opsi')) : []
            );
            $this->assertCount(count($beforeFiles), $afterFiles);
        } finally {
            foreach ([$imgQ, $imgA, $xlsxOk, $xlsxBad, ...$createdUploads] as $f) {
                if (File::exists($f)) {
                    File::delete($f);
                }
            }
        }
    }
}
