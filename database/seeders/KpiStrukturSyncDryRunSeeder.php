<?php

namespace Database\Seeders;

/**
 * Sama dengan KpiStrukturSyncSeeder, tetapi semua perubahan dibatalkan di akhir.
 */
class KpiStrukturSyncDryRunSeeder extends KpiStrukturSyncSeeder
{
    protected bool $dryRun = true;
}
