<?php

namespace App\Http\Resources\Api\V1\Grades;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EvaluationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'academic_year_id' => $this->academic_year_id,
            'academic_period_id' => $this->academic_period_id,
            'period' => $this->whenLoaded('academicPeriod', fn () => ['id' => $this->academicPeriod?->id, 'name' => $this->academicPeriod?->name]),
            'class_id' => $this->school_class_id,
            'class' => $this->whenLoaded('schoolClass', fn () => ['id' => $this->schoolClass?->id, 'name' => $this->schoolClass?->name]),
            'subject_id' => $this->subject_id,
            'subject' => $this->whenLoaded('subject', fn () => ['id' => $this->subject?->id, 'name' => $this->subject?->name, 'code' => $this->subject?->code]),
            'teacher' => $this->whenLoaded('teacherMembership', fn () => $this->teacherMembership?->user?->only(['id', 'first_name', 'last_name'])),
            'name' => $this->name,
            'type' => $this->type,
            'sequence_number' => $this->sequence_number,
            'scheduled_at' => $this->scheduled_at,
            'maximum_score' => $this->maximum_score,
            'coefficient' => $this->coefficient,
            'status' => $this->status,
            'description' => $this->description,
        ];
    }
}
