<?php

namespace App\Http\Resources\Api\V1\Attendance;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceResource extends JsonResource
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
            'school_id' => $this->school_id,
            'attendance_date' => $this->attendance_date?->toDateString(),
            'status' => $this->status,
            'occurred_at' => $this->occurred_at,
            'late_minutes' => $this->late_minutes,
            'early_departure_at' => $this->early_departure_at,
            'absence_reason' => $this->absence_reason,
            'note' => $this->note,
            'student' => $this->whenLoaded('enrollment', fn () => [
                'id' => $this->enrollment?->student?->id,
                'first_name' => $this->enrollment?->student?->first_name,
                'last_name' => $this->enrollment?->student?->last_name,
            ]),
            'enrollment_id' => $this->enrollment_id,
            'school_class' => $this->whenLoaded('enrollment', fn () => $this->enrollment?->schoolClass?->name),
            'justification' => [
                'status' => $this->justification_status,
                'review_note' => $this->justification_review_note,
                'reviewed_at' => $this->justification_reviewed_at,
                'document' => $this->whenLoaded('justificationDocument', fn () => $this->justificationDocument ? [
                    'id' => $this->justificationDocument->id,
                    'title' => $this->justificationDocument->title,
                    'category' => $this->justificationDocument->category,
                ] : null),
            ],
        ];
    }
}
