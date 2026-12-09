<?php

namespace Tests\Unit\Grades;

use App\Domain\Grades\Services\GradeCalculationEngine;
use App\Domain\Grades\Services\RankingService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GradeCalculationEngineTest extends TestCase
{
    public function test_normalizes_scores_and_calculates_simple_average(): void
    {
        $engine = new GradeCalculationEngine();
        $average = $engine->subjectAverage([
            ['score' => 2, 'maximum_score' => 4],
            ['score' => 15, 'maximum_score' => 20],
        ], ['method' => 'simple_average']);

        self::assertSame(12.5, $average);
    }

    public function test_uses_configured_coefficients_for_weighted_evaluations(): void
    {
        $engine = new GradeCalculationEngine();
        $average = $engine->subjectAverage([
            ['score' => 10, 'maximum_score' => 20, 'coefficient' => 1],
            ['score' => 16, 'maximum_score' => 20, 'coefficient' => 3],
        ], ['method' => 'evaluation_coefficients']);

        self::assertSame(14.5, $average);
    }

    public function test_grouped_average_supports_interrogations_and_homework_groups(): void
    {
        $engine = new GradeCalculationEngine();
        $average = $engine->subjectAverage([
            ['score' => 12, 'maximum_score' => 20, 'type' => 'interrogation'],
            ['score' => 16, 'maximum_score' => 20, 'type' => 'devoir'],
            ['score' => 10, 'maximum_score' => 20, 'type' => 'composition'],
        ], [
            'method' => 'grouped',
            'groups' => [
                ['types' => ['interrogation', 'devoir'], 'weight' => 1],
                ['types' => ['composition'], 'weight' => 2],
            ],
        ]);

        self::assertSame(11.33, $average);
    }

    public function test_general_average_obeys_missing_subject_policy_and_coefficients(): void
    {
        $engine = new GradeCalculationEngine();
        $subjects = [['average' => 12, 'coefficient' => 4], ['average' => 15, 'coefficient' => 2], ['average' => null, 'coefficient' => 1]];

        self::assertSame(13.0, $engine->generalAverage($subjects, ['missing_subject_policy' => 'exclude']));
        self::assertNull($engine->generalAverage($subjects, ['missing_subject_policy' => 'require_all']));
        self::assertSame(11.14, $engine->generalAverage($subjects, ['missing_subject_policy' => 'zero']));
    }

    public function test_annual_average_uses_explicit_unequal_period_weights(): void
    {
        $engine = new GradeCalculationEngine();
        $average = $engine->annualAverage([
            ['average' => 10, 'weight' => 1],
            ['average' => 14, 'weight' => 2],
            ['average' => 18, 'weight' => 3],
        ], []);

        self::assertSame(15.33, $average);
    }

    #[DataProvider('roundingCases')]
    public function test_configurable_rounding(float $value, string $mode, float $expected): void
    {
        $engine = new GradeCalculationEngine();
        self::assertSame($expected, $engine->annualAverage([['average' => $value, 'weight' => 1]], [], ['mode' => $mode, 'decimal_places' => 1]));
    }

    public static function roundingCases(): array
    {
        return [[12.25, 'half_up', 12.3], [12.25, 'half_down', 12.2], [12.21, 'up', 12.3], [12.29, 'down', 12.2]];
    }

    public function test_reference_scale_is_configurable(): void
    {
        $engine = new GradeCalculationEngine();
        self::assertSame(50.0, $engine->subjectAverage([['score' => 5, 'maximum_score' => 10]], ['reference_scale' => 100]));
    }

    public function test_rank_modes_treat_ties_as_configured(): void
    {
        $ranking = new RankingService();
        $rows = [['id' => 'a', 'average' => 18], ['id' => 'b', 'average' => 18], ['id' => 'c', 'average' => 15]];

        self::assertSame(['a' => 1, 'b' => 1, 'c' => 3], $ranking->ranks($rows, ['tie_method' => 'competition']));
        self::assertSame(['a' => 1, 'b' => 1, 'c' => 2], $ranking->ranks($rows, ['tie_method' => 'dense']));
        self::assertSame(['a' => 1, 'b' => 2, 'c' => 3], $ranking->ranks($rows, ['tie_method' => 'ordinal']));
    }
}
