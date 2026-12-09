<?php

namespace App\Http\Resources\Api\V1\Teachers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeacherProfileResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'membership_id' => $this->school_membership_id,
            'user' => $this->whenLoaded('schoolMembership', fn () => $this->schoolMembership?->user ? [
                'id' => $this->schoolMembership->user->id,
                'name' => $this->schoolMembership->user->name,
                'email' => $this->schoolMembership->user->email,
            ] : null),
            'phone' => $this->phone,
            'address' => $this->address,
            'qualifications' => $this->qualifications ?? [],
            'specialties' => $this->specialties ?? [],
            'professional_status' => $this->professional_status,
            'hired_on' => $this->hired_on?->toDateString(),
            'left_on' => $this->left_on?->toDateString(),
            'notes' => $this->notes,
            'created_at' => $this->created_at,
        ];
    }
}
