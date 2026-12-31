<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\KategoriLatihan;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogAndUserFilterTest extends TestCase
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

    public function test_admin_can_filter_mahasiswa_vs_peserta_latihan_and_program(): void
    {
        $admin = $this->buatAdmin();
        $kelas = Kelas::create(['nama' => 'IF-2A']);
        $cpns = KategoriLatihan::where('slug', 'cpns')->firstOrFail();

        User::create([
            'username' => '2530801001',
            'name' => 'Mahasiswa Kampus Satu',
            'role' => 'mahasiswa',
            'jenis_peserta' => 'mahasiswa',
            'kelas_id' => $kelas->id,
            'password' => 'password',
        ]);

        $umum = User::create([
            'username' => '3201012345670099',
            'nik' => '3201012345670099',
            'name' => 'Peserta Umum ASN',
            'role' => 'mahasiswa',
            'jenis_peserta' => 'umum',
            'password' => 'password',
        ]);
        $umum->kategoriLatihan()->attach($cpns->id);

        $extractTbody = function (string $html): string {
            preg_match('/<tbody>(.*?)<\/tbody>/s', $html, $m);

            return $m[1] ?? '';
        };

        // Filter Mahasiswa saja
        $resMhs = $this->actingAs($admin)->get(route('admin.mahasiswa.index', ['jenis' => 'mahasiswa']))
            ->assertOk();
        $tbodyMhs = $extractTbody($resMhs->getContent());
        $this->assertStringContainsString('Mahasiswa Kampus Satu', $tbodyMhs);
        $this->assertStringNotContainsString('Peserta Umum ASN', $tbodyMhs);

        // Filter Peserta Latihan / Lainnya saja
        $resUmum = $this->actingAs($admin)->get(route('admin.mahasiswa.index', ['jenis' => 'umum']))
            ->assertOk();
        $tbodyUmum = $extractTbody($resUmum->getContent());
        $this->assertStringContainsString('Peserta Umum ASN', $tbodyUmum);
        $this->assertStringNotContainsString('Mahasiswa Kampus Satu', $tbodyUmum);

        // Filter per program CAT ASN
        $resCpns = $this->actingAs($admin)->get(route('admin.mahasiswa.index', ['program' => 'cpns']))
            ->assertOk();
        $tbodyCpns = $extractTbody($resCpns->getContent());
        $this->assertStringContainsString('Peserta Umum ASN', $tbodyCpns);
        $this->assertStringNotContainsString('Mahasiswa Kampus Satu', $tbodyCpns);
    }

    public function test_activity_log_records_login_page_access_failed_login_device_referer_and_ip(): void
    {
        $admin = $this->buatAdmin();
        $kelas = Kelas::create(['nama' => 'IF-3A']);
        $student = User::create([
            'username' => '2530801099',
            'name' => 'Budi Logger',
            'role' => 'mahasiswa',
            'jenis_peserta' => 'mahasiswa',
            'kelas_id' => $kelas->id,
            'password' => 'rahasia123',
        ]);

        // Gagal login dicatat dengan IP & perangkat
        $this->withServerVariables(['REMOTE_ADDR' => '103.10.20.30'])
            ->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Linux; Android 13; SM-A546E) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36',
                'Referer' => 'https://google.com/search?q=lmskids',
            ])
            ->post('/login', ['username' => '2530801099', 'password' => 'salah']);

        $failLog = ActivityLog::where('aktivitas', 'Gagal Login')->firstOrFail();
        $this->assertSame('103.10.20.30', $failLog->ip_address);
        $this->assertSame('HP', $failLog->perangkat);
        $this->assertSame('Android', $failLog->platform);
        $this->assertSame('Chrome', $failLog->browser);
        $this->assertStringContainsString('google.com', (string) $failLog->referer);

        // Login berhasil & akses halaman dashboard
        $this->withServerVariables(['REMOTE_ADDR' => '114.79.10.55'])
            ->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            ])
            ->post('/login', ['username' => '2530801099', 'password' => 'rahasia123']);

        $this->withServerVariables(['REMOTE_ADDR' => '114.79.10.55'])
            ->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Referer' => 'http://localhost/login',
            ])
            ->get(route('mhs.dashboard'))
            ->assertOk();

        $loginLog = ActivityLog::where('aktivitas', 'Login')->where('user_id', $student->id)->firstOrFail();
        $this->assertSame('114.79.10.55', $loginLog->ip_address);
        $this->assertSame('Desktop', $loginLog->perangkat);
        $this->assertSame('Windows 10/11', $loginLog->platform);
        $this->assertSame('Chrome', $loginLog->browser);

        $pageLog = ActivityLog::where('aktivitas', 'Akses Halaman')->where('user_id', $student->id)->firstOrFail();
        $this->assertStringContainsString('/mahasiswa', (string) $pageLog->url);
        $this->assertStringContainsString('/login', (string) $pageLog->referer);

        // Admin membuka halaman Log Aktivitas & memfilter
        $this->actingAs($admin)->get(route('admin.log.index'))
            ->assertOk()
            ->assertSee('Budi Logger')
            ->assertSee('114.79.10.55')
            ->assertSee('103.10.20.30')
            ->assertSee('Android')
            ->assertSee('Windows 10/11');

        // Student tidak dapat membuka log aktivitas admin
        $this->actingAs($student)->get(route('admin.log.index'))
            ->assertRedirect(route('mhs.dashboard'));
    }
}
