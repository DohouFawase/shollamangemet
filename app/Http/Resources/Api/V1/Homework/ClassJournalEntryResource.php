<?php

namespace App\Http\Resources\Api\V1\Homework;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClassJournalEntryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'school_class_id' => $this->school_class_id,
            'school_class' => $this->whenLoaded('schoolClass', fn () => $this->schoolClass?->name),
            'subject_id' => $this->subject_id,
            'subject' => $this->whenLoaded('subject', fn () => $this->subject ? ['id' => $this->subject->id, 'name' => $this->subject->name] : null),
            'studied_on' => $this->studied_on?->toDateString(),
            'lesson' => $this->lesson,
            'observations' => $this->observations,
            'published_at' => $this->published_at,
        ];
    }
}
