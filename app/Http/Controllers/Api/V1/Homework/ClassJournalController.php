<?php

namespace App\Http\Controllers\Api\V1\Homework;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Homework\StoreClassJournalEntryRequest;
use App\Http\Requests\Api\V1\Homework\UpdateClassJournalEntryRequest;
use App\Http\Resources\Api\V1\Homework\ClassJournalEntryResource;
use App\Models\Domain\Classes\Models\SchoolClass;
use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Homework\Models\ClassJournalEntry;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Subjects\Models\ClassSubject;
use App\Notifications\ClassWorkPublishedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClassJournalController extends Controller
{
    public function index(Request $request, School $school): JsonResponse
    {
        $filters = $request->validate([
            'class_id' => ['sometimes', 'uuid', Rule::exists('school_classes', 'id')->where('school_id', $school->getKey())],
            'subject_id' => ['sometimes', 'uuid', Rule::exists('subjects', 'id')->where('school_id', $school->getKey())],
            'date_from' => ['sometimes', 'date'], 'date_to' => ['sometimes', 'date', 'after_or_equal:date_from'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);
        $query = ClassJournalEntry::query()->where('school_id', $school->getKey())->whereNull('archived_at')
            ->with(['schoolClass', 'subject'])
            ->when(isset($filters['class_id']), fn ($builder) => $builder->where('school_class_id', $filters['class_id']))
            ->when(isset($filters['subject_id']), fn ($builder) => $builder->where('subject_id', $filters['subject_id']))
            ->when(isset($filters['date_from']), fn ($builder) => $builder->whereDate('studied_on', '>=', $filters['date_from']))
            ->when(isset($filters['date_to']), fn ($builder) => $builder->whereDate('studied_on', '<=', $filters['date_to']))
            ->latest('studied_on');
        $this->restrictTeacherEntries($query, $request);

        return response()->json(ClassJournalEntryResource::collection($query->paginate($filters['per_page'] ?? 25))->response()->getData(true));
    }

    public function store(StoreClassJournalEntryRequest $request, School $school): JsonResponse
    {
        $data = $request->validated();
        $classSubject = $this->classSubject($school, $data['school_class_id'], $data['subject_id']);
        $this->ensureTeacherAssignment($request, $classSubject);
        $entry = ClassJournalEntry::query()->create([
            ...$data, 'school_id' => $school->getKey(), 'created_by_user_id' => $request->user()->getKey(), 'published_at' => now(),
        ]);
        $this->notifyClassParents($entry->load(['schoolClass', 'subject']));

        return response()->json(ClassJournalEntryResource::make($entry->load(['schoolClass', 'subject'])), 201);
    }

    public function update(UpdateClassJournalEntryRequest $request, School $school, string $entryId): JsonResponse
    {
        $entry = ClassJournalEntry::query()->where('school_id', $school->getKey())->whereNull('archived_at')->findOrFail($entryId);
        $this->ensureTeacherAssignment($request, $this->classSubject($school, $entry->school_class_id, $entry->subject_id));
        $entry->update($request->validated());

        return response()->json(ClassJournalEntryResource::make($entry->refresh()->load(['schoolClass', 'subject'])));
    }

    public function destroy(School $school, string $entryId): JsonResponse
    {
        $entry = ClassJournalEntry::query()->where('school_id', $school->getKey())->findOrFail($entryId);
        $entry->update(['archived_at' => now()]);

        return response()->json(['message' => 'Entrée du journal archivée.']);
    }

    private function classSubject(School $school, string $classId, string $subjectId): ClassSubject
    {
        SchoolClass::query()->where('school_id', $school->getKey())->where('status', 'active')->findOrFail($classId);

        return ClassSubject::query()->where('school_id', $school->getKey())->where('school_class_id', $classId)
            ->where('subject_id', $subjectId)->where('status', 'active')->with('teacherMembership')->firstOrFail();
    }

    private function ensureTeacherAssignment(Request $request, ClassSubject $assignment): void
    {
        if ($request->user()->hasRole('Teacher')) {
            abort_unless($assignment->teacherMembership?->user_id === $request->user()->getKey()
                && $assignment->teacherMembership?->status === 'active', 403, 'Cette matière n’est pas affectée à votre compte dans cette classe.');
        }
    }

    private function restrictTeacherEntries($query, Request $request): void
    {
        if ($request->user()->hasRole('Teacher')) {
            $query->whereExists(function ($builder) use ($request): void {
                $builder->selectRaw('1')->from('class_subjects')
                    ->join('school_memberships', 'school_memberships.id', '=', 'class_subjects.teacher_membership_id')
                    ->whereColumn('class_subjects.school_id', 'class_journal_entries.school_id')
                    ->whereColumn('class_subjects.school_class_id', 'class_journal_entries.school_class_id')
                    ->whereColumn('class_subjects.subject_id', 'class_journal_entries.subject_id')
                    ->where('class_subjects.status', 'active')
                    ->where('school_memberships.user_id', $request->user()->getKey())
                    ->where('school_memberships.status', 'active');
            });
        }
    }

    private function notifyClassParents(ClassJournalEntry $entry): void
    {
        $entry->loadMissing(['schoolClass', 'subject']);
        $enrollments = Enrollment::query()->where('school_id', $entry->school_id)->where('school_class_id', $entry->school_class_id)
            ->where('status', 'active')->with('student.parentLinks.parentProfile.user')->get();
        $notification = new ClassWorkPublishedNotification([
            'type' => 'lesson_published', 'school_id' => $entry->school_id, 'journal_entry_id' => $entry->getKey(),
            'class_id' => $entry->school_class_id, 'subject' => $entry->subject?->name,
            'lesson' => $entry->lesson, 'studied_on' => $entry->studied_on?->toDateString(),
            'message' => 'Une nouvelle leçon a été publiée pour la classe de votre enfant.',
        ]);
        $notified = [];
        foreach ($enrollments->pluck('student.parentLinks')->flatten(1)->where('status', 'active') as $link) {
            $profile = $link->parentProfile;
            $user = $profile?->user;
            if ($profile?->portal_enabled && $user && $link->allows('homework', $entry->school_id) && ! isset($notified[$user->getKey()])) {
                $user->notify($notification);
                $notified[$user->getKey()] = true;
            }
        }
    }
}
