<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            // penilai langsung (karyawan lain di tabel users)
            $t->unsignedBigInteger('atasan_id')->nullable()->after('tl_id');
            // penilai yang tidak punya baris di users (mis. Asisten Direktur), cukup akun login
            $t->unsignedBigInteger('atasan_auth_id')->nullable()->after('atasan_id');
            // form KPI yang dipakai karyawan ini
            $t->unsignedBigInteger('kpi_template_id')->nullable()->after('atasan_auth_id');

            $t->foreign('atasan_id')->references('id')->on('users')->nullOnDelete();
            $t->foreign('atasan_auth_id')->references('id')->on('auth_users')->nullOnDelete();
            $t->foreign('kpi_template_id')->references('id')->on('kpi_templates')->nullOnDelete();
        });

        Schema::table('auth_users', function (Blueprint $t) {
            // hubungkan akun login ke data karyawan
            $t->unsignedBigInteger('karyawan_id')->nullable()->unique()->after('id');
            $t->foreign('karyawan_id')->references('id')->on('users')->nullOnDelete();
        });

        // isi awal: atasan = TL yang sudah tercatat
        DB::statement('UPDATE users SET atasan_id = tl_id WHERE tl_id IS NOT NULL AND atasan_id IS NULL');
    }

    public function down(): void
    {
        Schema::table('auth_users', function (Blueprint $t) {
            $t->dropForeign(['karyawan_id']);
            $t->dropColumn('karyawan_id');
        });

        Schema::table('users', function (Blueprint $t) {
            $t->dropForeign(['atasan_id']);
            $t->dropForeign(['atasan_auth_id']);
            $t->dropForeign(['kpi_template_id']);
            $t->dropColumn(['atasan_id', 'atasan_auth_id', 'kpi_template_id']);
        });
    }
};
