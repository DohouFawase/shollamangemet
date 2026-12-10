<?php

namespace App\Http\Controllers\Api\V1\Attendance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Attendance\StoreAttendanceRequest;
use App\Http\Requests\Api\V1\Attendance\UpdateAttendanceRequest;
use App\Http\Resources\Api\V1\Attendance\AttendanceResource;
use App\Models\Domain\Attendance\Models\Attendance;
use App\Models\Domain\Documents\Models\Document;
use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Schools\Models\School;
use App\Support\Notifications\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    public function index(Request $request, School $school): JsonResponse
    {
        $filters = $request->validate([
            'date_from' => ['sometimes', 'date'],
            'date_to' => ['sometimes', 'date', 'after_or_equal:date_from'],
            'class_id' => ['sometimes', 'uuid', Rule::exists('school_classes', 'id')->where('school_id', $school->getKey())],
            'student_id' => ['sometimes', 'uuid', Rule::exists('students', 'id')],
            'status' => ['sometimes', Rule::in(['present', 'absent', 'late', 'excused'])],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);

        $records = $this->schoolAttendances($school)
            ->with(['enrollment.student', 'enrollment.schoolClass', 'justificationDocument'])
            ->when(isset($filters['date_from']), fn ($query) => $query->whereDate('attendance_date', '>=', $filters['date_from']))
            ->when(isset($filters['date_to']), fn ($query) => $query->whereDate('attendance_date', '<=', $filters['date_to']))
            ->when(isset($filters['class_id']), fn ($query) => $query->whereHas('enrollment', fn ($enrollments) => $enrollments->where('school_class_id', $filters['class_id'])))
            ->when(isset($filters['student_id']), fn ($query) => $query->whereHas('enrollment', fn ($enrollments) => $enrollments->where('student_id', $filters['student_id'])))
            ->when(isset($filters['status']), fn ($query) => $query->where('status', $filters['status']))
            ->orderByDesc('attendance_date')->orderByDesc('occurred_at');

        return response()->json(AttendanceResource::collection($records->paginate($filters['per_page'] ?? 25))->response()->getData(true));
    }

    public function show(School $school, string $attendanceId): JsonResponse
    {
        $attendance = $this->schoolAttendances($school)->with(['enrollment.student', 'enrollment.schoolClass', 'justificationDocument'])->findOrFail($attendanceId);

        return response()->json(AttendanceResource::make($attendance));
    }

    public function store(StoreAttendanceRequest $request, School $school, NotificationService $notifications): JsonResponse
    {
        $data = $request->validated();
        $enrollment = Enrollment::query()->where('school_id', $school->getKey())->where('status', 'active')->findOrFail($data['enrollment_id']);
        $this->assertDateWithinAcademicYear($enrollment, $data['attendance_date']);
        $this->assertDocumentBelongsToStudent($data['justification_document_id'] ?? null, $school, $enrollment);

        $attendance = DB::transaction(function () use ($data, $school, $enrollment, $request): Attendance {
            Enrollment::query()->whereKey($enrollment->getKey())->lockForUpdate()->firstOrFail();
            abort_if(Attendance::query()->where('school_id', $school->getKey())->where('enrollment_id', $enrollment->getKey())
                ->whereDate('attendance_date', $data['attendance_date'])->exists(), 409, 'La présence de cet élève est déjà enregistrée pour cette date.');

            return Attendance::query()->create([
                'school_id' => $school->getKey(), 'enrollment_id' => $enrollment->getKey(),
                'attendance_date' => $data['attendance_date'], 'status' => $data['status'],
                'occurred_at' => $data['occurred_at'] ?? null, 'late_minutes' => $data['late_minutes'] ?? null,
                'early_departure_at' => $data['early_departure_at'] ?? null,
                'absence_reason' => $data['absence_reason'] ?? null, 'note' => $data['note'] ?? null,
                'justification_document_id' => $data['justification_document_id'] ?? null,
                'justification_status' => isset($data['justification_document_id']) ? 'pending' : 'not_required',
                'marked_by_user_id' => $request->user()->getKey(),
            ]);
        });

        if (in_array($attendance->status, ['absent', 'late'], true)) {
            $this->notifyParents($attendance->load('enrollment.student.parentLinks.parentProfile.user'), $notifications);
        }

        return response()->json(AttendanceResource::make($attendance->load(['enrollment.student', 'enrollment.schoolClass', 'justificationDocument'])), 201);
    }

    public function update(UpdateAttendanceRequest $request, School $school, string $attendanceId, NotificationService $notifications): JsonResponse
    {
        $attendance = $this->schoolAttendances($school)->with('enrollment')->findOrFail($attendanceId);
        $data = $request->validated();
        $this->assertDocumentBelongsToStudent($data['justification_document_id'] ?? null, $school, $attendance->enrollment);
        if (($data['status'] ?? $attendance->status) === 'absent') {
            $absenceReason = $data['absence_reason'] ?? $attendance->absence_reason;
            abort_if(blank($absenceReason), 422, 'Un motif est requis pour une absence.');
        }

        $previousStatus = $attendance->status;
        if (array_key_exists('justification_document_id', $data)) {
            $data['justification_status'] = $data['justification_document_id'] === null ? 'not_required' : 'pending';
            $data['justification_review_note'] = null;
            $data['justification_reviewed_by_user_id'] = null;
            $data['justification_reviewed_at'] = null;
        }
        $attendance->update($data);
        if ($previousStatus !== $attendance->status && in_array($attendance->status, ['absent', 'late'], true)) {
            $this->notifyParents($attendance->refresh()->load('enrollment.student.parentLinks.parentProfile.user'), $notifications);
        }

        return response()->json(AttendanceResource::make($attendance->refresh()->load(['enrollment.student', 'enrollment.schoolClass', 'justificationDocument'])));
    }

    public function reviewJustification(Request $request, School $school, string $attendanceId): JsonResponse
    {
        $attendance = $this->schoolAttendances($school)->findOrFail($attendanceId);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'review_note' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);
        abort_unless($attendance->justification_document_id !== null, 409, 'Aucun justificatif n’est associé à cette présence.');
        $attendance->update([
            'justification_status' => $data['decision'],
            'justification_review_note' => $data['review_note'] ?? null,
            'justification_reviewed_by_user_id' => $request->user()->getKey(),
            'justification_reviewed_at' => now(),
            'status' => $data['decision'] === 'approved' ? 'excused' : 'absent',
        ]);

        return response()->json(AttendanceResource::make($attendance->refresh()->load(['enrollment.student', 'justificationDocument'])));
    }

    public function report(Request $request, School $school): JsonResponse
    {
        $filters = $request->validate([
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
            'class_id' => ['sometimes', 'uuid', Rule::exists('school_classes', 'id')->where('school_id', $school->getKey())],
        ]);
        $query = $this->schoolAttendances($school)->whereBetween('attendance_date', [$filters['date_from'], $filters['date_to']])
            ->when(isset($filters['class_id']), fn ($builder) => $builder->whereHas('enrollment', fn ($enrollments) => $enrollments->where('school_class_id', $filters['class_id'])));
        $total = (clone $query)->count();
        $present = (clone $query)->whereIn('status', ['present', 'late'])->count();
        $byStatus = (clone $query)->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status');

        return response()->json([
            'period' => ['from' => $filters['date_from'], 'to' => $filters['date_to']],
            'total_records' => $total,
            'attendance_rate' => $total === 0 ? 0 : round($present / $total * 100, 2),
            'counts' => [
                'present' => (int) ($byStatus['present'] ?? 0), 'late' => (int) ($byStatus['late'] ?? 0),
                'absent' => (int) ($byStatus['absent'] ?? 0), 'excused' => (int) ($byStatus['excused'] ?? 0),
            ],
        ]);
    }

    private function schoolAttendances(School $school)
    {
        return Attendance::query()->where('school_id', $school->getKey());
    }

    private function assertDateWithinAcademicYear(Enrollment $enrollment, string $date): void
    {
        $year = $enrollment->academicYear;
        abort_if($year?->starts_on && $date < $year->starts_on->toDateString(), 422, 'La date est antérieure à l’année scolaire de l’inscription.');
        abort_if($year?->ends_on && $date > $year->ends_on->toDateString(), 422, 'La date est postérieure à l’année scolaire de l’inscription.');
    }

    private function assertDocumentBelongsToStudent(?string $documentId, School $school, Enrollment $enrollment): void
    {
        if ($documentId === null) {
            return;
        }

        abort_unless(Document::query()->where('school_id', $school->getKey())->where('student_id', $enrollment->student_id)->whereKey($documentId)->exists(), 422, 'Le justificatif doit appartenir à cet élève et à cet établissement.');
    }

    private function notifyParents(Attendance $attendance, NotificationService $notifications): void
    {
        $attendance->loadMissing('enrollment.student.parentLinks.parentProfile.user');
        $student = $attendance->enrollment->student;
        $notifications->notifyParents($student->parentLinks, $attendance->enrollment->school, 'attendance', [
            'type' => $attendance->status === 'late' ? 'student_late' : 'student_absence',
            'attendance_id' => $attendance->getKey(), 'student_id' => $student->getKey(),
            'student_name' => trim($student->first_name.' '.$student->last_name),
            'attendance_date' => $attendance->attendance_date?->toDateString(),
            'absence_reason' => $attendance->absence_reason,
            'message' => $attendance->status === 'late' ? 'Un retard a été enregistré pour votre enfant.' : 'Une absence a été enregistrée pour votre enfant.',
        ], 'attendance');
        $student->loadMissing('profile.user');
        if ($student->profile?->user !== null) {
            $notifications->send($student->profile->user, $attendance->enrollment->school, 'attendance', [
                'type' => $attendance->status === 'late' ? 'student_late' : 'student_absence',
                'attendance_id' => $attendance->getKey(), 'message' => 'Une présence a été enregistrée pour vous.',
            ]);
        }
    }
}
