<?php

namespace Database\Seeders;

use App\Models\KategoriDokumen;
use App\Models\LokasiArsip;
use Illuminate\Database\Seeder;

class ArsipDokumenSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['kode' => 'LEMARI-1', 'nama' => 'Lemari 1'],
            ['kode' => 'LEMARI-2', 'nama' => 'Lemari 2'],
            ['kode' => 'LEMARI-3', 'nama' => 'Lemari 3'],
        ] as $lokasi) {
            LokasiArsip::updateOrCreate(
                ['kode' => $lokasi['kode']],
                ['nama' => $lokasi['nama']]
            );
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
