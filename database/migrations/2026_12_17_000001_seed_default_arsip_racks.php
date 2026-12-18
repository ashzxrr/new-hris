<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const DEFAULT_RACKS = [
        'LEMARI-1' => ['1a', '1b', '1c'],
        'LEMARI-2' => ['2a', '2b', '2c'],
        'LEMARI-3' => ['3a', '3b', '3c'],
    ];

    public function up(): void
    {
        $now = now();

        foreach (self::DEFAULT_RACKS as $locationCode => $racks) {
            $locationId = DB::table('lokasi_arsip')
                ->where('kode', $locationCode)
                ->value('id');

            if ($locationId === null) {
                continue;
            }

            foreach ($racks as $rackNumber) {
                $exists = DB::table('rak_arsip')
                    ->where('lokasi_arsip_id', $locationId)
                    ->where('no_rak', $rackNumber)
                    ->exists();

                if (! $exists) {
                    DB::table('rak_arsip')->insert([
                        'lokasi_arsip_id' => $locationId,
                        'no_rak' => $rackNumber,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Keep rack records so existing document references remain valid.
    }
};
