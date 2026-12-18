<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const LEGACY_SCALE = [1, 5, 10];

    private const RANGES = [
        ['dari' => 1, 'sampai' => 3, 'label' => 'Rendah', 'tingkat' => 'rendah'],
        ['dari' => 4, 'sampai' => 7, 'label' => 'Sedang', 'tingkat' => 'sedang'],
        ['dari' => 8, 'sampai' => 10, 'label' => 'Tinggi', 'tingkat' => 'tinggi'],
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (DB::table('kpi_templates')->get(['id', 'skala']) as $template) {
                $skala = json_decode($template->skala, true, 512, JSON_THROW_ON_ERROR);
                $nilai = $skala['nilai'] ?? null;

                if (! is_array($nilai) || array_map('intval', $nilai) !== self::LEGACY_SCALE) {
                    continue;
                }

                $skala['nilai'] = range(1, 10);
                unset($skala['label']);
                $skala['rentang'] = self::RANGES;

                DB::table('kpi_templates')
                    ->where('id', $template->id)
                    ->update(['skala' => json_encode($skala, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
            }
        });
    }

    public function down(): void
    {
        throw new \RuntimeException('Perbaikan skala KPI tidak dapat dibatalkan karena dapat mengembalikan form ke skala lama.');
    }
};
