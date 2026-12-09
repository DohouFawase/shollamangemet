<?php

namespace App\Domain\Grades\Services;

class RankingService
{
    /**
     * @param array<int, array{id: string, average: int|float|string|null}> $rows
     * @param array<string, mixed> $rules
     * @return array<string, int|null>
     */
    public function ranks(array $rows, array $rules = []): array
    {
        $eligible = array_values(array_filter($rows, fn (array $row): bool => $row['average'] !== null));
        usort($eligible, function (array $left, array $right): int {
            $comparison = (float) $right['average'] <=> (float) $left['average'];

            return $comparison !== 0 ? $comparison : strcmp($left['id'], $right['id']);
        });
        $method = $rules['tie_method'] ?? 'competition';
        $ranks = [];
        $previousAverage = null;
        $previousRank = 0;
        $denseRank = 0;
        foreach ($eligible as $index => $row) {
            $average = (float) $row['average'];
            if ($previousAverage === null || $average !== $previousAverage) {
                $denseRank++;
                $previousRank = $method === 'dense' ? $denseRank : $index + 1;
                $previousAverage = $average;
            } elseif ($method === 'ordinal') {
                $previousRank = $index + 1;
            }
            $ranks[$row['id']] = $previousRank;
        }
        foreach ($rows as $row) {
            $ranks[$row['id']] ??= null;
        }

        return $ranks;
    }
}
