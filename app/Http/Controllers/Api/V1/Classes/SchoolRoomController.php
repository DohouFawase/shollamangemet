<?php

namespace App\Http\Controllers\Api\V1\Classes;

use App\Http\Controllers\Controller;
use App\Models\Domain\Classes\Models\SchoolRoom;
use App\Models\Domain\Schools\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SchoolRoomController extends Controller
{
    public function index(Request $request, School $school): JsonResponse
    {
        $data = $request->validate(['include_inactive' => ['sometimes', 'boolean']]);
        $rooms = $school->rooms()
            ->when(! ($data['include_inactive'] ?? false), fn ($query) => $query->where('is_active', true))
            ->withCount('classes')
            ->orderBy('name')
            ->get();

        return response()->json($rooms);
    }

    public function store(Request $request, School $school): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('school_rooms', 'name')->where('school_id', $school->getKey())],
            'building' => ['sometimes', 'nullable', 'string', 'max:100'],
            'capacity' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:10000'],
        ]);
        $room = $school->rooms()->create($data);

        return response()->json($room, 201);
    }

    public function update(Request $request, School $school, SchoolRoom $schoolRoom): JsonResponse
    {
        $this->ensureRoomBelongsToSchool($school, $schoolRoom);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('school_rooms', 'name')->where('school_id', $school->getKey())->ignore($schoolRoom->getKey())],
            'building' => ['sometimes', 'nullable', 'string', 'max:100'],
            'capacity' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:10000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        if (array_key_exists('capacity', $data) && $data['capacity'] !== null) {
            abort_if(
                $schoolRoom->classes()->where('status', 'active')->whereNotNull('capacity')->where('capacity', '>', $data['capacity'])->exists(),
                409,
                'La capacité de la salle ne peut pas être inférieure à celle d’une classe qui l’utilise.',
            );
        }
        $schoolRoom->update($data);

        return response()->json($schoolRoom->refresh());
    }

    public function destroy(School $school, SchoolRoom $schoolRoom): JsonResponse
    {
        $this->ensureRoomBelongsToSchool($school, $schoolRoom);
        $schoolRoom->update(['is_active' => false]);

        return response()->json(['message' => 'Salle désactivée.']);
    }

    private function ensureRoomBelongsToSchool(School $school, SchoolRoom $schoolRoom): void
    {
        abort_unless((string) $schoolRoom->school_id === (string) $school->getKey(), 404);
    }
}
