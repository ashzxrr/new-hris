<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lokasi_arsip', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('rak_arsip', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lokasi_arsip_id')->constrained('lokasi_arsip');
            $table->string('no_rak');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('kategori_dokumen', function (Blueprint $table) {
            $table->id();
            $table->string('kode');
            $table->string('nama');
            $table->timestamps();
        });

        Schema::create('dokumen', function (Blueprint $table) {
            $table->id();
            $table->string('no_dokumen')->nullable();
            $table->string('judul');
            $table->foreignId('kategori_dokumen_id')->constrained('kategori_dokumen');
            $table->date('tanggal_dokumen')->nullable();
            $table->date('tanggal_kadaluarsa')->nullable();
            $table->string('penerbit')->nullable();
            $table->text('keterangan')->nullable();
            $table->boolean('ada_hardcopy')->default(false);
            $table->foreignId('rak_arsip_id')->nullable()->constrained('rak_arsip');
            $table->string('no_map')->nullable();
            $table->foreignId('created_by')->constrained('auth_users');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('dokumen_file', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dokumen_id')->constrained('dokumen')->cascadeOnDelete();
            $table->string('nama_file');
            $table->string('path');
            $table->string('mime');
            $table->unsignedBigInteger('ukuran');
            $table->foreignId('uploaded_by')->constrained('auth_users');
            $table->timestamps();
        });

        Schema::create('dokumen_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dokumen_id')->constrained('dokumen')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('auth_users');
            $table->enum('aksi', ['tambah', 'ubah', 'hapus', 'download']);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_log');
        Schema::dropIfExists('dokumen_file');
        Schema::dropIfExists('dokumen');
        Schema::dropIfExists('kategori_dokumen');
        Schema::dropIfExists('rak_arsip');
        Schema::dropIfExists('lokasi_arsip');
    }
};
