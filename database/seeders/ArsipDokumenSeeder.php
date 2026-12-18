<?php

namespace Database\Seeders;

use App\Models\KategoriDokumen;
use App\Models\LokasiArsip;
use App\Models\RakArsip;
use Illuminate\Database\Seeder;

class ArsipDokumenSeeder extends Seeder
{
    public function run(): void
    {
        $locations = [];
        foreach ([
            ['kode' => 'LEMARI-1', 'nama' => 'Lemari 1'],
            ['kode' => 'LEMARI-2', 'nama' => 'Lemari 2'],
            ['kode' => 'LEMARI-3', 'nama' => 'Lemari 3'],
        ] as $lokasi) {
            $locations[$lokasi['kode']] = LokasiArsip::updateOrCreate(
                ['kode' => $lokasi['kode']],
                ['nama' => $lokasi['nama']]
            );
        }

        foreach ([
            'LEMARI-1' => ['1a', '1b', '1c'],
            'LEMARI-2' => ['2a', '2b', '2c'],
            'LEMARI-3' => ['3a', '3b', '3c'],
        ] as $kodeLokasi => $nomorRak) {
            foreach ($nomorRak as $nomor) {
                RakArsip::firstOrCreate([
                    'lokasi_arsip_id' => $locations[$kodeLokasi]->id,
                    'no_rak' => $nomor,
                ]);
            }
        }

        foreach ([
            ['kode' => 'FORM', 'nama' => 'Form'],
            ['kode' => 'FORM-PENTING', 'nama' => 'Form Penting'],
            ['kode' => 'SERTIFIKASI', 'nama' => 'Sertifikasi'],
            ['kode' => 'LAINNYA', 'nama' => 'Lainnya'],
        ] as $kategori) {
            KategoriDokumen::updateOrCreate(
                ['kode' => $kategori['kode']],
                ['nama' => $kategori['nama']]
            );
        }
    }
}
