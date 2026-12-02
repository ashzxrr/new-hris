<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Mengisi data awal KPI: form (kpi_template_id) dan atasan (atasan_id) karyawan.
 *
 * - Idempoten: hanya mengisi kolom yang masih kosong (kecuali aturan Ahmad Sururi).
 * - Tidak menyentuh tl_id, job_level, job_title, atau tabel payroll.
 * - Tokoh kunci dicari lewat NIP (bukan id), jadi aman dipakai di database lain.
 * - Untuk uji coba tanpa menyimpan, jalankan KpiDataSetupDryRunSeeder.
 */
class KpiDataSetupSeeder extends Seeder
{
    protected bool $dryRun = false;

    // NIP tokoh kunci
    private const NIP_SPV_HRGA = 'LMG-2026-1034'; // Marines Adelaar Kim
    private const NIP_HRD      = 'LMG-2024-321';  // Kidung Alfiani Sidiq
    private const NIP_FINANCE  = 'LMG-2025-143';  // Ratna Suminar
    private const NIP_GA       = 'LMG-2026-1050'; // Moh. Miswar Farid Fansa
    private const NIP_GA_STAFF = 'LMG-2026-875';  // Muhammad Hikam Naja
    private const NIP_PAYROLL  = 'LMG-2024-974';
    private const NIP_PURCH    = 'LMG-2025-068';
    private const NIP_PAJAK    = 'LMG-2026-1028';
    private const NIP_SUPERINTENDENTS = ['LMG-2025-238', 'LMG-2024-1003'];
    private const NIP_DRIVERS  = ['LMG-2016-020', 'LMG-2025-383', 'LMG-2026-950'];
    private const NIP_GTL_CABUT = 'LMG-2016-019'; // Tutik
    private const NIP_SURURI   = 'LMG-2024-874';  // Ahmad Sururi (TL CCP 1 dan Sanitasi)

    private array $laporan = [];
    private array $peringatan = [];

