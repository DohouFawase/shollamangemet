<?php

namespace App\Http\Resources\Api\V1\Grades;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GradeResource extends JsonResource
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
            'enrollment_id' => $this->enrollment_id,
            'student' => $this->whenLoaded('enrollment', fn () => [
                'id' => $this->enrollment?->student?->id,
                'first_name' => $this->enrollment?->student?->first_name,
                'last_name' => $this->enrollment?->student?->last_name,
            ]),
            'evaluation_id' => $this->evaluation_id,
            'score' => $this->score,
            'maximum_score' => $this->maximum_score,
            'mark_status' => $this->mark_status,
            'status' => $this->status,
            'teacher_comment' => $this->teacher_comment,
            'recorded_at' => $this->recorded_at,
            'validated_at' => $this->validated_at,
        ];
    }
}
