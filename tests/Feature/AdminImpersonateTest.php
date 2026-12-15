<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminImpersonateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_impersonate_student_and_return_to_admin(): void
    {
        $kelas = Kelas::create(['nama' => 'IF-2A']);
        $admin = User::create([
            'username' => 'admin01',
            'name' => 'Admin Utama',
            'role' => 'admin',
            'password' => 'password',
        ]);
        $student = User::create([
            'username' => '2530801001',
            'name' => 'Mahasiswa Uji',
            'role' => 'mahasiswa',
            'kelas_id' => $kelas->id,
            'password' => 'password',
        ]);

        // Admin membuka Data Pengguna dan melihat tombol Login Sebagai
        $this->actingAs($admin)->get(route('admin.mahasiswa.index'))
            ->assertOk()
            ->assertSee('Login Sebagai')
            ->assertSee($student->name);

        // Admin login sebagai mahasiswa
        $res = $this->actingAs($admin)->post(route('admin.mahasiswa.impersonate', $student));
        $res->assertRedirect(route('mhs.dashboard'));
        $res->assertSessionHas('impersonator_id', $admin->id);
        $this->assertAuthenticatedAs($student);

        // Halaman mahasiswa menampilkan banner Kembali ke Admin
        $this->get(route('mhs.dashboard'))
            ->assertOk()
            ->assertSee('Mode Admin: Sedang login sebagai')
            ->assertSee($student->name)
            ->assertSee('Kembali ke Admin');

        // Kembali ke akun Admin
        $leave = $this->post(route('impersonate.leave'));
        $leave->assertRedirect(route('admin.mahasiswa.index'));
        $leave->assertSessionMissing('impersonator_id');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_can_impersonate_inactive_student_without_being_logged_out(): void
    {
        $admin = User::create([
            'username' => 'admin01',
            'name' => 'Admin Utama',
            'role' => 'admin',
            'password' => 'password',
        ]);
        $pendingStudent = User::create([
            'username' => '3201012345670099',
            'nik' => '3201012345670099',
            'name' => 'Pendaftar Belum Aktif',
            'no_hp' => '081234567899',
            'email' => 'pending@example.com',
            'role' => 'mahasiswa',
            'kelas_id' => null,
            'is_active' => false,
            'password' => '081234567899',
        ]);

        $this->actingAs($admin)->post(route('admin.mahasiswa.impersonate', $pendingStudent))
            ->assertRedirect(route('mhs.dashboard'));

        $this->get(route('mhs.dashboard'))
            ->assertOk()
            ->assertSee('Kembali ke Admin');

        $this->post(route('impersonate.leave'))
            ->assertRedirect(route('admin.mahasiswa.index'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_non_admin_cannot_impersonate_or_leave_without_impersonator_session(): void
    {
        $studentA = User::create([
            'username' => '2530801001',
            'name' => 'Mahasiswa A',
            'role' => 'mahasiswa',
            'password' => 'password',
        ]);
        $studentB = User::create([
            'username' => '2530801002',
            'name' => 'Mahasiswa B',
            'role' => 'mahasiswa',
            'password' => 'password',
        ]);

        $this->actingAs($studentA)
            ->post(route('admin.mahasiswa.impersonate', $studentB))
            ->assertRedirect(route('mhs.dashboard'));

        $this->assertAuthenticatedAs($studentA);

        $this->actingAs($studentA)
            ->post(route('impersonate.leave'))
            ->assertForbidden();
    }

    public function test_admin_cannot_impersonate_another_admin(): void
    {
        $admin1 = User::create([
            'username' => 'admin01',
            'name' => 'Admin Satu',
            'role' => 'admin',
            'password' => 'password',
        ]);
        $admin2 = User::create([
            'username' => 'admin02',
            'name' => 'Admin Dua',
            'role' => 'admin',
            'password' => 'password',
        ]);

        $this->actingAs($admin1)
            ->post(route('admin.mahasiswa.impersonate', $admin2))
            ->assertForbidden();
    }
}
