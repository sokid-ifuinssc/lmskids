<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use App\Models\User;
use App\Services\LeggerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UjianPesertaKhususTest extends TestCase
{
    use RefreshDatabase;

    private function seedTwoClasses(): array
    {
        $kelasA = Kelas::create(['nama' => 'TI-A']);
        $kelasB = Kelas::create(['nama' => 'TI-B']);

        $admin = User::create([
            'username' => 'admin01',
            'name' => 'Dosen Admin',
            'role' => 'admin',
            'password' => 'password',
        ]);

        $studentA1 = User::create([
            'username' => '23101001',
            'name' => 'Ani Susulan',
            'role' => 'mahasiswa',
            'kelas_id' => $kelasA->id,
            'password' => 'password',
        ]);
        $studentA2 = User::create([
            'username' => '23101002',
            'name' => 'Budi Reguler',
            'role' => 'mahasiswa',
            'kelas_id' => $kelasA->id,
            'password' => 'password',
        ]);
        $studentB1 = User::create([
            'username' => '23102001',
            'name' => 'Citra Susulan',
            'role' => 'mahasiswa',
            'kelas_id' => $kelasB->id,
            'password' => 'password',
        ]);

        $mk = MataKuliah::create(['kode' => 'IF202', 'nama' => 'Basis Data', 'sks' => 3]);
        $soal = Soal::create([
            'mata_kuliah_id' => $mk->id,
            'tipe' => 'pg',
            'pertanyaan' => 'SQL kepanjangan dari?',
            'opsi_a' => 'Structured Query Language',
            'opsi_b' => 'Simple Query List',
            'opsi_c' => 'System Queue Logic',
            'opsi_d' => 'Standard Question Line',
            'kunci' => 'A',
            'bobot' => 1,
        ]);

        return compact('kelasA', 'kelasB', 'admin', 'studentA1', 'studentA2', 'studentB1', 'mk', 'soal');
    }

    public function test_validation_requires_at_least_one_kelas_or_student(): void
    {
        $ctx = $this->seedTwoClasses();
        ['admin' => $admin, 'mk' => $mk] = $ctx;

        $response = $this->actingAs($admin)->post(route('admin.ujian.store'), [
            'kode' => 'SUS-001',
            'judul' => 'Ujian Tanpa Peserta',
            'mata_kuliah_id' => $mk->id,
            'jenis' => 'UTS',
            'durasi' => 60,
            'waktu_mulai' => now()->format('Y-m-d H:i:s'),
            'waktu_selesai' => now()->addHours(2)->format('Y-m-d H:i:s'),
            'max_pelanggaran' => 3,
        ]);

        $response->assertSessionHasErrors(['kelas_ids', 'user_ids']);
        $this->assertDatabaseMissing('ujian', ['kode' => 'SUS-001']);
    }

    public function test_admin_can_create_susulan_exam_with_individual_students_only_and_isolate_access(): void
    {
        $ctx = $this->seedTwoClasses();
        ['admin' => $admin, 'studentA1' => $studentA1, 'studentA2' => $studentA2, 'studentB1' => $studentB1, 'mk' => $mk, 'soal' => $soal] = $ctx;

        $response = $this->actingAs($admin)->post(route('admin.ujian.store'), [
            'kode' => 'SUS-IF202',
            'judul' => 'UTS Susulan Basis Data',
            'mata_kuliah_id' => $mk->id,
            'jenis' => 'UTS',
            'durasi' => 45,
            'waktu_mulai' => now()->subMinutes(10)->format('Y-m-d H:i:s'),
            'waktu_selesai' => now()->addHours(2)->format('Y-m-d H:i:s'),
            'max_pelanggaran' => 3,
            'user_ids' => [$studentA1->id, $studentB1->id],
        ]);

        $ujian = Ujian::where('kode', 'SUS-IF202')->firstOrFail();
        $response->assertRedirect(route('admin.ujian.soal', $ujian));
        $this->assertCount(0, $ujian->kelas);
        $this->assertEqualsCanonicalizing([$studentA1->id, $studentB1->id], $ujian->pesertaKhusus()->pluck('users.id')->all());

        // Tambah soal & aktifkan ujian
        $ujian->soal()->attach($soal->id, ['urutan' => 1]);
        $this->actingAs($admin)->patch(route('admin.ujian.toggle', $ujian))->assertSessionHas('success');
        $this->assertTrue($ujian->fresh()->is_active);

        // Mahasiswa terpilih dapat melihat di dashboard, konfirmasi, dan mulai ujian
        $this->actingAs($studentA1)->get(route('mhs.dashboard'))
            ->assertOk()
            ->assertSee('UTS Susulan Basis Data');
        $this->actingAs($studentA1)->get(route('mhs.ujian.konfirmasi', $ujian))
            ->assertOk();
        $this->actingAs($studentA1)->post(route('mhs.ujian.mulai', $ujian))
            ->assertRedirect(route('mhs.ujian.kerjakan', $ujian));

        $this->actingAs($studentB1)->get(route('mhs.dashboard'))
            ->assertOk()
            ->assertSee('UTS Susulan Basis Data');
        $this->actingAs($studentB1)->get(route('mhs.ujian.konfirmasi', $ujian))
            ->assertOk();

        // Mahasiswa sekelas TI-A yang TIDAK dipilih tidak dapat mengakses
        $this->actingAs($studentA2)->get(route('mhs.dashboard'))
            ->assertOk()
            ->assertDontSee('UTS Susulan Basis Data');
        $this->actingAs($studentA2)->get(route('mhs.ujian.konfirmasi', $ujian))
            ->assertForbidden();
    }

    public function test_combined_kelas_and_individual_students_avoids_duplicates(): void
    {
        $ctx = $this->seedTwoClasses();
        ['kelasA' => $kelasA, 'admin' => $admin, 'studentA1' => $studentA1, 'studentA2' => $studentA2, 'studentB1' => $studentB1, 'mk' => $mk, 'soal' => $soal] = $ctx;

        $this->actingAs($admin)->post(route('admin.ujian.store'), [
            'kode' => 'MIX-IF202',
            'judul' => 'UTS Gabungan',
            'mata_kuliah_id' => $mk->id,
            'jenis' => 'UTS',
            'durasi' => 60,
            'waktu_mulai' => now()->subMinutes(10)->format('Y-m-d H:i:s'),
            'waktu_selesai' => now()->addHours(2)->format('Y-m-d H:i:s'),
            'max_pelanggaran' => 3,
            'kelas_ids' => [$kelasA->id],
            'user_ids' => [$studentA1->id, $studentB1->id],
        ]);

        $ujian = Ujian::where('kode', 'MIX-IF202')->firstOrFail();
        $ujian->soal()->attach($soal->id, ['urutan' => 1]);
        $ujian->update(['is_active' => true]);

        $targets = $ujian->targetMahasiswaQuery()->get();
        $this->assertCount(3, $targets);
        $this->assertEqualsCanonicalizing(
            [$studentA1->id, $studentA2->id, $studentB1->id],
            $targets->pluck('id')->all()
        );

        // Update untuk menghapus peserta khusus dan memastikan edit halaman ter-render
        $this->actingAs($admin)->get(route('admin.ujian.edit', $ujian))
            ->assertOk()
            ->assertSee('Peserta Perorangan');

        $this->actingAs($admin)->get(route('admin.monitoring.index', ['ujian_id' => $ujian->id, 'kelas_id' => 'all']))
            ->assertOk()
            ->assertSee($studentA1->name)
            ->assertSee($studentB1->name);

        $this->actingAs($admin)->get(route('admin.ujian.hasil', $ujian))
            ->assertOk()
            ->assertSee($studentA1->name)
            ->assertSee($studentB1->name);
    }

    public function test_monitoring_and_legger_support_susulan_exam_without_kelas(): void
    {
        $ctx = $this->seedTwoClasses();
        ['kelasA' => $kelasA, 'admin' => $admin, 'studentA1' => $studentA1, 'studentA2' => $studentA2, 'studentB1' => $studentB1, 'mk' => $mk, 'soal' => $soal] = $ctx;

        $ujian = Ujian::create([
            'kode' => 'SUS-LEG',
            'judul' => 'UAS Susulan Basis Data',
            'mata_kuliah_id' => $mk->id,
            'jenis' => 'UAS',
            'durasi' => 60,
            'waktu_mulai' => now()->subMinutes(30),
            'waktu_selesai' => now()->addMinutes(30),
            'is_active' => true,
            'acak_soal' => false,
            'tampilkan_nilai' => true,
            'max_pelanggaran' => 3,
        ]);
        $ujian->soal()->attach($soal->id, ['urutan' => 1]);
        $ujian->pesertaKhusus()->attach([$studentA1->id, $studentB1->id]);

        // Halaman monitoring langsung menampilkan kedua peserta tanpa peringatan kelas kosong
        $this->actingAs($admin)->get(route('admin.monitoring.index', ['ujian_id' => $ujian->id]))
            ->assertOk()
            ->assertDontSee('Ujian Belum Memiliki Kelas atau Mahasiswa Peserta')
            ->assertSee('Peserta Khusus (Susulan)')
            ->assertSee($studentA1->name)
            ->assertSee($studentB1->name);

        // Simulasikan A1 menyelesaikan ujian susulan
        UjianPeserta::create([
            'ujian_id' => $ujian->id,
            'user_id' => $studentA1->id,
            'mulai_at' => now()->subMinutes(15),
            'batas_at' => now()->addMinutes(45),
            'selesai_at' => now(),
            'status' => 'selesai',
            'nilai' => 100,
        ]);

        // Legger kelas A mencakup ujian susulan milik mahasiswa kelas A beserta nilainya
        $legger = app(LeggerService::class)->build($mk->id, $kelasA->id);
        $this->assertTrue($legger['ujian']->contains('id', $ujian->id));
        $rowA1 = $legger['rows']->firstWhere('user.id', $studentA1->id);
        $this->assertEquals(100.0, (float) $rowA1['nilai'][$ujian->id]);

        // Halaman hasil mahasiswa A1 menampilkan nilai susulan, sedangkan A2 tidak
        $this->actingAs($studentA1)->get(route('mhs.hasil'))
            ->assertOk()
            ->assertSee('Basis Data')
            ->assertSee('UAS Susulan Basis Data');

        $this->actingAs($studentA2)->get(route('mhs.hasil'))
            ->assertOk()
            ->assertDontSee('UAS Susulan Basis Data');
    }
}
