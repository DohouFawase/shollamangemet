<?php

namespace App\Http\Controllers\Api\V1\Students;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Students\StudentResource;
use App\Models\Domain\Documents\Models\Document;
use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Parents\Models\ParentStudent;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Students\Models\Student;
use App\Models\Domain\Students\Models\StudentIdentifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index(Request $request, School $school): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:100'],
            'class_id' => ['sometimes', 'uuid', Rule::exists('school_classes', 'id')->where('school_id', $school->getKey())],
            'level_id' => ['sometimes', 'uuid', Rule::exists('school_levels', 'id')->where('school_id', $school->getKey())],
            'academic_year_id' => ['sometimes', 'uuid', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'gender' => ['sometimes', Rule::in(['female', 'male', 'other', 'undisclosed'])],
            'status' => ['sometimes', Rule::in(['active', 'suspended', 'completed', 'archived'])],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);
        $students = Student::query()
            ->whereHas('enrollments', fn ($query) => $query->where('school_id', $school->getKey()))
            ->with(['profile.user', 'schoolIdentifiers' => fn ($query) => $query->where('school_id', $school->getKey()), 'enrollments' => fn ($query) => $query
                ->where('school_id', $school->getKey())->when(isset($filters['academic_year_id']), fn ($q) => $q->where('academic_year_id', $filters['academic_year_id']))
                ->when(isset($filters['class_id']), fn ($q) => $q->where('school_class_id', $filters['class_id']))
                ->when(isset($filters['level_id']), fn ($q) => $q->whereHas('schoolClass', fn ($c) => $c->where('school_level_id', $filters['level_id'])))
                ->when(isset($filters['status']), fn ($q) => $q->where('status', $filters['status']))
                ->with('schoolClass')])
            ->when(isset($filters['gender']), fn ($query) => $query->where('gender', $filters['gender']))
            ->when(isset($filters['search']), function ($query) use ($filters, $school): void {
                $term = '%'.$filters['search'].'%';
                $query->where(function ($search) use ($term, $school): void {
                    $search->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                        ->orWhereHas('schoolIdentifiers', fn ($identifier) => $identifier->where('school_id', $school->getKey())->where('identifier', 'like', $term))
                        ->orWhereHas('profile.user', fn ($user) => $user->where('email', 'like', $term));
                });
            })
            ->whereHas('enrollments', fn ($query) => $query->where('school_id', $school->getKey())
                ->when(isset($filters['academic_year_id']), fn ($q) => $q->where('academic_year_id', $filters['academic_year_id']))
                ->when(isset($filters['class_id']), fn ($q) => $q->where('school_class_id', $filters['class_id']))
                ->when(isset($filters['level_id']), fn ($q) => $q->whereHas('schoolClass', fn ($c) => $c->where('school_level_id', $filters['level_id'])))
                ->when(isset($filters['status']), fn ($q) => $q->where('status', $filters['status'])))
            ->orderBy('last_name')->orderBy('first_name')
            ->paginate($filters['per_page'] ?? 25);

        return response()->json(StudentResource::collection($students)->response()->getData(true));
    }

    public function show(School $school, string $studentId): JsonResponse
    {
        $student = $this->studentQuery($school)->with([
            'profile.user',
            'schoolIdentifiers' => fn ($query) => $query->where('school_id', $school->getKey()),
            'enrollments' => fn ($query) => $query->where('school_id', $school->getKey())->with(['schoolClass', 'academicYear']),
            'parentLinks.parentProfile.user',
        ])->findOrFail($studentId);

        return response()->json([
            'student' => StudentResource::make($student),
            'school_identifier' => $student->schoolIdentifiers->first()?->identifier,
            'enrollments' => $student->enrollments->map(fn ($enrollment) => [
                'id' => $enrollment->id,
                'academic_year' => $enrollment->academicYear?->name,
                'class' => $enrollment->schoolClass?->name,
                'status' => $enrollment->status,
                'started_at' => $enrollment->started_at,
                'ended_at' => $enrollment->ended_at,
            ]),
            'parents' => $student->parentLinks->where('status', 'active')->map(fn (ParentStudent $link) => [
                'link_id' => $link->id,
                'name' => $link->parentProfile?->user?->name,
                'email' => $link->parentProfile?->user?->email,
                'relationship' => $link->relationship_type,
                'is_primary_contact' => $link->is_primary_contact,
            ])->values(),
        ]);
    }

    public function update(Request $request, School $school, string $studentId): JsonResponse
    {
        $student = $this->studentQuery($school)->with('profile.user')->findOrFail($studentId);
        $data = $request->validate([
            'first_name' => ['sometimes', 'required', 'string', 'max:100'],
            'last_name' => ['sometimes', 'required', 'string', 'max:100'],
            'date_of_birth' => ['sometimes', 'nullable', 'date', 'before:today'],
            'gender' => ['sometimes', 'nullable', Rule::in(['female', 'male', 'other', 'undisclosed'])],
            'birth_place' => ['sometimes', 'nullable', 'string', 'max:150'],
            'email' => ['sometimes', 'required', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($student->profile?->user_id)],
            'photo' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
        $userData = collect($data)->only(['email'])->all();
        if (isset($data['email']) && $data['email'] !== $student->profile?->user?->email) {
            $userData['email_verified_at'] = null;
        }
        $studentData = collect($data)->except(['email', 'photo'])->all();
        if ($request->hasFile('photo')) {
            if ($student->photo_path !== null) {
                Storage::disk('local')->delete($student->photo_path);
            }
            $studentData['photo_path'] = $request->file('photo')->store('students/'.$student->getKey().'/photo', 'local');
        }
        $student->update($studentData);
        if ($userData !== []) {
            $student->profile?->user()->update($userData);
        }

        return response()->json(StudentResource::make($this->studentQuery($school)->with(['profile.user', 'schoolIdentifiers' => fn ($q) => $q->where('school_id', $school->getKey())])->findOrFail($studentId)));
    }

    public function archive(School $school, string $studentId): JsonResponse
    {
        $student = $this->studentQuery($school)->findOrFail($studentId);
        $student->enrollments()->where('school_id', $school->getKey())->whereIn('status', ['active', 'suspended'])->update([
            'status' => 'archived', 'ended_at' => now(), 'archived_at' => now(),
        ]);
        StudentIdentifier::query()->where('school_id', $school->getKey())->where('student_id', $student->getKey())->update(['is_active' => false]);

        return response()->json(['message' => 'Dossier archivé pour cet établissement.']);
    }

    public function history(School $school, string $studentId): JsonResponse
    {
        $student = $this->studentQuery($school)->findOrFail($studentId);
        $enrollments = $student->enrollments()->where('school_id', $school->getKey())
            ->with(['academicYear', 'schoolClass'])
            ->orderBy('started_at')->get();

        return response()->json($enrollments->map(fn ($enrollment) => [
            'enrollment_id' => $enrollment->id,
            'academic_year' => $enrollment->academicYear?->name,
            'class' => $enrollment->schoolClass?->name,
            'status' => $enrollment->status,
            'started_at' => $enrollment->started_at,
            'ended_at' => $enrollment->ended_at,
        ]));
    }

    public function medicalInformation(School $school, string $studentId): JsonResponse
    {
        $student = $this->studentQuery($school)->findOrFail($studentId);
        $enrollment = $student->enrollments()->where('school_id', $school->getKey())->where('status', 'active')->firstOrFail();

        return response()->json(['student_id' => $student->getKey(), 'medical_information' => $enrollment->medical_information ?? []]);
    }

    public function updateMedicalInformation(Request $request, School $school, string $studentId): JsonResponse
    {
        $student = $this->studentQuery($school)->findOrFail($studentId);
        $enrollment = $student->enrollments()->where('school_id', $school->getKey())->where('status', 'active')->firstOrFail();
        $data = $request->validate([
            'allergies' => ['sometimes', 'array', 'max:20'],
            'allergies.*' => ['string', 'max:200'],
            'medical_conditions' => ['sometimes', 'array', 'max:20'],
            'medical_conditions.*' => ['string', 'max:200'],
            'emergency_notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);
        $enrollment->update(['medical_information' => array_replace_recursive($enrollment->medical_information ?? [], $data)]);

        return response()->json(['student_id' => $student->getKey(), 'medical_information' => $enrollment->medical_information]);
    }

    public function documents(Request $request, School $school, string $studentId): JsonResponse
    {
        $student = $this->studentQuery($school)->findOrFail($studentId);

        return response()->json($student->documents()->where('school_id', $school->getKey())->whereNull('archived_at')
            ->when(! $request->user()->can('documents.manage'), fn ($query) => $query->where('is_confidential', false))->get()->map(fn (Document $document) => [
                'id' => $document->id, 'title' => $document->title, 'category' => $document->category,
                'parent_accessible' => $document->parent_accessible, 'student_accessible' => $document->student_accessible,
                'created_at' => $document->created_at,
            ]));
    }

    public function uploadDocument(Request $request, School $school, string $studentId): JsonResponse
    {
        $student = $this->studentQuery($school)->findOrFail($studentId);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:80'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'parent_accessible' => ['sometimes', 'boolean'],
            'student_accessible' => ['sometimes', 'boolean'],
        ]);
        abort_unless(Enrollment::query()->where('school_id', $school->getKey())->where('student_id', $student->getKey())->exists(), 422, 'Cet élève n’est pas inscrit dans cet établissement.');
        $path = $request->file('file')->store('schools/'.$school->getKey().'/students/'.$student->getKey().'/documents', 'local');
        $document = $student->documents()->create([
            'school_id' => $school->getKey(), 'title' => $data['title'], 'category' => $data['category'],
            'file_path' => $path, 'parent_accessible' => $data['parent_accessible'] ?? false,
            'student_accessible' => $data['student_accessible'] ?? false,
            'original_name' => $request->file('file')->getClientOriginalName(), 'mime_type' => $request->file('file')->getMimeType(),
            'file_size' => $request->file('file')->getSize(), 'uploaded_by_user_id' => $request->user()->getKey(),
        ]);

        return response()->json(['id' => $document->id, 'title' => $document->title, 'category' => $document->category], 201);
    }

    public function downloadDocument(Request $request, School $school, string $studentId, string $documentId)
    {
        $student = $this->studentQuery($school)->findOrFail($studentId);
        $document = $student->documents()->where('school_id', $school->getKey())->whereNull('archived_at')->findOrFail($documentId);
        abort_unless(! $document->is_confidential || $request->user()->can('documents.manage'), 403, 'Accès à ce document confidentiel refusé.');
        abort_unless($document->file_path && Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, basename($document->file_path));
    }

    public function downloadPhoto(School $school, string $studentId)
    {
        $student = $this->studentQuery($school)->findOrFail($studentId);
        abort_unless($student->photo_path !== null && Storage::disk('local')->exists($student->photo_path), 404);

        return Storage::disk('local')->response($student->photo_path);
    }

    private function studentQuery(School $school)
    {
        return Student::query()->whereHas('enrollments', fn ($query) => $query->where('school_id', $school->getKey()));
    }
}
