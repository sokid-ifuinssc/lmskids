<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\Passage;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use App\Models\User;
use App\Services\PenilaianService;
use App\Support\HtmlSoal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class HilalSmartSoalSchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Ujian::resetCacheKolomHalaman();
    }

    private function buatAdmin(): User
    {
        return User::create([
            'username' => 'admin01',
            'name' => 'Admin Utama',
            'role' => 'admin',
            'password' => 'password',
        ]);
    }

    public function test_admin_can_create_soal_with_wacana_html_video_and_opsi_e_safely(): void
    {
        $admin = $this->buatAdmin();
        $mk = MataKuliah::create(['kode' => 'ARB01', 'nama' => 'Bahasa Arab', 'sks' => 2, 'kategori' => 'kuliah']);

        $res = $this->actingAs($admin)->post(route('admin.soal.store'), [
            'mata_kuliah_id' => $mk->id,
            'tipe' => 'pg',
            'wacana_baru' => '<div dir="rtl" style="text-align: right"><strong>السؤال</strong></div><script>alert("xss")</script>',
            'pertanyaan' => '<p>Perhatikan <strong>tabel</strong> berikut:</p><table><tr><td>A</td><td>1</td></tr></table><script>evil()</script>',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'opsi_a' => 'Satu',
            'opsi_b' => 'Dua',
            'opsi_c' => 'Tiga',
            'opsi_d' => 'Empat',
            'opsi_e' => 'Lima',
            'kunci' => 'E',
            'bobot' => 5,
            'lagi' => 1,
        ]);

        $soal1 = Soal::firstOrFail();
        $passage = Passage::firstOrFail();

        $res->assertRedirect(route('admin.soal.create', [
            'tipe' => 'pg',
            'mk' => $mk->id,
            'passage_id' => $passage->id,
        ]));

        $this->assertSame($passage->id, $soal1->passage_id);
        $this->assertStringContainsString('dir="rtl"', $passage->content);
        $this->assertStringNotContainsString('<script', $passage->content);
        $this->assertStringContainsString('<table>', $soal1->pertanyaan);
        $this->assertStringContainsString('<strong>tabel</strong>', $soal1->pertanyaan);
        $this->assertStringNotContainsString('<script', $soal1->pertanyaan);
        $this->assertSame('E', $soal1->kunci);
        $this->assertSame('Lima', $soal1->opsi_e);
        $this->assertSame('https://www.youtube.com/embed/dQw4w9WgXcQ', $soal1->youtube_embed_url);

        // Soal kedua memakai ulang passage_id yang sama
        $this->actingAs($admin)->post(route('admin.soal.store'), [
            'mata_kuliah_id' => $mk->id,
            'tipe' => 'pg',
            'passage_id' => $passage->id,
            'pertanyaan' => 'Pertanyaan lanjutan untuk bacaan yang sama?',
            'opsi_a' => 'A1',
            'opsi_b' => 'B1',
            'opsi_c' => 'C1',
            'opsi_d' => 'D1',
            'kunci' => 'A',
            'bobot' => 5,
        ])->assertRedirect(route('admin.soal.index', ['mk' => $mk->id]));

        $this->assertSame(1, Passage::count());
        $this->assertSame(2, Soal::where('passage_id', $passage->id)->count());
    }

    public function test_html_sanitizer_keeps_formatting_and_blocks_xss(): void
    {
        $dirty = '<p onclick="alert(1)" style="color:red; text-align: center"><strong>Tebal</strong> <em>Miring</em> <img src="x" onerror="alert(2)"><iframe src="https://evil.test"></iframe></p><div dir="rtl">عربي</div>';
        $clean = HtmlSoal::sanitasi($dirty);

        $this->assertStringContainsString('<strong>Tebal</strong>', $clean);
        $this->assertStringContainsString('<em>Miring</em>', $clean);
        $this->assertStringContainsString('text-align: center', $clean);
        $this->assertStringContainsString('dir="rtl"', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('<iframe', $clean);
        $this->assertStringNotContainsString('<img', $clean);
    }

    public function test_reorder_and_gabung_halaman_work_and_render_grouped_page_for_student(): void
    {
        $admin = $this->buatAdmin();
        $kelas = Kelas::create(['nama' => 'IF-4A']);
        $mhs = User::create([
            'username' => '2530801111',
            'name' => 'Mahasiswa Wacana',
            'role' => 'mahasiswa',
            'kelas_id' => $kelas->id,
            'password' => 'password',
        ]);
        $mk = MataKuliah::create(['kode' => 'BIN01', 'nama' => 'Bahasa Indonesia', 'sks' => 2, 'kategori' => 'kuliah']);
        $passage = Passage::create(['mata_kuliah_id' => $mk->id, 'content' => 'Wacana panjang tentang literasi digital nasional.']);

        $s1 = Soal::create(['mata_kuliah_id' => $mk->id, 'tipe' => 'pg', 'pertanyaan' => 'Soal Satu', 'opsi_a' => 'A', 'opsi_b' => 'B', 'opsi_c' => 'C', 'opsi_d' => 'D', 'kunci' => 'A', 'bobot' => 10, 'passage_id' => $passage->id, 'video_url' => 'https://youtu.be/dQw4w9WgXcQ']);
        $s2 = Soal::create(['mata_kuliah_id' => $mk->id, 'tipe' => 'pg', 'pertanyaan' => 'Soal Dua', 'opsi_a' => 'A', 'opsi_b' => 'B', 'opsi_c' => 'C', 'opsi_d' => 'D', 'kunci' => 'B', 'bobot' => 10]);
        $s3 = Soal::create(['mata_kuliah_id' => $mk->id, 'tipe' => 'pg', 'pertanyaan' => 'Soal Tiga', 'opsi_a' => 'A', 'opsi_b' => 'B', 'opsi_c' => 'C', 'opsi_d' => 'D', 'kunci' => 'C', 'bobot' => 10, 'passage_id' => $passage->id]);

        $ujian = Ujian::create([
            'kode' => 'BIN-UTS',
            'judul' => 'UTS Bahasa Indonesia',
            'mata_kuliah_id' => $mk->id,
            'jenis' => 'UTS',
            'durasi' => 60,
            'waktu_mulai' => now()->subMinutes(5),
            'waktu_selesai' => now()->addHour(),
            'is_active' => true,
            'acak_soal' => true,
            'max_pelanggaran' => 3,
        ]);
        $ujian->kelas()->attach($kelas->id);
        $ujian->soal()->attach([
            $s1->id => ['urutan' => 1],
            $s2->id => ['urutan' => 2],
            $s3->id => ['urutan' => 3],
        ]);

        // 1. Reorder: s3, s1, s2
        $this->actingAs($admin)->putJson(route('admin.ujian.soal.urutan', $ujian), [
            'order' => [$s3->id, $s1->id, $s2->id],
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertSame([$s3->id, $s1->id, $s2->id], $ujian->soal()->pluck('soal.id')->all());

        // 2. Gabung tercentang: s1 & s3 -> harus berdampingan dengan grup halaman sama
        $this->actingAs($admin)->put(route('admin.ujian.soal.gabung-halaman', $ujian), [
            'aksi' => 'gabung_pilih',
            'soal_ids' => [$s3->id, $s1->id],
        ])->assertSessionHas('success');

        $rows = DB::table('ujian_soal')->where('ujian_id', $ujian->id)->orderBy('urutan')->get();
        $this->assertNotNull($rows[0]->halaman);
        $this->assertSame($rows[0]->halaman, $rows[1]->halaman);
        $this->assertNull($rows[2]->halaman);

        // 3. Saat diacak, pasangan s3 & s1 harus tetap berdampingan!
        for ($i = 0; $i < 10; $i++) {
            $urutan = $ujian->susunUrutanSoal();
            $pos3 = array_search($s3->id, $urutan, true);
            $pos1 = array_search($s1->id, $urutan, true);
            $this->assertSame(1, abs($pos3 - $pos1));
        }

        // 4. Mahasiswa mengerjakan: wacana muncul 1x di halaman gabungan, iframe YouTube muncul
        $attempt = UjianPeserta::create([
            'ujian_id' => $ujian->id,
            'user_id' => $mhs->id,
            'mulai_at' => now(),
            'batas_at' => now()->addHour(),
            'status' => 'berlangsung',
            'urutan_soal' => [$s3->id, $s1->id, $s2->id],
        ]);

        $html = $this->actingAs($mhs)->get(route('mhs.ujian.kerjakan', $ujian))
            ->assertOk()
            ->assertSee('Halaman 1')
            ->assertSee('2 soal ditampilkan bersamaan dalam satu halaman')
            ->assertSee('https://www.youtube.com/embed/dQw4w9WgXcQ', false)
            ->getContent();

        $this->assertSame(1, substr_count($html, 'Wacana panjang tentang literasi digital nasional.'));
        $this->assertTrue($attempt->exists);

        // 5. Pisah semua
        $this->actingAs($admin)->put(route('admin.ujian.soal.gabung-halaman', $ujian), [
            'aksi' => 'pisah_semua',
        ])->assertSessionHas('success');

        $this->assertSame(0, DB::table('ujian_soal')->where('ujian_id', $ujian->id)->whereNotNull('halaman')->count());
    }

    public function test_cat_asn_rules_remain_unchanged(): void
    {
        $cpns = MataKuliah::create([
            'kode' => 'SKD-01',
            'nama' => 'SKD CPNS',
            'sks' => 1,
            'kategori' => 'cpns',
            'aturan' => [
                ['nama' => 'TWK', 'jumlah' => 1, 'ambang' => 5],
                ['nama' => 'TIU', 'jumlah' => 1, 'ambang' => 5],
                ['nama' => 'TKP', 'jumlah' => 1, 'ambang' => 4],
            ],
            'durasi_bawaan' => 100,
        ]);

        $twk = Soal::create(['mata_kuliah_id' => $cpns->id, 'tipe' => 'pg', 'subtes' => 'TWK', 'pertanyaan' => 'TWK?', 'opsi_a' => 'A', 'opsi_b' => 'B', 'opsi_c' => 'C', 'opsi_d' => 'D', 'opsi_e' => 'E', 'kunci' => 'A', 'bobot' => 5]);
        $tiu = Soal::create(['mata_kuliah_id' => $cpns->id, 'tipe' => 'pg', 'subtes' => 'TIU', 'pertanyaan' => 'TIU?', 'opsi_a' => 'A', 'opsi_b' => 'B', 'opsi_c' => 'C', 'opsi_d' => 'D', 'opsi_e' => 'E', 'kunci' => 'B', 'bobot' => 5]);
        $tkp = Soal::create(['mata_kuliah_id' => $cpns->id, 'tipe' => 'pg', 'subtes' => 'TKP', 'pertanyaan' => 'TKP?', 'opsi_a' => 'A', 'opsi_b' => 'B', 'opsi_c' => 'C', 'opsi_d' => 'D', 'opsi_e' => 'E', 'kunci' => null, 'bobot' => 5, 'bobot_opsi' => ['A' => 1, 'B' => 2, 'C' => 3, 'D' => 4, 'E' => 5]]);

        $ujian = Ujian::create([
            'kode' => 'TRY-ASN-1',
            'judul' => 'Tryout CAT ASN',
            'mata_kuliah_id' => $cpns->id,
            'jenis' => 'SIMULASI',
            'durasi' => 100,
            'waktu_mulai' => now()->subMinute(),
            'waktu_selesai' => now()->addHour(),
            'is_active' => true,
            'acak_soal' => true,
            'aturan' => $cpns->aturan,
            'max_pelanggaran' => 3,
        ]);
        $ujian->soal()->attach([
            $tkp->id => ['urutan' => 1],
            $twk->id => ['urutan' => 2],
            $tiu->id => ['urutan' => 3],
        ]);

        // Meski urutan pasang terbalik dan acak_soal aktif, CAT ASN tetap TWK -> TIU -> TKP
        $urutan = $ujian->susunUrutanSoal();
        $this->assertSame([$twk->id, $tiu->id, $tkp->id], $urutan);

        // Penilaian ambang batas TKP tetap berjalan normal
        $mhs = User::create([
            'username' => '3201010101010001',
            'name' => 'Peserta ASN',
            'role' => 'mahasiswa',
            'password' => 'password',
        ]);
        $attempt = UjianPeserta::create([
            'ujian_id' => $ujian->id,
            'user_id' => $mhs->id,
            'mulai_at' => now(),
            'batas_at' => now()->addHour(),
            'status' => 'berlangsung',
            'urutan_soal' => $urutan,
        ]);
        $attempt->jawaban()->createMany([
            ['soal_id' => $twk->id, 'jawaban' => 'A'],
            ['soal_id' => $tiu->id, 'jawaban' => 'B'],
            ['soal_id' => $tkp->id, 'jawaban' => 'E'],
        ]);

        app(PenilaianService::class)->selesaikan($attempt);
        $attempt->refresh();

        $this->assertSame(15.0, (float) $attempt->nilai);
        $this->assertTrue($attempt->lulus);
    }

    public function test_admin_can_upload_image_options_only_and_student_sees_them(): void
    {
        $admin = $this->buatAdmin();
        $kelas = Kelas::create(['nama' => 'FIG-1A']);
        $mhs = User::create([
            'username' => '2530801222',
            'name' => 'Mahasiswa Figural',
            'role' => 'mahasiswa',
            'kelas_id' => $kelas->id,
            'password' => 'password',
        ]);
        $mk = MataKuliah::create(['kode' => 'FIG01', 'nama' => 'Gambar Teknik', 'sks' => 2, 'kategori' => 'kuliah']);

        // Validasi menolak jika opsi A–D kosong teks maupun gambar
        $this->actingAs($admin)->post(route('admin.soal.store'), [
            'mata_kuliah_id' => $mk->id,
            'tipe' => 'pg',
            'pertanyaan' => 'Pilih gambar yang sesuai:',
            'opsi_a' => '',
            'opsi_b' => 'B',
            'opsi_c' => 'C',
            'opsi_d' => 'D',
            'kunci' => 'A',
            'bobot' => 10,
        ])->assertSessionHasErrors('opsi_a');

        $imgA = UploadedFile::fake()->image('a.png', 100, 100);
        $imgB = UploadedFile::fake()->image('b.png', 100, 100);
        $imgC = UploadedFile::fake()->image('c.png', 100, 100);
        $imgD = UploadedFile::fake()->image('d.png', 100, 100);
        $imgE = UploadedFile::fake()->image('e.png', 100, 100);

        $this->actingAs($admin)->post(route('admin.soal.store'), [
            'mata_kuliah_id' => $mk->id,
            'tipe' => 'pg',
            'pertanyaan' => 'Manakah pola lanjutan yang benar?',
            'opsi_a' => '',
            'opsi_b' => '',
            'opsi_c' => '',
            'opsi_d' => '',
            'opsi_e' => '',
            'opsi_gambar_baru' => [
                'A' => $imgA,
                'B' => $imgB,
                'C' => $imgC,
                'D' => $imgD,
                'E' => $imgE,
            ],
            'kunci' => 'E',
            'bobot' => 10,
        ])->assertRedirect(route('admin.soal.index', ['mk' => $mk->id]));

        $soal = Soal::latest('id')->firstOrFail();
        $this->assertTrue($soal->hasGambarOpsi());
        $this->assertArrayHasKey('E', $soal->opsi());
        $savedFiles = [];
        foreach (['A', 'B', 'C', 'D', 'E'] as $opt) {
            $rel = $soal->gambarOpsi($opt);
            $this->assertNotNull($rel);
            $this->assertFileExists(public_path($rel));
            $savedFiles[] = public_path($rel);
        }

        try {
            $this->actingAs($admin)->get(route('admin.soal.index', ['mk' => $mk->id]))
                ->assertOk()
                ->assertSee($soal->gambarOpsi('E'), false);

            $ujian = Ujian::create([
                'kode' => 'FIG-UTS',
                'judul' => 'UTS Gambar Teknik',
                'mata_kuliah_id' => $mk->id,
                'jenis' => 'UTS',
                'durasi' => 60,
                'waktu_mulai' => now()->subMinute(),
                'waktu_selesai' => now()->addHour(),
                'is_active' => true,
                'max_pelanggaran' => 3,
            ]);
            $ujian->kelas()->attach($kelas->id);
            $ujian->soal()->attach($soal->id, ['urutan' => 1]);

            UjianPeserta::create([
                'ujian_id' => $ujian->id,
                'user_id' => $mhs->id,
                'mulai_at' => now(),
                'batas_at' => now()->addHour(),
                'status' => 'berlangsung',
                'urutan_soal' => [$soal->id],
            ]);

            $this->actingAs($mhs)->get(route('mhs.ujian.kerjakan', $ujian))
                ->assertOk()
                ->assertSee($soal->gambarOpsi('A'), false)
                ->assertSee($soal->gambarOpsi('E'), false);

            // Hapus gambar opsi E sekaligus hapus file fisik saat hapus soal
            $pathE = public_path($soal->gambarOpsi('E'));
            $this->actingAs($admin)->put(route('admin.soal.update', $soal), [
                'mata_kuliah_id' => $mk->id,
                'tipe' => 'pg',
                'pertanyaan' => 'Manakah pola lanjutan yang benar?',
                'opsi_a' => '',
                'opsi_b' => '',
                'opsi_c' => '',
                'opsi_d' => '',
                'opsi_e' => 'Teks E',
                'hapus_opsi_gambar' => ['E' => 1],
                'kunci' => 'E',
                'bobot' => 10,
            ])->assertRedirect(route('admin.soal.index', ['mk' => $mk->id]));

            $this->assertFileDoesNotExist($pathE);
            $soal->refresh();
            $this->assertNull($soal->gambarOpsi('E'));

            $this->actingAs($admin)->delete(route('admin.soal.destroy', $soal));
            foreach (['A', 'B', 'C', 'D'] as $i => $opt) {
                $this->assertFileDoesNotExist($savedFiles[$i]);
            }
        } finally {
            foreach ($savedFiles as $f) {
                if (File::exists($f)) {
                    File::delete($f);
                }
            }
        }
    }

    public function test_admin_can_preview_single_soal_and_full_ujian_without_saving_attempts(): void
    {
        $admin = $this->buatAdmin();
        $mhs = User::create([
            'username' => '2530801333',
            'name' => 'Siswa Non Admin',
            'role' => 'mahasiswa',
            'password' => 'password',
        ]);
        $mk = MataKuliah::create(['kode' => 'PV01', 'nama' => 'Simulasi', 'sks' => 2, 'kategori' => 'kuliah']);
        $passage = Passage::create(['mata_kuliah_id' => $mk->id, 'content' => 'Wacana untuk preview admin.']);

        $s1 = Soal::create([
            'mata_kuliah_id' => $mk->id,
            'tipe' => 'pg',
            'passage_id' => $passage->id,
            'pertanyaan' => '<p>Pertanyaan <strong>preview</strong> satu?</p>',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'opsi_a' => 'Pilihan Alpha',
            'opsi_b' => 'Pilihan Beta',
            'opsi_c' => 'Pilihan Gamma',
            'opsi_d' => 'Pilihan Delta',
            'kunci' => 'B',
            'pembahasan' => 'Karena Beta benar.',
            'bobot' => 10,
        ]);

        $s2 = Soal::create([
            'mata_kuliah_id' => $mk->id,
            'tipe' => 'essay',
            'pertanyaan' => 'Jelaskan contoh simulasi!',
            'kata_kunci' => 'contoh, simulasi',
            'bobot' => 20,
        ]);

        // Preview 1 soal
        $this->actingAs($admin)->get(route('admin.soal.preview', $s1))
            ->assertOk()
            ->assertSee('Mode Simulasi Admin')
            ->assertSee('Wacana untuk preview admin.')
            ->assertSee('https://www.youtube.com/embed/dQw4w9WgXcQ', false)
            ->assertSee('Pilihan Beta')
            ->assertSee('Karena Beta benar.');

        $ujian = Ujian::create([
            'kode' => 'PV-UTS',
            'judul' => 'UTS Preview',
            'mata_kuliah_id' => $mk->id,
            'jenis' => 'UTS',
            'durasi' => 60,
            'waktu_mulai' => now()->addHour(),
            'waktu_selesai' => now()->addHours(2),
            'is_active' => false,
            'max_pelanggaran' => 3,
        ]);
        $ujian->soal()->attach([
            $s1->id => ['urutan' => 1, 'halaman' => 1],
            $s2->id => ['urutan' => 2, 'halaman' => 1],
        ]);

        // Preview seluruh ujian mode per halaman & semua soal
        $this->actingAs($admin)->get(route('admin.ujian.preview', $ujian))
            ->assertOk()
            ->assertSee('Simulasi Admin (Tidak Disimpan)')
            ->assertSee('2 soal tampil bersamaan dalam satu halaman')
            ->assertSee('Wacana untuk preview admin.')
            ->assertSee('Jelaskan contoh simulasi!');

        $this->actingAs($admin)->get(route('admin.ujian.preview', ['ujian' => $ujian, 'mode' => 'all', 'kunci' => 0]))
            ->assertOk()
            ->assertSee('Pilihan Alpha')
            ->assertDontSee('Karena Beta benar.');

        // Tidak ada attempt yang dibuat di database
        $this->assertSame(0, UjianPeserta::count());

        // Non-admin tidak boleh mengakses preview admin
        $this->actingAs($mhs)->get(route('admin.soal.preview', $s1))->assertRedirect(route('mhs.dashboard'));
        $this->actingAs($mhs)->get(route('admin.ujian.preview', $ujian))->assertRedirect(route('mhs.dashboard'));
    }
}
