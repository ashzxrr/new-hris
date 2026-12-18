<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const LEGACY_LABELS = [
        '1' => 'Kurang Sekali',
        '2' => 'Kurang',
        '3' => 'Cukup',
        '4' => 'Baik',
        '5' => 'Baik Sekali',
    ];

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

                if (! is_array($nilai) || array_map('intval', $nilai) !== range(1, 5)) {
                    continue;
                }

                $skala['nilai'] = range(1, 10);
                unset($skala['label']);
                $skala['rentang'] = self::RANGES;

                DB::table('kpi_templates')
                    ->where('id', $template->id)
                    ->update(['skala' => json_encode($skala, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);

                // Preserve normalized scores while changing the raw scale from 1-5 to 1-10.
                DB::table('kpi_scores')
                    ->whereIn('assessment_id', DB::table('kpi_assessments')
                        ->select('id')
                        ->where('template_id', $template->id))
                    ->update(['nilai' => DB::raw('nilai * 2')]);
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            foreach (DB::table('kpi_templates')->get(['id', 'skala']) as $template) {
                $skala = json_decode($template->skala, true, 512, JSON_THROW_ON_ERROR);

                if (($skala['nilai'] ?? null) !== range(1, 10) || ($skala['rentang'] ?? null) !== self::RANGES) {
                    continue;
                }

                $skala['nilai'] = range(1, 5);
                unset($skala['rentang']);
                $skala['label'] = self::LEGACY_LABELS;

                DB::table('kpi_templates')
                    ->where('id', $template->id)
                    ->update(['skala' => json_encode($skala, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);

                DB::table('kpi_scores')
                    ->whereIn('assessment_id', DB::table('kpi_assessments')
                        ->select('id')
                        ->where('template_id', $template->id))
                    ->update(['nilai' => DB::raw('nilai / 2')]);
            }
        });
    }
};
