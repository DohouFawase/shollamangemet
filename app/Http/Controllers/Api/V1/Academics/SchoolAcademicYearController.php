<?php

namespace App\Http\Controllers\Api\V1\Academics;

use App\Http\Controllers\Controller;
use App\Models\Domain\Academics\Models\AcademicYear;
use App\Models\Domain\Schools\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SchoolAcademicYearController extends Controller
{
    public function index(School $school): JsonResponse
    {
        return response()->json(AcademicYear::query()->where('school_id', $school->getKey())->orderByDesc('starts_on')->get());
    }

    public function store(Request $request, School $school): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('academic_years', 'name')->where('school_id', $school->getKey())],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'status' => ['sometimes', 'in:planned,active'],
        ]);
        $year = DB::transaction(function () use ($data, $school): AcademicYear {
            School::query()->whereKey($school->getKey())->lockForUpdate()->firstOrFail();
            if (($data['status'] ?? 'planned') === 'active') {
                abort_if(
                    AcademicYear::query()->where('school_id', $school->getKey())->where('status', 'active')->exists(),
                    409,
                    'Clôturez d’abord l’année scolaire active.',
                );
            }

            return AcademicYear::query()->create([...$data, 'school_id' => $school->getKey()]);
        });

        return response()->json($year, 201);
    }

    public function show(School $school, string $id): JsonResponse
    {
        return response()->json(AcademicYear::query()->where('school_id', $school->getKey())->findOrFail($id));
    }

    public function update(Request $request, School $school, string $id): JsonResponse
    {
        $year = AcademicYear::query()->where('school_id', $school->getKey())->findOrFail($id);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('academic_years', 'name')->where('school_id', $school->getKey())->ignore($year->getKey())],
            'starts_on' => ['sometimes', 'required', 'date'],
            'ends_on' => ['sometimes', 'required', 'date'],
        ]);
        $startsOn = $data['starts_on'] ?? $year->starts_on?->toDateString();
        $endsOn = $data['ends_on'] ?? $year->ends_on?->toDateString();
        if ($startsOn !== null && $endsOn !== null) {
            validator(['starts_on' => $startsOn, 'ends_on' => $endsOn], [
                'ends_on' => ['after:starts_on'],
            ])->validate();
        }
        $year->update($data);

        return response()->json($year->refresh());
    }

    public function setStatus(Request $request, School $school, string $id): JsonResponse
    {
        $year = AcademicYear::query()->where('school_id', $school->getKey())->findOrFail($id);
        abort_if($year->status === 'closed', 409, 'Une année scolaire clôturée ne peut pas être réactivée.');
        $data = $request->validate(['status' => ['required', 'in:active,closed']]);
        abort_unless($data['status'] !== 'closed' || $request->user()->can('academics.years.close'), 403);
        DB::transaction(function () use ($data, $school, $year): void {
            School::query()->whereKey($school->getKey())->lockForUpdate()->firstOrFail();
            if ($data['status'] === 'active') {
                abort_if(
                    AcademicYear::query()->where('school_id', $school->getKey())->where('status', 'active')->where('id', '!=', $year->getKey())->exists(),
                    409,
                    'Clôturez d’abord l’année scolaire active.',
                );
            } else {
                $year->periods()->update(['status' => 'closed', 'closed_at' => now()]);
            }
            $year->update(['status' => $data['status']]);
        });

        return response()->json($year->refresh());
    }

    public function destroy(School $school, string $id): JsonResponse
    {
        $year = AcademicYear::query()->where('school_id', $school->getKey())->findOrFail($id);
        abort_if($year->status === 'active', 409, 'Clôturez l’année scolaire avant de la supprimer.');
        $year->delete();

        return response()->json(status: 204);
    }
}
