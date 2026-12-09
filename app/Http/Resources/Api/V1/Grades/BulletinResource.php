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
            'published_at' => $this->published_at,
            'download_available' => $this->file_path !== null,
        ];
    }
}
