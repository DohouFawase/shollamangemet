<?php

namespace App\Http\Resources\Api\V1\Classes;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SchoolClassResource extends JsonResource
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
            'academic_year_id' => $this->academic_year_id,
            'academic_year' => $this->whenLoaded('academicYear', fn () => [
                'name' => $this->academicYear?->name,
                'starts_on' => $this->academicYear?->starts_on?->toDateString(),
                'ends_on' => $this->academicYear?->ends_on?->toDateString(),
            ]),
            'name' => $this->name,
            'level' => $this->whenLoaded('schoolLevel', fn () => $this->schoolLevel ? [
                'id' => $this->schoolLevel->id,
                'cycle' => $this->schoolLevel->cycle,
                'name' => $this->schoolLevel->name,
                'code' => $this->schoolLevel->code,
            ] : ($this->level ? ['name' => $this->level] : null)),
            'capacity' => $this->capacity,
            'teacher_subject_limit' => $this->teacher_subject_limit,
            'students_count' => $this->when(isset($this->students_count), fn () => $this->students_count),
            'responsible_teacher' => $this->whenLoaded('responsibleTeacher', fn () => $this->responsibleTeacher?->user ? [
                'membership_id' => $this->responsibleTeacher->id,
                'user_id' => $this->responsibleTeacher->user->id,
                'name' => $this->responsibleTeacher->user->name,
                'email' => $this->responsibleTeacher->user->email,
            ] : null),
            'room' => $this->whenLoaded('room', fn () => $this->room ? [
                'id' => $this->room->id,
                'name' => $this->room->name,
                'building' => $this->room->building,
            ] : null),
            'status' => $this->status,
            'archived_at' => $this->archived_at,
            'created_at' => $this->created_at,
        ];
    }
}
