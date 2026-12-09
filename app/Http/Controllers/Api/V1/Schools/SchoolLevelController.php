<?php

namespace App\Http\Controllers\Api\V1\Schools;

use App\Http\Controllers\Controller;
use App\Models\Domain\Schools\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SchoolLevelController extends Controller
{
    public function index(School $school): JsonResponse
    {
        return response()->json($school->levels()->orderBy('cycle')->orderBy('position')->get());
    }

    public function store(Request $request, School $school): JsonResponse
    {
        $data = $request->validate([
            'cycle' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:30'],
            'position' => ['sometimes', 'integer', 'min:0', 'max:1000'],
        ]);
        $level = $school->levels()->create($data);

        return response()->json($level, 201);
    }

    public function update(Request $request, School $school, string $levelId): JsonResponse
    {
        $level = $school->levels()->findOrFail($levelId);
        $data = $request->validate([
            'cycle' => ['sometimes', 'required', 'string', 'max:100'],
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'code' => ['sometimes', 'nullable', 'string', 'max:30'],
            'position' => ['sometimes', 'integer', 'min:0', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $level->update($data);

        return response()->json($level->refresh());
    }

    public function destroy(School $school, string $levelId): JsonResponse
    {
        $school->levels()->findOrFail($levelId)->delete();

        return response()->json(status: 204);
    }
}
