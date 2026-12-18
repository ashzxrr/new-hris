<?php

namespace Tests\Unit;

use Tests\TestCase;

class KpiTemplateScaleTest extends TestCase
{
    public function test_all_seeded_templates_use_the_ten_point_scale_and_color_ranges(): void
    {
        $data = json_decode(
            file_get_contents(database_path('seeders/data/kpi_templates.json')),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $this->assertNotEmpty($data['templates']);

        foreach ($data['templates'] as $template) {
            $this->assertSame(range(1, 10), $template['skala']['nilai']);
            $this->assertSame([
                ['dari' => 1, 'sampai' => 3, 'label' => 'Rendah', 'tingkat' => 'rendah'],
                ['dari' => 4, 'sampai' => 7, 'label' => 'Sedang', 'tingkat' => 'sedang'],
                ['dari' => 8, 'sampai' => 10, 'label' => 'Tinggi', 'tingkat' => 'tinggi'],
            ], $template['skala']['rentang']);
        }
    }
}
