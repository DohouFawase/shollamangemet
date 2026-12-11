<?php

namespace App\Http\Controllers\Api\V1\University;

use App\Http\Controllers\Controller;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Schools\Models\SchoolMembership;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class UniversityApiController extends Controller
{
    private const RESOURCES = [
        'faculties' => ['code' => 'string', 'name' => 'string', 'description' => 'nullable_string', 'responsible_membership_id' => 'membership'],
        'school-capabilities' => ['capability_key' => 'string', 'enabled' => 'boolean'],
        'departments' => ['faculty_id' => 'departments_parent', 'code' => 'string', 'name' => 'string', 'description' => 'nullable_string', 'responsible_membership_id' => 'membership'],
        'programs' => ['code' => 'string', 'name' => 'string', 'award_level' => 'string', 'program_type' => 'string', 'duration_value' => 'integer', 'duration_unit' => 'nullable_string', 'admission_criteria' => 'array', 'required_credits' => 'decimal'],
        'academic-levels' => ['program_id' => 'programs_parent', 'code' => 'string', 'name' => 'string', 'position' => 'integer', 'target_credits' => 'decimal'],
        'program-enrollments' => ['student_id' => 'students_parent', 'program_id' => 'programs_parent', 'current_academic_level_id' => 'levels_parent', 'student_number' => 'string', 'admitted_on' => 'date', 'ended_on' => 'nullable_date', 'admission_snapshot' => 'array'],
        'teaching-units' => ['program_id' => 'programs_parent', 'academic_level_id' => 'levels_parent', 'academic_year_id' => 'years_parent', 'academic_period_id' => 'periods_parent', 'code' => 'string', 'name' => 'string', 'description' => 'nullable_string', 'coefficient' => 'decimal', 'credits' => 'decimal', 'hour_volume' => 'decimal', 'is_mandatory' => 'boolean'],
        'teaching-elements' => ['teaching_unit_id' => 'units_parent', 'code' => 'string', 'name' => 'string', 'description' => 'nullable_string', 'coefficient' => 'decimal', 'credits' => 'decimal', 'hour_volume' => 'decimal', 'course_type' => 'nullable_string', 'responsible_membership_id' => 'membership'],
        'course-registrations' => ['enrollment_id' => 'enrollments_parent', 'program_enrollment_id' => 'program-enrollments_parent', 'program_id' => 'programs_parent', 'academic_level_id' => 'levels_parent', 'academic_year_id' => 'years_parent', 'academic_period_id' => 'periods_parent'],
        'course-registration-items' => ['course_registration_id' => 'course-registrations_parent', 'teaching_unit_id' => 'units_parent', 'option_group' => 'nullable_string', 'attempt_number' => 'integer'],
        'examinations' => ['academic_year_id' => 'years_parent', 'academic_period_id' => 'periods_parent', 'teaching_element_id' => 'elements_parent', 'teacher_membership_id' => 'membership', 'name' => 'string', 'assessment_type' => 'string', 'session_code' => 'string', 'scheduled_at' => 'nullable_datetime', 'room' => 'nullable_string', 'maximum_score' => 'decimal', 'coefficient' => 'decimal'],
        'academic-rule-sets' => ['program_id' => 'programs_parent', 'version' => 'integer', 'schema_version' => 'integer', 'effective_from' => 'date', 'effective_until' => 'nullable_date', 'rules' => 'array'],
        'program-prerequisites' => ['program_id' => 'programs_parent', 'required_program_id' => 'programs_parent'],
        'academic-results' => ['course_registration_item_id' => 'items_parent', 'examination_id' => 'examinations_parent', 'score' => 'nullable_decimal', 'maximum_score' => 'decimal', 'mark_status' => 'string', 'comment' => 'nullable_string'],
        'transcripts' => ['program_enrollment_id' => 'program-enrollments_parent', 'academic_year_id' => 'years_parent', 'academic_period_id' => 'nullable_periods_parent', 'transcript_number' => 'string', 'kind' => 'string'],
        'transcript-lines' => ['transcript_id' => 'transcripts_parent', 'teaching_unit_id' => 'units_parent', 'unit_code' => 'string', 'unit_name' => 'string', 'credits' => 'decimal', 'average' => 'nullable_decimal', 'credits_earned' => 'decimal', 'decision' => 'string'],
        'internships' => ['program_enrollment_id' => 'program-enrollments_parent', 'company_name' => 'string', 'topic' => 'nullable_string', 'external_supervisor' => 'nullable_string', 'supervisor_membership_id' => 'membership', 'starts_on' => 'nullable_date', 'ends_on' => 'nullable_date'],
        'theses' => ['program_enrollment_id' => 'program-enrollments_parent', 'academic_level_id' => 'levels_parent', 'title' => 'string', 'abstract' => 'nullable_string', 'defense_date' => 'nullable_date'],
        'thesis-supervisors' => ['thesis_id' => 'theses_parent', 'school_membership_id' => 'membership', 'external_name' => 'nullable_string', 'role' => 'string'],
        'thesis-jury-members' => ['thesis_id' => 'theses_parent', 'school_membership_id' => 'membership', 'external_name' => 'nullable_string', 'role' => 'string'],
        'graduations' => ['program_enrollment_id' => 'program-enrollments_parent', 'award_name' => 'string', 'diploma_number' => 'string', 'issued_on' => 'nullable_date'],
    ];

    public function index(Request $request, School $school, string $resource): JsonResponse
    {
        $this->requireUniversityPermission($request, $resource, false);
        $table = $this->table($resource);
        $query = DB::table($table)->where('school_id', $school->getKey());
        if ($request->filled('status') && $resource !== 'school-capabilities') {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('q') && in_array($resource, ['faculties', 'departments', 'programs', 'academic-levels', 'teaching-units', 'teaching-elements'], true)) {
            $query->where(function (Builder $builder) use ($request): void {
                $term = '%'.$request->string('q')->toString().'%';
                $builder->where('name', 'like', $term)->orWhere('code', 'like', $term);
            });
        }
        $sortableByResource = [
            'faculties' => ['name', 'code', 'status'], 'departments' => ['name', 'code', 'status'],
            'programs' => ['name', 'code', 'award_level', 'status'], 'academic-levels' => ['name', 'code', 'position', 'status'],
            'teaching-units' => ['name', 'code', 'credits'], 'teaching-elements' => ['name', 'code', 'course_type'],
            'examinations' => ['name', 'scheduled_at', 'session_code'], 'program-enrollments' => ['student_number', 'status'],
            'course-registrations' => ['status', 'registered_at'], 'transcripts' => ['transcript_number', 'issued_at'],
        ];
        $sort = ltrim($request->string('sort', 'created_at')->toString(), '-');
        if ($sort === 'created_at' || in_array($sort, $sortableByResource[$resource] ?? [], true)) {
            $direction = str_starts_with($request->string('sort')->toString(), '-') || $request->string('direction', 'desc')->toString() === 'desc' ? 'desc' : 'asc';
            $query->orderBy($sort, $direction)->orderBy('id');
        } else {
            $query->orderByDesc('created_at')->orderByDesc('id');
        }

        return response()->json($query->paginate(min(max($request->integer('per_page', 25), 1), 100)));
    }

    public function store(Request $request, School $school, string $resource): JsonResponse
    {
        $this->requireUniversityPermission($request, $resource, true);
        $data = $this->validated($request, $resource, false, $school);
        $data['id'] = (string) Str::uuid();
        $data['school_id'] = $school->getKey();
        $data['created_at'] = now();
        $data['updated_at'] = now();
        if ($resource === 'academic-results') {
            abort_if(isset($data['score']) && (float) $data['score'] > (float) $data['maximum_score'], 422, 'La note dépasse le barème.');
            $data['entered_by_membership_id'] = $this->membership($request, $school)->getKey();
        }
        DB::table($this->table($resource))->insert($data);

        return response()->json(DB::table($this->table($resource))->where('school_id', $school->getKey())->where('id', $data['id'])->first(), 201);
    }

    public function show(School $school, string $resource, string $recordId): JsonResponse
    {
        abort_unless(request()->user('api')?->can('university.view'), 403);

        return response()->json($this->record($school, $resource, $recordId));
    }

    public function update(Request $request, School $school, string $resource, string $recordId): JsonResponse
    {
        $this->requireUniversityPermission($request, $resource, true);
        $record = $this->record($school, $resource, $recordId);
        abort_unless(in_array($record->status ?? null, ['draft', 'active', 'proposed'], true), 409, 'Cette ressource est verrouillée.');
        $data = $this->validated($request, $resource, true, $school);
        if ($resource === 'academic-results' && array_key_exists('score', $data) && $data['score'] !== $record->score) {
            $reason = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:2000']])['reason'];
            $nextScore = $data['score'];
            abort_if($nextScore !== null && (float) $nextScore > (float) ($data['maximum_score'] ?? $record->maximum_score), 422, 'La note dépasse le barème.');
            unset($data['score']);
            DB::table('academic_result_audits')->insert([
                'id' => (string) Str::uuid(), 'school_id' => $school->getKey(), 'academic_result_id' => $recordId,
                'old_score' => $record->score, 'new_score' => $nextScore, 'changed_by_membership_id' => $this->membership($request, $school)->getKey(),
                'reason' => $reason, 'created_at' => now(),
            ]);
            $data['score'] = $nextScore;
        }
        $data['updated_at'] = now();
        DB::table($this->table($resource))->where('school_id', $school->getKey())->where('id', $recordId)->update($data);

        return response()->json($this->record($school, $resource, $recordId));
    }

    public function archive(School $school, string $resource, string $recordId): JsonResponse
    {
        abort_unless(request()->user('api')?->can('university.manage'), 403);
        $record = $this->record($school, $resource, $recordId);
        abort_unless(property_exists($record, 'status'), 409, 'Cette ressource ne peut pas être archivée.');
        abort_unless(in_array($record->status, ['draft', 'active', 'proposed'], true), 409, 'Cette ressource est verrouillée.');
        DB::table($this->table($resource))->where('school_id', $school->getKey())->where('id', $recordId)->update(['status' => 'archived', 'updated_at' => now()]);

        return response()->json(['message' => 'Ressource archivée.']);
    }

    private function validated(Request $request, string $resource, bool $partial, School $school): array
    {
        $definitions = self::RESOURCES[$resource] ?? abort(404);
        $rules = [];
        foreach ($definitions as $field => $type) {
            $presence = $partial ? ['sometimes'] : (str_starts_with($type, 'nullable_') || $type === 'membership' ? ['sometimes'] : ['required']);
            $rules[$field] = array_merge($presence, match ($type) {
                'nullable_string' => ['nullable', 'string', 'max:5000'], 'string' => ['string', 'max:255'],
                'integer' => ['integer', 'min:0'], 'decimal' => ['numeric', 'min:0'], 'nullable_decimal' => ['nullable', 'numeric', 'min:0'],
                'boolean' => ['boolean'], 'array' => ['array'], 'date' => ['date'], 'nullable_date' => ['nullable', 'date'],
                'nullable_datetime' => ['nullable', 'date'], default => ['nullable', 'uuid'],
            });
        }
        $data = Validator::make($request->all(), $rules)->validate();
        if ($resource === 'academic-rule-sets' && isset($data['rules'])) {
            $data['rules'] = Validator::make($data['rules'], [
                'minimum_score' => ['sometimes', 'numeric'],
                'maximum_score' => ['sometimes', 'numeric', 'gt:minimum_score'],
                'unit_pass_threshold' => ['sometimes', 'numeric', 'gte:minimum_score', 'lte:maximum_score'],
                'rounding_scale' => ['sometimes', 'integer', 'between:0,6'],
                'rounding_mode' => ['sometimes', 'in:half_up,half_down,up,down'],
                'element_weights' => ['sometimes', 'array'],
                'element_weights.*' => ['numeric', 'gt:0'],
                'compensation' => ['sometimes', 'array:enabled,scope,minimum_average'],
                'compensation.enabled' => ['sometimes', 'boolean'],
                'compensation.scope' => ['sometimes', 'in:unit,semester,year'],
                'compensation.minimum_average' => ['sometimes', 'numeric'],
                'resit' => ['sometimes', 'array:enabled,session_code,retained_attempt'],
                'resit.enabled' => ['sometimes', 'boolean'],
                'resit.session_code' => ['sometimes', 'string', 'max:40'],
                'resit.retained_attempt' => ['sometimes', 'in:best,last'],
                'progression' => ['sometimes', 'array:minimum_credits,minimum_average,mandatory_units_required'],
                'progression.minimum_credits' => ['sometimes', 'numeric', 'min:0'],
                'progression.minimum_average' => ['sometimes', 'numeric'],
                'progression.mandatory_units_required' => ['sometimes', 'boolean'],
                'graduation' => ['sometimes', 'array:required_credits,internship_required,thesis_required'],
                'graduation.required_credits' => ['sometimes', 'numeric', 'min:0'],
                'graduation.internship_required' => ['sometimes', 'boolean'],
                'graduation.thesis_required' => ['sometimes', 'boolean'],
            ])->validate();
        }
        foreach ($definitions as $field => $type) {
            if (! isset($data[$field]) || ! str_contains($type, '_parent') && $type !== 'membership') {
                continue;
            }
            $relation = str_starts_with($type, 'nullable_') ? substr($type, 9) : $type;
            $table = $relation === 'membership' ? 'school_memberships' : match (str_replace('_parent', '', $relation)) {
                'departments' => 'faculties', 'programs' => 'programs', 'levels' => 'academic_levels', 'units' => 'teaching_units',
                'elements' => 'teaching_elements', 'course-registrations' => 'course_registrations', 'items' => 'course_registration_items',
                'examinations' => 'examinations', 'periods' => 'academic_periods', 'years' => 'academic_years',
                'program-enrollments' => 'program_enrollments', 'enrollments' => 'enrollments', 'students' => 'students', default => null,
            };
            $tenantScoped = $table !== null && in_array('school_id', Schema::getColumnListing($table), true);
            $query = DB::table($table ?? 'school_memberships')->where('id', $data[$field]);
            if ($tenantScoped) {
                $query->where('school_id', $school->getKey());
            }
            if ($relation === 'membership') {
                $query->where('status', 'active');
            }
            abort_unless($query->exists(), 422, "La relation {$field} est invalide pour cet établissement.");
        }

        return $data;
    }

    private function record(School $school, string $resource, string $recordId): object
    {
        return DB::table($this->table($resource))->where('school_id', $school->getKey())->where('id', $recordId)->firstOrFail();
    }

    private function table(string $resource): string
    {
        return match (true) {
            isset(self::RESOURCES[$resource]) => str_replace('-', '_', $resource),
            default => abort(404),
        };
    }

    private function requireUniversityPermission(Request $request, string $resource, bool $write): void
    {
        $permission = match ($resource) {
            'school-capabilities' => 'schools.update',
            'academic-results' => 'university.results.record',
            'academic-rule-sets', 'academic-outcomes', 'thesis-jury-members' => 'university.jury.manage',
            'transcripts', 'transcript-lines' => 'university.transcripts.issue',
            'graduations' => 'university.graduations.issue',
            default => $write ? 'university.manage' : 'university.view',
        };
        abort_unless($request->user('api')?->can($permission), 403);
    }

    public function validateResult(Request $request, School $school, string $recordId): JsonResponse
    {
        $result = DB::table('academic_results')->where('school_id', $school->getKey())->where('id', $recordId)->firstOrFail();
        abort_unless($result->status === 'draft' && ($result->score === null || (float) $result->score <= (float) $result->maximum_score), 409, 'Le résultat ne peut pas être validé.');
        DB::table('academic_results')->where('id', $recordId)->update([
            'status' => 'validated', 'validated_by_membership_id' => $this->membership($request, $school)->getKey(),
            'validated_at' => now(), 'updated_at' => now(),
        ]);

        return response()->json($this->record($school, 'academic-results', $recordId));
    }

    public function approveRuleSet(Request $request, School $school, string $recordId): JsonResponse
    {
        $ruleSet = DB::table('academic_rule_sets')->where('school_id', $school->getKey())->where('id', $recordId)->firstOrFail();
        abort_unless($ruleSet->status === 'draft' && $ruleSet->approved_at === null, 409, 'Seule une version en brouillon peut être approuvée.');
        $rules = json_decode($ruleSet->rules, true, flags: JSON_THROW_ON_ERROR);
        Validator::make($rules, [
            'minimum_score' => ['required', 'numeric'],
            'maximum_score' => ['required', 'numeric', 'gt:minimum_score'],
            'unit_pass_threshold' => ['required', 'numeric', 'gte:minimum_score', 'lte:maximum_score'],
            'rounding_scale' => ['required', 'integer', 'between:0,6'],
            'rounding_mode' => ['required', 'in:half_up,half_down,up,down'],
        ])->validate();
        DB::table('academic_rule_sets')->where('id', $recordId)->update([
            'status' => 'approved',
            'approved_by_membership_id' => $this->membership($request, $school)->getKey(),
            'approved_at' => now(), 'updated_at' => now(),
        ]);

        return response()->json($this->record($school, 'academic-rule-sets', $recordId));
    }

    private function membership(Request $request, School $school): SchoolMembership
    {
        return SchoolMembership::query()->where('school_id', $school->getKey())
            ->where('user_id', $request->user('api')->getKey())->where('status', 'active')->firstOrFail();
    }
}
