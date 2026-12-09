<?php

namespace App\Http\Resources\Api\V1\Parents;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\Permission\PermissionRegistrar;

class ParentStudentResource extends JsonResource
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
            'student_id' => $this->student_id,
            'student_name' => trim(($this->student?->first_name ?? '').' '.($this->student?->last_name ?? '')),
            'relationship_type' => $this->relationship_type,
            'relationship_details' => $this->relationship_details,
            'is_primary_contact' => $this->is_primary_contact,
            'status' => $this->status,
            'permissions' => $this->permissions
                ->where('school_id', app(PermissionRegistrar::class)->getPermissionsTeamId())
                ->pluck('allowed', 'permission'),
        ];
    }
}
