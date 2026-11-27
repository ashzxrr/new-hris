<?php

namespace App\Services\Kpi;

use App\Models\KpiAssessment;
use App\Models\KpiIndicator;
use App\Models\KpiTemplate;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use LogicException;

class ScoreCalculator
{
    /**
     * @return array{
     *     skor_akhir: ?float,
     *     predikat: ?string,
     *     per_blok: list<array{id: int|string|null, nama: string, skor: ?float}>,
     *     per_grup: list<array{id: int|string|null, block_id: int|string|null, nama: string, skor: ?float}>,
     *     lengkap: bool
     * }
     */
    public function hitung(KpiAssessment $assessment): array
    {
        $template = $assessment->template;
        if (! $template instanceof KpiTemplate) {
            throw new InvalidArgumentException('Penilaian KPI harus memiliki template.');
        }

        if (! in_array($template->model, ['A', 'B'], true)) {
            throw new InvalidArgumentException('Model template KPI harus A atau B.');
        }

        $indikators = $template->indicators;
        $nilaiSkala = $template->skala['nilai'] ?? [];
        if (! is_array($nilaiSkala) || $nilaiSkala === []) {
            throw new InvalidArgumentException('Skala template KPI harus memiliki daftar nilai.');
        }

        $nilaiMaksimal = max(array_map('floatval', $nilaiSkala));
        if ($nilaiMaksimal <= 0) {
            throw new InvalidArgumentException('Nilai maksimum skala KPI harus lebih besar dari nol.');
        }

        $skorPerIndikator = $assessment->scores
            ->keyBy('indicator_id')
            ->map(fn ($score) => $score->nilai === null
                ? null
                : ((float) $score->nilai / $nilaiMaksimal) * 100);

        $lengkap = $indikators->every(function (KpiIndicator $indicator) use ($assessment): bool {
            $score = $assessment->scores->firstWhere('indicator_id', $indicator->getKey());

            return $score !== null && $score->nilai !== null;
        });

        $perGrup = [];
        $perBlok = [];
        $nilaiTertimbangAkhir = [];

        foreach ($template->blocks as $block) {
            $nilaiGrupBlok = [];
            $indikatorBlok = $block->indicators;

            foreach ($block->groups as $group) {
                $indikatorGrup = $group->indicators;
                $nilaiGrup = $this->nilaiIndikator(
                    $indikatorGrup,
                    $skorPerIndikator,
                    $template->model === 'A'
                );

                $skorGrup = $template->model === 'B'
                    ? $this->rataRata(array_column($nilaiGrup, 'skor'))
                    : $this->rataRataTertimbang($nilaiGrup);

                $perGrup[] = [
                    'id' => $group->getKey(),
                    'block_id' => $block->getKey(),
                    'nama' => (string) $group->nama,
                    'skor' => $this->bulatkan($skorGrup),
                ];

                if ($template->model === 'B' && $skorGrup !== null && (float) $group->bobot > 0) {
                    $nilaiGrupBlok[] = ['skor' => $skorGrup, 'bobot' => (float) $group->bobot];
                    $nilaiTertimbangAkhir[] = ['skor' => $skorGrup, 'bobot' => (float) $group->bobot];
                }
            }

            if ($template->model === 'A') {
                $nilaiBlok = $this->nilaiIndikator($indikatorBlok, $skorPerIndikator);
                $skorBlok = $this->rataRataTertimbang($nilaiBlok);

                if ($skorBlok !== null && (float) $block->bobot > 0) {
                    $nilaiTertimbangAkhir[] = ['skor' => $skorBlok, 'bobot' => (float) $block->bobot];
                }
            } else {
                $skorBlok = $this->rataRataTertimbang($nilaiGrupBlok);
            }

            $perBlok[] = [
                'id' => $block->getKey(),
                'nama' => (string) $block->nama,
                'skor' => $this->bulatkan($skorBlok),
            ];
        }

        $skorAkhir = $this->rataRataTertimbang($nilaiTertimbangAkhir);
        $skorAkhir = $this->bulatkan($skorAkhir);

        return [
            'skor_akhir' => $skorAkhir,
            'predikat' => $skorAkhir === null ? null : $this->predikat($skorAkhir, $template->model),
            'per_blok' => $perBlok,
            'per_grup' => $perGrup,
            'lengkap' => $lengkap,
        ];
    }

    /**
     * @param iterable<KpiIndicator> $indicators
     * @param Collection<int|string, float|null> $scores
     * @return list<array{skor: float, bobot: float}>
     */
    private function nilaiIndikator(iterable $indicators, Collection $scores, bool $pakaiBobot = true): array
    {
        $values = [];

        foreach ($indicators as $indicator) {
            $score = $scores->get($indicator->getKey());
            if ($score === null) {
                continue;
            }

            $bobot = $pakaiBobot ? $indicator->bobot : 1;
            if ($bobot === null || (float) $bobot <= 0) {
                continue;
            }

            $values[] = [
                'skor' => (float) $score,
                'bobot' => (float) $bobot,
            ];
        }

        return $values;
    }

    /**
     * @param list<float> $scores
     */
    private function rataRata(array $scores): ?float
    {
        return $scores === [] ? null : array_sum($scores) / count($scores);
    }

    /**
     * @param list<array{skor: float, bobot: float}> $values
     */
    private function rataRataTertimbang(array $values): ?float
    {
        $totalBobot = array_sum(array_column($values, 'bobot'));
        if ($totalBobot <= 0) {
            return null;
        }

        $total = array_sum(array_map(
            fn (array $value) => $value['skor'] * $value['bobot'],
            $values
        ));

        return $total / $totalBobot;
    }

    private function bulatkan(?float $score): ?float
    {
        return $score === null ? null : round($score, 2);
    }

    private function predikat(float $score, string $model): string
    {
        foreach (config("kpi.predikat.{$model}", []) as $rule) {
            $minMatches = $rule['min'] === null
                || ($rule['min_inclusive'] ? $score >= $rule['min'] : $score > $rule['min']);
            $maxMatches = $rule['max'] === null
                || ($rule['max_inclusive'] ? $score <= $rule['max'] : $score < $rule['max']);

            if ($minMatches && $maxMatches) {
                return $rule['label'];
            }
        }

        throw new LogicException("Tidak ada predikat KPI untuk skor {$score}.");
    }
}
