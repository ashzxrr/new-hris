<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Template = satu form jabatan/bagian (model A = ringkas, model B = lengkap)
        Schema::create('kpi_templates', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 50)->unique();
            $t->string('nama', 100);
            $t->char('model', 1);
            $t->json('skala');
            $t->unsignedInteger('versi')->default(1);
            $t->string('sumber_file', 100)->nullable();
            $t->string('sumber_sheet', 100)->nullable();
            $t->text('catatan')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        // Blok: General Competency / Teknikal / Disiplin / Jobdesk (B) atau Job Description / Keseharian (A)
        Schema::create('kpi_blocks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('template_id')->constrained('kpi_templates')->cascadeOnDelete();
            $t->string('nama', 100);
            $t->enum('kategori', ['umum', 'khusus']);
            $t->decimal('bobot', 5, 2);
            $t->unsignedSmallInteger('urutan');
        });

        // Grup: satu kompetensi (model B). Model A punya satu grup per blok.
        Schema::create('kpi_groups', function (Blueprint $t) {
            $t->id();
            $t->foreignId('block_id')->constrained('kpi_blocks')->cascadeOnDelete();
            $t->string('nama', 150);
            $t->text('deskripsi')->nullable();
            $t->decimal('bobot', 5, 2)->nullable(); // model B: % dari total
            $t->unsignedSmallInteger('urutan');
        });

        Schema::create('kpi_indicators', function (Blueprint $t) {
            $t->id();
            $t->foreignId('template_id')->constrained('kpi_templates')->cascadeOnDelete();
            $t->foreignId('block_id')->constrained('kpi_blocks')->cascadeOnDelete();
            $t->foreignId('group_id')->constrained('kpi_groups')->cascadeOnDelete();
            $t->string('nama', 500);
            $t->decimal('bobot', 5, 2)->nullable(); // model A: % di dalam blok
            $t->unsignedSmallInteger('urutan');
            $t->unsignedSmallInteger('excel_row')->nullable(); // baris asal di Excel, untuk export
        });

        Schema::create('kpi_periods', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 100);
            $t->date('tanggal_mulai');
            $t->date('tanggal_selesai');
            $t->enum('status', ['draft', 'open', 'closed'])->default('draft');
            $t->timestamps();
        });

        Schema::create('kpi_assessments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('period_id')->constrained('kpi_periods')->cascadeOnDelete();
            $t->foreignId('karyawan_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('template_id')->constrained('kpi_templates');
            $t->unsignedInteger('template_versi')->default(1);
            $t->foreignId('atasan_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('atasan_auth_id')->nullable()->constrained('auth_users')->nullOnDelete();
            $t->enum('status', ['draft', 'submitted', 'returned', 'final'])->default('draft');
            $t->decimal('skor_akhir', 5, 2)->nullable(); // 0-100
            $t->string('predikat', 50)->nullable();
            $t->timestamp('submitted_at')->nullable();
            $t->timestamp('finalized_at')->nullable();
            $t->foreignId('finalized_by')->nullable()->constrained('auth_users')->nullOnDelete();
            $t->text('catatan_hrd')->nullable();
            $t->timestamps();

            $t->unique(['period_id', 'karyawan_id']);
            $t->index('status');
        });

        Schema::create('kpi_scores', function (Blueprint $t) {
            $t->id();
            $t->foreignId('assessment_id')->constrained('kpi_assessments')->cascadeOnDelete();
            $t->foreignId('indicator_id')->constrained('kpi_indicators');
            $t->decimal('nilai', 4, 1)->nullable(); // nilai mentah sesuai skala template
            $t->string('catatan', 255)->nullable();
            $t->timestamps();

            $t->unique(['assessment_id', 'indicator_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_scores');
        Schema::dropIfExists('kpi_assessments');
        Schema::dropIfExists('kpi_periods');
        Schema::dropIfExists('kpi_indicators');
        Schema::dropIfExists('kpi_groups');
        Schema::dropIfExists('kpi_blocks');
        Schema::dropIfExists('kpi_templates');
    }
};
