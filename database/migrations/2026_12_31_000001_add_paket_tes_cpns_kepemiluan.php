<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hanya MENAMBAH kolom/tabel. Semua mata kuliah, soal, ujian, dan nilai lama tetap,
 * dan otomatis berkategori "kuliah".
 */
return new class extends Migration
{
    private function mysql(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }

    public function up(): void
    {
        Schema::table('mata_kuliah', function (Blueprint $table) {
            $table->string('kategori', 20)->default('kuliah')->index(); // kuliah | cpns | kepemiluan
            $table->json('aturan')->nullable();                         // [{nama, jumlah, ambang}]
            $table->unsignedSmallInteger('durasi_bawaan')->nullable();
        });

        Schema::table('soal', function (Blueprint $table) {
            $table->text('opsi_e')->nullable();
            $table->json('bobot_opsi')->nullable();                     // TKP: {"A":5,"B":4,...}
            $table->string('subtes', 60)->nullable()->index();
            $table->text('pembahasan')->nullable();
            $table->string('gambar')->nullable();
        });

        Schema::table('ujian', function (Blueprint $table) {
            $table->json('aturan')->nullable();                         // salinan aturan paket saat ujian dibuat
            $table->decimal('nilai_minimum', 6, 2)->nullable();
            $table->boolean('tampilkan_pembahasan')->default(false);
        });

        Schema::table('ujian_peserta', function (Blueprint $table) {
            $table->json('rincian')->nullable();                        // nilai per subtes/topik
            $table->boolean('lulus')->nullable();
        });

        if ($this->mysql()) {
            DB::statement("ALTER TABLE ujian MODIFY COLUMN jenis ENUM('CPMK', 'UTS', 'UAS', 'SIMULASI') NOT NULL");
        } else {
            Schema::table('ujian', function (Blueprint $table) {
                $table->string('jenis', 20)->change();
            });
        }

        Schema::create('profil_publik', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('jabatan')->nullable();
            $table->string('instansi')->nullable();
            $table->string('foto')->nullable();
            $table->text('bio')->nullable();
            $table->text('keahlian')->nullable();
            $table->text('pendidikan')->nullable();
            $table->text('publikasi')->nullable();
            $table->string('email')->nullable();
            $table->string('whatsapp', 25)->nullable();
            $table->string('website')->nullable();
            $table->json('tampil')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::table('ujian')->where('jenis', 'SIMULASI')->exists()) {
            throw new RuntimeException('Rollback dibatalkan: masih ada ujian CPNS/Kepemiluan. Hapus atau cadangkan dahulu.');
        }

        Schema::dropIfExists('profil_publik');

        if ($this->mysql()) {
            DB::statement("ALTER TABLE ujian MODIFY COLUMN jenis ENUM('CPMK', 'UTS', 'UAS') NOT NULL");
        }

        Schema::table('ujian_peserta', fn (Blueprint $t) => $t->dropColumn(['rincian', 'lulus']));
        Schema::table('ujian', fn (Blueprint $t) => $t->dropColumn(['aturan', 'nilai_minimum', 'tampilkan_pembahasan']));
        Schema::table('soal', function (Blueprint $t) {
            $t->dropIndex(['subtes']);
            $t->dropColumn(['opsi_e', 'bobot_opsi', 'subtes', 'pembahasan', 'gambar']);
        });
        Schema::table('mata_kuliah', function (Blueprint $t) {
            $t->dropIndex(['kategori']);
            $t->dropColumn(['kategori', 'aturan', 'durasi_bawaan']);
        });
    }
};
