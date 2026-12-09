<?php

namespace App\Http\Resources\Api\V1\Schools;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class SchoolResource extends JsonResource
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
            'name' => $this->name,
            'slug' => $this->slug,
            'status' => $this->status,
            'school_type' => $this->school_type,
            'logo_url' => $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null,
            'phone' => $this->phone,
            'email' => $this->email,
            'website' => $this->website,
            'address' => [
                'line' => $this->address_line,
                'city' => $this->city,
                'commune' => $this->commune,
                'department' => $this->department,
                'country' => $this->country,
            ],
            'director' => ['name' => $this->director_name, 'phone' => $this->director_phone, 'email' => $this->director_email],
            'promoter' => ['name' => $this->promoter_name, 'phone' => $this->promoter_phone, 'email' => $this->promoter_email],
            'archived_at' => $this->archived_at,
            'created_at' => $this->created_at,
        ];
    }
}
