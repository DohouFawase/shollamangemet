<?php

namespace App\Http\Controllers\Api\V1\Grades;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Grades\UpdateSchoolGradeSettingsRequest;
use App\Models\Domain\Grades\Models\SchoolGradeSetting;
use App\Models\Domain\Schools\Models\School;
use Illuminate\Http\JsonResponse;

class SchoolGradeSettingsController extends Controller
{
    public function show(School $school): JsonResponse
    {
        $settings = SchoolGradeSetting::query()->firstOrCreate(
            ['school_id' => $school->getKey()],
            $this->defaults(),
        );

        return response()->json($settings);
    }

    public function update(UpdateSchoolGradeSettingsRequest $request, School $school): JsonResponse
    {
        $settings = SchoolGradeSetting::query()->firstOrCreate(['school_id' => $school->getKey()], $this->defaults());
        $data = $request->validated();
        if (isset($data['evaluation_types'])) {
            abort_if(count(array_unique(array_column($data['evaluation_types'], 'key'))) !== count($data['evaluation_types']), 422, 'Chaque type d’évaluation doit avoir une clé différente.');
        }
        foreach (['evaluation_counts', 'grading_rules', 'rounding_rules', 'ranking_rules'] as $field) {
            if (isset($data[$field]) && is_array($settings->{$field})) {
                $data[$field] = array_replace_recursive($settings->{$field}, $data[$field]);
            }
        }
        $settings->update($data);

        return response()->json($settings->refresh());
    }

    /** @return array<string, mixed> */
    private function defaults(): array
    {
        return [
            'regime' => 'trimestrial',
            'default_maximum_score' => 20,
            'evaluation_types' => [
                ['key' => 'interrogation', 'label' => 'Interrogation', 'active' => true],
                ['key' => 'devoir_surveille', 'label' => 'Devoir surveillé', 'active' => true],
                ['key' => 'composition', 'label' => 'Composition', 'active' => true],
                ['key' => 'pratique', 'label' => 'Évaluation pratique', 'active' => true],
                ['key' => 'orale', 'label' => 'Évaluation orale', 'active' => true],
                ['key' => 'autre', 'label' => 'Autre', 'active' => true],
            ],
            'evaluation_counts' => [],
            'grading_rules' => ['method' => 'weighted_average', 'reference_scale' => 20, 'missing_subject_policy' => 'exclude', 'missing_period_policy' => 'exclude'],
            'rounding_rules' => ['mode' => 'half_up', 'decimal_places' => 2],
            'ranking_rules' => ['tie_method' => 'competition'],
        ];
    }
}
