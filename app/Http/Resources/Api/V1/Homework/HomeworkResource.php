<?php

namespace App\Http\Resources\Api\V1\Homework;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HomeworkResource extends JsonResource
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
            'school_class_id' => $this->school_class_id,
            'school_class' => $this->whenLoaded('schoolClass', fn () => $this->schoolClass?->name),
            'subject_id' => $this->subject_id,
            'subject' => $this->whenLoaded('subject', fn () => $this->subject ? ['id' => $this->subject->id, 'name' => $this->subject->name, 'code' => $this->subject->code] : null),
            'title' => $this->title,
            'instructions' => $this->instructions,
            'due_at' => $this->due_at,
            'allow_submissions' => $this->allow_submissions,
            'status' => $this->status,
            'published_at' => $this->published_at,
            'attachments' => $this->whenLoaded('attachments', fn () => $this->attachments->map(fn ($attachment) => [
                'id' => $attachment->id,
                'name' => $attachment->original_name,
                'mime_type' => $attachment->mime_type,
                'size' => $attachment->file_size,
                'download_url' => $this->attachmentUrl($request, $attachment->id),
            ])),
            'submission' => $this->whenLoaded('submissions', fn () => $this->submissions->first() ? [
                'status' => $this->submissions->first()->status,
                'completion_status' => $this->submissions->first()->completion_status,
                'completion_note' => $this->submissions->first()->completion_note,
                'teacher_feedback' => $this->submissions->first()->teacher_feedback,
                'submitted_at' => $this->submissions->first()->submitted_at,
                'completion_marked_at' => $this->submissions->first()->completion_marked_at,
            ] : null),
        ];
    }

    private function attachmentUrl(Request $request, string $attachmentId): string
    {
        $studentId = $request->route('studentId');
        if ($request->user('sanctum')?->parentProfile && $studentId) {
            return "/api/v1/parent/children/{$studentId}/homework/{$this->id}/attachments/{$attachmentId}/download";
        }
        if ($request->user('sanctum')?->studentProfile) {
            return "/api/v1/student/homework/{$this->id}/attachments/{$attachmentId}/download";
        }

        return url("/api/v1/schools/{$this->school_id}/homework/{$this->id}/attachments/{$attachmentId}");
    }
}
