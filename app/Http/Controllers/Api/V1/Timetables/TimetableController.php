<?php

namespace App\Http\Controllers\Api\V1\Timetables;

use App\Http\Controllers\Controller;
use App\Models\Domain\Classes\Models\SchoolClass;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Timetables\Models\Timetable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TimetableController extends Controller
{
    public function index(School $school, SchoolClass $schoolClass): JsonResponse
    {
        abort_unless((string) $schoolClass->school_id === (string) $school->getKey(), 404);

        return response()->json($schoolClass->timetables()->with(['slots.subject'])->orderByDesc('created_at')->get());
    }

    public function store(Request $request, School $school, SchoolClass $schoolClass): JsonResponse
    {
        abort_unless((string) $schoolClass->school_id === (string) $school->getKey(), 404);
        abort_if($schoolClass->status !== 'active', 409, 'Cette classe est archivée.');
        $data = $request->validate(['name' => ['required', 'string', 'max:150']]);

        $timetable = $schoolClass->timetables()->create([
            'school_id' => $school->getKey(),
            'name' => $data['name'],
            'status' => 'draft',
        ]);

        return response()->json($timetable->load('slots.subject'), 201);
    }

    public function publish(School $school, Timetable $timetable): JsonResponse
    {
        abort_unless((string) $timetable->school_id === (string) $school->getKey(), 404);
        abort_if($timetable->status === 'published', 409, 'Cet emploi du temps est déjà publié.');
        abort_if($timetable->status === 'archived', 409, 'Un emploi du temps archivé ne peut pas être publié.');

        $timetable = DB::transaction(function () use ($school, $timetable): Timetable {
            $lockedTimetable = Timetable::query()->whereKey($timetable->getKey())->lockForUpdate()->firstOrFail();
            abort_if($lockedTimetable->status === 'published', 409, 'Cet emploi du temps est déjà publié.');
            abort_if($lockedTimetable->status === 'archived', 409, 'Un emploi du temps archivé ne peut pas être publié.');
            SchoolClass::query()
                ->whereKey($lockedTimetable->school_class_id)
                ->where('school_id', $school->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $slots = $lockedTimetable->slots()->orderBy('day_of_week')->orderBy('starts_at')->get();
            abort_if($slots->isEmpty(), 409, 'Ajoutez au moins un créneau avant de publier l’emploi du temps.');

            $previousDay = null;
            $previousEnd = null;
            foreach ($slots as $slot) {
                $dayOfWeek = (int) $slot->day_of_week;
                if ($dayOfWeek === $previousDay && $previousEnd !== null) {
                    abort_if($slot->starts_at < $previousEnd, 409, 'Deux cours de cette classe se chevauchent dans l’emploi du temps.');
                }
                $previousDay = $dayOfWeek;
                $previousEnd = $slot->ends_at;
            }

            Timetable::query()
                ->where('school_id', $school->getKey())
                ->where('school_class_id', $lockedTimetable->school_class_id)
                ->where('status', 'published')
                ->where('id', '!=', $lockedTimetable->getKey())
                ->update(['status' => 'archived', 'updated_at' => now()]);

            $lockedTimetable->update(['status' => 'published']);

            return $lockedTimetable->refresh()->load('slots.subject');
        });

        return response()->json($timetable);
    }
}
