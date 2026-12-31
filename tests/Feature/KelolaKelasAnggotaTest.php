<?php

namespace Tests\Feature;

use App\Models\KategoriLatihan;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KelolaKelasAnggotaTest extends TestCase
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

    public function test_assigning_user_to_class_removes_them_from_other_class_choices(): void
    {
        $admin = $this->buatAdmin();
        $kelasA = Kelas::create(['nama' => 'CAT-ASN-1']);
        $kelasB = Kelas::create(['nama' => 'CAT-ASN-2']);
        $cpns = KategoriLatihan::where('slug', 'cpns')->firstOrFail();

        $mhs1 = User::create([
            'username' => '2530801001',
            'name' => 'Mahasiswa Satu',
            'role' => 'mahasiswa',
            'jenis_peserta' => 'mahasiswa',
            'kelas_id' => null,
            'is_active' => true,
            'password' => 'password',
        ]);
        $umum1 = User::create([
            'username' => '3201012345670001',
            'nik' => '3201012345670001',
            'name' => 'Peserta Umum Satu',
            'role' => 'mahasiswa',
            'jenis_peserta' => 'umum',
            'kelas_id' => null,
            'is_active' => false,
            'password' => '081234567890',
        ]);
        $umum1->kategoriLatihan()->attach($cpns->id);

        // Sidebar menampilkan satu menu "Kelola Kelas" dengan badge belum punya kelas = 2
        $this->actingAs($admin)->get(route('admin.kelas.index'))
            ->assertOk()
            ->assertSee('Kelola Kelas')
            ->assertDontSee('Kelas & Kelompok')
            ->assertSee('CAT-ASN-1')
            ->assertSee('CAT-ASN-2');

        // Sebelum dimasukkan, keduanya muncul di pilihan Kelas A
        $this->actingAs($admin)->get(route('admin.kelas.anggota', $kelasA))
            ->assertOk()
            ->assertSee('Mahasiswa Satu')
            ->assertSee('Peserta Umum Satu');

        // Masukkan keduanya ke Kelas A (dan aktifkan akun yang masih menunggu)
        $this->actingAs($admin)->post(route('admin.kelas.anggota.store', $kelasA), [
            'user_ids' => [$mhs1->id, $umum1->id],
            'aktifkan_juga' => '1',
        ])->assertSessionHas('success');

        $mhs1->refresh();
        $umum1->refresh();
        $this->assertSame($kelasA->id, $mhs1->kelas_id);
        $this->assertSame($kelasA->id, $umum1->kelas_id);
        $this->assertTrue($umum1->is_active);

        // Di Kelas B, keduanya TIDAK muncul lagi di daftar pilihan (pilihan berkurang)
        $this->actingAs($admin)->get(route('admin.kelas.anggota', $kelasB))
            ->assertOk()
            ->assertDontSee('Mahasiswa Satu')
            ->assertDontSee('Peserta Umum Satu')
            ->assertSee('Belum Punya Kelas (0)');

        // Pengaman bentrok: mencoba memasukkan mhs1 ke Kelas B tidak menimpa kelasnya
        $this->actingAs($admin)->post(route('admin.kelas.anggota.store', $kelasB), [
            'user_ids' => [$mhs1->id],
        ])->assertSessionHas('warning');
        $this->assertSame($kelasA->id, $mhs1->fresh()->kelas_id);
    }

    public function test_admin_can_move_and_remove_members_between_classes(): void
    {
        $admin = $this->buatAdmin();
        $kelasA = Kelas::create(['nama' => 'KELAS-A']);
        $kelasB = Kelas::create(['nama' => 'KELAS-B']);

        $u1 = User::create([
            'username' => '2530801010',
            'name' => 'Andi Pindah',
            'role' => 'mahasiswa',
            'kelas_id' => $kelasA->id,
            'password' => 'password',
        ]);
        $u2 = User::create([
            'username' => '2530801011',
            'name' => 'Budi Keluar',
            'role' => 'mahasiswa',
            'kelas_id' => $kelasA->id,
            'password' => 'password',
        ]);

        // Pindah u1 dari KELAS-A ke KELAS-B
        $this->actingAs($admin)->post(route('admin.kelas.anggota.pindah', $kelasA), [
            'user_ids' => [$u1->id],
            'tujuan_kelas_id' => $kelasB->id,
        ])->assertSessionHas('success');

        $this->assertSame($kelasB->id, $u1->fresh()->kelas_id);

        // Keluarkan u2 dari KELAS-A -> kembali ke belum punya kelas
        $this->actingAs($admin)->delete(route('admin.kelas.anggota.destroy', $kelasA), [
            'user_ids' => [$u2->id],
        ])->assertSessionHas('success');

        $this->assertNull($u2->fresh()->kelas_id);

        // Kini u2 muncul lagi di pilihan Kelas B, sedangkan u1 sudah menjadi anggota Kelas B
        $resB = $this->actingAs($admin)->get(route('admin.kelas.anggota', $kelasB))
            ->assertOk()
            ->assertSee('Andi Pindah')
            ->assertSee('Budi Keluar')
            ->assertSee('Belum Punya Kelas (1)');
        $this->assertCount(1, $resB->viewData('anggota'));
        $this->assertCount(1, $resB->viewData('calon'));
    }

    public function test_non_admin_cannot_access_class_member_management(): void
    {
        $kelas = Kelas::create(['nama' => 'KELAS-X']);
        $mhs = User::create([
            'username' => '2530801099',
            'name' => 'Siswa Biasa',
            'role' => 'mahasiswa',
            'kelas_id' => $kelas->id,
            'password' => 'password',
        ]);

        $this->actingAs($mhs)->get(route('admin.kelas.anggota', $kelas))
            ->assertRedirect(route('mhs.dashboard'));
    }
}
