<?php

namespace Tests\Feature;

use App\Mail\AkunDiaktifkanAdmin;
use App\Models\KategoriLatihan;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrasiAktivasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_with_name_no_hp_and_email_without_nik(): void
    {
        Mail::fake();
        $cpns = KategoriLatihan::where('slug', 'cpns')->firstOrFail();

        $this->get(route('register'))
            ->assertOk()
            ->assertDontSee('name="nik"', false);

        $response = $this->post('/register', [
            'name' => 'Siti Aminah',
            'no_hp' => '081234567890',
            'email' => 'siti@example.com',
            'kategori_ids' => [$cpns->id],
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');

        $user = User::where('username', '081234567890')->firstOrFail();
        $this->assertSame('081234567890', $user->username);
        $this->assertNull($user->nik);
        $this->assertSame('081234567890', $user->no_hp);
        $this->assertSame('siti@example.com', $user->email);
        $this->assertSame('mahasiswa', $user->role);
        $this->assertSame('umum', $user->jenis_peserta);
        $this->assertNull($user->kelas_id);
        $this->assertFalse($user->is_active);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->activation_token);
        $this->assertTrue(Hash::check('081234567890', $user->password));
        $this->assertTrue($user->kategoriLatihan()->where('kategori_latihan.id', $cpns->id)->exists());

        // Mendaftar ulang dengan Nomor HP yang sama harus ditolak
        $this->post('/register', [
            'name' => 'Siti Dua',
            'no_hp' => '081234567890',
            'email' => 'siti2@example.com',
            'kategori_ids' => [$cpns->id],
        ])->assertSessionHasErrors('no_hp');

        // Tidak lagi mengirim email konfirmasi aktivasi saat registrasi
        Mail::assertNothingSent();
    }

    public function test_registered_user_cannot_login_before_admin_validation(): void
    {
        Mail::fake();
        $cpns = KategoriLatihan::where('slug', 'cpns')->firstOrFail();

        $this->post('/register', [
            'name' => 'Budi Santoso',
            'no_hp' => '081298765432',
            'email' => 'budi@example.com',
            'kategori_ids' => [$cpns->id],
        ]);

        $user = User::where('username', '081298765432')->firstOrFail();

        // Login sebelum validasi admin -> ditolak dengan pesan menunggu validasi Admin
        $login = $this->post('/login', [
            'username' => '081298765432',
            'password' => '081298765432',
        ]);
        $login->assertRedirect();
        $login->assertSessionHas('warning');
        $login->assertSessionMissing('unverified_email');
        $this->assertGuest();

        // Setelah admin validasi aktif (walau email_verified_at null), langsung bisa login dengan No. HP atau Email
        $user->update(['email_verified_at' => null, 'is_active' => true]);
        $this->post('/login', [
            'username' => '081298765432',
            'password' => '081298765432',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout');
        $this->post('/login', [
            'username' => 'budi@example.com',
            'password' => '081298765432',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_validates_activates_and_allocates_class_then_user_can_login(): void
    {
        Mail::fake();

        $admin = User::create([
            'username' => 'admin01',
            'name' => 'Admin Dosen',
            'role' => 'admin',
            'password' => 'password',
        ]);

        $user = User::create([
            'username' => '085611223344',
            'name' => 'Dewi Lestari',
            'no_hp' => '085611223344',
            'email' => 'dewi@example.com',
            'email_verified_at' => now(),
            'is_active' => false,
            'role' => 'mahasiswa',
            'kelas_id' => null,
            'password' => '085611223344',
        ]);

        // Halaman admin menampilkan status menunggu & belum dialokasikan
        $this->actingAs($admin)->get(route('admin.mahasiswa.index'))
            ->assertOk()
            ->assertSee('Dewi Lestari')
            ->assertSee('Belum Dialokasikan')
            ->assertSee('Menunggu Validasi');

        // Admin validasi aktif & alokasi kelas IF-1A
        $this->actingAs($admin)->patch(route('admin.mahasiswa.aktivasi', $user), [
            'is_active' => '1',
            'kelas' => 'IF-1A',
        ])->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->activated_at);
        $this->assertSame('IF-1A', $user->kelas?->nama);

        Mail::assertSent(AkunDiaktifkanAdmin::class, function (AkunDiaktifkanAdmin $mail) use ($user) {
            return $mail->hasTo('dewi@example.com') && $mail->user->id === $user->id;
        });

        // Logout admin, lalu user login menggunakan No. HP
        $this->post('/logout');
        $this->post('/login', [
            'username' => '085611223344',
            'password' => '085611223344',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('mhs.dashboard'))
            ->assertOk()
            ->assertSee('IF-1A');
    }

    public function test_existing_imported_student_without_email_still_logs_in_normally(): void
    {
        $kelas = Kelas::create(['nama' => 'TI-2A']);
        $student = User::create([
            'username' => '2530801001',
            'name' => 'Mahasiswa Import',
            'role' => 'mahasiswa',
            'kelas_id' => $kelas->id,
            'password' => '123456',
        ]);

        $this->post('/login', [
            'username' => '2530801001',
            'password' => '123456',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($student);
    }

    public function test_deactivated_student_is_logged_out_by_middleware(): void
    {
        $kelas = Kelas::create(['nama' => 'TI-3A']);
        $student = User::create([
            'username' => '081999888777',
            'name' => 'Nonaktif Test',
            'no_hp' => '081999888777',
            'email' => 'nonaktif@example.com',
            'email_verified_at' => now(),
            'is_active' => true,
            'role' => 'mahasiswa',
            'kelas_id' => $kelas->id,
            'password' => '081999888777',
        ]);

        $this->actingAs($student)->get(route('mhs.dashboard'))->assertOk();

        $student->update(['is_active' => false]);

        $this->actingAs($student)->get(route('mhs.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('warning');

        $this->assertGuest();
    }

    public function test_admin_can_verify_and_activate_multiple_accounts_in_bulk(): void
    {
        $admin = User::create([
            'username' => 'admin02',
            'name' => 'Admin Aktivasi',
            'role' => 'admin',
            'password' => 'password',
        ]);

        $pending1 = User::create([
            'username' => '081200000010',
            'name' => 'Menunggu Satu',
            'no_hp' => '081200000010',
            'email' => 'menunggu1@example.com',
            'email_verified_at' => null,
            'is_active' => false,
            'role' => 'mahasiswa',
            'password' => '081200000010',
        ]);

        $pending2 = User::create([
            'username' => '081200000011',
            'name' => 'Menunggu Dua',
            'no_hp' => '081200000011',
            'email' => 'menunggu2@example.com',
            'email_verified_at' => null,
            'is_active' => false,
            'role' => 'mahasiswa',
            'password' => '081200000011',
        ]);

        $active = User::create([
            'username' => '081200000012',
            'name' => 'Sudah Aktif',
            'no_hp' => '081200000012',
            'email' => 'aktif@example.com',
            'email_verified_at' => now(),
            'is_active' => true,
            'role' => 'mahasiswa',
            'password' => '081200000012',
        ]);

        $this->actingAs($admin)->get(route('admin.mahasiswa.index'))
            ->assertOk()
            ->assertSee('Aktifkan (', false)
            ->assertSee('Terpilih');

        $this->actingAs($admin)->post(route('admin.mahasiswa.aktivasi-massal'), [
            'ids' => [$pending1->id, $pending2->id],
            'kelas' => 'CAT-BATCH-1',
        ])->assertSessionHas('success');

        $pending1->refresh();
        $pending2->refresh();
        $this->assertTrue($pending1->is_active);
        $this->assertTrue($pending2->is_active);
        $this->assertNotNull($pending1->email_verified_at);
        $this->assertNotNull($pending2->email_verified_at);
        $this->assertSame('CAT-BATCH-1', $pending1->kelas?->nama);
        $this->assertSame('CAT-BATCH-1', $pending2->kelas?->nama);

        // Non-admin tidak boleh mengakses aktivasi massal
        $this->actingAs($active)->post(route('admin.mahasiswa.aktivasi-massal'), [
            'ids' => [$pending1->id],
        ])->assertRedirect(route('mhs.dashboard'));
    }
}
