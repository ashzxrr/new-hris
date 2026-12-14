<?php

namespace App\Services\Turnover;

use App\Models\User;
use App\Support\SqlDateExpressions;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class NewEmployeeCohortService
{
    private const RETENTION_DAYS = [1, 3, 7, 14, 30, 60, 90];

    private const MONTH_NAMES = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    public function dashboardData(CarbonImmutable $from, CarbonImmutable $to, string $groupBy): array
    {
        $today = CarbonImmutable::today();
        $threshold = (float) config('turnover.new_employee.early_attrition_threshold', 70);
        $cohorts = $this->cohorts($from, $to, $groupBy, $today, $threshold);
        $retentionCurve = $this->retentionCurve($cohorts);
        $curveByDay = collect($retentionCurve)->keyBy('days');

        return [
            'cohorts' => $cohorts,
            'retention_curve' => $retentionCurve,
            'summary' => [
                'active_new' => User::query()->karyawanBaru()->where('is_active', true)->count(),
                'early_resign_this_month' => $this->earlyResignCountThisMonth($today),
                'retention_h7' => $curveByDay->get(7)['retention'] ?? null,
                'retention_h30' => $curveByDay->get(30)['retention'] ?? null,
            ],
            'monthly_resign_trend' => $this->monthlyResignTrend($from, $to, $today),
            'section_tl_breakdown' => $this->sectionTlBreakdown($from, $to, $today),
            'reason_breakdown' => $this->reasonBreakdown($from, $to, $today),
            'tenure_distribution' => $this->tenureDistribution($from, $to, $today),
            'threshold' => $threshold,
        ];
    }

    public function evaluationsDueThisWeek(): Collection
    {
        $today = CarbonImmutable::today();
        $evaluationDays = config('turnover.new_employee.evaluation_days', [7, 30, 80]);
        $firstStartDate = $today->subDays(max($evaluationDays));
        $lastStartDate = $today->endOfWeek()->subDays(min($evaluationDays));
        $employees = User::query()
            ->where('is_active', true)
            ->whereBetween('tanggal_masuk', [$firstStartDate->toDateString(), $lastStartDate->toDateString()])
            ->orderBy('tanggal_masuk')
            ->orderBy('nama')
            ->get(['id', 'nama', 'bagian', 'tanggal_masuk']);

        $evaluations = [];
        foreach ($employees as $employee) {
            $startDate = CarbonImmutable::parse($employee->tanggal_masuk);

            foreach ($evaluationDays as $day) {
                $dueDate = $startDate->addDays($day);

                if ($dueDate->gte($today) && $dueDate->lte($today->endOfWeek())) {
                    $evaluations[] = [
                        'employee' => $employee,
                        'day' => $day,
                        'due_date' => $dueDate,
                    ];
                }
            }
        }

        usort($evaluations, fn (array $a, array $b): int => [
            $a['due_date']->toDateString(),
            $a['employee']->nama,
        ] <=> [
            $b['due_date']->toDateString(),
            $b['employee']->nama,
        ]);

        return collect($evaluations);
    }

    private function cohorts(
        CarbonImmutable $from,
        CarbonImmutable $to,
        string $groupBy,
        CarbonImmutable $today,
        float $threshold,
    ): array {
        $driver = DB::connection()->getDriverName();
        $startExpression = SqlDateExpressions::cohortStart('tanggal_masuk', $groupBy, $driver);
        $endExpression = SqlDateExpressions::cohortEnd('tanggal_masuk', $groupBy, $driver);
        $activeCondition = $driver === 'pgsql' ? 'is_active IS TRUE' : 'is_active = 1';
        $columns = [
            "{$startExpression} AS cohort_start",
            "MAX({$endExpression}) AS cohort_end",
            'COUNT(*) AS joined_count',
            "SUM(CASE WHEN {$activeCondition} THEN 1 ELSE 0 END) AS active_count",
            'SUM(CASE WHEN tanggal_resign IS NOT NULL THEN 1 ELSE 0 END) AS exited_count',
        ];

        foreach (self::RETENTION_DAYS as $day) {
            $dayAfterStart = SqlDateExpressions::addDays('tanggal_masuk', $day, $driver);
            $columns[] = "SUM(CASE WHEN tanggal_resign IS NULL OR tanggal_resign > {$dayAfterStart} THEN 1 ELSE 0 END) AS retained_h{$day}";
        }

        $rows = DB::table('users')
            ->whereNotNull('tanggal_masuk')
            ->whereBetween('tanggal_masuk', [$from->toDateString(), $to->toDateString()])
            ->selectRaw(implode(', ', $columns))
            ->groupByRaw($startExpression)
            ->orderBy('cohort_start')
            ->get();

        return $rows->map(function (object $row) use ($groupBy, $today, $threshold): array {
            $joined = (int) $row->joined_count;
            $cohortStart = CarbonImmutable::parse($row->cohort_start);
            $cohortEnd = CarbonImmutable::parse($row->cohort_end);
            $retention = [];

            foreach (self::RETENTION_DAYS as $day) {
                $mature = $cohortEnd->addDays($day)->lte($today);
                $retained = (int) $row->{"retained_h{$day}"};
                $retention[$day] = $mature && $joined > 0
                    ? round($retained / $joined * 100, 1)
                    : null;
            }

            $earlyAttrition = collect([1, 7])->contains(
                fn (int $day): bool => $retention[$day] !== null && $retention[$day] < $threshold,
            );

            return [
                'cohort_start' => $cohortStart->toDateString(),
                'cohort_label' => $this->cohortLabel($cohortStart, $cohortEnd, $groupBy),
                'joined' => $joined,
                'active' => (int) $row->active_count,
                'exited' => (int) $row->exited_count,
                'retention' => $retention,
                'early_attrition' => $earlyAttrition,
            ];
        })->all();
    }

    private function retentionCurve(array $cohorts): array
    {
        return collect(self::RETENTION_DAYS)
            ->map(function (int $day) use ($cohorts): array {
                $matureCohorts = collect($cohorts)
                    ->filter(fn (array $cohort): bool => $cohort['retention'][$day] !== null);

                return [
                    'days' => $day,
                    'label' => 'H+'.$day,
                    'retention' => $matureCohorts->isNotEmpty()
                        ? round((float) $matureCohorts->avg(fn (array $cohort): float => $cohort['retention'][$day]), 1)
                        : null,
                ];
            })
            ->all();
    }

    private function earlyResignCountThisMonth(CarbonImmutable $today): int
    {
        return $this->earlyExits()
            ->whereBetween('tanggal_resign', [
                $today->startOfMonth()->toDateString(),
                $today->endOfMonth()->toDateString(),
            ])
            ->whereDate('tanggal_resign', '<=', $today->toDateString())
            ->count();
    }

    private function monthlyResignTrend(
        CarbonImmutable $from,
        CarbonImmutable $to,
        CarbonImmutable $today,
    ): array {
        $driver = DB::connection()->getDriverName();
        $firstMonth = $from->startOfMonth();
        $lastMonth = $today->startOfMonth();
        $queryStart = $firstMonth->toDateString();
        $queryEnd = $today->toDateString();
        $earlyCounts = $this->earlyExits()
            ->whereBetween('tanggal_masuk', [$from->toDateString(), $to->toDateString()])
            ->whereBetween('tanggal_resign', [$queryStart, $queryEnd]);
        $totalCounts = DB::table('users')
            ->whereNotNull('tanggal_resign')
            ->whereBetween('tanggal_resign', [$queryStart, $queryEnd]);

        $earlyByMonth = $this->groupedMonthCounts($earlyCounts, $driver);
        $totalByMonth = $this->groupedMonthCounts($totalCounts, $driver);
        $months = [];

        for ($month = $firstMonth; $month->lte($lastMonth); $month = $month->addMonthNoOverflow()) {
            $key = $month->format('Y-m-01');
            $months[] = [
                'label' => self::MONTH_NAMES[$month->month].' '.$month->year,
                'new_resigns' => (int) ($earlyByMonth[$key] ?? 0),
                'total_resigns' => (int) ($totalByMonth[$key] ?? 0),
            ];
        }

        return $months;
    }

    private function groupedMonthCounts(Builder $query, string $driver): Collection
    {
        $monthExpression = SqlDateExpressions::cohortStart('tanggal_resign', 'month', $driver);

        return $query
            ->selectRaw("{$monthExpression} AS month, COUNT(*) AS total")
            ->groupByRaw($monthExpression)
            ->get()
            ->mapWithKeys(fn (object $row): array => [$row->month => (int) $row->total]);
    }

    private function sectionTlBreakdown(
        CarbonImmutable $from,
        CarbonImmutable $to,
        CarbonImmutable $today,
    ): array {
        $driver = DB::connection()->getDriverName();
        $earlyExit = SqlDateExpressions::threeMonthsAfter('employee.tanggal_masuk', $driver);

        return DB::table('users as employee')
            ->leftJoin('users as team_lead', 'team_lead.id', '=', 'employee.tl_id')
            ->whereNotNull('employee.tanggal_resign')
            ->whereBetween('employee.tanggal_masuk', [$from->toDateString(), $to->toDateString()])
            ->whereDate('employee.tanggal_resign', '<=', $today->toDateString())
            ->whereRaw("employee.tanggal_resign < {$earlyExit}")
            ->selectRaw("COALESCE(NULLIF(TRIM(employee.bagian), ''), 'Belum dicatat') AS bagian")
            ->selectRaw("COALESCE(NULLIF(TRIM(team_lead.nama), ''), 'Belum tercatat') AS tl")
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('employee.bagian', 'employee.tl_id', 'team_lead.nama')
            ->orderByDesc('total')
            ->get()
            ->map(fn (object $row): array => [
                'bagian' => $row->bagian,
                'tl' => $row->tl,
                'total' => (int) $row->total,
            ])
            ->all();
    }

    private function reasonBreakdown(
        CarbonImmutable $from,
        CarbonImmutable $to,
        CarbonImmutable $today,
    ): array {
        $driver = DB::connection()->getDriverName();
        $earlyExit = SqlDateExpressions::threeMonthsAfter('tanggal_masuk', $driver);

        return DB::table('users')
            ->whereNotNull('tanggal_resign')
            ->whereBetween('tanggal_masuk', [$from->toDateString(), $to->toDateString()])
            ->whereDate('tanggal_resign', '<=', $today->toDateString())
            ->whereRaw("tanggal_resign < {$earlyExit}")
            ->selectRaw("COALESCE(NULLIF(TRIM(alasan_resign), ''), 'Belum dicatat') AS reason")
            ->selectRaw('COUNT(*) AS total')
            ->groupByRaw("COALESCE(NULLIF(TRIM(alasan_resign), ''), 'Belum dicatat')")
            ->orderByDesc('total')
            ->get()
            ->map(fn (object $row): array => [
                'reason' => $row->reason,
                'total' => (int) $row->total,
            ])
            ->all();
    }

    private function tenureDistribution(
        CarbonImmutable $from,
        CarbonImmutable $to,
        CarbonImmutable $today,
    ): array {
        $driver = DB::connection()->getDriverName();
        $earlyExit = SqlDateExpressions::threeMonthsAfter('tanggal_masuk', $driver);
        $duration = SqlDateExpressions::dateDifference('tanggal_resign', 'tanggal_masuk', $driver);
        $counts = DB::table('users')
            ->whereNotNull('tanggal_resign')
            ->whereBetween('tanggal_masuk', [$from->toDateString(), $to->toDateString()])
            ->whereDate('tanggal_resign', '<=', $today->toDateString())
            ->whereRaw("tanggal_resign < {$earlyExit}")
            ->selectRaw("SUM(CASE WHEN {$duration} BETWEEN 0 AND 1 THEN 1 ELSE 0 END) AS day_one")
            ->selectRaw("SUM(CASE WHEN {$duration} BETWEEN 2 AND 7 THEN 1 ELSE 0 END) AS through_seven")
            ->selectRaw("SUM(CASE WHEN {$duration} BETWEEN 8 AND 30 THEN 1 ELSE 0 END) AS through_thirty")
            ->selectRaw("SUM(CASE WHEN {$duration} BETWEEN 31 AND 90 THEN 1 ELSE 0 END) AS through_ninety")
            ->first();

        return [
            ['label' => 'Hari ke-1', 'total' => (int) ($counts->day_one ?? 0)],
            ['label' => '2–7 hari', 'total' => (int) ($counts->through_seven ?? 0)],
            ['label' => '8–30 hari', 'total' => (int) ($counts->through_thirty ?? 0)],
            ['label' => '31–90 hari', 'total' => (int) ($counts->through_ninety ?? 0)],
        ];
    }

    private function earlyExits(): Builder
    {
        $driver = DB::connection()->getDriverName();
        $threeMonthsAfterStart = SqlDateExpressions::threeMonthsAfter('tanggal_masuk', $driver);

        return DB::table('users')
            ->whereNotNull('tanggal_masuk')
            ->whereNotNull('tanggal_resign')
            ->whereRaw("tanggal_resign < {$threeMonthsAfterStart}");
    }

    private function cohortLabel(
        CarbonImmutable $start,
        CarbonImmutable $end,
        string $groupBy,
    ): string {
        return match ($groupBy) {
            'day' => $start->format('d/m/Y'),
            'week' => $start->format('d/m/Y').' – '.$end->format('d/m/Y'),
            'month' => $start->format('m/Y'),
        };
    }
}
