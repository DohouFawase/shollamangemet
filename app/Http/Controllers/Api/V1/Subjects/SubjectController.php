<?php

namespace App\Http\Controllers\Api\V1\Subjects;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Subjects\SubjectResource;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Subjects\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    public function index(Request $request, School $school): JsonResponse
    {
        $data = $request->validate([
            'include_archived' => ['sometimes', 'boolean'],
            'school_level_id' => ['sometimes', 'uuid', Rule::exists('school_levels', 'id')->where('school_id', $school->getKey())],
        ]);
        $subjects = $school->subjects()
            ->when(! ($data['include_archived'] ?? false), fn ($query) => $query->where('status', 'active'))
            ->when(isset($data['school_level_id']), fn ($query) => $query->whereHas('levelSettings', fn ($settings) => $settings->where('school_level_id', $data['school_level_id'])))
            ->with(['levelSettings.schoolLevel'])
            ->orderBy('name')
            ->get();

        return response()->json(SubjectResource::collection($subjects));
    }

    public function store(Request $request, School $school): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:30', Rule::unique('subjects', 'code')->where('school_id', $school->getKey())],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);
        $subject = $school->subjects()->create([...$data, 'status' => 'active']);

        return response()->json(SubjectResource::make($subject), 201);
    }

    public function show(School $school, Subject $subject): JsonResponse
    {
        $this->ensureSubjectBelongsToSchool($school, $subject);

        return response()->json(SubjectResource::make($subject->load('levelSettings.schoolLevel')));
    }

    public function update(Request $request, School $school, Subject $subject): JsonResponse
    {
        $this->ensureSubjectBelongsToSchool($school, $subject);
        abort_if($subject->status === 'archived', 409, 'Cette matière est archivée.');
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'code' => ['sometimes', 'required', 'string', 'max:30', Rule::unique('subjects', 'code')->where('school_id', $school->getKey())->ignore($subject->getKey())],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);
        $subject->update($data);

        return response()->json(SubjectResource::make($subject->refresh()->load('levelSettings.schoolLevel')));
    }

    public function destroy(School $school, Subject $subject): JsonResponse
    {
        $this->ensureSubjectBelongsToSchool($school, $subject);
        $subject->update(['status' => 'archived', 'archived_at' => now()]);
        $subject->classAssignments()->where('status', 'active')->update(['status' => 'archived']);

        return response()->json(['message' => 'Matière archivée.']);
    }

    public function levels(Request $request, School $school, Subject $subject): JsonResponse
    {
        $this->ensureSubjectBelongsToSchool($school, $subject);
        $settings = $subject->levelSettings()->with('schoolLevel')->orderBy('created_at')->get();

        return response()->json($settings);
    }

    public function syncLevels(Request $request, School $school, Subject $subject): JsonResponse
    {
        $this->ensureSubjectBelongsToSchool($school, $subject);
        abort_if($subject->status === 'archived', 409, 'Cette matière est archivée.');
        $data = $request->validate([
            'levels' => ['required', 'array', 'min:1'],
            'levels.*.school_level_id' => ['required', 'uuid', 'distinct', Rule::exists('school_levels', 'id')->where('school_id', $school->getKey())->where('is_active', true)],
            'levels.*.coefficient' => ['required', 'numeric', 'gt:0', 'max:1000'],
            'levels.*.maximum_score' => ['required', 'numeric', 'gt:0', 'max:10000'],
            'levels.*.is_required' => ['required', 'boolean'],
        ]);
        foreach ($data['levels'] as $level) {
            $subject->levelSettings()->updateOrCreate(
                ['school_level_id' => $level['school_level_id']],
                ['school_id' => $school->getKey(), 'coefficient' => $level['coefficient'], 'maximum_score' => $level['maximum_score'], 'is_required' => $level['is_required']],
            );
        }

        return response()->json($subject->levelSettings()->with('schoolLevel')->get());
    }

    private function ensureSubjectBelongsToSchool(School $school, Subject $subject): void
    {
        abort_unless((string) $subject->school_id === (string) $school->getKey(), 404);
    }
}
