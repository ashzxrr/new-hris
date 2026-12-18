<?php

namespace App\Http\Controllers;

use App\Models\AuthUser;
use App\Models\KpiAssessment;
use App\Models\KpiPeriod;
use App\Models\KpiScore;
use App\Models\KpiTemplate;
use App\Models\User;
use App\Services\Kpi\AssessmentExporter;
use App\Services\Kpi\KpiAssessmentPolicy;
use App\Services\Kpi\KpiExportException;
use App\Services\Kpi\ScoreCalculator;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KpiController extends Controller
{
    public function __construct(private readonly ScoreCalculator $scoreCalculator)
    {
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'period' => ['nullable', 'integer', 'exists:kpi_periods,id'],
            'q' => ['nullable', 'string', 'max:100'],
            'bagian' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:belum,draft,submitted,returned,final'],
            'semua' => ['nullable', 'boolean'],
        ], [
            'period.exists' => 'Periode yang dipilih tidak ditemukan.',
            'q.max' => 'Pencarian maksimal 100 karakter.',
            'bagian.max' => 'Bagian maksimal 100 karakter.',
            'status.in' => 'Status filter tidak valid.',
            'semua.boolean' => 'Pilihan semua karyawan tidak valid.',
        ]);

        /** @var AuthUser $akun */
        $akun = Auth::guard('admin')->user();
        $dapatKelola = $akun->can('kpi.kelola');
        $semuaKaryawan = $dapatKelola && $request->boolean('semua');
        $periodes = KpiPeriod::query()
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get();

        $periode = isset($filters['period'])
            ? $periodes->firstWhere('id', (int) $filters['period'])
            : null;
        $periode ??= $periodes->firstWhere('status', 'open') ?? $periodes->first();

        $employees = null;
        $bagianList = collect();
        $ringkasan = [
            'total' => 0,
            'belum' => 0,
            'draft' => 0,
            'submitted' => 0,
            'final' => 0,
        ];

        if ($periode) {
            $baseQuery = $this->queryKaryawan($periode, $akun, $semuaKaryawan);

            $summary = (clone $baseQuery)
                ->select([])
                ->selectRaw(
                    'COUNT(*) as total,
                    SUM(CASE WHEN ka.id IS NULL THEN 1 ELSE 0 END) as belum,
                    SUM(CASE WHEN ka.status = ? THEN 1 ELSE 0 END) as draft,
                    SUM(CASE WHEN ka.status = ? THEN 1 ELSE 0 END) as submitted,
                    SUM(CASE WHEN ka.status = ? THEN 1 ELSE 0 END) as final',
                    ['draft', 'submitted', 'final']
                )
                ->first();

            $ringkasan = [
                'total' => (int) ($summary->total ?? 0),
                'belum' => (int) ($summary->belum ?? 0),
                'draft' => (int) ($summary->draft ?? 0),
                'submitted' => (int) ($summary->submitted ?? 0),
                'final' => (int) ($summary->final ?? 0),
            ];

            $bagianList = (clone $baseQuery)
                ->select('u.bagian')
                ->whereNotNull('u.bagian')
                ->where('u.bagian', '<>', '')
                ->distinct()
                ->orderBy('u.bagian')
                ->pluck('bagian');

            $employeesQuery = clone $baseQuery;
            if (! empty($filters['q'])) {
                $search = $filters['q'];
                $employeesQuery->where(function (Builder $query) use ($search) {
                    $query->where('u.nama', 'like', "%{$search}%")
                        ->orWhere('u.nip', 'like', "%{$search}%")
                        ->orWhere('u.pin', 'like', "%{$search}%");
                });
            }

            if (! empty($filters['bagian'])) {
                $employeesQuery->where('u.bagian', $filters['bagian']);
            }

            if (($filters['status'] ?? null) === 'belum') {
                $employeesQuery->whereNull('ka.id');
            } elseif (! empty($filters['status'])) {
                $employeesQuery->where('ka.status', $filters['status']);
            }

            $employees = $employeesQuery
                ->orderBy('u.nama')
                ->paginate(15)
                ->withQueryString();
        }

        return view('kpi.index', [
            'title' => 'Penilaian KPI',
            'periodes' => $periodes,
            'periode' => $periode,
            'employees' => $employees,
            'bagianList' => $bagianList,
            'ringkasan' => $ringkasan,
            'filters' => $filters,
            'dapatKelola' => $dapatKelola,
            'semuaKaryawan' => $semuaKaryawan,
            'bisaMenilaiBawahan' => $akun->canReviewKpi(),
            'akunKaryawanId' => $akun->karyawan_id,
            'akunId' => $akun->getKey(),
        ]);
    }

    public function nilai(KpiPeriod $period, User $karyawan)
    {
        /** @var AuthUser $akun */
        $akun = Auth::guard('admin')->user();
        $dapatKelola = $akun->can('kpi.kelola');
        $penilaiLangsung = $akun->canReviewKpi() && $this->bawahanLangsung($akun, $karyawan);

        if (! $dapatKelola && ! $penilaiLangsung) {
            abort(403, 'Anda tidak berhak mengakses penilaian karyawan ini.');
        }

        $assessment = KpiAssessment::query()
            ->where('period_id', $period->getKey())
            ->where('karyawan_id', $karyawan->getKey())
            ->with($this->relasiPenilaian())
            ->first();

        $bolehMengisi = $penilaiLangsung
            && (! $assessment || in_array($assessment->status, ['draft', 'returned'], true));

        if ($bolehMengisi && ! KpiAssessmentPolicy::canEditInPeriod($period->status, $assessment?->status)) {
            return $this->kembaliKeDaftar($period, 'Periode KPI belum terbuka. Penilaian hanya dapat diisi saat periode terbuka.');
        }

        if ($bolehMengisi && ! $assessment) {
            $template = $this->loadTemplate($karyawan->kpi_template_id);
            if (! $template) {
                return $this->kembaliKeDaftar($period, 'Template KPI karyawan belum diatur.');
            }

            if ($this->nilaiSkala($template) === []) {
                return $this->kembaliKeDaftar($period, 'Skala pada template KPI belum diatur dengan benar.');
            }

            $assessment = KpiAssessment::query()->firstOrCreate(
                [
                    'period_id' => $period->getKey(),
                    'karyawan_id' => $karyawan->getKey(),
                ],
                [
                    'template_id' => $template->getKey(),
                    'template_versi' => $template->versi,
                    'atasan_user_id' => $karyawan->atasan_id,
                    'atasan_auth_id' => $karyawan->atasan_auth_id,
                    'status' => 'draft',
                ]
            );
        }

        if ($assessment) {
            $assessment->load($this->relasiPenilaian());
            $template = $assessment->template;
        } else {
            $template = $this->loadTemplate($karyawan->kpi_template_id);
        }

        if ($template) {
            $template->loadMissing($this->relasiTemplate());
        }

        if (! $dapatKelola && ! $template) {
            return $this->kembaliKeDaftar($period, 'Template KPI untuk penilaian ini tidak ditemukan.');
        }

        $nilaiSkala = $this->nilaiSkala($template);
        if ($bolehMengisi && $nilaiSkala === []) {
            return $this->kembaliKeDaftar($period, 'Skala pada template KPI belum diatur dengan benar.');
        }

        $scores = $assessment
            ? $assessment->scores->keyBy('indicator_id')
            : collect();

        $hasilHitung = $assessment && $template
            ? $this->scoreCalculator->hitung($assessment)
            : null;
        $sudahDikirim = $assessment && in_array($assessment->status, ['submitted', 'final'], true);
        $skorAkhir = $sudahDikirim
            ? $assessment->skor_akhir
            : ($hasilHitung['skor_akhir'] ?? null);
        $predikat = $sudahDikirim
            ? $assessment->predikat
            : ($hasilHitung['predikat'] ?? null);
        $jumlahIndikator = $template?->indicators->count() ?? 0;
        $jumlahTerisi = $template
            ? $template->indicators->filter(
                fn ($indicator) => ($scores->get($indicator->getKey())?->nilai ?? null) !== null
            )->count()
            : 0;
        $readOnly = ! $bolehMengisi || $sudahDikirim;

        return view('kpi.nilai', [
            'title' => 'Penilaian KPI',
            'periode' => $period,
            'karyawan' => $karyawan,
            'assessment' => $assessment,
            'template' => $template,
            'scores' => $scores,
            'nilaiSkala' => $nilaiSkala,
            'labelSkala' => $template?->skala['label'] ?? [],
            'readOnly' => $readOnly,
            'dapatKelola' => $dapatKelola,
            'penilaiLangsung' => $penilaiLangsung,
            'jumlahIndikator' => $jumlahIndikator,
            'jumlahTerisi' => $jumlahTerisi,
            'skorAkhir' => $skorAkhir,
            'predikat' => $predikat,
            'sementara' => $assessment
                && ! $sudahDikirim
                && $skorAkhir !== null,
        ]);
    }

    public function simpan(Request $request, KpiPeriod $period, User $karyawan)
    {
        $this->simpanPenilaian($request, $period, $karyawan, false);

        return redirect()
            ->route('kpi.nilai', ['period' => $period->getKey(), 'karyawan' => $karyawan->getKey()])
            ->with('success', 'Draft penilaian KPI berhasil disimpan.');
    }

    public function kirim(Request $request, KpiPeriod $period, User $karyawan)
    {
        $this->simpanPenilaian($request, $period, $karyawan, true);

        return redirect()
            ->route('kpi.index', ['period' => $period->getKey()])
            ->with('success', 'Penilaian KPI berhasil dikirim ke HRD.');
    }

    public function export(KpiPeriod $period, User $karyawan, AssessmentExporter $exporter)
    {
        /** @var AuthUser $akun */
        $akun = Auth::guard('admin')->user();
        $dapatKelola = $akun instanceof AuthUser && $akun->can('kpi.kelola');
        abort_unless(
            $dapatKelola || ($akun instanceof AuthUser && $this->bawahanLangsung($akun, $karyawan)),
            403,
            'Hanya penilai langsung atau pengelola KPI yang dapat mengekspor penilaian ini.'
        );

        $assessment = KpiAssessment::query()
            ->where('period_id', $period->getKey())
            ->where('karyawan_id', $karyawan->getKey())
            ->first();

        if (! $assessment) {
            return back()->with('error', 'Penilaian KPI belum tersedia untuk diekspor.');
        }

        try {
            return $exporter->exportKaryawan($assessment);
        } catch (KpiExportException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    private function queryKaryawan(KpiPeriod $periode, AuthUser $akun, bool $semuaKaryawan): Builder
    {
        $query = DB::table('users as u')
            ->leftJoin('kpi_assessments as ka', function ($join) use ($periode) {
                $join->on('ka.karyawan_id', '=', 'u.id')
                    ->where('ka.period_id', '=', $periode->getKey());
            })
            ->leftJoin('kpi_templates as employee_template', 'employee_template.id', '=', 'u.kpi_template_id')
            ->leftJoin('kpi_templates as assessment_template', 'assessment_template.id', '=', 'ka.template_id')
            ->leftJoin('users as assessment_supervisor', 'assessment_supervisor.id', '=', 'ka.atasan_user_id')
            ->leftJoin('auth_users as assessment_auth_supervisor', 'assessment_auth_supervisor.id', '=', 'ka.atasan_auth_id')
            ->leftJoin('users as supervisor', 'supervisor.id', '=', 'u.atasan_id')
            ->leftJoin('auth_users as auth_supervisor', 'auth_supervisor.id', '=', 'u.atasan_auth_id')
            ->where('u.is_active', 1)
            ->select([
                'u.id',
                'u.nama',
                'u.nip',
                'u.pin',
                'u.job_title',
                'u.bagian',
                'u.atasan_id',
                'u.atasan_auth_id',
                'u.kpi_template_id as assigned_template_id',
                'ka.id as assessment_id',
                'ka.status as status_assessment',
                'ka.skor_akhir',
                'ka.predikat',
                'ka.catatan_hrd',
            ])
            ->selectRaw('COALESCE(assessment_template.nama, employee_template.nama) as template_nama')
            ->selectRaw('COALESCE(assessment_supervisor.nama, assessment_auth_supervisor.name, supervisor.nama, auth_supervisor.name) as atasan_nama');

        if (! $semuaKaryawan) {
            $query->where(function (Builder $builder) use ($akun) {
                if ($akun->karyawan_id !== null) {
                    $builder->where(function ($linked) use ($akun) {
                        $linked->where('u.atasan_id', $akun->karyawan_id)
                            ->whereColumn('u.id', '<>', 'u.atasan_id');
                    });
                }

                $builder->orWhere('u.atasan_auth_id', $akun->getKey())
                    ->whereColumn('u.id', '<>', 'u.atasan_id');
            });
        }

        return $query;
    }

    private function bawahanLangsung(AuthUser $akun, User $karyawan): bool
    {
        return User::query()
            ->whereKey($karyawan->getKey())
            ->where('is_active', 1)
            ->where(function ($query) use ($akun) {
                if ($akun->karyawan_id !== null) {
                    $query->where(function ($linked) use ($akun) {
                        $linked->where('atasan_id', $akun->karyawan_id)
                            ->whereColumn('id', '<>', 'atasan_id');
                    });
                }

                $query->orWhere(function ($linkedAuth) use ($akun) {
                    $linkedAuth->where('atasan_auth_id', $akun->getKey())
                        ->whereColumn('id', '<>', 'atasan_id');
                });
            })
            ->exists();
    }

    private function simpanPenilaian(Request $request, KpiPeriod $period, User $karyawan, bool $kirim): void
    {
        /** @var AuthUser $akun */
        $akun = Auth::guard('admin')->user();
        abort_unless(
            $akun->canReviewKpi() && $this->bawahanLangsung($akun, $karyawan),
            403,
            'Hanya penilai langsung yang dapat mengubah penilaian ini.'
        );

        DB::transaction(function () use ($request, $period, $karyawan, $kirim) {
            $lockedPeriod = KpiPeriod::query()
                ->lockForUpdate()
                ->findOrFail($period->getKey());

            if ($lockedPeriod->status !== 'open') {
                throw ValidationException::withMessages([
                    'periode' => 'Periode KPI sudah tidak terbuka. Perubahan penilaian tidak dapat disimpan.',
                ]);
            }

            $assessment = KpiAssessment::query()
                ->where('period_id', $lockedPeriod->getKey())
                ->where('karyawan_id', $karyawan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                in_array($assessment->status, ['draft', 'returned'], true),
                403,
                'Penilaian yang sudah dikirim tidak dapat diubah.'
            );

            $assessment->load($this->relasiPenilaian());
            $template = $assessment->template;
            if (! $template) {
                throw ValidationException::withMessages([
                    'template' => 'Template KPI untuk penilaian ini tidak ditemukan.',
                ]);
            }

            $nilaiSkala = $this->nilaiSkala($template);
            if ($nilaiSkala === []) {
                throw ValidationException::withMessages([
                    'template' => 'Skala pada template KPI belum diatur dengan benar.',
                ]);
            }

            $scores = $this->validasiScores($request, $template->indicators, $nilaiSkala);
            $this->upsertScores($assessment, $scores);

            if (! $kirim) {
                return;
            }

            $assessment->unsetRelation('scores');
            $assessment->load('scores');
            $hasil = $this->scoreCalculator->hitung($assessment);

            if (! $hasil['lengkap']) {
                $scoresTersimpan = $assessment->scores->keyBy('indicator_id');
                $errors = [];

                foreach ($template->indicators as $indicator) {
                    $score = $scoresTersimpan->get($indicator->getKey());
                    if ($score === null || $score->nilai === null) {
                        $errors["scores.{$indicator->getKey()}.nilai"] =
                            "Nilai untuk indikator \"{$indicator->nama}\" wajib dipilih sebelum dikirim.";
                    }
                }

                throw ValidationException::withMessages($errors);
            }

            $assessment->update([
                'status' => 'submitted',
                'submitted_at' => now(),
                'skor_akhir' => $hasil['skor_akhir'],
                'predikat' => $hasil['predikat'],
            ]);
        });
    }

    private function validasiScores(Request $request, $indicators, array $nilaiSkala): array
    {
        $request->validate([
            'scores' => ['sometimes', 'array'],
        ], [
            'scores.array' => 'Format nilai penilaian tidak valid.',
        ]);

        $allowedIds = array_fill_keys(
            $indicators->map(fn ($indicator) => (string) $indicator->getKey())->all(),
            true
        );
        $scoresInput = $request->input('scores', []);
        $request->merge([
            'scores' => array_intersect_key($scoresInput, $allowedIds),
        ]);

        $allowedValues = array_map('strval', $nilaiSkala);
        $rules = ['scores' => ['sometimes', 'array']];
        $messages = [
            'scores.*.array' => 'Format nilai indikator tidak valid.',
            'scores.*.nilai.in' => 'Nilai indikator tidak sesuai dengan skala template.',
            'scores.*.catatan.string' => 'Catatan indikator harus berupa teks.',
            'scores.*.catatan.max' => 'Catatan indikator maksimal 255 karakter.',
        ];

        foreach ($indicators as $indicator) {
            $base = "scores.{$indicator->getKey()}";
            $rules[$base] = ['sometimes', 'array'];
            $rules["{$base}.nilai"] = ['nullable', Rule::in($allowedValues)];
            $rules["{$base}.catatan"] = ['nullable', 'string', 'max:255'];
        }

        return $request->validate($rules, $messages)['scores'] ?? [];
    }

    private function upsertScores(KpiAssessment $assessment, array $scores): void
    {
        $now = now();
        $rows = [];

        foreach ($scores as $indicatorId => $score) {
            $nilai = $score['nilai'] ?? null;
            if ($nilai === null || $nilai === '') {
                continue;
            }

            $rows[] = [
                'assessment_id' => $assessment->getKey(),
                'indicator_id' => $indicatorId,
                'nilai' => $nilai,
                'catatan' => $score['catatan'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            KpiScore::query()->upsert(
                $rows,
                ['assessment_id', 'indicator_id'],
                ['nilai', 'catatan', 'updated_at']
            );
        }
    }

    private function loadTemplate(int|string|null $templateId): ?KpiTemplate
    {
        if ($templateId === null) {
            return null;
        }

        return KpiTemplate::query()
            ->with($this->relasiTemplate())
            ->find($templateId);
    }

    private function relasiTemplate(): array
    {
        return [
            'blocks.groups.indicators',
            'blocks.indicators',
            'indicators',
        ];
    }

    private function relasiPenilaian(): array
    {
        return [
            'template.blocks.groups.indicators',
            'template.blocks.indicators',
            'template.indicators',
            'scores',
        ];
    }

    private function nilaiSkala(?KpiTemplate $template): array
    {
        $values = $template?->skala['nilai'] ?? [];

        return is_array($values) ? $values : [];
    }

    private function kembaliKeDaftar(KpiPeriod $period, string $message)
    {
        return redirect()->route('kpi.index', ['period' => $period->getKey()])->with('error', $message);
    }
}
