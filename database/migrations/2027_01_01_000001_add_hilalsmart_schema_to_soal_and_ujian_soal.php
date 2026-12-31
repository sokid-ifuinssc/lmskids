<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan skema soal ala Hilal Smart (wacana/bacaan bersama, video YouTube,
 * dan penggabungan soal dalam 1 halaman ujian) tanpa mengubah aturan soal CAT ASN.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('passages')) {
            Schema::create('passages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->cascadeOnDelete();
                $table->text('content');
                $table->timestamps();
            });
        }

        Schema::table('soal', function (Blueprint $table) {
            if (! Schema::hasColumn('soal', 'video_url')) {
                $table->string('video_url', 255)->nullable()->after('gambar');
            }
            if (! Schema::hasColumn('soal', 'passage_id')) {
                $table->foreignId('passage_id')->nullable()->after('video_url')
                    ->constrained('passages')->nullOnDelete();
            }
        });

        if (! Schema::hasColumn('ujian_soal', 'halaman')) {
            Schema::table('ujian_soal', function (Blueprint $table) {
                $table->unsignedSmallInteger('halaman')->nullable()->after('urutan');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ujian_soal', 'halaman')) {
            Schema::table('ujian_soal', function (Blueprint $table) {
                $table->dropColumn('halaman');
            });
        }

        Schema::table('soal', function (Blueprint $table) {
            if (Schema::hasColumn('soal', 'passage_id')) {
                $table->dropForeign(['passage_id']);
                $table->dropColumn('passage_id');
            }
            if (Schema::hasColumn('soal', 'video_url')) {
                $table->dropColumn('video_url');
            }
        });

        Schema::dropIfExists('passages');
    }
};
