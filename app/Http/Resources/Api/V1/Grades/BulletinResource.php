<?php

namespace App\Http\Resources\Api\V1\Grades;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BulletinResource extends JsonResource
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
            'academic_year_id' => $this->academic_year_id,
            'academic_period_id' => $this->academic_period_id,
            'enrollment_id' => $this->enrollment_id,
            'student' => $this->whenLoaded('enrollment', fn () => [
                'id' => $this->enrollment?->student?->id,
                'first_name' => $this->enrollment?->student?->first_name,
                'last_name' => $this->enrollment?->student?->last_name,
                'class' => $this->enrollment?->schoolClass?->name,
            ]),
            'status' => $this->status,
            'average' => $this->average,
            'rank' => $this->rank,
            'snapshot' => $this->snapshot,
            'published_at' => $this->published_at,
            'download_available' => $this->status === 'published' && $this->file_path !== null,
        ];
    }
}
