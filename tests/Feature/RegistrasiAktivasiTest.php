<?php

namespace Tests\Feature;

use App\Mail\AkunDiaktifkanAdmin;
use App\Mail\KonfirmasiAktivasiAkun;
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

    public function test_user_can_register_with_nik_and_no_hp_and_receives_confirmation_email(): void
    {
        Mail::fake();
        $cpns = KategoriLatihan::where('slug', 'cpns')->firstOrFail();

        $response = $this->post('/register', [
            'name' => 'Siti Aminah',
            'nik' => '3201012345670001',
            'no_hp' => '081234567890',
            'email' => 'siti@example.com',
            'kategori_ids' => [$cpns->id],
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');

        $user = User::where('nik', '3201012345670001')->firstOrFail();
        $this->assertSame('3201012345670001', $user->username);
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

        // Tidak lagi mengirim email konfirmasi aktivasi saat registrasi
        Mail::assertNothingSent();
    }

    public function test_registered_user_cannot_login_before_admin_validation(): void
    {
        Mail::fake();
        $cpns = KategoriLatihan::where('slug', 'cpns')->firstOrFail();

        $this->post('/register', [
            'name' => 'Budi Santoso',
            'nik' => '3201012345670002',
            'no_hp' => '081298765432',
            'email' => 'budi@example.com',
            'kategori_ids' => [$cpns->id],
        ]);

        $user = User::where('nik', '3201012345670002')->firstOrFail();

        // Login sebelum validasi admin -> ditolak dengan pesan menunggu validasi Admin
        $login = $this->post('/login', [
            'username' => '3201012345670002',
            'password' => '081298765432',
        ]);
        $login->assertRedirect();
        $login->assertSessionHas('warning');
        $login->assertSessionMissing('unverified_email');
        $this->assertGuest();

        // Setelah admin validasi aktif (walau email_verified_at null), langsung bisa login
        $user->update(['email_verified_at' => null, 'is_active' => true]);
        $this->post('/login', [
            'username' => '3201012345670002',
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
            'username' => '3201012345670003',
            'nik' => '3201012345670003',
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

        // Logout admin, lalu user login menggunakan NIK + No. HP
        $this->post('/logout');
        $this->post('/login', [
            'username' => '3201012345670003',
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

    public function test_resend_email_verification_sends_new_confirmation_email(): void
    {
        Mail::fake();

        $user = User::create([
            'username' => '3201012345670004',
            'nik' => '3201012345670004',
            'name' => 'Rudi Hartono',
            'no_hp' => '081344556677',
            'email' => 'rudi@example.com',
            'email_verified_at' => null,
            'is_active' => false,
            'activation_token' => 'token-awal-123',
            'role' => 'mahasiswa',
            'password' => '081344556677',
        ]);

        $this->post(route('email.resend'), ['email' => 'rudi@example.com'])
            ->assertSessionHas('success');

        Mail::assertSent(KonfirmasiAktivasiAkun::class, fn ($m) => $m->hasTo('rudi@example.com'));
    }

    public function test_deactivated_student_is_logged_out_by_middleware(): void
    {
        $kelas = Kelas::create(['nama' => 'TI-3A']);
        $student = User::create([
            'username' => '3201012345670005',
            'nik' => '3201012345670005',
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

    public function test_admin_can_resend_activation_email_individually_and_in_bulk(): void
    {
        Mail::fake();

        $admin = User::create([
            'username' => 'admin02',
            'name' => 'Admin Mail',
            'role' => 'admin',
            'password' => 'password',
        ]);

        $unverified1 = User::create([
            'username' => '3201012345670010',
            'nik' => '3201012345670010',
            'name' => 'Belum Verif Satu',
            'no_hp' => '081200000010',
            'email' => 'belum1@example.com',
            'email_verified_at' => null,
            'is_active' => false,
            'activation_token' => null,
            'role' => 'mahasiswa',
            'password' => '081200000010',
        ]);

        $unverified2 = User::create([
            'username' => '3201012345670011',
            'nik' => '3201012345670011',
            'name' => 'Belum Verif Dua',
            'no_hp' => '081200000011',
            'email' => 'belum2@example.com',
            'email_verified_at' => null,
            'is_active' => false,
            'activation_token' => 'token-sudah-ada',
            'role' => 'mahasiswa',
            'password' => '081200000011',
        ]);

        $verified = User::create([
            'username' => '3201012345670012',
            'nik' => '3201012345670012',
            'name' => 'Sudah Verif',
            'no_hp' => '081200000012',
            'email' => 'sudah@example.com',
            'email_verified_at' => now(),
            'is_active' => true,
            'role' => 'mahasiswa',
            'password' => '081200000012',
        ]);

        $noEmail = User::create([
            'username' => '2530801999',
            'name' => 'Tanpa Email',
            'role' => 'mahasiswa',
            'password' => '123456',
        ]);

        // Halaman admin menampilkan tombol Aktifkan Terpilih (bulk activate)
        $this->actingAs($admin)->get(route('admin.mahasiswa.index'))
            ->assertOk()
            ->assertSee('Aktifkan (', false)
            ->assertSee('Terpilih');

        // Bulk verifikasi & aktifkan banyak akun sekaligus dengan alokasi kelas opsional
        $this->actingAs($admin)->post(route('admin.mahasiswa.aktivasi-massal'), [
            'ids' => [$unverified1->id, $unverified2->id],
            'kelas' => 'CAT-BATCH-1',
        ])->assertSessionHas('success');

        $unverified1->refresh();
        $unverified2->refresh();
        $this->assertTrue($unverified1->is_active);
        $this->assertTrue($unverified2->is_active);
        $this->assertNotNull($unverified1->email_verified_at);
        $this->assertNotNull($unverified2->email_verified_at);
        $this->assertSame('CAT-BATCH-1', $unverified1->kelas?->nama);
        $this->assertSame('CAT-BATCH-1', $unverified2->kelas?->nama);

        // Non-admin tidak boleh mengakses aktivasi massal
        $this->actingAs($verified)->post(route('admin.mahasiswa.aktivasi-massal'), [
            'ids' => [$noEmail->id],
        ])->assertRedirect(route('mhs.dashboard'));

        // Reset kembali agar pengujian kirim manual admin di bawah tetap akurat
        $unverified1->update(['is_active' => false, 'email_verified_at' => null, 'activation_token' => null]);
        $unverified2->update(['is_active' => false, 'email_verified_at' => null, 'activation_token' => 'token-sudah-ada']);

        // Saat mode mail masih log/array, admin diberi peringatan bahwa email belum dikirim ke internet
        config(['mail.default' => 'log']);
        $this->actingAs($admin)->post(route('admin.mahasiswa.kirim-aktivasi', $unverified1))
            ->assertSessionHas('warning');

        // Saat mode SMTP aktif, tampil pesan sukses
        config(['mail.default' => 'smtp']);
        Mail::fake();
        $this->actingAs($admin)->post(route('admin.mahasiswa.kirim-aktivasi', $unverified1))
            ->assertSessionHas('success');

        $unverified1->refresh();
        $this->assertNotEmpty($unverified1->activation_token);
        Mail::assertSent(KonfirmasiAktivasiAkun::class, fn ($m) => $m->hasTo('belum1@example.com'));

        // Pengguna sudah terverifikasi / tanpa email ditolak dengan pesan jelas
        $this->actingAs($admin)->post(route('admin.mahasiswa.kirim-aktivasi', $verified))
            ->assertSessionHas('warning');
        $this->actingAs($admin)->post(route('admin.mahasiswa.kirim-aktivasi', $noEmail))
            ->assertSessionHas('error');

        // Kirim ulang massal hanya mengirim ke 2 pengguna yang belum verifikasi email
        Mail::fake();
        $this->actingAs($admin)->post(route('admin.mahasiswa.kirim-aktivasi-massal'))
            ->assertSessionHas('success');

        Mail::assertSent(KonfirmasiAktivasiAkun::class, 2);
        Mail::assertSent(KonfirmasiAktivasiAkun::class, fn ($m) => $m->hasTo('belum1@example.com'));
        Mail::assertSent(KonfirmasiAktivasiAkun::class, fn ($m) => $m->hasTo('belum2@example.com'));
        Mail::assertNotSent(KonfirmasiAktivasiAkun::class, fn ($m) => $m->hasTo('sudah@example.com'));

        // Non-admin tidak boleh mengakses
        $this->actingAs($verified)->post(route('admin.mahasiswa.kirim-aktivasi', $unverified2))
            ->assertRedirect(route('mhs.dashboard'));
    }
}
