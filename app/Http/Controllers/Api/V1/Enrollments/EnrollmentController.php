<?php

namespace App\Http\Controllers\Api\V1\Enrollments;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Enrollments\StoreEnrollmentRequest;
use App\Http\Requests\Api\V1\Enrollments\UpdateEnrollmentRequest;
use App\Http\Resources\Api\V1\Enrollments\EnrollmentResource;
use App\Models\Domain\Academics\Models\AcademicYear;
use App\Models\Domain\Classes\Models\ClassChange;
use App\Models\Domain\Classes\Models\SchoolClass;
use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Enrollments\Models\EnrollmentDocumentReview;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Students\Models\Student;
use App\Models\Domain\Students\Models\StudentIdentifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EnrollmentController extends Controller
{
    public function index(Request $request, School $school): JsonResponse
    {
        $filters = $request->validate([
            'academic_year_id' => ['sometimes', 'uuid', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'student_id' => ['sometimes', 'uuid', Rule::exists('enrollments', 'student_id')->where('school_id', $school->getKey())],
            'school_class_id' => ['sometimes', 'uuid', Rule::exists('school_classes', 'id')->where('school_id', $school->getKey())],
            'status' => ['sometimes', Rule::in(['pending', 'active', 'rejected', 'suspended', 'completed', 'transferred', 'withdrawn', 'archived'])],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);
        $query = $this->schoolEnrollments($school)
            ->when(isset($filters['academic_year_id']), fn ($builder) => $builder->where('academic_year_id', $filters['academic_year_id']))
            ->when(isset($filters['student_id']), fn ($builder) => $builder->where('student_id', $filters['student_id']))
            ->when(isset($filters['school_class_id']), fn ($builder) => $builder->where('school_class_id', $filters['school_class_id']))
            ->when(isset($filters['status']), fn ($builder) => $builder->where('status', $filters['status']))
            ->with(['student', 'academicYear', 'schoolClass'])->latest();

        return response()->json(EnrollmentResource::collection($query->paginate($filters['per_page'] ?? 25))->response()->getData(true));
    }

    public function show(School $school, string $enrollmentId): JsonResponse
    {
        $enrollment = $this->schoolEnrollments($school)->with(['student', 'academicYear', 'schoolClass', 'documentReviews.document'])->findOrFail($enrollmentId);
        $this->authorize('view', $enrollment);

        return response()->json(EnrollmentResource::make($enrollment));
    }

    public function store(StoreEnrollmentRequest $request, School $school): JsonResponse
    {
        $this->authorize('create', Enrollment::class);
        $data = $request->validated();
        $student = Student::query()->findOrFail($data['student_id']);
        $year = isset($data['academic_year_id'])
            ? AcademicYear::query()->where('school_id', $school->getKey())->findOrFail($data['academic_year_id'])
            : null;
        abort_if($year?->status === 'closed', 409, 'L’année scolaire est clôturée.');
        $identifier = $data['student_identifier'] ?? StudentIdentifier::query()->where('school_id', $school->id)
            ->where('student_id', $student->id)->value('identifier') ?? $this->generateStudentIdentifier($school);
        $enrollment = DB::transaction(function () use ($data, $school, $student, $identifier, $request, $year): Enrollment {
            Student::query()->whereKey($student->getKey())->lockForUpdate()->firstOrFail();
            abort_if($this->schoolEnrollments($school)->where('student_id', $student->getKey())
                ->where('academic_year_id', $data['academic_year_id'] ?? null)->whereNotIn('status', ['rejected', 'withdrawn'])->exists(),
                409, 'Une inscription existe déjà pour cet élève et cette année scolaire.');

            $schoolClass = null;
            if (isset($data['school_class_id'])) {
                $academicYear = AcademicYear::query()->where('school_id', $school->getKey())->findOrFail($data['academic_year_id']);
                abort_if($academicYear->status === 'closed', 409, 'L’année scolaire est clôturée.');
                $schoolClass = SchoolClass::query()->where('school_id', $school->getKey())
                    ->where('academic_year_id', $data['academic_year_id'])
                    ->where('status', 'active')
                    ->whereKey($data['school_class_id'])
                    ->lockForUpdate()
                    ->firstOrFail();
                $activeCount = Enrollment::query()->where('school_id', $school->getKey())
                    ->where('academic_year_id', $schoolClass->academic_year_id)
                    ->where('school_class_id', $schoolClass->getKey())
                    ->whereIn('status', ['pending', 'active'])->count();
                abort_if($schoolClass->capacity !== null && $activeCount >= $schoolClass->capacity, 409, 'La capacité maximale de cette classe est atteinte.');
            }
            $enrollment = Enrollment::create([
                'school_id' => $school->id,
                'student_id' => $student->id,
                'academic_year_id' => $data['academic_year_id'] ?? null,
                'school_class_id' => $data['school_class_id'] ?? null,
                'enrollment_number' => $this->generateEnrollmentNumber($school, $year),
                'status' => 'pending',
                'started_at' => now(),
                'registration_fee_amount' => $data['registration_fee_amount'] ?? null,
                'registration_fee_currency' => 'XOF',
                'registration_fee_status' => $data['registration_fee_status'] ?? 'not_recorded',
            ]);

            StudentIdentifier::query()->updateOrCreate(
                ['school_id' => $school->id, 'student_id' => $student->id],
                ['identifier' => $identifier, 'is_active' => Enrollment::query()->where('school_id', $school->getKey())
                    ->where('student_id', $student->getKey())->where('status', 'active')->exists()],
            );

            if ($schoolClass !== null) {
                ClassChange::query()->create([
                    'school_id' => $school->getKey(),
                    'academic_year_id' => $schoolClass->academic_year_id,
                    'enrollment_id' => $enrollment->getKey(),
                    'to_school_class_id' => $schoolClass->getKey(),
                    'to_class_name' => $schoolClass->name,
                    'reason' => 'Affectation lors de l’inscription.',
                    'changed_by_user_id' => $request->user()->getKey(),
                ]);
            }

            return $enrollment;
        });

        return response()->json(EnrollmentResource::make($enrollment->load(['student', 'academicYear', 'schoolClass'])), 201);
    }

    public function update(UpdateEnrollmentRequest $request, School $school, string $enrollmentId): JsonResponse
    {
        $enrollment = Enrollment::query()->where('school_id', $school->id)->whereKey($enrollmentId)->firstOrFail();
        $this->authorize('update', $enrollment);
        $data = $request->validated();
        abort_unless(in_array($enrollment->status, ['pending', 'active'], true), 409, 'Ce dossier ne peut plus être modifié.');
        if (isset($data['school_class_id'])) {
            $this->moveToClass($request, $school, $enrollment, $data['school_class_id'], $data['reason'] ?? null);
        }
        $enrollment->update(collect($data)->only(['registration_fee_amount', 'registration_fee_status'])->all());

        return response()->json(EnrollmentResource::make($enrollment->refresh()->load(['student', 'academicYear', 'schoolClass'])));
    }

    public function validateApplication(Request $request, School $school, string $enrollmentId): JsonResponse
    {
        $enrollment = $this->schoolEnrollments($school)->with('academicYear')->findOrFail($enrollmentId);
        abort_unless($enrollment->status === 'pending', 409, 'Seuls les dossiers en attente peuvent être validés.');
        abort_if($enrollment->academicYear?->status === 'closed', 409, 'L’année scolaire est clôturée.');
        abort_if($enrollment->documentReviews()->where('is_verified', false)->exists(), 409, 'Vérifiez chaque pièce justificative avant la validation.');
        DB::transaction(function () use ($request, $school, $enrollment): void {
            $enrollment->update(['status' => 'active', 'reviewed_by_user_id' => $request->user()->getKey(), 'reviewed_at' => now()]);
            StudentIdentifier::query()->where('school_id', $school->getKey())->where('student_id', $enrollment->student_id)->update(['is_active' => true]);
        });

        return response()->json(EnrollmentResource::make($enrollment->refresh()->load(['student', 'academicYear', 'schoolClass'])));
    }

    public function reject(Request $request, School $school, string $enrollmentId): JsonResponse
    {
        $enrollment = $this->schoolEnrollments($school)->findOrFail($enrollmentId);
        abort_unless($enrollment->status === 'pending', 409, 'Seuls les dossiers en attente peuvent être refusés.');
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);
        $enrollment->update([
            'status' => 'rejected', 'rejection_reason' => $data['reason'], 'ended_at' => now(),
            'reviewed_by_user_id' => $request->user()->getKey(), 'reviewed_at' => now(),
        ]);

        return response()->json(EnrollmentResource::make($enrollment->refresh()));
    }

    public function depart(Request $request, School $school, string $enrollmentId): JsonResponse
    {
        $enrollment = $this->schoolEnrollments($school)->findOrFail($enrollmentId);
        abort_unless(in_array($enrollment->status, ['active', 'suspended'], true), 409, 'Seule une inscription active peut être clôturée.');
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);
        $enrollment->update(['status' => 'completed', 'departure_reason' => $data['reason'], 'ended_at' => now()]);
        if (! $this->schoolEnrollments($school)->where('student_id', $enrollment->student_id)->where('status', 'active')->exists()) {
            StudentIdentifier::query()->where('school_id', $school->getKey())->where('student_id', $enrollment->student_id)->update(['is_active' => false]);
        }

        return response()->json(EnrollmentResource::make($enrollment->refresh()));
    }

    public function transfer(Request $request, School $school, string $enrollmentId): JsonResponse
    {
        $enrollment = $this->schoolEnrollments($school)->findOrFail($enrollmentId);
        abort_unless(in_array($enrollment->status, ['active', 'suspended'], true), 409, 'Seule une inscription active peut être transférée.');
        $data = $request->validate([
            'destination_school' => ['required', 'string', 'max:255'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);
        $enrollment->update([
            'status' => 'transferred', 'transferred_to_school' => $data['destination_school'],
            'departure_reason' => $data['reason'], 'ended_at' => now(),
        ]);
        if (! $this->schoolEnrollments($school)->where('student_id', $enrollment->student_id)->where('status', 'active')->exists()) {
            StudentIdentifier::query()->where('school_id', $school->getKey())->where('student_id', $enrollment->student_id)->update(['is_active' => false]);
        }

        return response()->json(EnrollmentResource::make($enrollment->refresh()));
    }

    public function reviewDocument(Request $request, School $school, string $enrollmentId): JsonResponse
    {
        $enrollment = $this->schoolEnrollments($school)->findOrFail($enrollmentId);
        abort_unless($enrollment->status === 'pending', 409, 'Seuls les dossiers en attente acceptent une revue des pièces.');
        $data = $request->validate([
            'document_id' => ['required', 'uuid', Rule::exists('documents', 'id')->where('school_id', $school->getKey())->where('student_id', $enrollment->student_id)],
            'is_verified' => ['required', 'boolean'],
            'review_note' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);
        $review = EnrollmentDocumentReview::query()->updateOrCreate(
            ['enrollment_id' => $enrollment->getKey(), 'document_id' => $data['document_id']],
            [
                'school_id' => $school->getKey(), 'is_verified' => $data['is_verified'],
                'review_note' => $data['review_note'] ?? null, 'reviewed_by_user_id' => $request->user()->getKey(), 'reviewed_at' => now(),
            ],
        );

        return response()->json($review->load('document'));
    }

    public function documentReviews(School $school, string $enrollmentId): JsonResponse
    {
        $enrollment = $this->schoolEnrollments($school)->findOrFail($enrollmentId);

        return response()->json($enrollment->documentReviews()->with('document')->get());
    }

    private function moveToClass(Request $request, School $school, Enrollment $enrollment, string $classId, ?string $reason): void
    {
        abort_unless(in_array($enrollment->status, ['pending', 'active'], true), 409, 'Cette inscription ne peut plus changer de classe.');
        DB::transaction(function () use ($request, $school, $enrollment, $classId, $reason): void {
            $targetClass = SchoolClass::query()->where('school_id', $school->getKey())
                ->where('academic_year_id', $enrollment->academic_year_id)->where('status', 'active')
                ->whereKey($classId)->lockForUpdate()->firstOrFail();
            abort_if($targetClass->getKey() === $enrollment->school_class_id, 409, 'L’élève est déjà dans cette classe.');
            $count = Enrollment::query()->where('school_id', $school->getKey())
                ->where('academic_year_id', $enrollment->academic_year_id)->where('school_class_id', $targetClass->getKey())
                ->whereIn('status', ['pending', 'active'])->count();
            abort_if($targetClass->capacity !== null && $count >= $targetClass->capacity, 409, 'La capacité maximale de cette classe est atteinte.');
            $oldClass = $enrollment->school_class_id ? SchoolClass::query()->whereKey($enrollment->school_class_id)->first() : null;
            $enrollment->update(['school_class_id' => $targetClass->getKey()]);
            ClassChange::query()->create([
                'school_id' => $school->getKey(), 'academic_year_id' => $enrollment->academic_year_id,
                'enrollment_id' => $enrollment->getKey(), 'from_school_class_id' => $oldClass?->getKey(),
                'from_class_name' => $oldClass?->name, 'to_school_class_id' => $targetClass->getKey(),
                'to_class_name' => $targetClass->name, 'reason' => $reason ?? 'Changement de classe',
                'changed_by_user_id' => $request->user()->getKey(),
            ]);
        });
    }

    private function schoolEnrollments(School $school)
    {
        return Enrollment::query()->where('school_id', $school->getKey());
    }

    private function generateStudentIdentifier(School $school): string
    {
        do {
            $identifier = 'ELV-'.now()->format('Y').'-'.Str::upper(Str::random(8));
        } while (StudentIdentifier::query()->where('school_id', $school->getKey())->where('identifier', $identifier)->exists());

        return $identifier;
    }

    private function generateEnrollmentNumber(School $school, ?AcademicYear $year): string
    {
        $startYear = $year?->starts_on?->format('Y') ?? now()->format('Y');
        $endYear = $year?->ends_on?->format('Y') ?? $startYear;
        do {
            $number = 'INS-'.$startYear.'-'.$endYear.'-'.Str::upper(Str::random(8));
        } while (Enrollment::query()->where('school_id', $school->getKey())->where('enrollment_number', $number)->exists());

        return $number;
    }
}
