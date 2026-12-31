<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('username', 60)->nullable()->index();
            $table->string('nama')->nullable();
            $table->string('role', 20)->nullable()->index(); // admin | mahasiswa | umum | guest
            $table->string('aktivitas', 80)->index();
            $table->string('method', 10)->nullable();
            $table->string('url', 500)->nullable();
            $table->string('referer', 500)->nullable();
            $table->string('ip_address', 45)->nullable()->index();
            $table->string('perangkat', 40)->nullable();
            $table->string('browser', 60)->nullable();
            $table->string('platform', 60)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
