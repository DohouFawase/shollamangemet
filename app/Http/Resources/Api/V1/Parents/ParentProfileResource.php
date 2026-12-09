<?php

namespace App\Http\Resources\Api\V1\Parents;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ParentProfileResource extends JsonResource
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
            'user_id' => $this->user_id,
            'name' => $this->whenLoaded('user', fn () => $this->user?->name),
            'email' => $this->whenLoaded('user', fn () => $this->user?->email),
            'phone' => $this->phone,
            'address' => $this->address,
            'profession' => $this->profession,
            'status' => $this->status,
            'portal_enabled' => $this->portal_enabled,
            'children_count' => $this->when(isset($this->children_count), fn () => $this->children_count),
            'created_at' => $this->created_at,
        ];
    }
}
