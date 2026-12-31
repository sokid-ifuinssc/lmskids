<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /** Membuat satu akun admin bila belum ada admin. Akun yang sudah ada tidak pernah diubah. */
    public function run(): void
    {
        if (User::where('role', 'admin')->exists()) {
            $this->command?->info('Admin sudah ada, tidak ada yang diubah.');

            return;
        }

        $password = Str::password(14, symbols: false);
        User::create(['username' => 'admin', 'name' => 'Sokid, M.Kom', 'password' => $password, 'role' => 'admin']);
        $this->command?->warn("Akun admin dibuat. Password: {$password} (catat, lalu ganti di Profil Saya)");
    }
}
