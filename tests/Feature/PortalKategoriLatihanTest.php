<?php

namespace Tests\Feature;

use App\Models\KategoriLatihan;
use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalKategoriLatihanTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(): User
    {
        return User::create([
            'username' => 'admin01',
            'name' => 'Admin Dosen',
            'role' => 'admin',
            'password' => 'password',
        ]);
    }

    private function buatSoalPg(MataKuliah $mk, ?string $subtes = null): Soal
    {
        return Soal::create([
            'mata_kuliah_id' => $mk->id,
            'tipe' => 'pg',
            'subtes' => $subtes,
            'pertanyaan' => 'Pertanyaan contoh',
            'opsi_a' => 'A',
            'opsi_b' => 'B',
            'opsi_c' => 'C',
            'opsi_d' => 'D',
            'opsi_e' => 'E',
            'kunci' => 'A',
            'bobot' => 5,
        ]);
    }

    public function test_root_redirects_guest_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/login')->assertOk()->assertSee('Daftar Peserta Latihan');
    }

    public function test_peserta_umum_cat_asn_only_sees_cat_asn_and_blocked_from_others(): void
    {
        $kelasAsn = Kelas::create(['nama' => 'CAT-ASN-1']);
        $cpnsKat = KategoriLatihan::where('slug', 'cpns')->firstOrFail();

        $peserta = User::create([
            'username' => '081200008888',
            'no_hp' => '081200008888',
            'name' => 'Peserta Khusus ASN',
            'no_hp' => '081234560000',
            'email' => 'asn@example.com',
            'email_verified_at' => now(),
            'is_active' => true,
            'role' => 'mahasiswa',
            'jenis_peserta' => 'umum',
            'kelas_id' => $kelasAsn->id,
            'password' => '081234560000',
        ]);
        $peserta->kategoriLatihan()->attach($cpnsKat->id);

        $mkKuliah = MataKuliah::create(['kode' => 'IF101', 'nama' => 'Algoritma', 'kategori' => 'kuliah', 'sks' => 3]);
        $mkCpns = MataKuliah::create(['kode' => 'SKD-1', 'nama' => 'SKD CPNS 2026', 'kategori' => 'cpns', 'sks' => 1, 'aturan' => [['nama' => 'TWK', 'jumlah' => 1, 'ambang' => 5]]]);
        $mkPemilu = MataKuliah::create(['kode' => 'KPU-1', 'nama' => 'Seleksi KPU', 'kategori' => 'kepemiluan', 'sks' => 1, 'aturan' => [['nama' => 'Umum', 'jumlah' => 1, 'ambang' => null]]]);

        $uKuliah = Ujian::create([
            'kode' => 'U-KULIAH', 'judul' => 'UTS Algoritma', 'mata_kuliah_id' => $mkKuliah->id, 'jenis' => 'UTS',
            'durasi' => 60, 'waktu_mulai' => now()->subMinutes(10), 'waktu_selesai' => now()->addHours(2), 'is_active' => true,
        ]);
        $uKuliah->kelas()->attach($kelasAsn->id);
        $uKuliah->soal()->attach($this->buatSoalPg($mkKuliah)->id);

        $uCpns = Ujian::create([
            'kode' => 'U-CPNS', 'judul' => 'Tryout SKD CPNS Batch 1', 'mata_kuliah_id' => $mkCpns->id, 'jenis' => 'SIMULASI',
            'durasi' => 100, 'waktu_mulai' => now()->subMinutes(10), 'waktu_selesai' => now()->addHours(2), 'is_active' => true,
            'aturan' => $mkCpns->aturan,
        ]);
        $uCpns->kelas()->attach($kelasAsn->id);
        $uCpns->soal()->attach($this->buatSoalPg($mkCpns, 'TWK')->id);

        $uPemilu = Ujian::create([
            'kode' => 'U-PEMILU', 'judul' => 'Tryout KPU Batch 1', 'mata_kuliah_id' => $mkPemilu->id, 'jenis' => 'SIMULASI',
            'durasi' => 90, 'waktu_mulai' => now()->subMinutes(10), 'waktu_selesai' => now()->addHours(2), 'is_active' => true,
            'terbuka_mahasiswa' => true, 'aturan' => $mkPemilu->aturan,
        ]);
        $uPemilu->kelas()->attach($kelasAsn->id);
        $uPemilu->soal()->attach($this->buatSoalPg($mkPemilu, 'Umum')->id);

        $this->actingAs($peserta)->get(route('mhs.dashboard'))
            ->assertOk()
            ->assertSee('Latihan CAT ASN')
            ->assertSee('Tryout SKD CPNS Batch 1')
            ->assertDontSee('UTS Algoritma')
            ->assertDontSee('Tryout KPU Batch 1')
            ->assertDontSee('Latihan CAT Kepemiluan')
            ->assertDontSee('Latihan Lainnya');

        $this->actingAs($peserta)->get(route('mhs.ujian.konfirmasi', $uCpns))->assertOk();
        $this->actingAs($peserta)->get(route('mhs.ujian.konfirmasi', $uKuliah))->assertForbidden();
        $this->actingAs($peserta)->get(route('mhs.ujian.konfirmasi', $uPemilu))->assertForbidden();
    }

    public function test_mahasiswa_kampus_sees_kuliah_and_latihan_lainnya(): void
    {
        $kelas = Kelas::create(['nama' => 'IF-3A']);
        $mhs = User::create([
            'username' => '2530801001',
            'name' => 'Mahasiswa Kampus',
            'role' => 'mahasiswa',
            'jenis_peserta' => 'mahasiswa',
            'kelas_id' => $kelas->id,
            'password' => 'password',
        ]);

        $mkKuliah = MataKuliah::create(['kode' => 'IF301', 'nama' => 'Basis Data', 'kategori' => 'kuliah', 'sks' => 3]);
        $mkCpns = MataKuliah::create(['kode' => 'SKD-M', 'nama' => 'SKD CPNS 2026', 'kategori' => 'cpns', 'sks' => 1, 'aturan' => [['nama' => 'TWK', 'jumlah' => 1, 'ambang' => 5]]]);

        $uKuliah = Ujian::create([
            'kode' => 'U-BD', 'judul' => 'UTS Basis Data', 'mata_kuliah_id' => $mkKuliah->id, 'jenis' => 'UTS',
            'durasi' => 60, 'waktu_mulai' => now()->subMinutes(10), 'waktu_selesai' => now()->addHours(2), 'is_active' => true,
        ]);
        $uKuliah->kelas()->attach($kelas->id);
        $uKuliah->soal()->attach($this->buatSoalPg($mkKuliah)->id);

        $uCpns = Ujian::create([
            'kode' => 'U-SKD-OPEN', 'judul' => 'Latihan SKD Terbuka', 'mata_kuliah_id' => $mkCpns->id, 'jenis' => 'SIMULASI',
            'durasi' => 100, 'waktu_mulai' => now()->subMinutes(10), 'waktu_selesai' => now()->addHours(2), 'is_active' => true,
            'terbuka_mahasiswa' => true, 'aturan' => $mkCpns->aturan,
        ]);
        $uCpns->soal()->attach($this->buatSoalPg($mkCpns, 'TWK')->id);

        // Tab default kuliah menampilkan ujian kuliah & kartu Latihan Lainnya
        $this->actingAs($mhs)->get(route('mhs.dashboard'))
            ->assertOk()
            ->assertSee('UTS Basis Data')
            ->assertSee('Latihan Lainnya')
            ->assertSee('Latihan CAT ASN')
            ->assertSee('Latihan CAT Kepemiluan');

        // Pindah ke ruang cpns menampilkan ujian latihan terbuka
        $this->actingAs($mhs)->get(route('mhs.dashboard', ['ruang' => 'cpns']))
            ->assertOk()
            ->assertSee('Latihan SKD Terbuka');

        $this->actingAs($mhs)->get(route('mhs.ujian.konfirmasi', $uCpns))->assertOk();
    }

    public function test_admin_can_add_new_training_category_and_assign_to_participant(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->post(route('admin.kategori.store'), [
            'nama' => 'Latihan CAT PPPK',
            'slug' => 'pppk',
            'deskripsi' => 'Simulasi seleksi kompetensi PPPK',
            'tipe_penilaian' => 'standar',
            'bisa_daftar' => '1',
            'terbuka_untuk_mahasiswa' => '1',
            'is_active' => '1',
        ])->assertSessionHas('success');

        $katPppk = KategoriLatihan::where('slug', 'pppk')->firstOrFail();
        $this->assertSame('Latihan CAT PPPK', $katPppk->nama);

        // Muncul di halaman register publik
        $this->post('/logout');
        $this->get(route('register'))->assertOk()->assertSee('Latihan CAT PPPK');

        // Admin bisa membuat paket & ujian di kategori baru
        $this->actingAs($admin)->post(route('admin.paket.store'), [
            'kode' => 'PPPK-1',
            'nama' => 'Paket PPPK Guru',
            'kategori' => 'pppk',
            'durasi_bawaan' => 90,
            'aturan' => [['nama' => 'Kompetensi Teknis', 'jumlah' => 1, 'ambang' => null]],
        ])->assertSessionHas('success');

        $mkPppk = MataKuliah::where('kode', 'PPPK-1')->firstOrFail();
        $kelasPppk = Kelas::create(['nama' => 'PPPK-A']);

        $uPppk = Ujian::create([
            'kode' => 'U-PPPK', 'judul' => 'Simulasi PPPK 2026', 'mata_kuliah_id' => $mkPppk->id, 'jenis' => 'SIMULASI',
            'durasi' => 90, 'waktu_mulai' => now()->subMinutes(10), 'waktu_selesai' => now()->addHours(2), 'is_active' => true,
            'aturan' => $mkPppk->aturan,
        ]);
        $uPppk->kelas()->attach($kelasPppk->id);
        $uPppk->soal()->attach($this->buatSoalPg($mkPppk, 'Kompetensi Teknis')->id);

        $peserta = User::create([
            'username' => '081200009999',
            'no_hp' => '081200009999',
            'name' => 'Peserta PPPK',
            'no_hp' => '081234569999',
            'email' => 'pppk@example.com',
            'email_verified_at' => now(),
            'is_active' => true,
            'role' => 'mahasiswa',
            'jenis_peserta' => 'umum',
            'kelas_id' => $kelasPppk->id,
            'password' => '081234569999',
        ]);
        $peserta->kategoriLatihan()->attach($katPppk->id);

        $this->actingAs($peserta)->get(route('mhs.dashboard'))
            ->assertOk()
            ->assertSee('Latihan CAT PPPK')
            ->assertSee('Simulasi PPPK 2026')
            ->assertDontSee('Latihan CAT ASN')
            ->assertDontSee('Latihan CAT Kepemiluan');
    }

    public function test_ucapan_terima_kasih_menu_and_page_accessible_for_mahasiswa_and_peserta_latihan(): void
    {
        $this->get(route('mhs.ucapan-terima-kasih'))->assertRedirect(route('login'));

        $kelas = Kelas::create(['nama' => 'IF-4A']);
        $mhs = User::create([
            'username' => '2530801099',
            'name' => 'Mahasiswa Kampus',
            'role' => 'mahasiswa',
            'jenis_peserta' => 'mahasiswa',
            'kelas_id' => $kelas->id,
            'password' => 'password',
        ]);

        $peserta = User::create([
            'username' => '081299990000',
            'no_hp' => '081299990000',
            'name' => 'Peserta Pelatihan',
            'email' => 'latih@example.com',
            'is_active' => true,
            'role' => 'mahasiswa',
            'jenis_peserta' => 'umum',
            'kelas_id' => $kelas->id,
            'password' => '081299990000',
        ]);

        foreach ([$mhs, $peserta] as $user) {
            $this->actingAs($user)->get(route('mhs.dashboard'))
                ->assertOk()
                ->assertSee('Ucapan Terima Kasih')
                ->assertSee(route('mhs.ucapan-terima-kasih'), false);

            $this->actingAs($user)->get(route('mhs.ucapan-terima-kasih'))
                ->assertOk()
                ->assertSee('UMINAH Binti RAJI')
                ->assertSee('Al-Fatihah')
                ->assertDontSee('Nahdlatul Ulama')
                ->assertDontSee('(NU)')
                ->assertSee('أُمِيْنَة بِنْتِ رَاجِي', false);
        }
    }
}
