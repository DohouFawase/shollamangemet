<?php

namespace App\Application\Actions\Grades;

use App\Application\DTOs\Grades\RecordClassGradesData;
use App\Models\Domain\Grades\Models\Evaluation;
use App\Models\Domain\Grades\Models\Grade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RecordClassGradesAction
{
    /** @return array<int, Grade> */
    public function execute(RecordClassGradesData $data): array
    {
        $evaluation = Evaluation::query()->where('school_id', $data->schoolId)->findOrFail($data->evaluationId);
        $saved = [];
        foreach ($data->grades as $row) {
            $markStatus = $row['mark_status'] ?? 'graded';
            $score = $row['score'] ?? null;
            if ($markStatus === 'graded' && $score === null) {
                throw ValidationException::withMessages(['grades' => 'Chaque élève évalué doit avoir une note.']);
            }
            if ($score !== null && (float) $score > (float) $evaluation->maximum_score) {
                throw ValidationException::withMessages(['grades' => "La note ne peut dépasser le barème de {$evaluation->maximum_score}."]);
            }
            if ($markStatus !== 'graded') {
                $score = null;
            }

            $grade = Grade::query()->firstOrNew([
                'school_id' => $data->schoolId,
                'evaluation_id' => $evaluation->getKey(),
                'enrollment_id' => $row['enrollment_id'],
            ]);
            $oldScore = $grade->exists ? $grade->score : null;
            $oldMarkStatus = $grade->exists ? $grade->mark_status : null;
            $grade->fill([
                'score' => $score, 'maximum_score' => $evaluation->maximum_score,
                'mark_status' => $markStatus, 'teacher_comment' => $row['teacher_comment'] ?? null,
                'recorded_at' => now(), 'entered_by_user_id' => $data->userId,
                'status' => 'entered', 'validated_by_user_id' => null, 'validated_at' => null,
            ]);
            $grade->save();
            DB::table('grade_change_audits')->insert([
                'id' => (string) Str::uuid(), 'school_id' => $data->schoolId, 'grade_id' => $grade->getKey(),
                'evaluation_id' => $evaluation->getKey(), 'enrollment_id' => $grade->enrollment_id,
                'old_score' => $oldScore, 'new_score' => $score, 'old_mark_status' => $oldMarkStatus,
                'new_mark_status' => $markStatus, 'changed_by_user_id' => $data->userId,
                'reason' => $data->reason ?? ($grade->wasRecentlyCreated ? 'Saisie initiale' : 'Saisie groupée'),
                'created_at' => now(),
            ]);
            $saved[] = $grade;
        }

        return $saved;
    }
}
