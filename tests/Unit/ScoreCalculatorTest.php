<?php

namespace Tests\Unit;

use App\Models\KpiAssessment;
use App\Models\KpiBlock;
use App\Models\KpiGroup;
use App\Models\KpiIndicator;
use App\Models\KpiScore;
use App\Models\KpiTemplate;
use App\Services\Kpi\ScoreCalculator;
use Illuminate\Support\Collection;
use Tests\TestCase;

class ScoreCalculatorTest extends TestCase
{
    public function test_model_b_scores_normalize_and_use_group_weights(): void
    {
        $calculator = new ScoreCalculator();

        $allTen = $calculator->hitung($this->assessment('B', 10, [10, 10, 10, 10]));
        $allFive = $calculator->hitung($this->assessment('B', 10, [5, 5, 5, 5]));
        $allOne = $calculator->hitung($this->assessment('B', 10, [1, 1, 1, 1]));

        $this->assertSame(100.0, $allTen['skor_akhir']);
        $this->assertSame(50.0, $allFive['skor_akhir']);
        $this->assertSame(10.0, $allOne['skor_akhir']);
        $this->assertSame('Exceeds / Melebihi', $allTen['predikat']);
        $this->assertSame('Meets / Sesuai', $allFive['predikat']);
        $this->assertSame('Develop / Perlu Dikembangkan', $allOne['predikat']);
        $this->assertTrue($allTen['lengkap']);
    }

    public function test_model_a_scores_normalize_using_indicator_and_block_weights(): void
    {
        $calculator = new ScoreCalculator();

        $allTen = $calculator->hitung($this->assessment('A', 10, [10, 10, 10, 10]));
        $allOne = $calculator->hitung($this->assessment('A', 10, [1, 1, 1, 1]));

        $this->assertSame(100.0, $allTen['skor_akhir']);
        $this->assertSame(10.0, $allOne['skor_akhir']);
        $this->assertSame('Baik Sekali', $allTen['predikat']);
    }

    public function test_partial_scores_are_not_complete(): void
    {
        $result = (new ScoreCalculator())->hitung($this->assessment('B', 10, [10, null, 5, 5]));

        $this->assertFalse($result['lengkap']);
        $this->assertNotNull($result['skor_akhir']);
    }

    public function test_assessment_without_scores_has_no_final_score_or_predicate(): void
    {
        $result = (new ScoreCalculator())->hitung($this->assessment('B', 10, [null, null, null, null]));

        $this->assertNull($result['skor_akhir']);
        $this->assertNull($result['predikat']);
        $this->assertFalse($result['lengkap']);
    }

    public function test_model_b_averages_indicators_before_applying_group_weights(): void
    {
        $result = (new ScoreCalculator())->hitung($this->assessment('B', 10, [10, 1, 1, 1]));

        $this->assertSame(28.0, $result['skor_akhir']);
    }

    /**
     * @param list<int|null> $scores
     */
    private function assessment(string $model, int $maxScale, array $scores): KpiAssessment
    {
        $template = new KpiTemplate();
        $template->forceFill([
            'id' => 1,
            'model' => $model,
            'skala' => ['nilai' => range(1, $maxScale)],
        ]);

        $blocks = [];
        $allIndicators = [];
        $assessmentScores = [];
        $scoreIndex = 0;

        foreach ([['bobot' => 60.0, 'grup' => 40.0], ['bobot' => 40.0, 'grup' => 60.0]] as $blockIndex => $weights) {
            $blockId = $blockIndex + 1;
            $block = new KpiBlock();
            $block->forceFill([
                'id' => $blockId,
                'nama' => "Blok {$blockId}",
                'bobot' => $weights['bobot'],
            ]);

            $groups = [];
            $blockIndicators = [];

            $groupId = ($blockId * 10) + 1;
            $group = new KpiGroup();
            $group->forceFill([
                'id' => $groupId,
                'block_id' => $blockId,
                'nama' => "Grup {$groupId}",
                'bobot' => $weights['grup'],
            ]);

            $indicators = [];

            for ($indicatorIndex = 0; $indicatorIndex < 2; $indicatorIndex++) {
                $indicatorId = ($groupId * 10) + $indicatorIndex + 1;
                $indicator = new KpiIndicator();
                $indicator->forceFill([
                    'id' => $indicatorId,
                    'template_id' => 1,
                    'block_id' => $blockId,
                    'group_id' => $groupId,
                    'bobot' => $model === 'A' ? 50.0 : null,
                ]);

                $indicators[] = $indicator;
                $blockIndicators[] = $indicator;
                $allIndicators[] = $indicator;

                $value = $scores[$scoreIndex] ?? null;
                if ($value !== null) {
                    $score = new KpiScore();
                    $score->forceFill([
                        'assessment_id' => 1,
                        'indicator_id' => $indicatorId,
                        'nilai' => $value,
                    ]);
                    $assessmentScores[] = $score;
                }

                $scoreIndex++;
            }

            $group->setRelation('indicators', new Collection($indicators));
            $groups[] = $group;

            $block->setRelation('groups', new Collection($groups));
            $block->setRelation('indicators', new Collection($blockIndicators));
            $blocks[] = $block;
        }

        $template->setRelation('blocks', new Collection($blocks));
        $template->setRelation('indicators', new Collection($allIndicators));

        $assessment = new KpiAssessment();
        $assessment->forceFill([
            'id' => 1,
            'template_id' => 1,
        ]);
        $assessment->setRelation('template', $template);
        $assessment->setRelation('scores', new Collection($assessmentScores));

        return $assessment;
    }
}
