<?php

namespace App\Domain\Grades\Services;

use InvalidArgumentException;

/** Pure calculation rules, independent from HTTP and persistence. */
class GradeCalculationEngine
{
    /**
     * @param array<int, array{score?: int|float|string|null, maximum_score?: int|float|string, coefficient?: int|float|string|null, type?: string, sequence_number?: int|null, mark_status?: string}> $grades
     * @param array<string, mixed> $rules
     * @param array<string, mixed> $rounding
     */
    public function subjectAverage(array $grades, array $rules, array $rounding = []): ?float
    {
        $graded = array_values(array_filter($grades, fn (array $grade): bool =>
            ($grade['mark_status'] ?? 'graded') === 'graded' && ($grade['score'] ?? null) !== null
        ));
        if ($graded === []) {
            return null;
        }

        $method = $rules['method'] ?? 'weighted_average';
        $average = match ($method) {
            'simple_average' => $this->weightedAverage(array_map(fn (array $grade): array => ['value' => $this->normalize($grade, $rules), 'weight' => 1], $graded)),
            'weighted_average', 'evaluation_coefficients' => $this->weightedAverage(array_map(fn (array $grade): array => [
                'value' => $this->normalize($grade, $rules), 'weight' => (float) ($grade['coefficient'] ?? 1),
            ], $graded)),
            'grouped' => $this->groupedAverage($graded, $rules),
            default => throw new InvalidArgumentException("Méthode de calcul inconnue : {$method}"),
        };

        return $average === null ? null : $this->round($average, $rounding);
    }

    /**
     * @param array<int, array{average: int|float|string|null, coefficient: int|float|string}> $subjects
     * @param array<string, mixed> $rules
     * @param array<string, mixed> $rounding
     */
    public function generalAverage(array $subjects, array $rules, array $rounding = []): ?float
    {
        $policy = $rules['missing_subject_policy'] ?? 'exclude';
        $hasMissing = count(array_filter($subjects, fn (array $subject): bool => ($subject['average'] ?? null) === null)) > 0;
        if ($hasMissing && $policy === 'require_all') {
            return null;
        }
        $values = [];
        foreach ($subjects as $subject) {
            $average = $subject['average'] ?? null;
            if ($average === null) {
                if ($policy !== 'zero') {
                    continue;
                }
                $average = 0;
            }
            $values[] = ['value' => (float) $average, 'weight' => (float) ($subject['coefficient'] ?? 0)];
        }

        $average = $this->weightedAverage($values);

        return $average === null ? null : $this->round($average, $rounding);
    }

    /**
     * @param array<int, array{average?: int|float|string|null, weight?: int|float|string|null}> $periods
     * @param array<string, mixed> $rules
     * @param array<string, mixed> $rounding
     */
    public function annualAverage(array $periods, array $rules, array $rounding = []): ?float
    {
        $values = [];
        foreach ($periods as $period) {
            if (($period['average'] ?? null) === null || ($period['weight'] ?? null) === null) {
                continue;
            }
            $values[] = ['value' => (float) $period['average'], 'weight' => (float) $period['weight']];
        }
        if (($rules['missing_period_policy'] ?? 'exclude') === 'require_all' && count($values) !== count($periods)) {
            return null;
        }

        $average = $this->weightedAverage($values);

        return $average === null ? null : $this->round($average, $rounding);
    }

    /** @param array<int, array{value: float, weight: float}> $values */
    public function weightedAverage(array $values): ?float
    {
        $weightedPoints = 0.0;
        $weightTotal = 0.0;
        foreach ($values as $item) {
            if ($item['weight'] <= 0) {
                continue;
            }
            $weightedPoints += $item['value'] * $item['weight'];
            $weightTotal += $item['weight'];
        }

        return $weightTotal === 0.0 ? null : $weightedPoints / $weightTotal;
    }

    /** @param array{score?: int|float|string|null, maximum_score?: int|float|string} $grade */
    private function normalize(array $grade, array $rules): float
    {
        $maximum = (float) ($grade['maximum_score'] ?? 0);
        if ($maximum <= 0) {
            throw new InvalidArgumentException('Le barème doit être supérieur à zéro.');
        }

        $referenceScale = (float) ($rules['reference_scale'] ?? 20);
        if ($referenceScale <= 0) {
            throw new InvalidArgumentException('L’échelle de référence doit être supérieure à zéro.');
        }

        return (float) $grade['score'] / $maximum * $referenceScale;
    }

    /** @param array<int, array<string, mixed>> $grades */
    private function groupedAverage(array $grades, array $rules): ?float
    {
        $groups = $rules['groups'] ?? [];
        if ($groups === []) {
            throw new InvalidArgumentException('La méthode groupée requiert au moins un groupe configuré.');
        }
        $groupValues = [];
        foreach ($groups as $group) {
            $members = array_values(array_filter($grades, function (array $grade) use ($group): bool {
                if (! in_array($grade['type'] ?? null, $group['types'] ?? [], true)) {
                    return false;
                }

                return ! isset($group['sequence_numbers']) || in_array($grade['sequence_number'] ?? null, $group['sequence_numbers'], true);
            }));
            if ($members === []) {
                if (($rules['missing_group_policy'] ?? 'exclude') === 'require_all') {
                    return null;
                }
                continue;
            }
            $method = $group['method'] ?? 'simple_average';
            $values = array_map(fn (array $grade): array => [
                'value' => $this->normalize($grade, $rules),
                'weight' => $method === 'weighted_average' ? (float) ($grade['coefficient'] ?? 1) : 1.0,
            ], $members);
            $average = $this->weightedAverage($values);
            if ($average !== null) {
                $groupValues[] = ['value' => $average, 'weight' => (float) ($group['weight'] ?? 1)];
            }
        }

        return $this->weightedAverage($groupValues);
    }

    /** @param array<string, mixed> $rounding */
    private function round(float $value, array $rounding): float
    {
        $precision = (int) ($rounding['decimal_places'] ?? 2);
        $factor = 10 ** $precision;
        $mode = $rounding['mode'] ?? 'half_up';
        $rounded = match ($mode) {
            'half_up' => round($value, $precision, PHP_ROUND_HALF_UP),
            'half_down' => round($value, $precision, PHP_ROUND_HALF_DOWN),
            'up' => ceil($value * $factor) / $factor,
            'down' => floor($value * $factor) / $factor,
            default => throw new InvalidArgumentException("Règle d’arrondi inconnue : {$mode}"),
        };

        return (float) number_format($rounded, $precision, '.', '');
    }
}
