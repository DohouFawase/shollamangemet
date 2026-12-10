<?php

namespace App\Http\Controllers\Api\V1\Homework;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Homework\StoreHomeworkRequest;
use App\Http\Requests\Api\V1\Homework\UpdateHomeworkRequest;
use App\Http\Resources\Api\V1\Homework\HomeworkResource;
use App\Http\Resources\Api\V1\Homework\HomeworkSubmissionResource;
use App\Models\Domain\Classes\Models\SchoolClass;
use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Homework\Models\Homework;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Subjects\Models\ClassSubject;
use App\Support\Notifications\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HomeworkController extends Controller
{
    public function index(Request $request, School $school): JsonResponse
    {
        $filters = $request->validate([
            'class_id' => ['sometimes', 'uuid', Rule::exists('school_classes', 'id')->where('school_id', $school->getKey())],
            'subject_id' => ['sometimes', 'uuid', Rule::exists('subjects', 'id')->where('school_id', $school->getKey())],
            'status' => ['sometimes', Rule::in(['draft', 'published', 'archived'])],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);
        $query = $this->schoolHomework($school)->with(['schoolClass', 'subject', 'attachments'])
            ->when(isset($filters['class_id']), fn ($builder) => $builder->where('school_class_id', $filters['class_id']))
            ->when(isset($filters['subject_id']), fn ($builder) => $builder->where('subject_id', $filters['subject_id']))
            ->when(isset($filters['status']), fn ($builder) => $builder->where('status', $filters['status']))
            ->latest();
        $this->restrictTeacherClasses($query, $request);

        return response()->json(HomeworkResource::collection($query->paginate($filters['per_page'] ?? 25))->response()->getData(true));
    }

    public function show(Request $request, School $school, string $homeworkId): JsonResponse
    {
        $homework = $this->schoolHomework($school)->with(['schoolClass', 'subject', 'attachments'])->findOrFail($homeworkId);
        $this->ensureTeacherCanAccess($request, $homework);

        return response()->json(HomeworkResource::make($homework));
    }

    public function store(StoreHomeworkRequest $request, School $school, NotificationService $notifications): JsonResponse
    {
        $data = $request->validated();
        $classSubject = $this->ensureClassSubject($school, $data['school_class_id'], $data['subject_id']);
        $this->ensureTeacherAssignment($request, $classSubject);
        $status = $data['status'] ?? 'draft';
        $homework = Homework::query()->create([
            ...$data, 'school_id' => $school->getKey(), 'status' => $status,
            'published_at' => $status === 'published' ? now() : null,
            'created_by_user_id' => $request->user()->getKey(),
        ]);
        if ($status === 'published') {
            $this->notifyClassParents($homework->load(['schoolClass', 'subject']), $notifications);
        }

        return response()->json(HomeworkResource::make($homework->load(['schoolClass', 'subject', 'attachments'])), 201);
    }

    public function update(UpdateHomeworkRequest $request, School $school, string $homeworkId, NotificationService $notifications): JsonResponse
    {
        $homework = $this->schoolHomework($school)->findOrFail($homeworkId);
        $this->ensureTeacherCanAccess($request, $homework);
        abort_if($homework->status === 'archived', 409, 'Un devoir archivé ne peut pas être modifié.');
        $data = $request->validated();
        $classId = $data['school_class_id'] ?? $homework->school_class_id;
        $subjectId = $data['subject_id'] ?? $homework->subject_id;
        $classSubject = $this->ensureClassSubject($school, $classId, $subjectId);
        $this->ensureTeacherAssignment($request, $classSubject);
        $wasPublished = $homework->status === 'published';
        $status = $data['status'] ?? $homework->status;
        $data['status'] = $status;
        if ($status === 'published' && ! $wasPublished) {
            $data['published_at'] = now();
        }
        $homework->update($data);
        if ($status === 'published' && ! $wasPublished) {
            $this->notifyClassParents($homework->load(['schoolClass', 'subject']), $notifications);
        }

        return response()->json(HomeworkResource::make($homework->refresh()->load(['schoolClass', 'subject', 'attachments'])));
    }

    public function destroy(School $school, string $homeworkId): JsonResponse
    {
        $homework = $this->schoolHomework($school)->findOrFail($homeworkId);
        $homework->update(['status' => 'archived', 'archived_at' => now(), 'allow_submissions' => false]);

        return response()->json(['message' => 'Devoir archivé.']);
    }

    public function uploadAttachments(Request $request, School $school, string $homeworkId): JsonResponse
    {
        $homework = $this->schoolHomework($school)->findOrFail($homeworkId);
        $this->ensureTeacherCanAccess($request, $homework);
        abort_if($homework->status === 'archived', 409, 'Ce devoir est archivé.');
        $data = $request->validate(['files' => ['required', 'array', 'min:1', 'max:10'], 'files.*' => ['required', 'file', 'max:20480', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,jpg,jpeg,png,webp']]);
        foreach ($data['files'] as $file) {
            $path = $file->store("schools/{$school->getKey()}/homework/{$homework->getKey()}", 'local');
            $homework->attachments()->create([
                'uploaded_by_user_id' => $request->user()->getKey(), 'original_name' => Str::limit(basename($file->getClientOriginalName()), 250, ''),
                'file_path' => $path, 'mime_type' => $file->getMimeType(), 'file_size' => $file->getSize(),
            ]);
        }

        return response()->json(HomeworkResource::make($homework->load(['schoolClass', 'subject', 'attachments'])));
    }

    public function downloadAttachment(Request $request, School $school, string $homeworkId, string $attachmentId): StreamedResponse
    {
        $homework = $this->schoolHomework($school)->where('status', '!=', 'archived')->findOrFail($homeworkId);
        $this->ensureTeacherCanAccess($request, $homework);
        $attachment = $homework->attachments()->findOrFail($attachmentId);
        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }

    public function deleteAttachment(Request $request, School $school, string $homeworkId, string $attachmentId): JsonResponse
    {
        $homework = $this->schoolHomework($school)->findOrFail($homeworkId);
        $this->ensureTeacherCanAccess($request, $homework);
        $attachment = $homework->attachments()->findOrFail($attachmentId);
        Storage::disk('local')->delete($attachment->file_path);
        $attachment->delete();

        return response()->json(['message' => 'Pièce jointe supprimée.']);
    }

    public function submissions(Request $request, School $school, string $homeworkId): JsonResponse
    {
        $homework = $this->schoolHomework($school)->findOrFail($homeworkId);
        $this->ensureTeacherCanAccess($request, $homework);
        $submissions = $homework->submissions()->with('enrollment.student')->latest('submitted_at')->paginate(50);

        return response()->json(HomeworkSubmissionResource::collection($submissions)->response()->getData(true));
    }

    public function reviewSubmission(Request $request, School $school, string $homeworkId, string $submissionId): JsonResponse
    {
        $homework = $this->schoolHomework($school)->findOrFail($homeworkId);
        $this->ensureTeacherCanAccess($request, $homework);
        $submission = $homework->submissions()->findOrFail($submissionId);
        $data = $request->validate([
            'completion_status' => ['sometimes', Rule::in(['done', 'not_done'])],
            'teacher_feedback' => ['sometimes', 'nullable', 'string', 'max:4000'],
            'status' => ['sometimes', Rule::in(['reviewed', 'accepted', 'requires_revision'])],
        ]);
        $submission->update([...$data, 'reviewed_by_user_id' => $request->user()->getKey(), 'reviewed_at' => now()]);

        return response()->json(HomeworkSubmissionResource::make($submission->refresh()->load('enrollment.student')));
    }

    private function schoolHomework(School $school)
    {
        return Homework::query()->where('school_id', $school->getKey());
    }

    private function ensureClassSubject(School $school, string $classId, string $subjectId): ClassSubject
    {
        $schoolClass = SchoolClass::query()->where('school_id', $school->getKey())->where('status', 'active')->findOrFail($classId);
        $assignment = ClassSubject::query()->where('school_id', $school->getKey())->where('school_class_id', $schoolClass->getKey())
            ->where('subject_id', $subjectId)->where('status', 'active')->with('teacherMembership')->firstOrFail();

        return $assignment;
    }

    private function ensureTeacherAssignment(Request $request, ClassSubject $assignment): void
    {
        if ($request->user()->hasRole('Teacher')) {
            abort_unless($assignment->teacherMembership?->user_id === $request->user()->getKey()
                && $assignment->teacherMembership?->status === 'active', 403, 'Cette matière n’est pas affectée à votre compte dans cette classe.');
        }
    }

    private function ensureTeacherCanAccess(Request $request, Homework $homework): void
    {
        if ($request->user()->hasRole('Teacher')) {
            $assigned = ClassSubject::query()->where('school_id', $homework->school_id)->where('school_class_id', $homework->school_class_id)
                ->where('subject_id', $homework->subject_id)->where('status', 'active')
                ->whereHas('teacherMembership', fn ($query) => $query->where('user_id', $request->user()->getKey())->where('status', 'active'))->exists();
            abort_unless($assigned, 403);
        }
    }

    private function restrictTeacherClasses($query, Request $request): void
    {
        if ($request->user()->hasRole('Teacher')) {
            $query->whereExists(function ($builder) use ($request): void {
                $builder->selectRaw('1')->from('class_subjects')
                    ->join('school_memberships', 'school_memberships.id', '=', 'class_subjects.teacher_membership_id')
                    ->whereColumn('class_subjects.school_id', 'homework.school_id')
                    ->whereColumn('class_subjects.school_class_id', 'homework.school_class_id')
                    ->whereColumn('class_subjects.subject_id', 'homework.subject_id')
                    ->where('class_subjects.status', 'active')
                    ->where('school_memberships.status', 'active')
                    ->where('school_memberships.user_id', $request->user()->getKey());
            });
        }
    }

    private function notifyClassParents(Homework $homework, NotificationService $notifications): void
    {
        $homework->loadMissing(['schoolClass', 'subject']);
        $enrollments = Enrollment::query()->where('school_id', $homework->school_id)
            ->where('school_class_id', $homework->school_class_id)->where('status', 'active')
            ->with(['student.parentLinks.parentProfile.user', 'student.profile.user'])->get();
        $data = [
            'type' => 'homework_published', 'school_id' => $homework->school_id, 'homework_id' => $homework->getKey(),
            'class_id' => $homework->school_class_id, 'subject' => $homework->subject?->name,
            'title' => $homework->title, 'due_at' => $homework->due_at?->toIso8601String(),
            'message' => 'Un nouveau devoir est disponible pour la classe de votre enfant.',
        ];
        $links = $enrollments->pluck('student.parentLinks')->flatten(1);
        $notifications->notifyParents($links, $homework->school, 'homework', $data, 'homework');
        $students = $enrollments->map(fn ($enrollment) => $enrollment->student?->profile?->user)->filter();
        $notifications->notifyUsers($students, $homework->school, 'homework', $data);
    }
}
