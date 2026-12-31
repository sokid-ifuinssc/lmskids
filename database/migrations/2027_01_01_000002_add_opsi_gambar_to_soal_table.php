<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('soal', 'opsi_gambar')) {
            Schema::table('soal', function (Blueprint $table) {
                $table->json('opsi_gambar')->nullable()->after('opsi_e');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('soal', 'opsi_gambar')) {
            Schema::table('soal', function (Blueprint $table) {
                $table->dropColumn('opsi_gambar');
            });
        }
    }
};
