<?php

namespace App\Http\Controllers;

use App\Models\AuthUser;
use App\Models\KpiAssessment;
use App\Models\KpiPeriod;
use App\Models\User;
use App\Services\Kpi\AssessmentExporter;
use App\Services\Kpi\KpiAssessmentPolicy;
use App\Services\Kpi\KpiExportException;
use App\Services\Kpi\ScoreCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KpiReviewController extends Controller
{
    public function __construct(private readonly ScoreCalculator $scoreCalculator)
    {
    }

    public function index(Request $request)
    {
        $this->pengelola();

        $filters = $request->validate([
            'period' => ['nullable', 'integer', 'exists:kpi_periods,id'],
            'status' => ['nullable', Rule::in(['all', 'draft', 'submitted', 'returned', 'final'])],
            'bagian' => ['nullable', 'string', 'max:100'],
            'penilai' => ['nullable', 'regex:/^(user|auth):[1-9][0-9]*$/'],
            'q' => ['nullable', 'string', 'max:100'],
        ], [
            'period.exists' => 'Periode yang dipilih tidak ditemukan.',
            'status.in' => 'Status penilaian tidak valid.',
            'bagian.max' => 'Bagian maksimal 100 karakter.',
            'penilai.regex' => 'Penilai yang dipilih tidak valid.',
            'q.max' => 'Pencarian maksimal 100 karakter.',
        ]);

        $periodes = KpiPeriod::query()
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get();

        $periode = isset($filters['period'])
            ? $periodes->firstWhere('id', (int) $filters['period'])
            : null;
        $periode ??= $periodes->firstWhere('status', 'open') ?? $periodes->first();

        $status = $filters['status'] ?? 'submitted';
        $filters['status'] = $status;
        $ringkasan = [
            'submitted' => 0,
            'returned' => 0,
            'final' => 0,
            'belum' => 0,
        ];
        $bagianList = collect();
        $penilaiList = collect();
        $assessments = null;

        if ($periode) {
            $counts = KpiAssessment::query()
                ->where('period_id', $periode->getKey())
                ->selectRaw(
                    'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as submitted,
                    SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as returned,
                    SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as final',
                    ['submitted', 'returned', 'final']
                )
                ->first();

            $ringkasan = [
                'submitted' => (int) ($counts->submitted ?? 0),
                'returned' => (int) ($counts->returned ?? 0),
                'final' => (int) ($counts->final ?? 0),
                'belum' => User::query()
                    ->where('is_active', 1)
                    ->whereNotNull('kpi_template_id')
                    ->whereNotExists(function ($query) use ($periode) {
                        $query->selectRaw('1')
                            ->from('kpi_assessments as existing_assessments')
                            ->whereColumn('existing_assessments.karyawan_id', 'users.id')
                            ->where('existing_assessments.period_id', $periode->getKey());
                    })
                    ->count(),
            ];

            $bagianList = DB::table('users as u')
                ->join('kpi_assessments as ka', 'ka.karyawan_id', '=', 'u.id')
                ->where('ka.period_id', $periode->getKey())
                ->whereNotNull('u.bagian')
                ->where('u.bagian', '<>', '')
                ->distinct()
                ->orderBy('u.bagian')
                ->pluck('u.bagian');

            $penilaiList = KpiAssessment::query()
                ->where('period_id', $periode->getKey())
                ->with(['atasanUser:id,nama', 'atasanAuth:id,name'])
                ->get(['id', 'atasan_user_id', 'atasan_auth_id'])
                ->map(function (KpiAssessment $assessment): ?array {
                    if ($assessment->atasanUser) {
                        return [
                            'value' => 'user:' . $assessment->atasanUser->getKey(),
                            'label' => $assessment->atasanUser->nama,
                        ];
                    }

                    if ($assessment->atasanAuth) {
                        return [
                            'value' => 'auth:' . $assessment->atasanAuth->getKey(),
                            'label' => $assessment->atasanAuth->name,
                        ];
                    }

                    return null;
                })
                ->filter()
                ->unique('value')
                ->sortBy('label')
                ->values();

            $query = KpiAssessment::query()
                ->where('period_id', $periode->getKey())
                ->with([
                    'karyawan',
                    'template',
                    'atasanUser',
                    'atasanAuth',
                ]);

            if ($status !== 'all') {
                $query->where('status', $status);
            }

            if (! empty($filters['bagian'])) {
                $query->whereHas('karyawan', fn (Builder $builder) => $builder->where('bagian', $filters['bagian']));
            }

            if (! empty($filters['penilai'])) {
                [$jenisPenilai, $penilaiId] = explode(':', $filters['penilai'], 2);
                $query->where(
                    $jenisPenilai === 'user' ? 'atasan_user_id' : 'atasan_auth_id',
                    (int) $penilaiId
                );
            }

            if (! empty($filters['q'])) {
                $search = $filters['q'];
                $query->whereHas('karyawan', function (Builder $builder) use ($search) {
                    $builder->where('nama', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%")
                        ->orWhere('pin', 'like', "%{$search}%");
                });
            }

            $assessments = $query
                ->orderByDesc('submitted_at')
                ->orderByDesc('id')
                ->paginate(15)
                ->withQueryString();
        }

        return view('kpi.review.index', [
            'title' => 'Review KPI',
            'periodes' => $periodes,
            'periode' => $periode,
            'assessments' => $assessments,
            'ringkasan' => $ringkasan,
            'bagianList' => $bagianList,
            'penilaiList' => $penilaiList,
            'filters' => $filters,
        ]);
    }

    public function show(KpiAssessment $assessment)
    {
        $this->pengelola();

        $assessment->load($this->relasiDetail());
        abort_if(! $assessment->template, 404, 'Template penilaian tidak ditemukan.');

        $hasil = $this->scoreCalculator->hitung($assessment);
        $scores = $assessment->scores->keyBy('indicator_id');

        return view('kpi.review.show', [
            'title' => 'Tinjau Penilaian KPI',
            'assessment' => $assessment,
            'karyawan' => $assessment->karyawan,
            'template' => $assessment->template,
            'canReturnForRevision' => KpiAssessmentPolicy::canReturnForRevision(
                $assessment->period?->status ?? '',
                $assessment->status
            ),
            'scores' => $scores,
            'hasil' => $hasil,
            'blokScores' => collect($hasil['per_blok'])->keyBy('id'),
            'skorAkhir' => $assessment->skor_akhir ?? $hasil['skor_akhir'],
            'predikat' => $assessment->predikat ?? $hasil['predikat'],
        ]);
    }

    public function export(KpiAssessment $assessment, AssessmentExporter $exporter)
    {
        $this->pengelola();

        try {
            return $exporter->exportKaryawan($assessment);
        } catch (KpiExportException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    public function exportRekap(Request $request, AssessmentExporter $exporter)
    {
        $this->pengelola();

        $filters = $request->validate([
            'period' => ['nullable', 'integer', 'exists:kpi_periods,id'],
            'status' => ['nullable', Rule::in(['all', 'draft', 'submitted', 'returned', 'final'])],
            'bagian' => ['nullable', 'string', 'max:100'],
            'penilai' => ['nullable', 'regex:/^(user|auth):[1-9][0-9]*$/'],
            'q' => ['nullable', 'string', 'max:100'],
        ], [
            'period.exists' => 'Periode yang dipilih tidak ditemukan.',
            'status.in' => 'Status penilaian tidak valid.',
            'bagian.max' => 'Bagian maksimal 100 karakter.',
            'penilai.regex' => 'Penilai yang dipilih tidak valid.',
            'q.max' => 'Pencarian maksimal 100 karakter.',
        ]);

        $periodes = KpiPeriod::query()
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get();
        $periode = isset($filters['period'])
            ? $periodes->firstWhere('id', (int) $filters['period'])
            : null;
        $periode ??= $periodes->firstWhere('status', 'open') ?? $periodes->first();

        if (! $periode) {
            return back()->with('error', 'Belum ada periode KPI untuk diekspor.');
        }

        $filters['status'] ??= 'submitted';

        try {
            return $exporter->exportRekap($periode, $filters);
        } catch (KpiExportException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    public function finalize(KpiAssessment $assessment)
    {
        $akun = $this->pengelola();
        $result = DB::transaction(function () use ($assessment, $akun): string {
            $locked = KpiAssessment::query()
                ->with($this->relasiDetail())
                ->lockForUpdate()
                ->findOrFail($assessment->getKey());

            if ($locked->status !== 'submitted') {
                return 'changed';
            }

            $hasil = $this->scoreCalculator->hitung($locked);
            if (! $hasil['lengkap'] || $hasil['skor_akhir'] === null) {
                return 'incomplete';
            }

            $locked->update([
                'status' => 'final',
                'skor_akhir' => $hasil['skor_akhir'],
                'predikat' => $hasil['predikat'],
                'finalized_at' => now(),
                'finalized_by' => $akun->getKey(),
            ]);

            return 'finalized';
        });

        if ($result === 'changed') {
            return back()->with('error', 'Status penilaian sudah berubah. Muat ulang halaman sebelum melanjutkan.');
        }

        if ($result === 'incomplete') {
            return back()->with('error', 'Penilaian belum lengkap sehingga tidak dapat difinalisasi.');
        }

        return redirect()
            ->route('kpi.review.show', $assessment)
            ->with('success', 'Penilaian KPI berhasil difinalisasi.');
    }

    public function returnForRevision(Request $request, KpiAssessment $assessment)
    {
        $this->pengelola();
        $periodStatus = KpiPeriod::query()
            ->whereKey($assessment->period_id)
            ->value('status');

        if ($assessment->status === 'submitted' && $periodStatus !== 'open') {
            return back()->with('error', 'Periode KPI ditutup. Buka kembali periode untuk mengembalikan penilaian.');
        }

        $validated = $request->validate([
            'catatan_hrd' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'catatan_hrd.required' => 'Catatan untuk penilai wajib diisi.',
            'catatan_hrd.min' => 'Catatan minimal 10 karakter.',
            'catatan_hrd.max' => 'Catatan maksimal 2.000 karakter.',
        ]);

        $result = DB::transaction(function () use ($assessment, $validated): string {
            $period = KpiPeriod::query()
                ->lockForUpdate()
                ->findOrFail($assessment->period_id);

            $locked = KpiAssessment::query()
                ->lockForUpdate()
                ->findOrFail($assessment->getKey());

            if ($locked->status !== 'submitted') {
                return 'changed';
            }

            if (! KpiAssessmentPolicy::canReturnForRevision($period->status, $locked->status)) {
                return 'period_closed';
            }

            $locked->update([
                'status' => 'returned',
                'catatan_hrd' => $validated['catatan_hrd'],
            ]);

            return 'returned';
        });

        if ($result === 'changed') {
            return back()->with('error', 'Status penilaian sudah berubah. Muat ulang halaman sebelum melanjutkan.');
        }

        if ($result === 'period_closed') {
            return back()->with('error', 'Periode KPI ditutup. Buka kembali periode untuk mengembalikan penilaian.');
        }

        return redirect()
            ->route('kpi.review.show', $assessment)
            ->with('success', 'Penilaian dikembalikan kepada penilai untuk direvisi.');
    }

    private function pengelola(): AuthUser
    {
        $akun = Auth::guard('admin')->user();
        abort_unless($akun instanceof AuthUser && $akun->can('kpi.kelola'), 403);

        return $akun;
    }

    private function relasiDetail(): array
    {
        return [
            'karyawan',
            'period',
            'template.blocks.groups.indicators',
            'template.blocks.indicators',
            'template.indicators',
            'scores.indicator',
            'atasanUser',
            'atasanAuth',
            'finalizedBy',
        ];
    }
}
