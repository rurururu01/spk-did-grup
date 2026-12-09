<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom role (RBAC 3 peran) dan jabatan pada tabel users
     * sesuai Identifikasi Pengguna Sistem (Subbab 2.3 Laporan SPK PT DID Grup Indonesia).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['direktur', 'admin', 'marketing'])
                ->default('marketing')
                ->after('email');
            $table->string('jabatan', 100)
                ->default('Staf Operasional')
                ->after('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'jabatan']);
        });
    }
};
