<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use RuntimeException;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE auth_users MODIFY role ENUM('admin','hrd','payroll','ga','penilai') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL");
    }

    public function down(): void
    {
        if (DB::table('auth_users')->where('role', 'penilai')->exists()) {
            throw new RuntimeException('Tidak dapat mengembalikan enum role: masih ada akun dengan role penilai. Hapus atau ubah akun tersebut terlebih dahulu.');
        }

        DB::statement("ALTER TABLE auth_users MODIFY role ENUM('admin','hrd','payroll','ga') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL");
    }
};
