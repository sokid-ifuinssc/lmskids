<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nik', 30)->nullable()->unique()->after('username');
            $table->string('no_hp', 25)->nullable()->after('nik');
            $table->string('email')->nullable()->unique()->after('no_hp');
            $table->timestamp('email_verified_at')->nullable()->after('email');
            $table->boolean('is_active')->default(true)->index()->after('email_verified_at');
            $table->string('activation_token', 64)->nullable()->unique()->after('is_active');
            $table->timestamp('activated_at')->nullable()->after('activation_token');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'activated_at',
                'activation_token',
                'is_active',
                'email_verified_at',
                'email',
                'no_hp',
                'nik',
            ]);
        });
    }
};
