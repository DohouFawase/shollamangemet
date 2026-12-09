<?php

namespace App\Http\Resources\Api\V1\Homework;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HomeworkSubmissionResource extends JsonResource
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
            'homework_id' => $this->homework_id,
            'enrollment_id' => $this->enrollment_id,
            'student' => $this->whenLoaded('enrollment', fn () => [
                'id' => $this->enrollment?->student?->id,
                'first_name' => $this->enrollment?->student?->first_name,
                'last_name' => $this->enrollment?->student?->last_name,
            ]),
            'body' => $this->body,
            'has_file' => $this->file_path !== null,
            'status' => $this->status,
            'submitted_at' => $this->submitted_at,
            'completion_status' => $this->completion_status,
            'completion_note' => $this->completion_note,
            'completion_marked_at' => $this->completion_marked_at,
            'teacher_feedback' => $this->teacher_feedback,
            'reviewed_at' => $this->reviewed_at,
        ];
    }
}
