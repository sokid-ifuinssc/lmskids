<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\ProfilPublik;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use App\Models\User;
use App\Services\PenilaianService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PaketTesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $peserta;

    private Kelas $kelas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::create(['username' => 'dosen', 'name' => 'Dosen', 'role' => 'admin', 'password' => 'x-panjang-1']);
        $this->kelas = Kelas::create(['nama' => 'CPNS 2027']);
        $this->peserta = User::create(['username' => 'P1', 'name' => 'Peserta', 'role' => 'mahasiswa', 'kelas_id' => $this->kelas->id, 'password' => 'x-panjang-2']);
        $this->actingAs($this->admin)->post(route('admin.paket.siapkan'))->assertSessionHas('success');
    }

    private function skd(): MataKuliah
    {
        return MataKuliah::where('kode', 'SKD-CPNS')->firstOrFail();
    }

    private function isiBankSkd(): void
    {
        $dasar = ['mata_kuliah_id' => $this->skd()->id, 'tipe' => 'pg', 'bobot' => 5,
            'opsi_a' => 'a', 'opsi_b' => 'b', 'opsi_c' => 'c', 'opsi_d' => 'd', 'opsi_e' => 'e'];
        foreach (['TWK' => 32, 'TIU' => 36, 'TKP' => 47] as $subtes => $n) {
            for ($i = 1; $i <= $n; $i++) {
                Soal::create($dasar + ['subtes' => $subtes, 'pertanyaan' => "$subtes $i"] + ($subtes === 'TKP'
                    ? ['bobot_opsi' => ['A' => 1, 'B' => 2, 'C' => 3, 'D' => 4, 'E' => 5]]
                    : ['kunci' => 'E']));
            }
        }
    }

    private function buatUjian(MataKuliah $paket, array $ganti = []): Ujian
    {
        $this->actingAs($this->admin)->post(route('admin.ujian.store'), $ganti + [
            'kode' => 'U-' . $paket->kode, 'judul' => 'Simulasi', 'mata_kuliah_id' => $paket->id, 'durasi' => 100,
            'waktu_mulai' => now()->subHour()->format('Y-m-d H:i'), 'waktu_selesai' => now()->addDay()->format('Y-m-d H:i'),
            'max_pelanggaran' => 3, 'kelas_ids' => [$this->kelas->id], 'acak_soal' => 1, 'tampilkan_nilai' => 1,
        ])->assertSessionHasNoErrors();

        return Ujian::where('kode', 'U-' . $paket->kode)->firstOrFail();
    }

    private function ujianSkdSiap(): Ujian
    {
        $this->isiBankSkd();
        $u = $this->buatUjian($this->skd());
        $this->post(route('admin.ujian.soal.generate', $u), ['komposisi' => [30, 35, 45]])->assertSessionMissing('warning');
        $this->patch(route('admin.ujian.toggle', $u))->assertSessionMissing('warning');

        return $u->fresh();
    }

    /** Kerjakan: $benar = jumlah jawaban benar TWK/TIU, $tkp = daftar huruf jawaban TKP. */
    private function nilai(Ujian $u, int $twk, int $tiu, array $tkp): UjianPeserta
    {
        $p = UjianPeserta::create(['ujian_id' => $u->id, 'user_id' => $this->peserta->id, 'mulai_at' => now(), 'batas_at' => now()->addHour(), 'urutan_soal' => $u->susunUrutanSoal()]);
        foreach ($u->soal->groupBy('subtes') as $s => $soal) {
            foreach ($soal->values() as $i => $q) {
                $j = match ($s) { 'TWK' => $i < $twk ? 'E' : null, 'TIU' => $i < $tiu ? 'E' : 'A', 'TKP' => $tkp[$i] ?? null };
                if ($j) {
                    $p->jawaban()->create(['soal_id' => $q->id, 'jawaban' => $j]);
                }
            }
        }
        $hasil = app(PenilaianService::class)->selesaikan($p);
        $salinan = $hasil->fresh();
        $p->delete();

        return $salinan ?? $hasil;
    }

    public function test_generate_mengikuti_komposisi_dan_urutan_subtes(): void
    {
        $u = $this->ujianSkdSiap();
        $this->assertTrue($u->komposisiSesuai());
        $this->assertSame('SIMULASI', $u->jenis);

        $subtes = Soal::pluck('subtes', 'id');
        $urut = array_map(fn ($id) => $subtes[$id], $u->susunUrutanSoal());
        $this->assertSame(array_merge(array_fill(0, 30, 'TWK'), array_fill(0, 35, 'TIU'), array_fill(0, 45, 'TKP')), $urut);
    }

    public function test_penilaian_skd_sesuai_ambang_batas(): void
    {
        $u = $this->ujianSkdSiap();

        $h = $this->nilai($u, 30, 35, array_fill(0, 45, 'E'));
        $this->assertEquals(550, $h->nilai);
        $this->assertTrue($h->lulus);

        // Tepat di ambang: TWK 65, TIU 80, TKP 166 (31x5 + 1x... = 166)
        $h = $this->nilai($u, 13, 16, array_merge(array_fill(0, 33, 'E'), ['A']));
        $this->assertSame([65.0, 80.0, 166.0], array_map('floatval', array_column($h->rincian, 'skor')));
        $this->assertTrue($h->lulus);

        // Satu subtes di bawah ambang sudah cukup membuat tidak memenuhi
        $h = $this->nilai($u, 12, 35, array_fill(0, 45, 'E'));
        $this->assertEquals(460, $h->nilai);
        $this->assertFalse($h->lulus);

        $h = $this->nilai($u, 0, 0, []);
        $this->assertEquals(0, $h->nilai);
        $this->assertFalse($h->lulus);
    }

    public function test_peserta_mengerjakan_tanpa_melihat_kunci_dan_pembahasan_dibuka_setelah_berakhir(): void
    {
        $paket = MataKuliah::where('kode', 'PEMILU-PPK')->firstOrFail();
        foreach (['Kepemiluan', 'Kepartaian'] as $t) {
            foreach ([1, 2] as $i) {
                Soal::create(['mata_kuliah_id' => $paket->id, 'tipe' => 'pg', 'subtes' => $t, 'pertanyaan' => "$t $i", 'bobot' => 1,
                    'opsi_a' => 'a', 'opsi_b' => 'b', 'opsi_c' => 'c', 'opsi_d' => 'd', 'kunci' => 'B', 'pembahasan' => 'RAHASIA-PEMBAHASAN']);
            }
        }
        $u = $this->buatUjian($paket, ['tampilkan_pembahasan' => 1, 'nilai_minimum' => 60]);
        $this->post(route('admin.ujian.soal.attach', $u), ['ids' => Soal::pluck('id')->all()]);
        $this->patch(route('admin.ujian.toggle', $u))->assertSessionHas('warning'); // komposisi belum sesuai

        $this->actingAs($this->peserta);
        $this->get(route('mhs.dashboard', ['ruang' => 'kepemiluan']))->assertOk()->assertSee('Simulasi Kepemiluan');
        $this->get(route('mhs.ujian.konfirmasi', $u))->assertOk()->assertSee('bukan tes resmi');
        $this->post(route('mhs.ujian.mulai', $u))->assertRedirect(route('mhs.ujian.kerjakan', $u));
        $this->get(route('mhs.ujian.kerjakan', $u))->assertOk()->assertDontSee('RAHASIA')->assertDontSee('kunci', false);

        foreach (Soal::orderBy('id')->get() as $i => $s) {
            $this->postJson(route('mhs.ujian.jawab', $u), ['soal_id' => $s->id, 'jawaban' => $i < 3 ? 'B' : 'A'])->assertJson(['ok' => true]);
        }
        $this->post(route('mhs.ujian.selesai', $u));
        $p = UjianPeserta::first();
        $this->assertEquals(75, $p->nilai);
        $this->assertTrue($p->lulus);
        $this->get(route('mhs.ujian.hasil', $u))->assertOk()->assertSee('Memenuhi ambang batas')->assertSee('Peringkat 1 dari 1');
        $this->get(route('mhs.hasil'))->assertOk();
        $this->get(route('mhs.ujian.pembahasan', $u))->assertForbidden();

        $this->travel(2)->days();
        $this->get(route('mhs.ujian.pembahasan', $u))->assertOk()->assertSee('RAHASIA-PEMBAHASAN');

        $lain = User::create(['username' => 'P2', 'name' => 'Lain', 'role' => 'mahasiswa', 'password' => 'x-panjang-3']);
        $this->actingAs($lain)->get(route('mhs.ujian.pembahasan', $u))->assertForbidden();
        $this->get(route('mhs.ujian.konfirmasi', $u))->assertForbidden();

        // Halaman admin
        $this->actingAs($this->admin);
        foreach ([route('admin.ujian.hasil', $u), route('admin.ujian.peserta', [$u, $p]), route('admin.ujian.edit', $u), route('admin.monitoring.index', ['ujian_id' => $u->id]), route('admin.ujian.hasil.export', $u)] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_form_soal_tkp_menolak_nilai_ganda_dan_menyimpan_yang_benar(): void
    {
        $data = ['mata_kuliah_id' => $this->skd()->id, 'tipe' => 'pg', 'subtes' => 'TKP', 'per_opsi' => 1, 'pertanyaan' => 'Sikap?', 'bobot' => 1,
            'opsi_a' => 'a', 'opsi_b' => 'b', 'opsi_c' => 'c', 'opsi_d' => 'd', 'opsi_e' => 'e'];
        $this->post(route('admin.soal.store'), $data + ['bobot_opsi' => ['A' => 5, 'B' => 5, 'C' => 3, 'D' => 2, 'E' => 1]])->assertSessionHasErrors();
        $this->post(route('admin.soal.store'), $data + ['bobot_opsi' => ['A' => 5, 'B' => 4]])->assertSessionHasErrors();
        $this->assertSame(0, Soal::count());

        $this->post(route('admin.soal.store'), $data + ['bobot_opsi' => ['A' => 5, 'B' => 4, 'C' => 3, 'D' => 2, 'E' => 1]])->assertSessionHasNoErrors();
        $s = Soal::firstOrFail();
        $this->assertTrue($s->isBerbobot());
        $this->assertSame(5, $s->bobot);
        $this->get(route('admin.soal.edit', $s))->assertOk();
        $this->get(route('admin.soal.index', ['kategori' => 'cpns']))->assertOk()->assertSee('Sikap?');
    }

    private function excel(array $rows): UploadedFile
    {
        $x = new Spreadsheet;
        $x->getActiveSheet()->fromArray($rows, null, 'A1', true);
        $f = tempnam(sys_get_temp_dir(), 'x') . '.xlsx';
        (new Xlsx($x))->save($f);

        return new UploadedFile($f, 'soal.xlsx', null, null, true);
    }

    public function test_import_menolak_seluruh_file_bila_ada_baris_salah(): void
    {
        $judul = ['subtes', 'pertanyaan', 'a', 'b', 'c', 'd', 'e', 'kunci', 'bobot', 'nilai_a', 'nilai_b', 'nilai_c', 'nilai_d', 'nilai_e', 'pembahasan'];
        $twk = ['TWK', 'Q1', '1', '2', '3', '4', '5', 'E', '', '', '', '', '', '', 'bahas'];
        $tkp = ['tkp', 'Q2', 'a', 'b', 'c', 'd', 'e', '', '', 3, 1, 5, 2, 4, ''];
        $salah = ['TPA', 'Q3', 'a', 'b', 'c', 'd', '', 'E', '', '', '', '', '', '', ''];
        $kirim = fn ($rows) => $this->post(route('admin.soal.import'), ['mata_kuliah_id' => $this->skd()->id, 'tipe' => 'paket', 'file' => $this->excel($rows)]);

        $kirim([$judul, $twk, $tkp, $salah])->assertSessionHasErrors();
        $this->assertSame(0, Soal::count());

        $kirim([$judul, $twk, $tkp])->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame(2, Soal::count());
        $this->assertSame(['A' => 3, 'B' => 1, 'C' => 5, 'D' => 2, 'E' => 4], Soal::where('subtes', 'TKP')->first()->bobot_opsi);
        foreach (['cpns', 'kepemiluan', 'pg', 'essay'] as $t) {
            $this->get(route('admin.soal.template', $t))->assertOk();
        }
        $this->get(route('admin.soal.export', ['kategori' => 'cpns']))->assertOk();
    }

    public function test_ujian_mata_kuliah_terpisah_dan_nilainya_tetap(): void
    {
        $mk = MataKuliah::create(['kode' => 'IF1', 'nama' => 'Algoritma', 'sks' => 3]);
        $this->assertSame('kuliah', $mk->fresh()->kategori);
        $s = fn ($k, $b) => Soal::create(['mata_kuliah_id' => $mk->id, 'tipe' => 'pg', 'pertanyaan' => 'q', 'opsi_a' => '1', 'opsi_b' => '2', 'opsi_c' => '3', 'opsi_d' => '4', 'kunci' => $k, 'bobot' => $b]);
        [$s1, $s2] = [$s('A', 1), $s('B', 3)];
        $u = $this->buatUjian($mk, ['jenis' => 'UTS']);
        $u->soal()->attach([$s1->id, $s2->id]);
        $p = UjianPeserta::create(['ujian_id' => $u->id, 'user_id' => $this->peserta->id, 'mulai_at' => now(), 'batas_at' => now()->addHour()]);
        $p->jawaban()->create(['soal_id' => $s2->id, 'jawaban' => 'b']);
        $h = app(PenilaianService::class)->selesaikan($p);
        $this->assertEquals(75, $h->nilai);
        $this->assertNull($h->lulus);
        $this->assertNull($h->rincian);

        $this->get(route('admin.ujian.index'))->assertOk()->assertSee('U-IF1')->assertDontSee('SKD CPNS 2026');
        $this->get(route('admin.ujian.index', ['kategori' => 'cpns']))->assertOk()->assertDontSee('U-IF1')->assertSee('SKD CPNS 2026');
        $this->get(route('admin.matakuliah.index'))->assertOk()->assertSee('Algoritma')->assertDontSee('SKD CPNS');
        $this->get(route('admin.rekap'))->assertOk()->assertDontSee('SKD CPNS');
        $this->get(route('admin.ujian.soal', $u))->assertOk()->assertDontSee('SKD CPNS');

        // "Hapus semua" di bank soal mata kuliah tidak menyentuh soal paket
        $this->isiBankSkd();
        $this->delete(route('admin.soal.bulk-destroy'), ['all' => 1, 'kategori' => 'kuliah']);
        $this->assertSame(115, Soal::count());
    }

    public function test_jawaban_setelah_waktu_habis_diabaikan(): void
    {
        $u = $this->ujianSkdSiap();
        $this->actingAs($this->peserta)->post(route('mhs.ujian.mulai', $u));
        $id = UjianPeserta::first()->urutan_soal[0];
        $this->travel(3)->hours();
        $this->post(route('mhs.ujian.selesai', $u), ['jawaban' => [$id => 'E']]);
        $this->assertEquals(0, UjianPeserta::first()->nilai);
        $this->assertSame('selesai', UjianPeserta::first()->status);
    }

    public function test_perintah_tutup_ujian_hanya_menampilkan_tanpa_opsi(): void
    {
        $u = $this->ujianSkdSiap();
        $this->actingAs($this->peserta)->post(route('mhs.ujian.mulai', $u));
        $this->travel(3)->hours();
        $this->artisan('ujian:tutup-kedaluwarsa')->assertSuccessful();
        $this->assertSame('berlangsung', UjianPeserta::first()->status);
        $this->artisan('ujian:tutup-kedaluwarsa', ['--jalankan' => true])->assertSuccessful();
        $this->assertSame('selesai', UjianPeserta::first()->status);
    }

    public function test_profil_publik_dan_beranda(): void
    {
        $this->put(route('admin.profil-publik.update'), [
            'nama' => 'Sokid, M.Kom.', 'email' => 'publik@contoh.id', 'keahlian' => "Big data\nJaringan", 'bio' => '<script>x</script>', 'tampil' => ['bio', 'keahlian'],
        ])->assertSessionHasNoErrors();
        $this->get(route('admin.profil-publik'))->assertOk();
        $this->assertSame(1, ProfilPublik::count());
        $this->get('/')->assertRedirect(route('admin.dashboard'));

        $this->post('/logout');
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/profil-publik')->assertOk()->assertSee('Sokid, M.Kom.')->assertSee('Jaringan')
            ->assertDontSee('publik@contoh.id')->assertDontSee('<script>x', false);
        $this->get(route('admin.paket.index'))->assertRedirect('/login');
    }

    public function test_peringatan_password_mudah_ditebak(): void
    {
        $this->post('/logout');
        User::create(['username' => '2530', 'name' => 'Mhs', 'role' => 'mahasiswa', 'password' => '2530', 'kelas_id' => $this->kelas->id]);
        $this->followingRedirects()->post('/login', ['username' => '2530', 'password' => '2530'])->assertOk()->assertSee('mudah ditebak');
    }
}
