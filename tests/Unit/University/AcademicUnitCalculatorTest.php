<?php

namespace Tests\Unit\University;

use App\Domain\University\Services\AcademicUnitCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class AcademicUnitCalculatorTest extends TestCase
{
    public function test_calculates_weighted_unit_average_and_credits_from_configured_rules(): void
    {
        $result = (new AcademicUnitCalculator)->calculate([
            ['average' => '12.5', 'coefficient' => '2'], ['average' => '15', 'coefficient' => '1'],
        ], '6', [
            'minimum_score' => '0', 'maximum_score' => '20', 'unit_pass_threshold' => '13',
            'rounding_scale' => 2, 'rounding_mode' => 'half_up',
        ]);

        $this->assertSame(['average' => '13.33', 'validated' => true, 'credits_earned' => '6'], $result);
    }

    public function test_rejects_missing_establishment_rules(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new AcademicUnitCalculator)->calculate([['average' => '15', 'coefficient' => '1']], '3', []);
    }

    public function test_rejects_a_non_positive_element_coefficient(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new AcademicUnitCalculator)->calculate([['average' => '15', 'coefficient' => '0']], '3', [
            'minimum_score' => '0', 'maximum_score' => '20', 'unit_pass_threshold' => '10',
            'rounding_scale' => 2, 'rounding_mode' => 'half_up',
        ]);
    }
}