    public function run(): void
    {
        DB::beginTransaction();

        try {
            $this->isiTemplate();
            $this->isiAtasan();
            $this->pindahkanCcpDanSanitasi();
            $this->bersihkanAtasanDiriSendiri();

            $ringkas = [
                'karyawan aktif'          => DB::table('users')->where('is_active', 1)->count(),
                'sudah punya form KPI'    => DB::table('users')->where('is_active', 1)->whereNotNull('kpi_template_id')->count(),
                'sudah punya atasan'      => DB::table('users')->where('is_active', 1)->whereNotNull('atasan_id')->count(),
            ];

            if ($this->dryRun) {
                DB::rollBack();
            } else {
                DB::commit();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $this->cetak($ringkas);
    }

    // ------------------------------------------------------------------ FORM

    private function isiTemplate(): void
    {
        // 1. Cabut dan Moulding (operator dan TL)
        $this->laporan['form: Cabut + Moulding'] = DB::affectingStatement(<<<'SQL'
            UPDATE users u
            JOIN kpi_templates t ON t.kode = IF(u.bagian = 'Cabut', 'cabut', 'moulding')
            SET u.kpi_template_id = t.id
            WHERE u.is_active = 1 AND u.kpi_template_id IS NULL
              AND u.bagian IN ('Cabut', 'Moulding')
              AND u.job_level IN ('Operator', 'Team Leader')
              AND u.job_title NOT LIKE 'Checker%' AND u.job_title NOT LIKE 'GTL%'
              AND (u.departemen IS NULL OR u.departemen = 'Produksi')
        SQL);

        // 2. Support dan jabatan struktural (ditentukan oleh level/jabatan)
        $this->laporan['form: Support + struktural'] = DB::affectingStatement(<<<'SQL'
            UPDATE users u
            JOIN kpi_templates t ON t.kode = (CASE
                WHEN u.job_level = 'Security' THEN IF(u.jk = 'L', 'satpam-lk', 'satpam-pr')
                WHEN u.job_level = 'Maintenance' THEN 'maintenance'
                WHEN u.job_level = 'Payroll' THEN 'payroll'
                WHEN u.job_level = 'Purchasing' THEN 'purchasing'
                WHEN u.job_level = 'Akuntan Pajak' THEN 'pajak'
                WHEN u.job_level = 'Finance Accounting' THEN 'fa'
                WHEN u.job_level = 'HRD' THEN 'hrd'
                WHEN u.job_level = 'IT Staff' THEN 'it'
                WHEN u.job_level = 'General Affair' THEN 'ga'
                WHEN u.job_level = 'Sanitasi' THEN 'operator-sanitasi'
                WHEN u.job_level = 'Administrasi' THEN 'admin'
                WHEN u.job_title LIKE 'GTL%' THEN 'gtl'
                WHEN u.job_level = 'Supervisor' AND u.job_title LIKE 'SPV%' THEN 'spv'
                WHEN u.job_level = 'Ass. Superintenden' THEN 'ass'
                WHEN u.job_level = 'Superintenden' THEN 'superintendent'
            END)
            SET u.kpi_template_id = t.id
            WHERE u.is_active = 1 AND u.kpi_template_id IS NULL
        SQL);

        // 3. Bagian yang pemetaannya sudah pasti
        $this->laporan['form: Sanitasi + Bahan Baku + Dry'] = DB::affectingStatement(<<<'SQL'
            UPDATE users u
            JOIN kpi_templates t ON t.kode = (CASE
                WHEN u.bagian = 'Sanitasi' AND u.job_level = 'Operator' THEN 'operator-sanitasi'
                WHEN u.bagian IN ('Bahan Baku', 'Bahan') AND u.job_level IN ('Operator', 'Team Leader') THEN 'bahan-baku'
                WHEN u.bagian IN ('DRY A', 'Dry B') AND u.job_level = 'Operator' THEN 'dry-grading'
            END)
            SET u.kpi_template_id = t.id
            WHERE u.is_active = 1 AND u.kpi_template_id IS NULL
        SQL);
    }

    // ----------------------------------------------------------------- ATASAN

    private function isiAtasan(): void
    {
        $spvHrga = $this->idByNip(self::NIP_SPV_HRGA);
        $hrd     = $this->idByNip(self::NIP_HRD);
        $finance = $this->idByNip(self::NIP_FINANCE);
        $ga      = $this->idByNip(self::NIP_GA);
        $tutik   = $this->idByNip(self::NIP_GTL_CABUT);

        // HRD dan dua orang GA -> SPV HRGA
        $this->setAtasan('atasan: HRD + GA -> SPV HRGA', $spvHrga,
            $this->idsByNip([self::NIP_HRD, self::NIP_GA, self::NIP_GA_STAFF]));

        // Payroll, Purchasing, Pajak -> Finance
        $this->setAtasan('atasan: Payroll/Purchasing/Pajak -> Finance', $finance,
            $this->idsByNip([self::NIP_PAYROLL, self::NIP_PURCH, self::NIP_PAJAK]));

        // Superintendent -> HRD
        $this->setAtasan('atasan: Superintendent -> HRD', $hrd,
            $this->idsByNip(self::NIP_SUPERINTENDENTS));

        // Satpam, Maintenance, Driver -> GA
        $idsGa = DB::table('users')->where('is_active', 1)
            ->whereIn('job_level', ['Security', 'Maintenance'])->pluck('id')->all();
        $idsGa = array_merge($idsGa, $this->idsByNip(self::NIP_DRIVERS));
        $this->setAtasan('atasan: Satpam/Maintenance/Driver -> GA', $ga, $idsGa);

        // TL Cabut -> GTL Cabut
        $idsTlCabut = DB::table('users')->where('is_active', 1)
            ->where('job_title', 'TL Cabut')->pluck('id')->all();
        $this->setAtasan('atasan: TL Cabut -> GTL Cabut', $tutik, $idsTlCabut);
    }

    /** Hanya mengisi atasan yang masih kosong. */
    private function setAtasan(string $label, ?int $atasanId, array $ids): void
    {
        if (!$atasanId) {
            $this->peringatan[] = "$label: penilai tidak ditemukan (NIP tidak ada), dilewati";
            $this->laporan[$label] = 0;
            return;
        }
        $ids = array_values(array_diff($ids, [$atasanId]));
        $this->laporan[$label] = $ids === [] ? 0 : DB::table('users')
            ->where('is_active', 1)->whereNull('atasan_id')->whereIn('id', $ids)
            ->update(['atasan_id' => $atasanId]);
    }

    // ------------------------------------------------- CCP 1 dan Sanitasi

    private function pindahkanCcpDanSanitasi(): void
    {
        $sururi = $this->idByNip(self::NIP_SURURI);
        $ga     = $this->idByNip(self::NIP_GA);

        if (!$sururi) {
            $this->peringatan[] = 'Ahmad Sururi tidak ditemukan (NIP ' . self::NIP_SURURI . '), aturan CCP 1/Sanitasi dilewati';
            return;
        }

        // baris placeholder lama (tanpa NIP): "TL CCP 1" dan "Sanitasi"
        $placeholder = DB::table('users')
            ->where('job_level', 'Team Leader')
            ->whereIn('nama', ['TL CCP 1', 'Sanitasi'])
            ->where(function ($q) { $q->whereNull('nip')->orWhere('nip', ''); })
            ->pluck('id')->all();

        $exclude = array_merge($placeholder, [$sururi]);

        $this->laporan['atasan: CCP 1 + Sanitasi -> Ahmad Sururi'] = DB::table('users')
            ->where('is_active', 1)
            ->whereNotIn('id', $exclude)
            ->where(function ($q) use ($placeholder) {
                if ($placeholder) {
                    $q->whereIn('atasan_id', $placeholder);
                }
                $q->orWhere(function ($q2) {
                    $q2->whereIn('bagian', ['CCP 1', 'Sanitasi', 'sanitasi'])->whereNull('atasan_id');
                });
            })
            ->update(['atasan_id' => $sururi]);

        // form dan penilai Ahmad Sururi sendiri: TL Sanitasi, dinilai GA
        $tlSanitasi = DB::table('kpi_templates')->where('kode', 'tl-sanitasi')->value('id');
        $opSanitasi = DB::table('kpi_templates')->where('kode', 'operator-sanitasi')->value('id');

        if ($tlSanitasi) {
            $this->laporan['form: Ahmad Sururi -> TL Sanitasi'] = DB::table('users')
                ->where('id', $sururi)
                ->where(function ($q) use ($opSanitasi) {
                    $q->whereNull('kpi_template_id');
                    if ($opSanitasi) {
                        $q->orWhere('kpi_template_id', $opSanitasi);
                    }
                })
                ->update(['kpi_template_id' => $tlSanitasi]);
        }

        if ($ga) {
            $this->laporan['atasan: Ahmad Sururi -> GA'] = DB::table('users')
                ->where('id', $sururi)
                ->where(function ($q) use ($placeholder) {
                    $q->whereNull('atasan_id');
                    if ($placeholder) {
                        $q->orWhereIn('atasan_id', $placeholder);
                    }
                })
                ->update(['atasan_id' => $ga]);
        }
    }

    // ------------------------------------------------------------- PEMBERSIH

    private function bersihkanAtasanDiriSendiri(): void
    {
        $this->laporan['bersih: atasan = diri sendiri'] = DB::affectingStatement(
            'UPDATE users SET atasan_id = NULL WHERE atasan_id = id'
        );
    }

    // ---------------------------------------------------------------- UTIL

    private function idByNip(string $nip): ?int
    {
        $id = DB::table('users')->where('nip', $nip)->value('id');
        if (!$id) {
            $this->peringatan[] = "NIP $nip tidak ditemukan";
        }
        return $id ? (int) $id : null;
    }

    private function idsByNip(array $nips): array
    {
        return array_values(array_filter(array_map(fn ($n) => $this->idByNip($n), $nips)));
    }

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
            $out->line(sprintf('  %-48s %d baris', $label, $jumlah));
        }
        foreach ($ringkas as $label => $jumlah) {
            $out->line(sprintf('  %-48s %d', $label, $jumlah));
        }
        foreach (array_unique($this->peringatan) as $pesan) {
            $out->warn('  ! ' . $pesan);
        }
    }
}
