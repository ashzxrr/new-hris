<?php

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\AbsensiPublikController;
use App\Http\Controllers\ArsipMasterController;
use App\Http\Controllers\DokumenController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BoronganController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IdCardController;
use App\Http\Controllers\KaryawanBankController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\KpiController;
use App\Http\Controllers\KpiPeriodController;
use App\Http\Controllers\KpiReviewController;
use App\Http\Controllers\KpiAccountController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PkwtController;
use App\Http\Controllers\SalaryConfigController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TlBawahanController;
use App\Http\Controllers\TurnoverController;
use App\Services\FingerprintService;
use Illuminate\Support\Facades\Route;

// Publik — cek absensi tanpa login
Route::get('/kehadiran', [AbsensiPublikController::class, 'index'])->name('absensi.publik');
Route::post('/kehadiran/cari', [AbsensiPublikController::class, 'cari'])->name('absensi.publik.cari');

Route::middleware('guest:admin')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware(['auth:admin', 'restrict.penilai'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', fn () => auth('admin')->user()?->role === 'penilai'
        ? redirect()->route('kpi.index')
        : redirect('/dashboard'));
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/sync', [DashboardController::class, 'sync'])->name('dashboard.sync');

    Route::prefix('kpi')->name('kpi.')->middleware('can:kpi.akses')->group(function () {
        Route::get('/', [KpiController::class, 'index'])->name('index');
        Route::get('/penilaian/{period}/{karyawan}', [KpiController::class, 'nilai'])->name('nilai');
        Route::get('/penilaian/{period}/{karyawan}/export', [KpiController::class, 'export'])->name('nilai.export');
        Route::post('/penilaian/{period}/{karyawan}/simpan', [KpiController::class, 'simpan'])->name('nilai.simpan');
        Route::post('/penilaian/{period}/{karyawan}/kirim', [KpiController::class, 'kirim'])->name('nilai.kirim');

        Route::middleware('can:kpi.kelola')->group(function () {
            Route::get('/akun', [KpiAccountController::class, 'index'])->name('akun');
            Route::post('/akun/bulk', [KpiAccountController::class, 'bulkCreate'])->name('akun.bulk')->middleware('throttle:10,1');
            Route::post('/akun/karyawan/{karyawan}/buat', [KpiAccountController::class, 'createForEmployee'])->name('akun.buat')->middleware('throttle:10,1');
            Route::post('/akun/{akun}/reset', [KpiAccountController::class, 'resetPassword'])->name('akun.reset')->middleware('throttle:10,1');
            Route::patch('/akun/{akun}/toggle', [KpiAccountController::class, 'toggle'])->name('akun.toggle');
            Route::post('/akun/karyawan/{karyawan}/tautkan', [KpiAccountController::class, 'linkExisting'])->name('akun.tautkan');
            Route::post('/akun/tanpa-karyawan', [KpiAccountController::class, 'createWithoutEmployee'])->name('akun.tanpa-karyawan')->middleware('throttle:10,1');
            Route::get('/akun/download', [KpiAccountController::class, 'download'])->name('akun.download');
            Route::get('/review', [KpiReviewController::class, 'index'])->name('review');
            Route::get('/review/export-rekap', [KpiReviewController::class, 'exportRekap'])->name('review.exportRekap');
            Route::get('/review/{assessment}/export', [KpiReviewController::class, 'export'])->name('review.export');
            Route::get('/review/{assessment}', [KpiReviewController::class, 'show'])->name('review.show');
            Route::post('/review/{assessment}/finalize', [KpiReviewController::class, 'finalize'])->name('review.finalize');
            Route::post('/review/{assessment}/return', [KpiReviewController::class, 'returnForRevision'])->name('review.return');
        });

        Route::prefix('periode')->name('periode.')->middleware('can:kpi.kelola')->group(function () {
            Route::get('/', [KpiPeriodController::class, 'index'])->name('index');
            Route::get('/create', [KpiPeriodController::class, 'create'])->name('create');
            Route::post('/', [KpiPeriodController::class, 'store'])->name('store');
            Route::get('/{period}/edit', [KpiPeriodController::class, 'edit'])->name('edit');
            Route::put('/{period}', [KpiPeriodController::class, 'update'])->name('update');
            Route::patch('/{period}/toggle', [KpiPeriodController::class, 'toggle'])->name('toggle');
            Route::delete('/{period}', [KpiPeriodController::class, 'destroy'])->name('destroy');
        });
    });

    Route::get('/fingerprint-test', function () {
        $fp = app(FingerprintService::class);

        $connections = $fp->testConnections();
        $users = $fp->getUsers();

        return response()->json([
            'connections' => $connections,
            'total_users' => count($users),
            'sample_users' => array_slice($users, 0, 5, true),
        ]);
    })->name('fingerprint.test');

    Route::middleware(['auth.admin', 'role:admin,hrd,ga'])->group(function () {
        Route::get('/turnover', [TurnoverController::class, 'index'])->name('turnover.index');
        Route::get('/turnover/karyawan-baru', [TurnoverController::class, 'newEmployees'])->name('turnover.new-employees');
        Route::put('/turnover/riwayat', [TurnoverController::class, 'update'])->name('turnover.update');
        Route::get('/karyawan', [KaryawanController::class, 'index'])->name('karyawan.index');
        Route::get('/karyawan/sync', [KaryawanController::class, 'syncPreview'])->name('karyawan.sync');
        Route::post('/karyawan/store', [KaryawanController::class, 'store'])->name('karyawan.store');
        Route::get('/karyawan/edit-bulk', [KaryawanController::class, 'editBulk'])->name('karyawan.editBulk');
        Route::put('/karyawan/update-bulk', [KaryawanController::class, 'updateBulk'])->name('karyawan.updateBulk');
        Route::put('/karyawan/resign-bulk', [KaryawanController::class, 'resignBulk'])->name('karyawan.resignBulk');
        Route::delete('/karyawan/destroy-permanent', [KaryawanController::class, 'destroyPermanent'])->name('karyawan.destroyPermanent');
        Route::get('/karyawan/{id}/edit', [KaryawanController::class, 'edit'])->name('karyawan.edit');
        Route::put('/karyawan/{id}', [KaryawanController::class, 'update'])->name('karyawan.update');
        Route::delete('/karyawan/{id}', [KaryawanController::class, 'destroy'])->name('karyawan.destroy');
    });

    Route::middleware(['auth.admin', 'role:admin,payroll'])->group(function () {
        Route::get('/karyawan/bank', [KaryawanBankController::class, 'index'])->name('karyawan.bank.index');
        Route::post('/karyawan/bank', [KaryawanBankController::class, 'store'])->name('karyawan.bank.store');
        Route::post('/karyawan/bank/{nip}', [KaryawanBankController::class, 'update'])->name('karyawan.bank.update');
        Route::delete('/karyawan/bank/{nip}', [KaryawanBankController::class, 'destroy'])->name('karyawan.bank.destroy');
    });

    Route::middleware(['auth.admin', 'role:admin,hrd,ga'])->group(function () {
        Route::get('/absensi', [AbsensiController::class, 'index'])->name('absensi.index');
        Route::post('/absensi/detail', [AbsensiController::class, 'detail'])->name('absensi.detail');
        Route::post('/absensi/detail/export', [AbsensiController::class, 'exportDetail'])->name('absensi.detail.export');
        Route::post('/absensi/notes/bulk', [AbsensiController::class, 'storeBulkNotes'])->name('absensi.notes.bulk');
    });

    Route::prefix('arsip-dokumen/master/{jenis}')
        ->name('arsip-dokumen.master.')
        ->middleware(['auth.admin', 'can:arsip-dokumen.akses'])
        ->group(function () {
            Route::get('/', [ArsipMasterController::class, 'index'])->name('index')->whereIn('jenis', ['lokasi', 'rak', 'kategori']);
            Route::get('/{id}/edit', [ArsipMasterController::class, 'edit'])->name('edit')->whereIn('jenis', ['lokasi', 'rak', 'kategori'])->whereNumber('id');
            Route::post('/', [ArsipMasterController::class, 'store'])->name('store')->whereIn('jenis', ['lokasi', 'rak', 'kategori']);
            Route::put('/{id}', [ArsipMasterController::class, 'update'])->name('update')->whereIn('jenis', ['lokasi', 'rak', 'kategori'])->whereNumber('id');
            Route::delete('/{id}', [ArsipMasterController::class, 'destroy'])->name('destroy')->whereIn('jenis', ['lokasi', 'rak', 'kategori'])->whereNumber('id');
        });

    Route::prefix('arsip-dokumen')
        ->name('arsip-dokumen.')
        ->middleware(['auth.admin', 'can:arsip-dokumen.akses'])
        ->group(function () {
            Route::get('/', [DokumenController::class, 'index'])->name('index');
            Route::get('/export', [DokumenController::class, 'export'])->name('export');
            Route::get('/create', [DokumenController::class, 'create'])->name('create');
            Route::post('/', [DokumenController::class, 'store'])->name('store');
            Route::get('/{dokumen}', [DokumenController::class, 'show'])->name('show')->whereNumber('dokumen');
            Route::get('/{dokumen}/edit', [DokumenController::class, 'edit'])->name('edit')->whereNumber('dokumen');
            Route::put('/{dokumen}', [DokumenController::class, 'update'])->name('update')->whereNumber('dokumen');
            Route::delete('/{dokumen}', [DokumenController::class, 'destroy'])->name('destroy')->whereNumber('dokumen');
            Route::get('/{dokumen}/files/{file}/preview', [DokumenController::class, 'previewFile'])->name('files.preview')->whereNumber('dokumen')->whereNumber('file');
            Route::get('/{dokumen}/files/{file}/download', [DokumenController::class, 'downloadFile'])->name('files.download')->whereNumber('dokumen')->whereNumber('file');
        });

    Route::middleware(['auth.admin'])->group(function () {
        Route::get('/tl-bawahan', [TlBawahanController::class, 'index'])->name('tl-bawahan.index');
        Route::post('/tl-bawahan/update', [TlBawahanController::class, 'updateTl'])->name('tl-bawahan.update');
        Route::get('/tl-bawahan/search-users', [TlBawahanController::class, 'searchUsers'])->name('tl-bawahan.search-users');

        Route::get('/id-card', [IdCardController::class, 'index'])->name('id-card.index');
        Route::post('/id-card/export', [IdCardController::class, 'export'])->name('id-card.export');
        Route::post('/id-card/export-image', [IdCardController::class, 'exportImage'])->name('id-card.export-image');

        Route::get('/setting', [SettingController::class, 'index'])->name('setting.index');
        Route::post('/setting/profile', [SettingController::class, 'updateProfile'])->name('setting.profile');

        Route::prefix('payroll')->name('payroll.')->group(function () {
            Route::middleware(['auth.admin', 'role:admin,payroll,hrd,ga'])->group(function () {
                Route::get('/gaji-harian', [SalaryConfigController::class, 'index'])->name('salary-config.index');
                Route::post('/gaji-harian', [SalaryConfigController::class, 'store'])->name('salary-config.store');
            });

            Route::get('/', [PayrollController::class, 'index'])->name('index');
            Route::get('/create', [PayrollController::class, 'create'])->name('create');
            Route::post('/preview', [PayrollController::class, 'preview'])->name('preview');
            Route::post('/', [PayrollController::class, 'store'])->name('store');
            Route::get('/{id}', [PayrollController::class, 'show'])->name('show');
            Route::post('/{id}/generate-pengajuan', [PayrollController::class, 'generatePengajuan'])->name('generatePengajuan');
            Route::get('/{id}/pengajuan', [PayrollController::class, 'showPengajuan'])->name('pengajuan');
            Route::get('/{id}/export-pengajuan', [PayrollController::class, 'exportPengajuan'])->name('exportPengajuan');
            Route::get('/{id}/export-grand-total', [PayrollController::class, 'exportGrandTotal'])->name('exportGrandTotal');
            Route::get('/{id}/harian', [PayrollController::class, 'showHarian'])->name('harian.show');
            Route::get('/{id}/export-harian', [PayrollController::class, 'exportHarian'])->name('exportHarian');
            Route::post('/{id}/tarik-absensi', [PayrollController::class, 'tarikAbsensi'])->name('tarikAbsensi');
            Route::post('/{id}/sync-all', [PayrollController::class, 'syncAllDetails'])->name('syncAll');
            Route::get('/{id}/export-slip', [PayrollController::class, 'exportSlipGaji'])->name('export.slip');
            Route::put('/detail/{id}', [PayrollController::class, 'updateDetail'])->name('detail.update');
            Route::get('/detail/{id}/koreksi', [PayrollController::class, 'getKoreksiData'])->name('detail.koreksi.get');
            Route::post('/detail/{id}/koreksi', [PayrollController::class, 'saveKoreksi'])->name('detail.koreksi.save');
            Route::put('/{id}/finalize', [PayrollController::class, 'finalize'])->name('finalize');
            Route::post('/{id}/generate-grand-total', [PayrollController::class, 'generateGrandTotal'])->name('generateGrandTotal');
            Route::delete('/{id}', [PayrollController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('borongan')->name('borongan.')->group(function () {
            Route::get('/', [BoronganController::class, 'index'])->name('index');
            Route::get('/create', [BoronganController::class, 'create'])->name('create');
            Route::post('/upload', [BoronganController::class, 'upload'])->name('upload');
            Route::get('/{id}/review', [BoronganController::class, 'review'])->name('review');
            Route::get('/{id}/export-review', [BoronganController::class, 'exportReview'])->name('exportReview');
            Route::get('/{id}/review-detail/{nip}', [BoronganController::class, 'getReviewDetail'])->name('review.detail');
            Route::post('/{id}/update-upah-sistem', [BoronganController::class, 'updateUpahSistem'])->name('update.upah.sistem');
            Route::post('/{id}/add-gram', [BoronganController::class, 'addGram'])->name('add.gram');
            Route::delete('/{id}/gram/{gramId}', [BoronganController::class, 'deleteGram'])->name('delete.gram');
            Route::post('/{id}/bulk-upah-sistem', [BoronganController::class, 'bulkUpdateUpahSistem'])->name('bulkUpahSistem');
            Route::post('/{id}/bulk-training', [BoronganController::class, 'bulkApplyTraining'])->name('bulkTraining');
            Route::post('/{id}/bulk-hapus-kosong', [BoronganController::class, 'bulkHapusKosong'])->name('bulkHapusKosong');
            Route::post('/harian/{harianId}/konfirmasi-kosong', [BoronganController::class, 'konfirmasiTidakMasuk'])->name('konfirmasiKosong');
            Route::delete('/harian/{harianId}/hapus-daftar', [BoronganController::class, 'hapusDariDaftar'])->name('hapusDariDaftar');
            Route::put('/{id}/approve', [BoronganController::class, 'approve'])->name('approve');
            Route::delete('/{id}/undo', [BoronganController::class, 'undo'])->name('undo');
            Route::get('/{id}/rekap', [BoronganController::class, 'rekapIndex'])->name('rekapIndex');
            Route::get('/{id}/export-rekap', [BoronganController::class, 'exportRekap'])->name('exportRekap');
            Route::get('/{id}/detail/{nip}', [BoronganController::class, 'getDetail'])->name('getDetail');
            Route::put('/rekap/{rekapId}', [BoronganController::class, 'updateRekap'])->name('updateRekap');
            Route::delete('/{id}', [BoronganController::class, 'destroy'])->name('destroy');
            Route::post('/mutasi/{logId}/resolve', [BoronganController::class, 'resolveMutasi'])->name('mutasi.resolve');
        });

        Route::middleware(['role:admin,hrd,ga'])->group(function () {
            Route::prefix('pkwt')->name('pkwt.')->group(function () {
                Route::get('/', [PkwtController::class, 'index'])->name('index');
                Route::get('/riwayat', [PkwtController::class, 'riwayat'])->name('riwayat');
                Route::get('/{user}/form', [PkwtController::class, 'form'])->name('form');
                Route::post('/{user}/export', [PkwtController::class, 'export'])->name('export');
                Route::post('/export-bulk', [PkwtController::class, 'exportBulk'])->name('exportBulk');
                Route::get('/download/{pkwt}', [PkwtController::class, 'download'])->name('download');
            });
        });

        Route::middleware(['role:admin'])->group(function () {
            Route::post('/setting/users', [SettingController::class, 'storeUser'])->name('setting.users.store');
            Route::put('/setting/users/{id}', [SettingController::class, 'updateUser'])->name('setting.users.update');
            Route::put('/setting/users/{id}/toggle', [SettingController::class, 'toggleUser'])->name('setting.users.toggle');
            Route::delete('/setting/users/{id}', [SettingController::class, 'destroyUser'])->name('setting.users.destroy');
            Route::get('/setting/backup', [SettingController::class, 'backup'])->name('setting.backup');
        });
    });
});
