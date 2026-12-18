<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class KpiLegacyScaleMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('kpi_templates');
        Schema::create('kpi_templates', function (Blueprint $table): void {
            $table->id();
            $table->json('skala');
        });
        Schema::create('kpi_scores', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('assessment_id');
            $table->unsignedBigInteger('indicator_id');
            $table->decimal('nilai', 4, 1)->nullable();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('kpi_templates');
        Schema::dropIfExists('kpi_scores');

        parent::tearDown();
    }

    public function test_three_point_template_scale_is_normalized_without_changing_existing_scores(): void
    {
        DB::table('kpi_templates')->insert([
            'id' => 1,
            'skala' => json_encode([
                'nilai' => [1, 5, 10],
                'label' => ['1' => 'Rendah', '5' => 'Sedang', '10' => 'Tinggi'],
            ], JSON_THROW_ON_ERROR),
        ]);
        DB::table('kpi_scores')->insert([
            'assessment_id' => 1,
            'indicator_id' => 1,
            'nilai' => 5,
        ]);

        $migration = require database_path('migrations/2026_12_18_000004_normalize_legacy_kpi_template_scales.php');
        $migration->up();

        $skala = json_decode(DB::table('kpi_templates')->where('id', 1)->value('skala'), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(range(1, 10), $skala['nilai']);
        $this->assertSame([
            ['dari' => 1, 'sampai' => 3, 'label' => 'Rendah', 'tingkat' => 'rendah'],
            ['dari' => 4, 'sampai' => 7, 'label' => 'Sedang', 'tingkat' => 'sedang'],
            ['dari' => 8, 'sampai' => 10, 'label' => 'Tinggi', 'tingkat' => 'tinggi'],
        ], $skala['rentang']);
        $this->assertArrayNotHasKey('label', $skala);
        $this->assertDatabaseHas('kpi_scores', [
            'assessment_id' => 1,
            'indicator_id' => 1,
            'nilai' => 5,
        ]);
    }
}
