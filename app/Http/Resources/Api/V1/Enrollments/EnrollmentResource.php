<?php

namespace App\Http\Resources\Api\V1\Enrollments;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnrollmentResource extends JsonResource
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
            'enrollment_number' => $this->enrollment_number,
            'school_id' => $this->school_id,
            'student' => $this->whenLoaded('student', fn () => [
                'id' => $this->student?->id,
                'first_name' => $this->student?->first_name,
                'last_name' => $this->student?->last_name,
            ]),
            'academic_year' => $this->whenLoaded('academicYear', fn () => $this->academicYear?->name),
            'school_class' => $this->whenLoaded('schoolClass', fn () => $this->schoolClass?->name),
            'status' => $this->status,
            'started_at' => $this->started_at,
            'ended_at' => $this->ended_at,
            'rejection_reason' => $this->rejection_reason,
            'departure_reason' => $this->departure_reason,
            'transferred_to_school' => $this->transferred_to_school,
            'registration_fee' => [
                'amount' => $this->registration_fee_amount,
                'currency' => $this->registration_fee_currency,
                'status' => $this->registration_fee_status,
            ],
            'reviewed_at' => $this->reviewed_at,
        ];
    }
}
