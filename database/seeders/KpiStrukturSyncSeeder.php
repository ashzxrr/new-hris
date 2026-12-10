<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Sinkronisasi struktur atasan-bawahan (tl_id, atasan_id), perubahan jabatan,
 * form KPI tertentu, karyawan resign, dan akun Edric Wijaya.
 *
 * Sumber data: data/struktur_sync.json (dari Laporan Sinkronisasi Final dan Daftar Atasan).
 * - Karyawan dicari lewat NIP (bukan id). Jika id di database berbeda dari id di laporan,
 *   tetap diproses lewat NIP dan dicatat sebagai peringatan.
 * - Seluruh proses dalam satu transaksi. Untuk uji coba gunakan KpiStrukturSyncDryRunSeeder.
 * - Aturan ini MENIMPA tl_id/atasan_id lama pada baris yang tercantum di data.
 */
class KpiStrukturSyncSeeder extends Seeder
{
    protected bool $dryRun = false;

    private const PIN_EDRIC = '897';

    private array $laporan = [];
    private array $peringatan = [];

    public function run(): void
    {
        $data = json_decode(
            file_get_contents(database_path('seeders/data/struktur_sync.json')),
            true, 512, JSON_THROW_ON_ERROR
        );

        DB::beginTransaction();

        try {
            $edricId = $this->buatEdric();
            $this->ubahJabatan($data['jabatan']);
            $this->sinkronStruktur($data['struktur']);
            $this->atasanEdric($data['edric_bawahan'], $edricId);
            $this->templateKhusus($data['template']);
            $this->checkerCabut();
            $this->resign($data['resign']);
            $this->nonaktifkanAkunTest();

            $ringkas = [
                'karyawan aktif'       => DB::table('users')->where('is_active', 1)->count(),
                'sudah punya form KPI' => DB::table('users')->where('is_active', 1)->whereNotNull('kpi_template_id')->count(),
                'sudah punya atasan'   => DB::table('users')->where('is_active', 1)->whereNotNull('atasan_id')->count(),
                'atasan = diri sendiri' => DB::table('users')->whereColumn('atasan_id', 'id')->count(),
                'aktif dengan atasan NONAKTIF' => DB::table('users as u')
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

    // ------------------------------------------------------------- EDRIC

    private function buatEdric(): ?int
    {
        $ada = DB::table('users')->where('pin', self::PIN_EDRIC)->first();

        if ($ada) {
            if (stripos($ada->nama, 'EDRIC') === false) {
                $this->peringatan[] = 'PIN ' . self::PIN_EDRIC . " sudah dipakai oleh {$ada->nama}; langkah Edric dibatalkan";
                $this->laporan['Edric Wijaya (baru)'] = 0;
                return null;
            }
            $this->laporan['Edric Wijaya (baru)'] = 0;
            return (int) $ada->id;
        }

        $id = DB::table('users')->insertGetId([
            'pin'        => self::PIN_EDRIC,
            'nama'       => 'EDRIC WIJAYA',
            'jk'         => 'L',
            'job_title'  => 'Vice President',
            'job_level'  => 'Vice President',
            'is_active'  => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->laporan['Edric Wijaya (baru)'] = 1;

        return (int) $id;
    }

    private function atasanEdric(array $nips, ?int $edricId): void
    {
        if (!$edricId) {
            $this->laporan['atasan: Finance/SPV HRGA/IT -> Edric'] = 0;
            return;
        }
        $this->laporan['atasan: Finance/SPV HRGA/IT -> Edric'] = DB::table('users')
            ->whereIn('nip', $nips)->where('is_active', 1)
            ->update(['atasan_id' => $edricId]);
    }

    // ----------------------------------------------------------- JABATAN

    private function ubahJabatan(array $rows): void
    {
        $n = 0;
        foreach ($rows as $row) {
            $n += DB::table('users')->where('nip', $row['nip'])->update($row['set']);
            $this->cekAda($row['nip'], $row['nama'], 'jabatan');
        }
        $this->laporan['jabatan/bagian diubah'] = $n;
    }

    // --------------------------------------------------------- STRUKTUR

    private function sinkronStruktur(array $rows): void
    {
        $nips = [];
        $pins = [];
        foreach ($rows as $r) {
            $nips[] = $r['nip'];
            foreach (['tl_nip', 'atasan_nip'] as $k) {
                if (!$r[$k]) {
                    continue;
                }
                // "PIN:897" = karyawan yang belum punya NIP (mis. Edric Wijaya)
                if (str_starts_with($r[$k], 'PIN:')) {
                    $pins[] = substr($r[$k], 4);
                } else {
                    $nips[] = $r[$k];
                }
            }
        }
        $nips = array_values(array_unique($nips));
        $pins = array_values(array_unique($pins));

        // NIP ganda di database akan membuat pencocokan ambigu
        $ganda = DB::table('users')->whereIn('nip', $nips)
            ->select('nip')->groupBy('nip')->havingRaw('COUNT(*) > 1')->pluck('nip')->all();
        foreach ($ganda as $g) {
            $this->peringatan[] = "NIP ganda di database: $g (baris dengan NIP ini dilewati)";
        }

        $map    = DB::table('users')->whereIn('nip', $nips)->pluck('id', 'nip')->all();
        $pinMap = $pins ? DB::table('users')->whereIn('pin', $pins)->pluck('id', 'pin')->all() : [];

        $resolve = function (?string $token) use ($map, $pinMap, $ganda) {
            if (!$token) {
                return null;
            }
            if (str_starts_with($token, 'PIN:')) {
                return $pinMap[substr($token, 4)] ?? null;
            }
            return in_array($token, $ganda, true) ? null : ($map[$token] ?? null);
        };

        $berubah = 0;
        $dilewati = 0;
        $idBeda = 0;

        foreach ($rows as $r) {
            $id = $resolve($r['nip']);
            if (!$id) {
                $this->peringatan[] = "NIP {$r['nip']} ({$r['nama']}) tidak ditemukan atau ganda, dilewati";
                $dilewati++;
                continue;
            }
            if ((int) $r['id'] !== (int) $id) {
                $idBeda++;
            }

            $upd = [];
            if (in_array('tl_id', $r['set'], true)) {
                $tl = $resolve($r['tl_nip']);
                if (!$tl) {
                    $this->peringatan[] = "TL {$r['tl_nip']} untuk {$r['nama']} tidak ditemukan, dilewati";
                    $dilewati++;
                    continue;
                }
                $upd['tl_id'] = $tl;
            }
            if (in_array('atasan_id', $r['set'], true)) {
                $at = $resolve($r['atasan_nip']);
                if (!$at) {
                    $this->peringatan[] = "Atasan {$r['atasan_nip']} untuk {$r['nama']} tidak ditemukan, dilewati";
                    $dilewati++;
                    continue;
                }
                $upd['atasan_id'] = $at;
            }

            $berubah += DB::table('users')->where('id', $id)->update($upd);
        }

        $this->laporan['struktur: baris dalam data'] = count($rows);
        $this->laporan['struktur: baris berubah'] = $berubah;
        $this->laporan['struktur: baris dilewati'] = $dilewati;
        if ($idBeda > 0) {
            $this->peringatan[] = "$idBeda baris punya id berbeda dari laporan (diproses lewat NIP)";
        }
    }

    // ----------------------------------------------------------- FORM KPI

    private function templateKhusus(array $rows): void
    {
        $kode = DB::table('kpi_templates')->pluck('id', 'kode')->all();
        $n = 0;
        foreach ($rows as $r) {
            if (!isset($kode[$r['kode']])) {
                $this->peringatan[] = "Form {$r['kode']} tidak ada";
                continue;
            }
            $n += DB::table('users')->where('nip', $r['nip'])
                ->update(['kpi_template_id' => $kode[$r['kode']]]);
        }
        $this->laporan['form: jabatan baru (Tutik, Sri Utami, Grading HI)'] = $n;
    }

    private function checkerCabut(): void
    {
        $this->laporan['form: Checker Cabut -> Cabut'] = DB::affectingStatement(<<<'SQL'
            UPDATE users u
            JOIN kpi_templates t ON t.kode = 'cabut'
            SET u.kpi_template_id = t.id
            WHERE u.is_active = 1 AND u.kpi_template_id IS NULL
              AND (u.job_title LIKE 'Checker Cabut%'
                   OR (u.job_level = 'Checker' AND u.bagian IN ('Cabut', 'Checker Cabut')))
        SQL);
    }

    // ------------------------------------------------------------ RESIGN

    private function resign(array $rows): void
    {
        $n = 0;
        $tanpaTanggal = [];
        foreach ($rows as $r) {
            $n += DB::affectingStatement(
                'UPDATE users SET is_active = 0, tanggal_resign = COALESCE(tanggal_resign, ?) WHERE nip = ? AND is_active = 1',
                [$r['tanggal'], $r['nip']]
            );
            if (!empty($r['tanggal_default'])) {
                $tanpaTanggal[] = $r['nama'];
            }
        }
        $this->laporan['resign: dinonaktifkan'] = $n;
        if ($tanpaTanggal) {
            $this->peringatan[] = 'Tanggal resign belum diketahui (diisi tanggal sinkron): ' . implode(', ', $tanpaTanggal);
        }
    }

    private function nonaktifkanAkunTest(): void
    {
        $this->laporan['akun "Test" dinonaktifkan'] = DB::table('users')
            ->where('nama', 'Test')->where('bagian', 'SPV')->where('is_active', 1)
            ->where(function ($q) { $q->whereNull('nip')->orWhere('nip', ''); })
            ->update(['is_active' => 0]);
    }

    // -------------------------------------------------------------- UTIL

    private function cekAda(string $nip, string $nama, string $konteks): void
    {
        if (!DB::table('users')->where('nip', $nip)->exists()) {
            $this->peringatan[] = "$konteks: NIP $nip ($nama) tidak ditemukan";
        }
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
            $out->line(sprintf('  %-52s %d', $label, $jumlah));
        }
        foreach ($ringkas as $label => $jumlah) {
            $out->line(sprintf('  %-52s %d', $label, $jumlah));
        }
        foreach (array_unique($this->peringatan) as $pesan) {
            $out->warn('  ! ' . $pesan);
        }
    }
}
