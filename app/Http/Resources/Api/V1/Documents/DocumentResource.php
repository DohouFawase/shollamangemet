<?php

namespace App\Http\Resources\Api\V1\Documents;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocumentResource extends JsonResource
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
            'title' => $this->title,
            'category' => $this->category,
            'student_id' => $this->student_id,
            'enrollment_id' => $this->enrollment_id,
            'teacher_membership_id' => $this->teacher_membership_id,
            'original_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'file_size' => $this->file_size,
            'parent_accessible' => $this->parent_accessible,
            'student_accessible' => $this->student_accessible,
            'is_confidential' => $this->is_confidential,
            'archived_at' => $this->archived_at,
            'uploaded_by_user_id' => $this->uploaded_by_user_id,
            'created_at' => $this->created_at,
        ];
    }
}
