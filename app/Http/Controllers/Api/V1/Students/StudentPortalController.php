<?php

namespace App\Http\Controllers\Api\V1\Students;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Homework\MarkHomeworkCompletionRequest;
use App\Http\Requests\Api\V1\Homework\SubmitStudentHomeworkRequest;
use App\Http\Resources\Api\V1\Grades\BulletinResource;
use App\Http\Resources\Api\V1\Grades\GradeResource;
use App\Http\Resources\Api\V1\Homework\ClassJournalEntryResource;
use App\Http\Resources\Api\V1\Homework\HomeworkResource;
use App\Http\Resources\Api\V1\Students\StudentResource;
use App\Models\Domain\Documents\Models\Document;
use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Grades\Models\Bulletin;
use App\Models\Domain\Homework\Models\ClassJournalEntry;
use App\Models\Domain\Homework\Models\Homework;
use App\Models\Domain\Homework\Models\HomeworkAttachment;
use App\Models\Domain\Homework\Models\HomeworkSubmission;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Students\Models\Student;
use App\Models\Domain\Timetables\Models\Timetable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StudentPortalController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        [$student, $enrollment, $school] = $this->context($request);
        $attendance = $enrollment->attendances()->where('school_id', $school->id);
        $schoolGrades = $enrollment->grades()->where('school_id', $school->id)->where('status', 'validated');
        $schoolBulletins = $enrollment->bulletins()->where('school_id', $school->id);

        return response()->json([
            'student' => StudentResource::make($student->load('profile.user')),
            'school' => ['id' => $school->id, 'name' => $school->name],
            'enrollment' => [
                'id' => $enrollment->id,
                'student_identifier' => $student->schoolIdentifiers()->where('school_id', $school->id)->value('identifier'),
                'class' => $enrollment->schoolClass?->name,
            ],
            'summary' => [
                'grade_count' => (clone $schoolGrades)->count(),
                'average' => round((float) (clone $schoolGrades)->avg('score'), 2),
                'unread_notifications' => $request->user('sanctum')->unreadNotifications()
                    ->where('data->school_id', $school->id)->count(),
                'absences' => (clone $attendance)->where('status', 'absent')->count(),
                'tardies' => (clone $attendance)->where('status', 'late')->count(),
                'pending_homework' => Homework::query()
                    ->where('school_id', $school->id)
                    ->where('school_class_id', $enrollment->school_class_id)
                    ->where('status', 'published')->whereNull('archived_at')
                    ->whereDoesntHave('submissions', fn ($query) => $query->where('enrollment_id', $enrollment->id)
                        ->where(fn ($submission) => $submission->whereNull('completion_status')->orWhere('completion_status', '!=', 'done')))
                    ->count(),
            ],
            'recent_grades' => GradeResource::collection((clone $schoolGrades)->with('enrollment.student')->latest('recorded_at')->limit(5)->get()),
            'recent_bulletins' => BulletinResource::collection((clone $schoolBulletins)
                ->where('status', 'published')->whereNotNull('published_at')->latest('published_at')->limit(3)->get()),
        ]);
    }

    public function profile(Request $request): JsonResponse
    {
        [$student] = $this->context($request);

        return response()->json(StudentResource::make($student->load('profile.user')));
    }

    public function grades(Request $request): JsonResponse
    {
        [, $enrollment, $school] = $this->context($request);

        return response()->json(GradeResource::collection($enrollment->grades()->where('school_id', $school->id)
            ->where('status', 'validated')->with('enrollment.student')->latest('recorded_at')->get()));
    }

    public function bulletins(Request $request): JsonResponse
    {
        [, $enrollment, $school] = $this->context($request);

        return response()->json(BulletinResource::collection(
            $enrollment->bulletins()->where('school_id', $school->id)
                ->where('status', 'published')->whereNotNull('published_at')->latest('published_at')->get(),
        ));
    }

    public function downloadBulletin(Request $request, string $schoolSlug, string $bulletinId)
    {
        [, $enrollment] = $this->context($request);
        $bulletin = Bulletin::query()->where('school_id', $request->attributes->get('current_school')->id)
            ->where('enrollment_id', $enrollment->id)
            ->where('status', 'published')->whereNotNull('published_at')->whereKey($bulletinId)->firstOrFail();
        abort_unless($bulletin->file_path && Storage::disk('local')->exists($bulletin->file_path), 404);

        return Storage::disk('local')->download($bulletin->file_path, basename($bulletin->file_path));
    }

    public function attendance(Request $request): JsonResponse
    {
        [, $enrollment, $school] = $this->context($request);

        return response()->json($enrollment->attendances()->where('school_id', $school->id)->latest('occurred_at')->get());
    }

    public function timetable(Request $request): JsonResponse
    {
        [, $enrollment, $school] = $this->context($request);
        if ($enrollment->school_class_id === null) {
            return response()->json([]);
        }

        return response()->json(Timetable::query()
            ->where('school_id', $school->id)
            ->where('school_class_id', $enrollment->school_class_id)
            ->where('status', 'published')
            ->with('slots.subject')
            ->get());
    }

    public function homework(Request $request): JsonResponse
    {
        [, $enrollment, $school] = $this->context($request);
        if ($enrollment->school_class_id === null) {
            return response()->json([]);
        }

        return response()->json(HomeworkResource::collection(Homework::query()
            ->where('school_id', $school->id)
            ->where('school_class_id', $enrollment->school_class_id)
            ->where('status', 'published')->whereNull('archived_at')
            ->with(['schoolClass', 'subject', 'attachments'])
            ->with(['submissions' => fn ($query) => $query->where('enrollment_id', $enrollment->id)])
            ->orderBy('due_at')->get()));
    }

    public function markHomeworkCompletion(MarkHomeworkCompletionRequest $request, string $schoolSlug, string $homeworkId): JsonResponse
    {
        [, $enrollment, $school] = $this->context($request);
        $homework = Homework::query()->where('school_id', $school->id)->where('school_class_id', $enrollment->school_class_id)
            ->where('status', 'published')->whereNull('archived_at')->whereKey($homeworkId)->firstOrFail();
        $submission = HomeworkSubmission::query()->firstOrNew(['homework_id' => $homework->id, 'enrollment_id' => $enrollment->id]);
        if (! $submission->exists) {
            $submission->status = 'completion_marked';
        }
        $submission->completion_status = $request->validated('completion_status');
        $submission->completion_note = $request->validated('completion_note');
        $submission->completion_marked_at = now();
        $submission->save();

        return response()->json([
            'homework_id' => $homework->id,
            'completion_status' => $submission->completion_status,
            'marked_at' => $submission->completion_marked_at,
        ]);
    }

    public function journal(Request $request): JsonResponse
    {
        [, $enrollment, $school] = $this->context($request);

        return response()->json(ClassJournalEntryResource::collection(ClassJournalEntry::query()
            ->where('school_id', $school->id)->where('school_class_id', $enrollment->school_class_id)
            ->whereNotNull('published_at')->whereNull('archived_at')->with(['schoolClass', 'subject'])
            ->latest('studied_on')->get()));
    }

    public function downloadHomeworkAttachment(Request $request, string $schoolSlug, string $homeworkId, string $attachmentId)
    {
        [, $enrollment, $school] = $this->context($request);
        Homework::query()->where('school_id', $school->id)->where('school_class_id', $enrollment->school_class_id)
            ->where('status', 'published')->whereNull('archived_at')->findOrFail($homeworkId);
        $attachment = HomeworkAttachment::query()->where('homework_id', $homeworkId)->findOrFail($attachmentId);
        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }

    public function submitHomework(SubmitStudentHomeworkRequest $request, string $schoolSlug, string $homeworkId): JsonResponse
    {
        [, $enrollment, $school] = $this->context($request);
        $homework = Homework::query()
            ->where('school_id', $school->id)
            ->where('school_class_id', $enrollment->school_class_id)
            ->where('status', 'published')->whereNull('archived_at')
            ->whereKey($homeworkId)
            ->firstOrFail();

        abort_unless($school->authSettings->homework_submissions_enabled && $homework->allow_submissions, 403);
        abort_if($homework->due_at !== null && $homework->due_at->isPast(), 422, 'The submission deadline has passed.');

        $submission = $enrollment->homeworkSubmissions()->firstOrNew(['homework_id' => $homework->id]);
        $submission->body = $request->validated('body');
        if ($request->hasFile('file')) {
            if ($submission->file_path) {
                Storage::disk('local')->delete($submission->file_path);
            }
            $submission->file_path = $request->file('file')->store("student-submissions/{$school->id}/{$enrollment->id}", 'local');
        }
        $submission->status = 'submitted';
        $submission->submitted_at = now();
        $submission->completion_status = 'done';
        $submission->completion_marked_at = now();
        $submission->save();

        return response()->json($submission, 201);
    }

    public function documents(Request $request): JsonResponse
    {
        [$student, , $school] = $this->context($request);

        return response()->json(Document::query()
            ->where('school_id', $school->id)
            ->where('student_id', $student->id)
            ->where('student_accessible', true)
            ->where('is_confidential', false)
            ->whereNull('archived_at')
            ->get(['id', 'title', 'created_at']));
    }

    public function downloadDocument(Request $request, string $schoolSlug, string $documentId)
    {
        [$student, , $school] = $this->context($request);
        $document = Document::query()
            ->where('school_id', $school->id)
            ->where('student_id', $student->id)
            ->where('student_accessible', true)
            ->where('is_confidential', false)
            ->whereNull('archived_at')
            ->whereKey($documentId)
            ->firstOrFail();
        abort_unless($document->file_path && Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, basename($document->file_path));
    }

    public function notifications(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');

        $school = $request->attributes->get('current_school');

        return response()->json($user->notifications()->where('data->school_id', $school->id)->latest()->paginate(30));
    }

    private function context(Request $request): array
    {
        /** @var School $school */
        $school = $request->attributes->get('current_school');
        $student = $request->user('sanctum')->studentProfile?->student;
        abort_unless($student instanceof Student, 403, 'An active student profile is required.');
        $this->authorize('viewOwnPortal', $student);

        $enrollment = Enrollment::query()
            ->where('school_id', $school->id)
            ->where('student_id', $student->id)
            ->where('status', 'active')
            ->firstOrFail();

        return [$student, $enrollment, $school];
    }
}
