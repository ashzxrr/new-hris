<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Sinkronisasi struktur tahap 2 (revisi Desember 2026):
 *  - form baru "DCU Staff" (draf)
 *  - atasan_id: 7 orang Final Grading ke Puput, admin ke Dany, Satpam/Driver ke HRD,
 *    karyawan Sanitasi ke GA, Superintendent/Ass Superintendent/DCU ke Edric (PIN 897)
 *  - jabatan: Thariq jadi DCU Staff; bagian Puput, Rahmatus, dan anggotanya jadi Final Grading
 *  - form: Sururi (operator sanitasi), Thariq (DCU Staff)
 *  - form baru: Team Leader, Checker, DCU Staff (dari TL_UP.xlsx dan KPI_Support + dcu.xlsx)
 *  - aturan: level Team Leader memakai form TL, Checker memakai form Checker
 *
 * Hanya mengubah atasan_id (KPI), TIDAK mengubah tl_id (payroll).
 * Karyawan dicari lewat NIP. Aman diulang. Uji coba: KpiStrukturSync2DryRunSeeder.
 */
class KpiStrukturSync2Seeder extends Seeder
{
    protected bool $dryRun = false;

    private array $laporan = [];
    private array $peringatan = [];

    public function run(): void
    {
        $data = json_decode(
            file_get_contents(database_path('seeders/data/struktur_sync_2.json')),
            true, 512, JSON_THROW_ON_ERROR
        );

        DB::beginTransaction();

        try {
            $this->templateBaru($data['template_baru']);
            $this->atasan($data['atasan']);
            $this->jabatan($data['jabatan']);
            $this->templateKaryawan($data['template']);
            $this->formTlDanChecker();

            $ringkas = [
                'karyawan aktif'                => DB::table('users')->where('is_active', 1)->count(),
                'sudah punya form KPI'          => DB::table('users')->where('is_active', 1)->whereNotNull('kpi_template_id')->count(),
                'sudah punya atasan'            => DB::table('users')->where('is_active', 1)->whereNotNull('atasan_id')->count(),
                'atasan = diri sendiri'         => DB::table('users')->whereColumn('atasan_id', 'id')->count(),
                'aktif dengan atasan NONAKTIF'  => DB::table('users as u')
                    ->join('users as a', 'a.id', '=', 'u.atasan_id')
                    ->where('u.is_active', 1)->where('a.is_active', 0)->count(),
            ];

            $this->dryRun ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $this->cetak($ringkas);
    }

    // ------------------------------------------------------------ FORM BARU

    private function templateBaru(array $templates): void
    {
        $n = 0;
        foreach ($templates as $tpl) {
            if (DB::table('kpi_templates')->where('kode', $tpl['kode'])->exists()) {
                $this->peringatan[] = "Form {$tpl['kode']} sudah ada, tidak dibuat ulang";
                continue;
            }

            $templateId = DB::table('kpi_templates')->insertGetId([
                'kode'         => $tpl['kode'],
                'nama'         => $tpl['nama'],
                'model'        => $tpl['model'],
                'skala'        => json_encode($tpl['skala'], JSON_UNESCAPED_UNICODE),
                'versi'        => 1,
                'sumber_file'  => $tpl['sumber_file'] ?? null,
                'sumber_sheet' => $tpl['sumber_sheet'] ?? null,
                'catatan'      => $tpl['catatan'] ?? null,
                'is_active'    => true,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);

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
            $n++;
        }
        $this->laporan['form baru dibuat (TL, Checker, DCU)'] = $n;
    }

    // --------------------------------------------------------------- ATASAN

    private function atasan(array $rows): void
    {
        $nips = [];
        $pins = [];
        foreach ($rows as $r) {
            $nips[] = $r['nip'];
            if (str_starts_with($r['atasan'], 'PIN:')) {
                $pins[] = substr($r['atasan'], 4);
            } else {
                $nips[] = $r['atasan'];
            }
        }
        $map    = DB::table('users')->whereIn('nip', array_values(array_unique($nips)))->pluck('id', 'nip')->all();
        $pinMap = $pins ? DB::table('users')->whereIn('pin', array_values(array_unique($pins)))->pluck('id', 'pin')->all() : [];

        $berubah = 0;
        $dilewati = 0;
        foreach ($rows as $r) {
            $id = $map[$r['nip']] ?? null;
            $tujuan = str_starts_with($r['atasan'], 'PIN:')
                ? ($pinMap[substr($r['atasan'], 4)] ?? null)
                : ($map[$r['atasan']] ?? null);

            if (!$id || !$tujuan || (int) $id === (int) $tujuan) {
                $this->peringatan[] = "{$r['nama']}: karyawan atau penilai tidak ditemukan, dilewati";
                $dilewati++;
                continue;
            }

            $berubah += DB::table('users')->where('id', $id)
                ->where(function ($q) use ($tujuan) {
                    $q->whereNull('atasan_id')->orWhere('atasan_id', '<>', $tujuan);
                })
                ->update(['atasan_id' => $tujuan]);
        }

        $this->laporan['atasan: baris dalam data'] = count($rows);
        $this->laporan['atasan: berubah'] = $berubah;
        $this->laporan['atasan: dilewati'] = $dilewati;
    }

    // -------------------------------------------------------------- JABATAN

    private function jabatan(array $rows): void
    {
        $n = 0;
        foreach ($rows as $r) {
            $ada = DB::table('users')->where('nip', $r['nip'])->exists();
            if (!$ada) {
                $this->peringatan[] = "jabatan: NIP {$r['nip']} ({$r['nama']}) tidak ditemukan";
                continue;
            }
            $n += DB::table('users')->where('nip', $r['nip'])->update($r['set']);
        }
        $this->laporan['jabatan/bagian diubah'] = $n;
    }

    // ----------------------------------------------------------------- FORM

    private function templateKaryawan(array $rows): void
    {
        $kode = DB::table('kpi_templates')->pluck('id', 'kode')->all();
        $n = 0;
        foreach ($rows as $r) {
            if (!isset($kode[$r['kode']])) {
                $this->peringatan[] = "Form {$r['kode']} tidak ada, {$r['nama']} dilewati";
                continue;
            }
            $n += DB::table('users')->where('nip', $r['nip'])
                ->update(['kpi_template_id' => $kode[$r['kode']]]);
        }
        $this->laporan['form karyawan diubah'] = $n;
    }

    /**
     * Level "Team Leader" memakai form TL (Model B), Checker memakai form Checker (Model A).
     * Menimpa form lama (mis. Cabut, Moulding) selama karyawan belum pernah dinilai.
     * Baris placeholder tanpa NIP (TL CCP 1, Sanitasi, Checker) dikecualikan.
     */
    private function formTlDanChecker(): void
    {
        $tl = DB::table('kpi_templates')->where('kode', 'tl')->value('id');
        $ck = DB::table('kpi_templates')->where('kode', 'checker')->value('id');

        if (!$tl || !$ck) {
            $this->peringatan[] = 'Form tl/checker belum ada, aturan TL dan Checker dilewati';
            return;
        }

        $this->laporan['form: Team Leader -> form TL'] = DB::affectingStatement(<<<'SQL'
            UPDATE users u
            SET u.kpi_template_id = ?
            WHERE u.is_active = 1
              AND u.nip IS NOT NULL AND u.nip <> ''
              AND u.job_level = 'Team Leader' AND u.job_title NOT LIKE 'GTL%'
              AND (u.kpi_template_id IS NULL OR u.kpi_template_id <> ?)
              AND NOT EXISTS (SELECT 1 FROM kpi_assessments a WHERE a.karyawan_id = u.id)
        SQL, [$tl, $tl]);

        $this->laporan['form: Checker -> form Checker'] = DB::affectingStatement(<<<'SQL'
            UPDATE users u
            SET u.kpi_template_id = ?
            WHERE u.is_active = 1
              AND u.nip IS NOT NULL AND u.nip <> ''
              AND (u.job_level = 'Checker'
                   OR (u.job_title LIKE 'Checker Cabut%' AND u.job_level <> 'Team Leader'))
              AND (u.kpi_template_id IS NULL OR u.kpi_template_id <> ?)
              AND NOT EXISTS (SELECT 1 FROM kpi_assessments a WHERE a.karyawan_id = u.id)
        SQL, [$ck, $ck]);
    }

    // ----------------------------------------------------------------- UTIL

    private function cetak(array $ringkas): void
    {
        $out = $this->command;
        if (!$out) {
            return;
        }

        $out->info($this->dryRun
            ? 'DRY-RUN: tidak ada perubahan yang disimpan.'
            : 'Selesai: perubahan disimpan.');

        foreach ($this->laporan as $label => $jumlah) {
            $out->line(sprintf('  %-46s %d', $label, $jumlah));
        }
        foreach ($ringkas as $label => $jumlah) {
            $out->line(sprintf('  %-46s %d', $label, $jumlah));
        }
        foreach (array_unique($this->peringatan) as $pesan) {
            $out->warn('  ! ' . $pesan);
        }
    }
}
