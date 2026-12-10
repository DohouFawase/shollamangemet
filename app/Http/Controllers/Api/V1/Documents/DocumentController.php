<?php

namespace App\Http\Controllers\Api\V1\Documents;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Documents\DocumentResource;
use App\Models\Domain\Attendance\Models\Attendance;
use App\Models\Domain\Documents\Models\Document;
use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Finance\Models\Payment;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Schools\Models\SchoolMembership;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class DocumentController extends Controller
{
    public function categories(School $school): JsonResponse
    {
        return response()->json(Document::query()->where('school_id', $school->getKey())->whereNotNull('category')
            ->distinct()->orderBy('category')->pluck('category'));
    }

    public function index(Request $request, School $school): JsonResponse
    {
        $filters = $request->validate([
            'category' => ['sometimes', 'string', 'max:80'],
            'student_id' => ['sometimes', 'uuid'],
            'teacher_membership_id' => ['sometimes', 'uuid', Rule::exists('school_memberships', 'id')->where('school_id', $school->getKey())],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);
        $documents = Document::query()->where('school_id', $school->getKey())->whereNull('archived_at')
            ->when(! $request->user()->can('documents.manage'), fn ($query) => $query->where('is_confidential', false))
            ->when($request->user()->hasRole('Teacher'), function ($query) use ($request, $school): void {
                $membershipId = SchoolMembership::query()->where('school_id', $school->getKey())
                    ->where('user_id', $request->user()->getKey())->where('status', 'active')->value('id');
                $query->where('teacher_membership_id', $membershipId ?? '');
            })
            ->when(isset($filters['category']), fn ($query) => $query->where('category', $filters['category']))
            ->when(isset($filters['student_id']), fn ($query) => $query->where('student_id', $filters['student_id']))
            ->when(isset($filters['teacher_membership_id']), fn ($query) => $query->where('teacher_membership_id', $filters['teacher_membership_id']))
            ->latest()->paginate($filters['per_page'] ?? 25);

        return response()->json(DocumentResource::collection($documents)->response()->getData(true));
    }

    public function store(Request $request, School $school): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:80'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:20480'],
            'student_id' => ['sometimes', 'nullable', 'uuid'],
            'enrollment_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('enrollments', 'id')->where('school_id', $school->getKey())],
            'teacher_membership_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('school_memberships', 'id')->where('school_id', $school->getKey())],
            'parent_accessible' => ['sometimes', 'boolean'],
            'student_accessible' => ['sometimes', 'boolean'],
            'is_confidential' => ['sometimes', 'boolean'],
        ]);
        abort_if(! empty($data['student_id']) && ! empty($data['teacher_membership_id']), 422, 'Un document ne peut être associé qu’à un élève ou à un enseignant.');
        abort_if(($data['is_confidential'] ?? false) && (($data['parent_accessible'] ?? false) || ($data['student_accessible'] ?? false)), 422, 'Un document confidentiel ne peut pas être partagé avec les portails élève ou parent.');
        abort_if(($data['is_confidential'] ?? false) && ! $request->user()->can('documents.manage'), 403, 'Seul un utilisateur habilité peut créer un document confidentiel.');

        $studentId = $data['student_id'] ?? null;
        if ($studentId !== null) {
            abort_unless(Enrollment::query()->where('school_id', $school->getKey())->where('student_id', $studentId)->exists(), 422, 'Cet élève n’est pas inscrit dans cet établissement.');
        }
        if (isset($data['enrollment_id'])) {
            $enrollment = Enrollment::query()->where('school_id', $school->getKey())->findOrFail($data['enrollment_id']);
            abort_if($studentId !== null && $enrollment->student_id !== $studentId, 422, 'L’inscription ne correspond pas à l’élève associé.');
            $studentId = $enrollment->student_id;
        }
        $teacherMembershipId = $data['teacher_membership_id'] ?? null;
        if ($request->user()->hasRole('Teacher')) {
            abort_unless($teacherMembershipId !== null && $studentId === null && empty($data['enrollment_id']), 403, 'Un enseignant ne peut déposer que ses propres documents.');
            abort_if(($data['is_confidential'] ?? false) === true, 403, 'Un enseignant ne peut pas déposer un document confidentiel.');
        }
        if ($teacherMembershipId !== null) {
            abort_unless(SchoolMembership::query()->where('school_id', $school->getKey())->whereKey($teacherMembershipId)->whereHas('teacherProfile')->exists(), 422, 'Cette association ne correspond pas à un enseignant de l’établissement.');
            if ($request->user()->hasRole('Teacher')) {
                abort_unless(SchoolMembership::query()->where('school_id', $school->getKey())->whereKey($teacherMembershipId)->where('user_id', $request->user()->getKey())->exists(), 403, 'Un enseignant ne peut gérer que ses propres documents.');
            }
        }
        abort_if($teacherMembershipId !== null && $studentId !== null, 422, 'Un document ne peut pas être associé simultanément à un élève et à un enseignant.');

        $file = $request->file('file');
        $path = $file->store('schools/'.$school->getKey().'/documents', 'local');
        $document = Document::query()->create([
            'school_id' => $school->getKey(), 'student_id' => $studentId,
            'enrollment_id' => $data['enrollment_id'] ?? null, 'teacher_membership_id' => $teacherMembershipId,
            'title' => $data['title'], 'category' => $data['category'], 'file_path' => $path,
            'original_name' => $file->getClientOriginalName(), 'mime_type' => $file->getMimeType(), 'file_size' => $file->getSize(),
            'parent_accessible' => $data['parent_accessible'] ?? false,
            'student_accessible' => $data['student_accessible'] ?? false,
            'is_confidential' => $data['is_confidential'] ?? false,
            'uploaded_by_user_id' => $request->user()->getKey(),
        ]);

        return response()->json(DocumentResource::make($document), 201);
    }

    public function show(Request $request, School $school, string $documentId): JsonResponse
    {
        $document = $this->findDocument($request, $school, $documentId);

        return response()->json(DocumentResource::make($document));
    }

    public function download(Request $request, School $school, string $documentId): Response
    {
        $document = $this->findDocument($request, $school, $documentId);
        abort_unless($document->file_path && Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->original_name ?: basename($document->file_path));
    }

    public function update(Request $request, School $school, string $documentId): JsonResponse
    {
        $document = $this->findDocument($request, $school, $documentId);
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'category' => ['sometimes', 'required', 'string', 'max:80'],
            'file' => ['sometimes', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:20480'],
            'parent_accessible' => ['sometimes', 'boolean'],
            'student_accessible' => ['sometimes', 'boolean'],
            'is_confidential' => ['sometimes', 'boolean'],
        ]);
        $isConfidential = $data['is_confidential'] ?? $document->is_confidential;
        $parentAccessible = $data['parent_accessible'] ?? $document->parent_accessible;
        $studentAccessible = $data['student_accessible'] ?? $document->student_accessible;
        abort_if($isConfidential && ($parentAccessible || $studentAccessible), 422, 'Un document confidentiel ne peut pas être partagé avec les portails élève ou parent.');
        if (isset($data['file'])) {
            $file = $data['file'];
            $newPath = $file->store('schools/'.$school->getKey().'/documents', 'local');
            if ($document->file_path !== null) {
                Storage::disk('local')->delete($document->file_path);
            }
            $data['file_path'] = $newPath;
            $data['original_name'] = $file->getClientOriginalName();
            $data['mime_type'] = $file->getMimeType();
            $data['file_size'] = $file->getSize();
            unset($data['file']);
        }
        $document->update($data);

        return response()->json(DocumentResource::make($document->refresh()));
    }

    public function archive(Request $request, School $school, string $documentId): JsonResponse
    {
        $document = $this->findDocument($request, $school, $documentId);
        $document->update(['archived_at' => now()]);

        return response()->json(['message' => 'Document archivé.']);
    }

    public function attestation(Request $request, School $school, string $enrollmentId): Response
    {
        $enrollment = $this->activeEnrollment($school, $enrollmentId)->load(['student', 'academicYear', 'schoolClass']);
        $pdf = Pdf::loadView('documents.certificate', [
            'school' => $school, 'student' => $enrollment->student, 'enrollment' => $enrollment,
            'title' => 'Attestation de scolarité',
            'statement' => 'est régulièrement inscrit(e) dans notre établissement pour l’année scolaire '.$enrollment->academicYear?->name.'.',
        ])->setPaper('a4');
        $this->storeGeneratedDocument($request, $school, $enrollment, 'Attestation de scolarité', 'attestation', $pdf->output());

        return $pdf->download('attestation-scolarite-'.$enrollment->enrollment_number.'.pdf');
    }

    public function attendanceCertificate(Request $request, School $school, string $enrollmentId): Response
    {
        $enrollment = $this->activeEnrollment($school, $enrollmentId)->load(['student', 'academicYear', 'schoolClass']);
        $data = $request->validate([
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
        ]);
        $attendance = Attendance::query()->where('school_id', $school->getKey())->where('enrollment_id', $enrollment->getKey())
            ->whereBetween('attendance_date', [$data['date_from'], $data['date_to']])->get();
        $pdf = Pdf::loadView('documents.certificate', [
            'school' => $school, 'student' => $enrollment->student, 'enrollment' => $enrollment,
            'title' => 'Certificat de fréquentation',
            'statement' => 'a fréquenté notre établissement du '.$data['date_from'].' au '.$data['date_to'].'.',
            'attendance_count' => $attendance->whereIn('status', ['present', 'late'])->count(),
            'absence_count' => $attendance->where('status', 'absent')->count(),
        ])->setPaper('a4');
        $this->storeGeneratedDocument($request, $school, $enrollment, 'Certificat de fréquentation', 'attendance_certificate', $pdf->output());

        return $pdf->download('certificat-frequentation-'.$enrollment->enrollment_number.'.pdf');
    }

    public function paymentReceipt(School $school, string $paymentId): Response
    {
        $payment = Payment::query()->where('school_id', $school->getKey())
            ->with(['allocations.fee', 'allocations.enrollment.student'])->findOrFail($paymentId);
        abort_unless($payment->status === 'validated' || $payment->status === 'completed', 404);
        $pdf = Pdf::loadView('documents.payment-receipt', ['school' => $school, 'payment' => $payment])->setPaper('a4');

        return $pdf->download('recu-'.$payment->reference.'.pdf');
    }

    private function findDocument(Request $request, School $school, string $documentId): Document
    {
        $document = Document::query()->where('school_id', $school->getKey())->whereNull('archived_at')->findOrFail($documentId);
        abort_unless(! $document->is_confidential || $request->user()->can('documents.manage'), 403, 'Accès à ce document confidentiel refusé.');
        if ($request->user()->hasRole('Teacher')) {
            $isOwnDocument = SchoolMembership::query()->where('school_id', $school->getKey())
                ->where('user_id', $request->user()->getKey())->where('status', 'active')
                ->whereKey($document->teacher_membership_id)->exists();
            abort_unless($isOwnDocument, 403, 'Un enseignant ne peut consulter que ses propres documents.');
        }

        return $document;
    }

    private function activeEnrollment(School $school, string $enrollmentId): Enrollment
    {
        $enrollment = Enrollment::query()->where('school_id', $school->getKey())->whereIn('status', ['active', 'completed'])->findOrFail($enrollmentId);

        return $enrollment;
    }

    private function storeGeneratedDocument(Request $request, School $school, Enrollment $enrollment, string $title, string $category, string $contents): Document
    {
        $path = 'schools/'.$school->getKey().'/students/'.$enrollment->student_id.'/documents/'.Str::uuid().'.pdf';
        Storage::disk('local')->put($path, $contents);

        return Document::query()->create([
            'school_id' => $school->getKey(), 'student_id' => $enrollment->student_id,
            'enrollment_id' => $enrollment->getKey(), 'title' => $title, 'category' => $category,
            'file_path' => $path, 'original_name' => $title.'.pdf', 'mime_type' => 'application/pdf',
            'file_size' => strlen($contents), 'parent_accessible' => true, 'student_accessible' => true,
            'uploaded_by_user_id' => $request->user()->getKey(),
        ]);
    }
}
