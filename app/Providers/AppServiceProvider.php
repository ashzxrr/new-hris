<?php

namespace App\Providers;

use App\Models\AuthUser;
use App\Models\KpiAssessment;
use App\Models\KpiPeriod;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\Services\FingerprintService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $rolesPengelolaKpi = ['admin', 'hrd'];

        Gate::define('arsip-dokumen.akses', fn ($akun): bool => $akun instanceof AuthUser
            && in_array($akun->role, config('arsip_dokumen.access_roles', []), true));

        Gate::define('kpi.kelola', fn ($akun): bool => $akun instanceof AuthUser
            && in_array($akun->role, $rolesPengelolaKpi, true));

        Gate::define('kpi.akses', function ($akun) use ($rolesPengelolaKpi): bool {
            if (! $akun instanceof AuthUser || ! $akun->is_active) {
                return false;
            }

            if (in_array($akun->role, $rolesPengelolaKpi, true)) {
                return true;
            }

            if ($akun->role !== 'penilai') {
                return false;
            }

            if ($akun->karyawan_id !== null) {
                $linkedSupervisor = User::query()
                    ->whereKey($akun->karyawan_id)
                    ->where('is_active', 1)
                    ->exists();

                return $linkedSupervisor && User::query()
                    ->where('is_active', 1)
                    ->where('atasan_id', $akun->karyawan_id)
                    ->whereColumn('id', '<>', 'atasan_id')
                    ->exists();
            }

            return User::query()
                ->where('is_active', 1)
                ->where('atasan_auth_id', $akun->getKey())
                ->whereColumn('id', '<>', 'atasan_id')
                ->exists();
        });

        View::composer('layouts.app', function ($view): void {
            $reviewCount = 0;
            $akun = Auth::guard('admin')->user();

            if ($akun?->can('kpi.kelola')) {
                $reviewCount = Cache::remember('kpi.sidebar.review_count', 60, function (): int {
                    $periodId = KpiPeriod::query()
                        ->where('status', 'open')
                        ->orderByDesc('tanggal_mulai')
                        ->orderByDesc('id')
                        ->value('id');

                    if ($periodId === null) {
                        return 0;
                    }

                    return KpiAssessment::query()
                        ->where('status', 'submitted')
                        ->where('period_id', $periodId)
                        ->count();
                });
            }

            $view->with('kpiReviewCount', $reviewCount);
        });
    }
}
