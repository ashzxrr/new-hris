<?php

namespace Database\Seeders;

/**
 * Sama dengan KpiDataSetupSeeder, tetapi semua perubahan dibatalkan di akhir.
 * Dipakai untuk melihat berapa baris yang akan berubah.
 */
class KpiDataSetupDryRunSeeder extends KpiDataSetupSeeder
{
    protected bool $dryRun = true;
}
