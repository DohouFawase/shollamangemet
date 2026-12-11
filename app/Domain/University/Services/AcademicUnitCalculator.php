<?php

namespace App\Domain\University\Services;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

final class AcademicUnitCalculator
{
    /**
     * @param  array<int, array{average: string, coefficient: string}>  $elements
     * @param  array{minimum_score: string, maximum_score: string, unit_pass_threshold: string, rounding_scale: int, rounding_mode: string}  $rules
     * @return array{average: string, validated: bool, credits_earned: string}
     */
    public function calculate(array $elements, string $credits, array $rules): array
    {
        foreach (['minimum_score', 'maximum_score', 'unit_pass_threshold', 'rounding_scale', 'rounding_mode'] as $key) {
            if (! array_key_exists($key, $rules)) {
                throw new InvalidArgumentException("La règle {$key} doit être configurée.");
            }
        }
        if ($elements === []) {
            throw new InvalidArgumentException('Une UE doit contenir au moins un ECUE évalué.');
        }
        if (! in_array($rules['rounding_mode'], ['half_up', 'half_down', 'up', 'down'], true)) {
            throw new InvalidArgumentException('Le mode d’arrondi configuré est invalide.');
        }

        $weightedSum = BigDecimal::zero();
        $coefficientTotal = BigDecimal::zero();
        foreach ($elements as $element) {
            $average = BigDecimal::of($element['average']);
            $coefficient = BigDecimal::of($element['coefficient']);
            if ($coefficient->isLessThanOrEqualTo(0)) {
                throw new InvalidArgumentException('Le coefficient d’un ECUE doit être positif.');
            }
            if ($average->isLessThan(BigDecimal::of($rules['minimum_score'])) || $average->isGreaterThan(BigDecimal::of($rules['maximum_score']))) {
                throw new InvalidArgumentException('Une moyenne ECUE est hors de l’échelle configurée.');
            }
            $weightedSum = $weightedSum->plus($average->multipliedBy($coefficient));
            $coefficientTotal = $coefficientTotal->plus($coefficient);
        }

        $mode = match ($rules['rounding_mode']) {
            'half_up' => RoundingMode::HalfUp, 'half_down' => RoundingMode::HalfDown,
            'up' => RoundingMode::Ceiling, 'down' => RoundingMode::Floor,
        };
        $average = $weightedSum->dividedBy($coefficientTotal, $rules['rounding_scale'], $mode);
        $validated = $average->isGreaterThanOrEqualTo(BigDecimal::of($rules['unit_pass_threshold']));

        return [
            'average' => (string) $average,
            'validated' => $validated,
            'credits_earned' => $validated ? (string) BigDecimal::of($credits) : '0',
        ];
    }
}
