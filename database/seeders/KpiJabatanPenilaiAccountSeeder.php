<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class KpiJabatanPenilaiAccountSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->gabungkan('nip', 'LMG-2024-321', 'hrd', 'hrd', ['hrd'], 'lmg2024321');
            $this->gabungkan('nip', 'LMG-2026-1050', 'affairs', 'ga', ['ga'], 'lmg20261050');
            $this->gabungkan('pin', '897', 'waj', 'vp', ['admin', 'vp']);
        });
    }

    private function gabungkan(
        string $kolomIdentitas,
        string $identitas,
        string $username,
        string $role,
        array $allowedExistingRoles,
        ?string $duplicateUsername = null
    ): void
    {
        $karyawan = DB::table('users')
            ->where($kolomIdentitas, $identitas)
            ->where('is_active', 1)
            ->lockForUpdate()
            ->first();

        if (! $karyawan) {
            throw new RuntimeException("Data karyawan aktif untuk akun {$username} tidak ditemukan.");
        }

        $akun = DB::table('auth_users')
            ->where('username', $username)
            ->lockForUpdate()
            ->first();

        if (! $akun || ! in_array($akun->role, $allowedExistingRoles, true) || ! $akun->is_active) {
            throw new RuntimeException("Akun aktif {$username} dengan peran {$role} tidak ditemukan.");
        }

        if ($akun->karyawan_id !== null && (int) $akun->karyawan_id !== (int) $karyawan->id) {
            throw new RuntimeException("Akun {$username} sudah terhubung ke data karyawan lain.");
        }

        $akunLama = DB::table('auth_users')
            ->where('karyawan_id', $karyawan->id)
            ->where('id', '<>', $akun->id)
            ->lockForUpdate()
            ->first();

        if (! $akunLama && $duplicateUsername !== null) {
            $candidate = DB::table('auth_users')
                ->where('username', $duplicateUsername)
                ->lockForUpdate()
                ->first();

            if ($candidate && $candidate->role === 'penilai' && $candidate->karyawan_id === null && ! $candidate->is_active) {
                $akunLama = $candidate;
            }
        }

        if ($akunLama && $akunLama->role !== 'penilai') {
            throw new RuntimeException("Karyawan untuk akun {$username} sudah memiliki akun non-penilai lain.");
        }

        if ($akunLama) {
            if ($akunLama->karyawan_id !== null && (int) $akunLama->karyawan_id !== (int) $karyawan->id) {
                throw new RuntimeException("Akun penilai duplikat {$akunLama->username} sudah terhubung ke karyawan lain.");
            }

            DB::table('users')->where('atasan_auth_id', $akunLama->id)->update([
                'atasan_auth_id' => $akun->id,
                'updated_at' => now(),
            ]);

            if ($akunLama->karyawan_id !== null || $akunLama->is_active) {
                DB::table('auth_users')->where('id', $akunLama->id)->update([
                    'karyawan_id' => null,
                    'is_active' => 0,
                    'updated_at' => now(),
                ]);
            }
        }

        DB::table('auth_users')->where('id', $akun->id)->update([
            'name' => $karyawan->nama,
            'karyawan_id' => $karyawan->id,
            'role' => $role,
            'can_review_kpi' => true,
            'updated_at' => now(),
        ]);

        $this->command?->info("Akun {$username} ditautkan sebagai penilai untuk {$karyawan->nama}.");
        if ($akunLama && ($akunLama->karyawan_id !== null || $akunLama->is_active)) {
            $this->command?->line("Akun penilai duplikat {$akunLama->username} dinonaktifkan.");
        }
    }
}
