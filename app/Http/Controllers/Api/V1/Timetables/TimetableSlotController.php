<?php

namespace App\Http\Controllers\Api\V1\Timetables;

use App\Http\Controllers\Controller;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Subjects\Models\ClassSubject;
use App\Models\Domain\Timetables\Models\Timetable;
use App\Models\Domain\Timetables\Models\TimetableSlot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TimetableSlotController extends Controller
{
    public function index(School $school, Timetable $timetable): JsonResponse
    {
        $this->ensureTimetableBelongsToSchool($school, $timetable);

        return response()->json($timetable->slots()->with('subject')->orderBy('day_of_week')->orderBy('starts_at')->get());
    }

    public function store(Request $request, School $school, Timetable $timetable): JsonResponse
    {
        $this->ensureTimetableBelongsToSchool($school, $timetable);
        abort_if($timetable->status === 'published' || $timetable->status === 'archived', 409, 'Modifiez un emploi du temps brouillon.');
        $data = $request->validate($this->rules($school));
        $this->ensureSubjectAssignedToClass($timetable, $data['subject_id']);
        $this->ensureEndAfterStart($data['starts_at'], $data['ends_at']);
        $slot = DB::transaction(function () use ($timetable, $data): TimetableSlot {
            $lockedTimetable = Timetable::query()->whereKey($timetable->getKey())->lockForUpdate()->firstOrFail();
            abort_if($lockedTimetable->status === 'published' || $lockedTimetable->status === 'archived', 409, 'Modifiez un emploi du temps brouillon.');
            $this->ensureNoClassOverlap($lockedTimetable, $data['day_of_week'], $data['starts_at'].':00', $data['ends_at'].':00');

            return $lockedTimetable->slots()->create([
                ...$data,
                'starts_at' => $data['starts_at'].':00',
                'ends_at' => $data['ends_at'].':00',
            ]);
        });

        return response()->json($slot->load('subject'), 201);
    }

    public function update(Request $request, School $school, Timetable $timetable, TimetableSlot $slot): JsonResponse
    {
        $this->ensureTimetableBelongsToSchool($school, $timetable);
        $this->ensureSlotBelongsToTimetable($timetable, $slot);
        abort_if($timetable->status === 'published' || $timetable->status === 'archived', 409, 'Modifiez un emploi du temps brouillon.');
        $data = $request->validate([
            'subject_id' => ['sometimes', 'required', 'uuid', Rule::exists('subjects', 'id')->where('school_id', $school->getKey())],
            'day_of_week' => ['sometimes', 'required', 'integer', 'between:1,7'],
            'starts_at' => ['sometimes', 'required', 'date_format:H:i'],
            'ends_at' => ['sometimes', 'required', 'date_format:H:i'],
            'room' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);
        $subjectId = $data['subject_id'] ?? $slot->subject_id;
        $dayOfWeek = $data['day_of_week'] ?? $slot->day_of_week;
        $startsAt = $data['starts_at'] ?? substr((string) $slot->starts_at, 0, 5);
        $endsAt = $data['ends_at'] ?? substr((string) $slot->ends_at, 0, 5);
        $this->ensureSubjectAssignedToClass($timetable, $subjectId);
        $this->ensureEndAfterStart($startsAt, $endsAt);
        $data['starts_at'] = $startsAt.':00';
        $data['ends_at'] = $endsAt.':00';
        $slot = DB::transaction(function () use ($timetable, $slot, $data, $dayOfWeek, $startsAt, $endsAt): TimetableSlot {
            $lockedTimetable = Timetable::query()->whereKey($timetable->getKey())->lockForUpdate()->firstOrFail();
            abort_if($lockedTimetable->status === 'published' || $lockedTimetable->status === 'archived', 409, 'Modifiez un emploi du temps brouillon.');
            $lockedSlot = $lockedTimetable->slots()->whereKey($slot->getKey())->firstOrFail();
            $this->ensureNoClassOverlap($lockedTimetable, $dayOfWeek, $startsAt.':00', $endsAt.':00', $lockedSlot->getKey());
            $lockedSlot->update($data);

            return $lockedSlot->refresh()->load('subject');
        });

        return response()->json($slot);
    }

    public function destroy(School $school, Timetable $timetable, TimetableSlot $slot): JsonResponse
    {
        $this->ensureTimetableBelongsToSchool($school, $timetable);
        $this->ensureSlotBelongsToTimetable($timetable, $slot);
        abort_if($timetable->status === 'published' || $timetable->status === 'archived', 409, 'Modifiez un emploi du temps brouillon.');
        DB::transaction(function () use ($timetable, $slot): void {
            $lockedTimetable = Timetable::query()->whereKey($timetable->getKey())->lockForUpdate()->firstOrFail();
            abort_if($lockedTimetable->status === 'published' || $lockedTimetable->status === 'archived', 409, 'Modifiez un emploi du temps brouillon.');
            $lockedTimetable->slots()->whereKey($slot->getKey())->delete();
        });

        return response()->json(status: 204);
    }

    /** @return array<string, array<mixed>> */
    private function rules(School $school): array
    {
        return [
            'subject_id' => ['required', 'uuid', Rule::exists('subjects', 'id')->where('school_id', $school->getKey())],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i'],
            'room' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    private function ensureSubjectAssignedToClass(Timetable $timetable, ?string $subjectId): void
    {
        abort_if($subjectId === null, 422, 'Sélectionnez une matière pour ce créneau.');

        $isAssigned = ClassSubject::query()
            ->where('school_id', $timetable->school_id)
            ->where('school_class_id', $timetable->school_class_id)
            ->where('subject_id', $subjectId)
            ->where('status', 'active')
            ->exists();

        abort_unless($isAssigned, 422, 'La matière doit d’abord être affectée à cette classe.');
    }

    private function ensureEndAfterStart(string $startsAt, string $endsAt): void
    {
        abort_unless($endsAt > $startsAt, 422, 'L’heure de fin doit être après l’heure de début.');
    }

    private function ensureNoClassOverlap(
        Timetable $timetable,
        int $dayOfWeek,
        string $startsAt,
        string $endsAt,
        ?string $exceptSlotId = null,
    ): void {
        $overlaps = $timetable->slots()
            ->where('day_of_week', $dayOfWeek)
            ->whereTime('starts_at', '<', $endsAt)
            ->whereTime('ends_at', '>', $startsAt)
            ->when($exceptSlotId !== null, fn ($query) => $query->where('id', '!=', $exceptSlotId))
            ->exists();

        abort_if($overlaps, 422, 'Un autre cours est déjà programmé pour cette classe à cet horaire.');
    }

    private function ensureTimetableBelongsToSchool(School $school, Timetable $timetable): void
    {
        abort_unless((string) $timetable->school_id === (string) $school->getKey(), 404);
    }

    private function ensureSlotBelongsToTimetable(Timetable $timetable, TimetableSlot $timetableSlot): void
    {
        abort_unless((string) $timetableSlot->timetable_id === (string) $timetable->getKey(), 404);
    }
}
