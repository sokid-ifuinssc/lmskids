<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian_peserta', function (Blueprint $table) {
            $table->unsignedInteger('sisa_detik')->nullable()->after('status');
            $table->boolean('bebas_jadwal')->default(false)->after('sisa_detik');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE ujian_peserta MODIFY COLUMN status ENUM('berlangsung', 'selesai', 'menunggu') NOT NULL DEFAULT 'berlangsung'");
        } else {
            Schema::table('ujian_peserta', function (Blueprint $table) {
                $table->string('status', 20)->default('berlangsung')->change();
            });
        }
    }

    public function down(): void
    {
        DB::table('ujian_peserta')
            ->where('status', 'menunggu')
            ->update(['status' => 'berlangsung']);

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE ujian_peserta MODIFY COLUMN status ENUM('berlangsung', 'selesai') NOT NULL DEFAULT 'berlangsung'");
        }

        Schema::table('ujian_peserta', function (Blueprint $table) {
            $table->dropColumn(['bebas_jadwal', 'sisa_detik']);
        });
    }
};
