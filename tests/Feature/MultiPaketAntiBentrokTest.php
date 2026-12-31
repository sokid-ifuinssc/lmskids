<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class MultiPaketAntiBentrokTest extends TestCase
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

    private function buatXlsxPaket(array $rows): string
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'multi_paket_' . uniqid() . '.xlsx';
        $sp = new Spreadsheet;
        $sh = $sp->getActiveSheet();
        $headers = ['subtes', 'pertanyaan', 'a', 'b', 'c', 'd', 'e', 'kunci', 'bobot', 'nilai_a', 'nilai_b', 'nilai_c', 'nilai_d', 'nilai_e', 'pembahasan'];
        foreach ($headers as $i => $h) {
            $sh->setCellValue([$i + 1, 1], $h);
        }
        $sh->fromArray($rows, null, 'A2');
        (new Xlsx($sp))->save($path);

        return $path;
    }

    public function test_duplikat_paket_direct_import_and_skip_duplicates_for_same_class(): void
    {
        $admin = $this->buatAdmin();
        $kelas = Kelas::create(['nama' => 'CAT-ASN-1']);

        $paket1 = MataKuliah::create([
            'kode' => 'CPNS-P1',
            'nama' => 'SKD CPNS Paket 1',
            'sks' => 1,
            'kategori' => 'cpns',
            'aturan' => [
                ['nama' => 'TWK', 'jumlah' => 1, 'ambang' => 5],
                ['nama' => 'TIU', 'jumlah' => 1, 'ambang' => 5],
            ],
            'durasi_bawaan' => 100,
        ]);

        $soalP1 = Soal::create([
            'mata_kuliah_id' => $paket1->id,
            'tipe' => 'pg',
            'subtes' => 'TWK',
            'pertanyaan' => 'Dasar negara Indonesia adalah?',
            'opsi_a' => 'Pancasila', 'opsi_b' => 'B', 'opsi_c' => 'C', 'opsi_d' => 'D', 'opsi_e' => 'E',
            'kunci' => 'A', 'bobot' => 5,
        ]);

        $ujian1 = Ujian::create([
            'kode' => 'TRY-P1',
            'judul' => 'Tryout CAT ASN Paket 1',
            'mata_kuliah_id' => $paket1->id,
            'jenis' => 'SIMULASI',
            'durasi' => 100,
            'waktu_mulai' => now()->subMinute(),
            'waktu_selesai' => now()->addHour(),
            'is_active' => true,
            'aturan' => $paket1->aturan,
            'max_pelanggaran' => 3,
        ]);
        $ujian1->kelas()->attach($kelas->id);
        $ujian1->soal()->attach($soalP1->id, ['urutan' => 1]);

        // 1. Duplikat Paket 1 -> menghasilkan Paket 2 dengan aturan sama & bank soal kosong
        $this->actingAs($admin)->post(route('admin.paket.duplikat', $paket1))
            ->assertRedirect(route('admin.paket.index'))
            ->assertSessionHas('success');

        $paket2 = MataKuliah::where('kode', 'CPNS-P2')->firstOrFail();
        $this->assertSame('SKD CPNS Paket 2', $paket2->nama);
        $this->assertSame($paket1->aturan, $paket2->aturan);
        $this->assertSame($paket1->durasi_bawaan, $paket2->durasi_bawaan);
        $this->assertSame(0, $paket2->soal()->count());

        // 2. Buat Ujian Paket 2 untuk KELAS YANG SAMA
        $ujian2 = Ujian::create([
            'kode' => 'TRY-P2',
            'judul' => 'Tryout CAT ASN Paket 2',
            'mata_kuliah_id' => $paket2->id,
            'jenis' => 'SIMULASI',
            'durasi' => 100,
            'waktu_mulai' => now()->addDay(),
            'waktu_selesai' => now()->addDays(2),
            'is_active' => true,
            'aturan' => $paket2->aturan,
            'max_pelanggaran' => 3,
        ]);
        $ujian2->kelas()->attach($kelas->id);

        // 3. Import Excel langsung dari halaman Kelola Soal Ujian Paket 2 dengan lewati_duplikat=1
        // Baris 1 duplikat dengan Paket 1 -> harus dilewati, Baris 2 unik -> masuk & langsung terpasang ke Ujian Paket 2
        $xlsx = $this->buatXlsxPaket([
            ['TWK', 'Dasar negara Indonesia adalah?', 'Pancasila', 'B', 'C', 'D', 'E', 'A', 5, '', '', '', '', '', ''],
            ['TWK', 'Lagu kebangsaan Indonesia adalah?', 'Indonesia Raya', 'B', 'C', 'D', 'E', 'A', 5, '', '', '', '', '', ''],
        ]);

        try {
            $this->actingAs($admin)->post(route('admin.soal.import'), [
                'mata_kuliah_id' => $paket2->id,
                'ujian_id' => $ujian2->id,
                'tipe' => 'paket',
                'lewati_duplikat' => '1',
                'file' => new UploadedFile($xlsx, 'paket2.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
            ])->assertRedirect(route('admin.ujian.soal', $ujian2))
                ->assertSessionHas('success');
        } finally {
            if (File::exists($xlsx)) {
                File::delete($xlsx);
            }
        }

        // Paket 1 tetap 1 soal, Paket 2 hanya mendapat 1 soal baru & langsung terpasang ke Ujian 2
        $this->assertSame(1, $paket1->soal()->count());
        $this->assertSame(1, $paket2->soal()->count());
        $this->assertSame(1, $ujian1->soal()->count());
        $this->assertSame(1, $ujian2->soal()->count());
        $this->assertSame('Lagu kebangsaan Indonesia adalah?', $ujian2->soal()->first()->pertanyaan);
        $this->assertSame(2, $kelas->ujian()->count());
    }

    public function test_generate_and_filter_exclude_questions_used_in_other_exams(): void
    {
        $admin = $this->buatAdmin();
        $mk = MataKuliah::create(['kode' => 'TI01', 'nama' => 'Basis Data', 'sks' => 3, 'kategori' => 'kuliah']);

        $s1 = Soal::create(['mata_kuliah_id' => $mk->id, 'tipe' => 'pg', 'pertanyaan' => 'Soal Terpakai Satu', 'opsi_a' => 'A', 'opsi_b' => 'B', 'opsi_c' => 'C', 'opsi_d' => 'D', 'kunci' => 'A', 'bobot' => 10]);
        $s2 = Soal::create(['mata_kuliah_id' => $mk->id, 'tipe' => 'pg', 'pertanyaan' => 'Soal Bebas Dua', 'opsi_a' => 'A', 'opsi_b' => 'B', 'opsi_c' => 'C', 'opsi_d' => 'D', 'kunci' => 'B', 'bobot' => 10]);

        $u1 = Ujian::create(['kode' => 'BD-UTS', 'judul' => 'UTS BD', 'mata_kuliah_id' => $mk->id, 'jenis' => 'UTS', 'durasi' => 60, 'waktu_mulai' => now(), 'waktu_selesai' => now()->addHour(), 'is_active' => true, 'max_pelanggaran' => 3]);
        $u1->soal()->attach($s1->id, ['urutan' => 1]);

        $u2 = Ujian::create(['kode' => 'BD-UAS', 'judul' => 'UAS BD', 'mata_kuliah_id' => $mk->id, 'jenis' => 'UAS', 'durasi' => 60, 'waktu_mulai' => now()->addDay(), 'waktu_selesai' => now()->addDays(2), 'is_active' => false, 'max_pelanggaran' => 3]);

        // Filter Bank Soal: Belum Dipakai vs Sudah Dipakai
        $this->actingAs($admin)->get(route('admin.soal.index', ['mk' => $mk->id, 'status_pakai' => 'belum']))
            ->assertOk()
            ->assertSee('Soal Bebas Dua')
            ->assertDontSee('Soal Terpakai Satu');

        $this->actingAs($admin)->get(route('admin.soal.index', ['mk' => $mk->id, 'status_pakai' => 'sudah']))
            ->assertOk()
            ->assertSee('Soal Terpakai Satu')
            ->assertSee('BD-UTS')
            ->assertDontSee('Soal Bebas Dua');

        // Generate acak untuk u2 dengan kecualikan_terpakai=1 -> hanya mengambil s2 (bukan s1!)
        $this->actingAs($admin)->post(route('admin.ujian.soal.generate', $u2), [
            'mata_kuliah_id' => $mk->id,
            'jumlah_pg' => 2,
            'kecualikan_terpakai' => '1',
        ])->assertSessionHas('success');

        $this->assertSame([$s2->id], $u2->soal()->pluck('soal.id')->all());
    }
}
