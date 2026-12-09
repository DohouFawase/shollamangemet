<?php

namespace App\Http\Controllers\Api\V1\Academics;

use App\Http\Controllers\Controller;
use App\Models\Domain\Academics\Models\AcademicYear;
use App\Models\Domain\Schools\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SchoolAcademicYearController extends Controller
{
    public function index(School $school): JsonResponse
    {
        return response()->json(AcademicYear::query()->where('school_id', $school->getKey())->orderByDesc('starts_on')->get());
    }

    public function store(Request $request, School $school): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'status' => ['sometimes', 'in:planned,active,closed'],
        ]);
        $year = DB::transaction(function () use ($data, $school): AcademicYear {
            if (($data['status'] ?? 'planned') === 'active') {
                AcademicYear::query()->where('school_id', $school->getKey())->where('status', 'active')->update(['status' => 'closed']);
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
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'starts_on' => ['sometimes', 'required', 'date'],
            'ends_on' => ['sometimes', 'required', 'date'],
            'status' => ['sometimes', 'in:planned,active,closed'],
        ]);
        if (isset($data['starts_on'], $data['ends_on'])) {
            validator($data, ['ends_on' => ['after:starts_on']])->validate();
        }
        DB::transaction(function () use ($data, $school, $year): void {
            if (($data['status'] ?? null) === 'active') {
                AcademicYear::query()->where('school_id', $school->getKey())->where('status', 'active')->where('id', '!=', $year->getKey())->update(['status' => 'closed']);
            }
            $year->update($data);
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
