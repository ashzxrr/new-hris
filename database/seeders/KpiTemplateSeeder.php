<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KpiTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/kpi_templates.json');
        $data = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data) {
            foreach ($data['templates'] as $tpl) {
                $row = [
                    'nama'         => $tpl['nama'],
                    'model'        => $tpl['model'],
                    'skala'        => json_encode($tpl['skala'], JSON_UNESCAPED_UNICODE),
                    'sumber_file'  => $tpl['sumber_file'] ?? null,
                    'sumber_sheet' => $tpl['sumber_sheet'] ?? null,
                    'catatan'      => $tpl['catatan'] ?? null,
                    'updated_at'   => now(),
                ];

                $existing = DB::table('kpi_templates')->where('kode', $tpl['kode'])->first();

                if ($existing) {
                    // template yang sudah dipakai penilaian tidak boleh ditimpa
                    if (DB::table('kpi_assessments')->where('template_id', $existing->id)->exists()) {
                        $this->command?->warn("Dilewati (sudah dipakai penilaian): {$tpl['kode']}");
                        continue;
                    }
                    $templateId = $existing->id;
                    DB::table('kpi_templates')->where('id', $templateId)->update($row);
                    DB::table('kpi_blocks')->where('template_id', $templateId)->delete(); // cascade ke grup & indikator
                } else {
                    $templateId = DB::table('kpi_templates')->insertGetId(
                        $row + ['kode' => $tpl['kode'], 'versi' => 1, 'is_active' => true, 'created_at' => now()]
                    );
                }

                foreach ($tpl['blocks'] as $block) {
                    $blockId = DB::table('kpi_blocks')->insertGetId([
                        'template_id' => $templateId,
                        'nama'        => $block['nama'],
                        'kategori'    => $block['kategori'],
                        'bobot'       => $block['bobot'],
                        'urutan'      => $block['urutan'],
                    ]);

                    foreach ($block['groups'] as $group) {
                        $groupId = DB::table('kpi_groups')->insertGetId([
                            'block_id'  => $blockId,
                            'nama'      => $group['nama'],
                            'deskripsi' => $group['deskripsi'],
                            'bobot'     => $group['bobot'],
                            'urutan'    => $group['urutan'],
                        ]);

                        foreach ($group['indicators'] as $ind) {
                            DB::table('kpi_indicators')->insert([
                                'template_id' => $templateId,
                                'block_id'    => $blockId,
                                'group_id'    => $groupId,
                                'nama'        => $ind['nama'],
                                'bobot'       => $ind['bobot'],
                                'urutan'      => $ind['urutan'],
                                'excel_row'   => $ind['excel_row'],
                            ]);
                        }
                    }
                }
            }
        });

        $this->command?->info('Template KPI selesai di-seed: ' . DB::table('kpi_templates')->count() . ' template.');
    }
}
