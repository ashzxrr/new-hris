<?php

namespace Tests\Feature;

use App\Models\RakArsip;
use Database\Seeders\ArsipDokumenSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ArsipDokumenSeederTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('lokasi_arsip', function (Blueprint $table): void {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('rak_arsip', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('lokasi_arsip_id');
            $table->string('no_rak');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('kategori_dokumen', function (Blueprint $table): void {
            $table->id();
            $table->string('kode');
            $table->string('nama');
            $table->timestamps();
        });
    }

    public function test_default_racks_are_created_for_each_cabinet_without_duplicates(): void
    {
        $seeder = new ArsipDokumenSeeder();
        $seeder->run();
        $seeder->run();

        $this->assertDatabaseCount('rak_arsip', 9);
        $this->assertSame(
            ['1a', '1b', '1c'],
            RakArsip::query()
                ->whereHas('lokasiArsip', fn ($query) => $query->where('kode', 'LEMARI-1'))
                ->orderBy('no_rak')
                ->pluck('no_rak')
                ->all()
        );
        $this->assertSame(
            ['2a', '2b', '2c'],
            RakArsip::query()
                ->whereHas('lokasiArsip', fn ($query) => $query->where('kode', 'LEMARI-2'))
                ->orderBy('no_rak')
                ->pluck('no_rak')
                ->all()
        );
        $this->assertSame(
            ['3a', '3b', '3c'],
            RakArsip::query()
                ->whereHas('lokasiArsip', fn ($query) => $query->where('kode', 'LEMARI-3'))
                ->orderBy('no_rak')
                ->pluck('no_rak')
                ->all()
        );
    }
}
