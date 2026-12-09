<?php

namespace App\Http\Resources\Api\V1\Subjects;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubjectResource extends JsonResource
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
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'status' => $this->status,
            'levels' => $this->whenLoaded('levelSettings', fn () => $this->levelSettings->map(fn ($setting) => [
                'school_level_id' => $setting->school_level_id,
                'cycle' => $setting->schoolLevel?->cycle,
                'level' => $setting->schoolLevel?->name,
                'coefficient' => $setting->coefficient,
                'maximum_score' => $setting->maximum_score,
                'is_required' => $setting->is_required,
            ])),
            'created_at' => $this->created_at,
        ];
    }
}
