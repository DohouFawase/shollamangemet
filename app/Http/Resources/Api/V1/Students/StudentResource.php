<?php

namespace App\Http\Resources\Api\V1\Students;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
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
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'date_of_birth' => $this->date_of_birth?->toDateString(),
            'gender' => $this->gender,
            'birth_place' => $this->birth_place,
            'photo_available' => $this->photo_path !== null,
            'school_identifier' => $this->whenLoaded('schoolIdentifiers', fn () => $this->schoolIdentifiers->first()?->identifier),
            'status' => $this->whenLoaded('enrollments', fn () => $this->enrollments->first()?->status),
            'class' => $this->whenLoaded('enrollments', fn () => $this->enrollments->first()?->schoolClass?->name),
            'account' => $this->whenLoaded('profile', fn () => [
                'user_id' => $this->profile?->user?->id,
                'email' => $this->profile?->user?->email,
                'status' => $this->profile?->status,
                'must_change_password' => (bool) $this->profile?->user?->must_change_password,
            ]),
        ];
    }
}
