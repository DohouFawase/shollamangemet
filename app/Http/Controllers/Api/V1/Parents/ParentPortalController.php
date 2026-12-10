<?php

namespace App\Http\Controllers\Api\V1\Parents;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Grades\BulletinResource;
use App\Http\Resources\Api\V1\Grades\GradeResource;
use App\Http\Resources\Api\V1\Homework\ClassJournalEntryResource;
use App\Http\Resources\Api\V1\Homework\HomeworkResource;
use App\Models\Domain\Documents\Models\Document;
use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Finance\Models\PaymentAllocation;
use App\Models\Domain\Grades\Models\Bulletin;
use App\Models\Domain\Homework\Models\ClassJournalEntry;
use App\Models\Domain\Homework\Models\Homework;
use App\Models\Domain\Homework\Models\HomeworkAttachment;
use App\Models\Domain\Parents\Models\ParentStudent;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Students\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ParentPortalController extends Controller
{
    public function children(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        abort_unless($user->tokenCan('parent:portal'), 403);
        $profile = $user->parentProfile;
        abort_unless($profile?->status === 'active', 403);
        $school = $request->attributes->get('current_school');

        return response()->json($profile->studentLinks()
            ->where('parent_students.status', 'active')
            ->whereHas('permissions', fn ($query) => $query->where('school_id', $school->getKey())->where('allowed', true))
            ->whereHas('student.enrollments', fn ($query) => $query
                ->where('school_id', $school->getKey())->where('status', 'active'))
            ->with(['student', 'permissions' => fn ($query) => $query->where('school_id', $school->getKey())])
            ->get()
            ->map(fn (ParentStudent $link) => [
                'id' => $link->student->id,
                'first_name' => $link->student->first_name,
                'last_name' => $link->student->last_name,
                'relationship' => $link->relationship_type,
                'permissions' => $link->permissions->where('allowed', true)->pluck('permission')->values(),
            ]));
    }

    public function resource(Request $request, string $schoolSlug, string $studentId, string $resource): JsonResponse
    {
        [$link, $student, $enrollment, $school] = $this->authorizeChild($request, $studentId, $resource === 'journal' ? 'homework' : $resource);

        $data = match ($resource) {
            'grades' => GradeResource::collection($enrollment->grades()->where('school_id', $school->id)
                ->where('status', 'validated')->with('enrollment.student')->latest('recorded_at')->get()),
            'bulletins' => BulletinResource::collection(
                $enrollment->bulletins()->where('school_id', $school->id)
                    ->where('status', 'published')->whereNotNull('published_at')->latest('published_at')->get(),
            ),
            'attendance' => $enrollment->attendances()->where('school_id', $school->id)->latest('occurred_at')->get(),
            'finance' => PaymentAllocation::query()->where('enrollment_id', $enrollment->id)
                ->whereHas('payment', fn ($query) => $query->where('school_id', $school->id))
                ->with(['payment:id,school_id,reference,amount,currency,status,paid_at', 'fee:id,name,amount,currency,due_at'])
                ->get(),
            'homework' => $this->parentHomework($school, $studentId, $enrollment),
            'journal' => ClassJournalEntryResource::collection(ClassJournalEntry::query()->where('school_id', $school->id)
                ->where('school_class_id', $enrollment->school_class_id)->whereNotNull('published_at')->whereNull('archived_at')
                ->with(['schoolClass', 'subject'])->latest('studied_on')->get()),
            'documents' => Document::query()->where('school_id', $school->id)
                ->where('student_id', $student->id)->where('parent_accessible', true)->where('is_confidential', false)->whereNull('archived_at')
                ->get(['id', 'title', 'created_at']),
            default => abort(404),
        };

        return response()->json($data);
    }

    public function downloadHomeworkAttachment(Request $request, string $schoolSlug, string $studentId, string $homeworkId, string $attachmentId)
    {
        [, , $enrollment, $school] = $this->authorizeChild($request, $studentId, 'homework');
        Homework::query()->where('school_id', $school->id)->where('school_class_id', $enrollment->school_class_id)
            ->where('status', 'published')->whereNull('archived_at')->findOrFail($homeworkId);
        $attachment = HomeworkAttachment::query()->where('homework_id', $homeworkId)->findOrFail($attachmentId);
        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }

    private function parentHomework(School $school, string $studentId, Enrollment $enrollment): array
    {
        $homeworks = Homework::query()->where('school_id', $school->id)
            ->where('school_class_id', $enrollment->school_class_id)
            ->where('status', 'published')->whereNull('archived_at')
            ->with(['schoolClass', 'subject', 'attachments', 'submissions' => fn ($query) => $query->where('enrollment_id', $enrollment->id)])
            ->orderBy('due_at')->get();
        $data = HomeworkResource::collection($homeworks)->resolve();
        foreach ($data as &$homework) {
            foreach ($homework['attachments'] as &$attachment) {
                $attachment['download_url'] = "/api/v1/parent/children/{$studentId}/homework/{$homework['id']}/attachments/{$attachment['id']}/download";
            }
        }

        return $data;
    }

    public function downloadDocument(Request $request, string $schoolSlug, string $studentId, string $documentId)
    {
        [, $student, , $school] = $this->authorizeChild($request, $studentId, 'documents');
        $document = Document::query()->where('school_id', $school->id)
            ->where('student_id', $student->id)->where('parent_accessible', true)->where('is_confidential', false)->whereNull('archived_at')
            ->whereKey($documentId)->firstOrFail();
        abort_unless($document->file_path && Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, basename($document->file_path));
    }

    public function downloadBulletin(Request $request, string $schoolSlug, string $studentId, string $bulletinId)
    {
        [, , $enrollment, $school] = $this->authorizeChild($request, $studentId, 'bulletins');
        $bulletin = Bulletin::query()->where('school_id', $school->id)->where('enrollment_id', $enrollment->id)
            ->where('status', 'published')->whereNotNull('published_at')->whereKey($bulletinId)->firstOrFail();
        abort_unless($bulletin->file_path && Storage::disk('local')->exists($bulletin->file_path), 404);

        return Storage::disk('local')->download($bulletin->file_path, basename($bulletin->file_path));
    }

    /** @return array{ParentStudent, Student, Enrollment, School} */
    private function authorizeChild(Request $request, string $studentId, string $permission): array
    {
        /** @var School $school */
        $school = $request->attributes->get('current_school');
        $user = $request->user('sanctum');
        abort_unless($user->tokenCan('parent:portal'), 403);
        $profile = $user->parentProfile;
        abort_unless($profile?->status === 'active', 403);
        $link = ParentStudent::query()->with(['student', 'permissions' => fn ($query) => $query->where('school_id', $school->getKey())])
            ->where('parent_profile_id', $profile->getKey())
            ->where('student_id', $studentId)
            ->where('status', 'active')
            ->firstOrFail();
        $this->authorize('viewChildResource', [$link, $permission]);

        $student = $link->student;
        $enrollment = Enrollment::query()->where('school_id', $school->id)
            ->where('student_id', $student->id)->where('status', 'active')->firstOrFail();

        return [$link, $student, $enrollment, $school];
    }
}
