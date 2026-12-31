<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_latihan', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 20)->unique();
            $table->string('nama', 120);
            $table->string('deskripsi', 255)->nullable();
            $table->string('ikon', 60)->default('ri-book-open-line');
            $table->string('tipe_penilaian', 20)->default('standar'); // standar | skd_cpns
            $table->boolean('terbuka_untuk_mahasiswa')->default(true);
            $table->boolean('bisa_daftar')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });

        $now = now();
        DB::table('kategori_latihan')->insertOrIgnore([
            [
                'slug' => 'cpns',
                'nama' => 'Latihan CAT ASN',
                'deskripsi' => 'Simulasi SKD CPNS (TWK, TIU, TKP) sesuai ambang batas',
                'ikon' => 'ri-government-line',
                'tipe_penilaian' => 'skd_cpns',
                'terbuka_untuk_mahasiswa' => true,
                'bisa_daftar' => true,
                'is_active' => true,
                'urutan' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'slug' => 'kepemiluan',
                'nama' => 'Latihan CAT Kepemiluan',
                'deskripsi' => 'Simulasi seleksi KPU, Bawaslu, Panwascam, PPK, dan PPS',
                'ikon' => 'ri-scales-3-line',
                'tipe_penilaian' => 'standar',
                'terbuka_untuk_mahasiswa' => true,
                'bisa_daftar' => true,
                'is_active' => true,
                'urutan' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        Schema::table('users', function (Blueprint $table) {
            $table->string('jenis_peserta', 20)->default('mahasiswa')->index()->after('role');
        });

        Schema::create('user_kategori_latihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('kategori_latihan_id')->constrained('kategori_latihan')->cascadeOnDelete();
            $table->unique(['user_id', 'kategori_latihan_id']);
        });

        Schema::table('ujian', function (Blueprint $table) {
            $table->boolean('terbuka_mahasiswa')->default(false)->after('tampilkan_pembahasan');
        });
    }

    public function down(): void
    {
        Schema::table('ujian', function (Blueprint $table) {
            $table->dropColumn('terbuka_mahasiswa');
        });

        Schema::dropIfExists('user_kategori_latihan');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['jenis_peserta']);
            $table->dropColumn('jenis_peserta');
        });

        Schema::dropIfExists('kategori_latihan');
    }
};
