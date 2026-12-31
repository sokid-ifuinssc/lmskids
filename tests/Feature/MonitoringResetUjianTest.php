<?php

namespace Tests\Feature;

use App\Models\Jawaban;
use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitoringResetUjianTest extends TestCase
{
    use RefreshDatabase;

    private function seedExamContext(): array
    {
        $kelas = Kelas::create(['nama' => 'TI-A']);
        $admin = User::create([
            'username' => 'admin01',
            'name' => 'Dosen Admin',
            'role' => 'admin',
            'password' => 'password',
        ]);
        $student = User::create([
            'username' => '23101001',
            'name' => 'Mahasiswa Uji',
            'role' => 'mahasiswa',
            'kelas_id' => $kelas->id,
            'password' => 'password',
        ]);
        $otherStudent = User::create([
            'username' => '23101002',
            'name' => 'Mahasiswa Aktif Lain',
            'role' => 'mahasiswa',
            'kelas_id' => $kelas->id,
            'password' => 'password',
        ]);

        $mk = MataKuliah::create(['kode' => 'IF101', 'nama' => 'Algoritma', 'sks' => 3]);
        $soal1 = Soal::create([
            'mata_kuliah_id' => $mk->id,
            'tipe' => 'pg',
            'pertanyaan' => 'Soal 1',
            'opsi_a' => 'A',
            'opsi_b' => 'B',
            'opsi_c' => 'C',
            'opsi_d' => 'D',
            'kunci' => 'A',
            'bobot' => 1,
        ]);
        $soal2 = Soal::create([
            'mata_kuliah_id' => $mk->id,
            'tipe' => 'pg',
            'pertanyaan' => 'Soal 2',
            'opsi_a' => 'A',
            'opsi_b' => 'B',
            'opsi_c' => 'C',
            'opsi_d' => 'D',
            'kunci' => 'B',
            'bobot' => 1,
        ]);

        $ujian = Ujian::create([
            'kode' => 'UTS-IF101',
            'judul' => 'UTS Algoritma',
            'mata_kuliah_id' => $mk->id,
            'jenis' => 'UTS',
            'durasi' => 60,
            'waktu_mulai' => now()->subMinutes(20),
            'waktu_selesai' => now()->addMinutes(40),
            'is_active' => true,
            'acak_soal' => false,
            'tampilkan_nilai' => true,
            'max_pelanggaran' => 3,
        ]);
        $ujian->kelas()->attach($kelas->id);
        $ujian->soal()->attach([
            $soal1->id => ['urutan' => 1],
            $soal2->id => ['urutan' => 2],
        ]);

        return compact('kelas', 'admin', 'student', 'otherStudent', 'mk', 'soal1', 'soal2', 'ujian');
    }

    public function test_reset_lanjut_preserves_answers_freezes_time_and_allows_resuming_after_schedule(): void
    {
        $ctx = $this->seedExamContext();
        ['admin' => $admin, 'student' => $student, 'otherStudent' => $otherStudent, 'ujian' => $ujian, 'soal1' => $soal1, 'soal2' => $soal2] = $ctx;

        $stoppedAt = now();
        $batasAt = $stoppedAt->copy()->addMinutes(25);
        $peserta = UjianPeserta::create([
            'ujian_id' => $ujian->id,
            'user_id' => $student->id,
            'mulai_at' => $stoppedAt->copy()->subMinutes(35),
            'batas_at' => $batasAt,
            'selesai_at' => $stoppedAt,
            'status' => 'selesai',
            'pelanggaran' => 3,
            'urutan_soal' => [$soal1->id, $soal2->id],
            'nilai' => 50,
            'catatan' => 'Dihentikan otomatis: 3x keluar dari halaman ujian',
        ]);
        Jawaban::create([
            'ujian_peserta_id' => $peserta->id,
            'soal_id' => $soal1->id,
            'jawaban' => 'A',
            'is_benar' => true,
            'skor' => 1,
        ]);

        $otherBatas = now()->addMinutes(35);
        $otherPeserta = UjianPeserta::create([
            'ujian_id' => $ujian->id,
            'user_id' => $otherStudent->id,
            'mulai_at' => now()->subMinutes(25),
            'batas_at' => $otherBatas,
            'status' => 'berlangsung',
            'pelanggaran' => 1,
            'urutan_soal' => [$soal1->id, $soal2->id],
        ]);

        $response = $this->actingAs($admin)->post(
            route('admin.monitoring.lanjutkan', [$ujian, $peserta]),
            ['mode' => 'lanjut', 'tambahan_menit' => 0]
        );
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $peserta->refresh();
        $this->assertSame('menunggu', $peserta->status);
        $this->assertSame(1500, $peserta->sisa_detik);
        $this->assertTrue($peserta->bebas_jadwal);
        $this->assertSame(0, $peserta->pelanggaran);
        $this->assertNull($peserta->nilai);
        $this->assertNull($peserta->selesai_at);
        $this->assertDatabaseHas('jawaban', [
            'ujian_peserta_id' => $peserta->id,
            'soal_id' => $soal1->id,
            'jawaban' => 'A',
        ]);

        // Pastikan peserta lain yang sedang ujian tidak terganggu sama sekali
        $otherPeserta->refresh();
        $this->assertSame('berlangsung', $otherPeserta->status);
        $this->assertFalse($otherPeserta->bebas_jadwal);
        $this->assertSame(1, $otherPeserta->pelanggaran);
        $this->assertSame($otherBatas->timestamp, $otherPeserta->batas_at->timestamp);

        // Waktu berlalu 3 jam (sudah melewati waktu_selesai ujian)
        $this->travel(3)->hours();

        // Dashboard mahasiswa tetap menampilkan ujian yang siap dilanjutkan
        $this->actingAs($student)->get(route('mhs.dashboard'))
            ->assertOk()
            ->assertSee('Siap Dilanjutkan')
            ->assertSee('Lanjutkan Ujian');

        // Akses langsung /kerjakan saat menunggu diarahkan ke konfirmasi dan timer tidak jalan
        $this->actingAs($student)->get(route('mhs.ujian.kerjakan', $ujian))
            ->assertRedirect(route('mhs.ujian.konfirmasi', $ujian));

        $this->actingAs($student)->get(route('mhs.ujian.konfirmasi', $ujian))
            ->assertOk()
            ->assertSee('Sesi Direset: Siap Melanjutkan Ujian');

        $peserta->refresh();
        $this->assertSame('menunggu', $peserta->status);
        $this->assertSame(1500, $peserta->sisa_detik);

        // Mahasiswa klik mulai: timer baru berjalan 25 menit dari sekarang
        $this->actingAs($student)->post(route('mhs.ujian.mulai', $ujian))
            ->assertRedirect(route('mhs.ujian.kerjakan', $ujian));

        $peserta->refresh();
        $this->assertSame('berlangsung', $peserta->status);
        $this->assertNull($peserta->sisa_detik);
        $this->assertGreaterThanOrEqual(1490, $peserta->sisaDetik());
        $this->assertLessThanOrEqual(1505, $peserta->sisaDetik());

        // Mahasiswa menjawab soal kedua lalu menyelesaikan ujian
        $this->actingAs($student)->postJson(route('mhs.ujian.jawab', $ujian), [
            'soal_id' => $soal2->id,
            'jawaban' => 'B',
        ])->assertOk()->assertJson(['ok' => true]);

        $this->actingAs($student)->post(route('mhs.ujian.selesai', $ujian))
            ->assertRedirect(route('mhs.ujian.hasil', $ujian));

        $peserta->refresh();
        $this->assertSame('selesai', $peserta->status);
        $this->assertEquals(100.0, (float) $peserta->nilai);
    }

    public function test_reset_lanjut_requires_extra_time_when_remaining_time_is_zero(): void
    {
        $ctx = $this->seedExamContext();
        ['admin' => $admin, 'student' => $student, 'ujian' => $ujian, 'soal1' => $soal1] = $ctx;

        $batasAt = now()->subMinutes(1);
        $peserta = UjianPeserta::create([
            'ujian_id' => $ujian->id,
            'user_id' => $student->id,
            'mulai_at' => now()->subMinutes(61),
            'batas_at' => $batasAt,
            'selesai_at' => now(),
            'status' => 'selesai',
            'pelanggaran' => 0,
            'urutan_soal' => [$soal1->id],
            'nilai' => 0,
        ]);

        // Tanpa tambahan waktu -> ditolak dengan error flash, record tidak berubah
        $this->actingAs($admin)->post(route('admin.monitoring.lanjutkan', [$ujian, $peserta]), [
            'mode' => 'lanjut',
            'tambahan_menit' => 0,
        ])->assertSessionHas('error');

        $peserta->refresh();
        $this->assertSame('selesai', $peserta->status);

        // Dengan tambahan 15 menit -> berhasil dibekukan pada 900 detik
        $this->actingAs($admin)->post(route('admin.monitoring.lanjutkan', [$ujian, $peserta]), [
            'mode' => 'lanjut',
            'tambahan_menit' => 15,
        ])->assertSessionHas('success');

        $peserta->refresh();
        $this->assertSame('menunggu', $peserta->status);
        $this->assertSame(900, $peserta->sisa_detik);
    }

    public function test_reset_ulang_deletes_old_answers_and_grants_full_plus_extra_duration(): void
    {
        $ctx = $this->seedExamContext();
        ['admin' => $admin, 'student' => $student, 'ujian' => $ujian, 'soal1' => $soal1, 'soal2' => $soal2] = $ctx;

        $peserta = UjianPeserta::create([
            'ujian_id' => $ujian->id,
            'user_id' => $student->id,
            'mulai_at' => now()->subMinutes(10),
            'batas_at' => now()->addMinutes(50),
            'selesai_at' => now(),
            'status' => 'selesai',
            'pelanggaran' => 3,
            'urutan_soal' => [$soal1->id, $soal2->id],
            'nilai' => 50,
        ]);
        Jawaban::create([
            'ujian_peserta_id' => $peserta->id,
            'soal_id' => $soal1->id,
            'jawaban' => 'A',
            'is_benar' => true,
            'skor' => 1,
        ]);

        $this->actingAs($admin)->post(route('admin.monitoring.lanjutkan', [$ujian, $peserta]), [
            'mode' => 'ulang',
            'tambahan_menit' => 5,
        ])->assertSessionHas('success');

        $peserta->refresh();
        $this->assertSame('menunggu', $peserta->status);
        $this->assertNull($peserta->urutan_soal);
        $this->assertSame((60 + 5) * 60, $peserta->sisa_detik);
        $this->assertTrue($peserta->bebas_jadwal);
        $this->assertDatabaseMissing('jawaban', ['ujian_peserta_id' => $peserta->id]);

        // Mahasiswa mulai setelah jadwal ujian lewat
        $this->travel(2)->hours();
        $this->actingAs($student)->post(route('mhs.ujian.mulai', $ujian))
            ->assertRedirect(route('mhs.ujian.kerjakan', $ujian));

        $peserta->refresh();
        $this->assertSame('berlangsung', $peserta->status);
        $this->assertCount(2, $peserta->urutan_soal);
        $this->assertGreaterThanOrEqual(3890, $peserta->sisaDetik());
    }

    public function test_tambah_waktu_extends_active_session_without_pausing(): void
    {
        $ctx = $this->seedExamContext();
        ['admin' => $admin, 'student' => $student, 'ujian' => $ujian, 'soal1' => $soal1] = $ctx;

        $batasAwal = now()->addMinutes(10);
        $peserta = UjianPeserta::create([
            'ujian_id' => $ujian->id,
            'user_id' => $student->id,
            'mulai_at' => now()->subMinutes(50),
            'batas_at' => $batasAwal,
            'status' => 'berlangsung',
            'pelanggaran' => 2,
            'urutan_soal' => [$soal1->id],
        ]);

        $this->actingAs($admin)->post(route('admin.monitoring.lanjutkan', [$ujian, $peserta]), [
            'mode' => 'tambah_waktu',
            'tambahan_menit' => 15,
        ])->assertSessionHas('success');

        $peserta->refresh();
        $this->assertSame('berlangsung', $peserta->status);
        $this->assertSame(0, $peserta->pelanggaran);
        $this->assertTrue($peserta->bebas_jadwal);
        $this->assertSame($batasAwal->copy()->addMinutes(15)->timestamp, $peserta->batas_at->timestamp);
    }

    public function test_monitoring_and_hasil_pages_render_menunggu_status(): void
    {
        $ctx = $this->seedExamContext();
        ['admin' => $admin, 'student' => $student, 'ujian' => $ujian, 'soal1' => $soal1] = $ctx;

        UjianPeserta::create([
            'ujian_id' => $ujian->id,
            'user_id' => $student->id,
            'mulai_at' => now()->subMinutes(20),
            'batas_at' => now()->addMinutes(40),
            'status' => 'menunggu',
            'sisa_detik' => 1200,
            'bebas_jadwal' => true,
            'pelanggaran' => 0,
            'urutan_soal' => [$soal1->id],
        ]);

        $this->actingAs($admin)->get(route('admin.monitoring.index', ['ujian_id' => $ujian->id]))
            ->assertOk()
            ->assertSee('Siap Lanjut')
            ->assertSee('Waktu beku:');

        $this->actingAs($admin)->get(route('admin.ujian.hasil', $ujian))
            ->assertOk()
            ->assertSee('Siap Lanjut');
    }

    public function test_monitoring_only_lists_active_exams(): void
    {
        $ctx = $this->seedExamContext();
        ['admin' => $admin, 'ujian' => $ujianAktif] = $ctx;

        $ujianNonaktif = Ujian::create([
            'kode' => 'OFF-001',
            'judul' => 'Ujian Nonaktif Tersembunyi',
            'mata_kuliah_id' => $ujianAktif->mata_kuliah_id,
            'jenis' => 'UAS',
            'durasi' => 60,
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now()->addHour(),
            'is_active' => false,
            'max_pelanggaran' => 3,
        ]);

        // Dropdown & tampilan monitoring hanya memuat ujian aktif
        $this->actingAs($admin)->get(route('admin.monitoring.index'))
            ->assertOk()
            ->assertSee($ujianAktif->judul)
            ->assertDontSee('Ujian Nonaktif Tersembunyi');

        // Bahkan jika ujian_id nonaktif dikirim lewat URL, tetap tidak ditampilkan
        $this->actingAs($admin)->get(route('admin.monitoring.index', ['ujian_id' => $ujianNonaktif->id]))
            ->assertOk()
            ->assertDontSee('Ujian Nonaktif Tersembunyi');

        // Jika semua ujian nonaktif, tampilkan empty state khusus
        $ujianAktif->update(['is_active' => false]);
        $this->actingAs($admin)->get(route('admin.monitoring.index'))
            ->assertOk()
            ->assertSee('Belum Ada Ujian Aktif untuk Dipantau');
    }
}
