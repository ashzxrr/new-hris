<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // beberapa indikator (mis. 5R) punya deskripsi panjang di Excel
        DB::statement('ALTER TABLE kpi_indicators MODIFY nama TEXT NOT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE kpi_indicators MODIFY nama VARCHAR(500) NOT NULL');
    }
};