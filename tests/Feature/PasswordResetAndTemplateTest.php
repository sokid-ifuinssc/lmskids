<?php

namespace Tests\Feature;

use App\Mail\ResetPasswordMail;
use App\Models\KategoriLatihan;
use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\Soal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PasswordResetAndTemplateTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(): User
    {
        return User::create([
            'username' => 'admin01',
            'name' => 'Admin Utama',
            'role' => 'admin',
            'password' => 'admin-secret',
        ]);
    }

    public function test_admin_can_quick_reset_student_password_and_cannot_reset_admin(): void
    {
        $admin = $this->buatAdmin();
        $admin2 = User::create([
            'username' => 'admin02',
            'name' => 'Admin Dua',
            'role' => 'admin',
            'password' => 'admin2-secret',
        ]);
        $student = User::create([
            'username' => '2530801001',
            'name' => 'Mahasiswa Satu',
            'role' => 'mahasiswa',
            'password' => 'password-lama',
        ]);

        // Reset acak otomatis
        $res = $this->actingAs($admin)->post(route('admin.mahasiswa.reset-password', $student));
        $res->assertRedirect();
        $res->assertSessionHas('reset_result');
        $plain = session('reset_result.password');
        $this->assertNotEmpty($plain);
        $this->assertTrue(Hash::check($plain, $student->fresh()->password));
        $this->assertFalse(Hash::check('password-lama', $student->fresh()->password));

        // Reset dengan password sementara pilihan admin
        $this->actingAs($admin)->post(route('admin.mahasiswa.reset-password', $student), [
            'password_baru' => 'Sementara2027',
        ])->assertSessionHas('reset_result.password', 'Sementara2027');
        $this->assertTrue(Hash::check('Sementara2027', $student->fresh()->password));

        // Tidak boleh reset admin lain lewat endpoint ini
        $this->actingAs($admin)->post(route('admin.mahasiswa.reset-password', $admin2))
            ->assertForbidden();
    }

    public function test_admin_can_bulk_reset_passwords_per_class_without_touching_admin(): void
    {
        $admin = $this->buatAdmin();
        $kelasA = Kelas::create(['nama' => 'IF-1A']);
        $kelasB = Kelas::create(['nama' => 'IF-1B']);

        $m1 = User::create(['username' => 'M01', 'name' => 'Satu', 'role' => 'mahasiswa', 'kelas_id' => $kelasA->id, 'password' => 'lama1']);
        $m2 = User::create(['username' => 'M02', 'name' => 'Dua', 'role' => 'mahasiswa', 'kelas_id' => $kelasB->id, 'password' => 'lama2']);

        $res = $this->actingAs($admin)->post(route('admin.mahasiswa.reset-password-massal'), [
            'kelas' => (string) $kelasA->id,
            'mode' => 'seragam',
            'password_seragam' => 'UjianSeragam1',
        ]);
        $res->assertOk();
        $this->assertStringContainsString('.xlsx', (string) $res->headers->get('content-disposition'));

        // Hanya kelas A yang berubah
        $this->assertTrue(Hash::check('UjianSeragam1', $m1->fresh()->password));
        $this->assertTrue(Hash::check('lama2', $m2->fresh()->password));
        $this->assertTrue(Hash::check('admin-secret', $admin->fresh()->password));

        // Mode acak unik untuk kelas B
        $resAcak = $this->actingAs($admin)->post(route('admin.mahasiswa.reset-password-massal'), [
            'kelas' => (string) $kelasB->id,
            'mode' => 'acak',
        ]);
        $resAcak->assertOk();
        $this->assertFalse(Hash::check('lama2', $m2->fresh()->password));
    }

    public function test_user_can_request_and_complete_password_reset_via_email(): void
    {
        Mail::fake();

        $user = User::create([
            'username' => '3201012345670001',
            'nik' => '3201012345670001',
            'name' => 'Peserta Lupa',
            'no_hp' => '081234567890',
            'email' => 'lupa@example.com',
            'email_verified_at' => now(),
            'is_active' => true,
            'role' => 'mahasiswa',
            'password' => '081234567890',
        ]);

        $this->post(route('password.email'), ['email' => 'lupa@example.com'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $sentUrl = '';
        Mail::assertSent(ResetPasswordMail::class, function (ResetPasswordMail $mail) use (&$sentUrl, $user) {
            $sentUrl = $mail->resetUrl;

            return $mail->hasTo('lupa@example.com') && $mail->user->id === $user->id;
        });

        parse_str((string) parse_url($sentUrl, PHP_URL_QUERY), $q);
        $token = basename((string) parse_url($sentUrl, PHP_URL_PATH));

        // Halaman form reset terbuka
        $this->get(route('password.reset', ['token' => $token, 'email' => $q['email']]))
            ->assertOk()
            ->assertSee('Buat Kata Sandi Baru');

        // Token salah ditolak
        $this->post(route('password.update'), [
            'token' => 'token-salah',
            'email' => 'lupa@example.com',
            'password' => 'PasswordBaru1',
            'password_confirmation' => 'PasswordBaru1',
        ])->assertSessionHas('error');

        // Token valid berhasil mengganti password
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'lupa@example.com',
            'password' => 'PasswordBaru1',
            'password_confirmation' => 'PasswordBaru1',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('PasswordBaru1', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'lupa@example.com']);

        // Token kedaluwarsa ditolak
        DB::table('password_reset_tokens')->insert([
            'email' => 'lupa@example.com',
            'token' => hash('sha256', 'expired-tok'),
            'created_at' => now()->subMinutes(65),
        ]);
        $this->post(route('password.update'), [
            'token' => 'expired-tok',
            'email' => 'lupa@example.com',
            'password' => 'PasswordBaru2',
            'password_confirmation' => 'PasswordBaru2',
        ])->assertSessionHas('error');
        $this->assertTrue(Hash::check('PasswordBaru1', $user->fresh()->password));
    }

    public function test_dynamic_other_test_supports_template_import_and_export(): void
    {
        $admin = $this->buatAdmin();

        KategoriLatihan::create([
            'slug' => 'pppk',
            'nama' => 'Latihan CAT PPPK',
            'tipe_penilaian' => 'standar',
            'terbuka_untuk_mahasiswa' => true,
            'bisa_daftar' => true,
            'is_active' => true,
            'urutan' => 3,
        ]);

        $paket = MataKuliah::create([
            'kode' => 'PPPK-GURU',
            'nama' => 'Seleksi PPPK Guru',
            'kategori' => 'pppk',
            'sks' => 1,
            'durasi_bawaan' => 90,
            'aturan' => [
                ['nama' => 'Kompetensi Teknis', 'jumlah' => 2, 'ambang' => null],
                ['nama' => 'Manajerial', 'jumlah' => 2, 'ambang' => null],
            ],
        ]);

        // 1. Download template khusus paket PPPK -> berisi kolom paket + subtes asli
        $tplRes = $this->actingAs($admin)->get(route('admin.soal.template', ['tipe' => 'pppk', 'mk' => $paket->id]));
        $tplRes->assertOk();
        $tplPath = tempnam(sys_get_temp_dir(), 'tpl') . '.xlsx';
        file_put_contents($tplPath, $tplRes->streamedContent());
        $sheet = IOFactory::load($tplPath)->getActiveSheet()->toArray();
        @unlink($tplPath);
        $joined = json_encode($sheet);
        $this->assertStringContainsString('subtes', $joined);
        $this->assertStringContainsString('Kompetensi Teknis', $joined);
        $this->assertStringContainsString('Manajerial', $joined);
        $this->assertStringContainsString('pembahasan', $joined);

        // 2. Import soal menggunakan format paket ke kategori dinamis PPPK
        $x = new Spreadsheet;
        $x->getActiveSheet()->fromArray([
            ['subtes', 'pertanyaan', 'a', 'b', 'c', 'd', 'e', 'kunci', 'bobot', 'nilai_a', 'nilai_b', 'nilai_c', 'nilai_d', 'nilai_e', 'pembahasan'],
            ['Kompetensi Teknis', 'Pertanyaan PPPK 1', 'A1', 'B1', 'C1', 'D1', '', 'B', 1, '', '', '', '', '', 'Penjelasan 1'],
            ['Manajerial', 'Pertanyaan PPPK 2', 'A2', 'B2', 'C2', 'D2', 'E2', '', '', 1, 2, 3, 4, 5, 'Penjelasan 2'],
        ], null, 'A1', true);
        $uploadFile = tempnam(sys_get_temp_dir(), 'pppk') . '.xlsx';
        (new Xlsx($x))->save($uploadFile);

        $this->actingAs($admin)->post(route('admin.soal.import'), [
            'mata_kuliah_id' => $paket->id,
            'tipe' => 'paket',
            'file' => new UploadedFile($uploadFile, 'pppk.xlsx', null, null, true),
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame(2, Soal::where('mata_kuliah_id', $paket->id)->count());

        // 3. Export soal kategori dinamis PPPK (termasuk saat tipe=essay diabaikan untuk paket)
        $expRes = $this->actingAs($admin)->get(route('admin.soal.export', ['kategori' => 'pppk', 'mk' => $paket->id, 'tipe' => 'essay']));
        $expRes->assertOk();
        $expPath = tempnam(sys_get_temp_dir(), 'exp') . '.xlsx';
        file_put_contents($expPath, $expRes->streamedContent());
        $expRows = IOFactory::load($expPath)->getActiveSheet()->toArray();
        @unlink($expPath);
        $expJoined = json_encode($expRows);
        $this->assertStringContainsString('Pertanyaan PPPK 1', $expJoined);
        $this->assertStringContainsString('Pertanyaan PPPK 2', $expJoined);

        // 4. Halaman soal & paket menampilkan tombol Template / Import / Export
        $this->actingAs($admin)->get(route('admin.soal.index', ['kategori' => 'pppk']))
            ->assertOk()
            ->assertSee('Template Excel')
            ->assertSee('Import Excel')
            ->assertSee('Export Excel');

        $this->actingAs($admin)->get(route('admin.paket.index'))
            ->assertOk()
            ->assertSee('Template')
            ->assertSee('Export')
            ->assertSee('Import');
    }
}
