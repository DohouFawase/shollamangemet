<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Finance\FeeResource;
use App\Models\Domain\Finance\Models\Fee;
use App\Models\Domain\Finance\Models\FeeCategory;
use App\Models\Domain\Schools\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FeeController extends Controller
{
    public function index(Request $request, School $school): JsonResponse
    {
        $filters = $request->validate([
            'academic_year_id' => ['sometimes', 'uuid', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'school_class_id' => ['sometimes', 'uuid', Rule::exists('school_classes', 'id')->where('school_id', $school->getKey())],
            'is_active' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);
        $fees = Fee::query()->where('school_id', $school->getKey())
            ->when(isset($filters['academic_year_id']), fn ($query) => $query->where('academic_year_id', $filters['academic_year_id']))
            ->when(isset($filters['school_class_id']), fn ($query) => $query->where(fn ($nested) => $nested->whereNull('school_class_id')->orWhere('school_class_id', $filters['school_class_id'])))
            ->when(isset($filters['is_active']), fn ($query) => $query->where('is_active', $filters['is_active']))
            ->with(['academicYear', 'schoolClass', 'category'])->orderBy('due_at')->paginate($filters['per_page'] ?? 25);

        return response()->json(FeeResource::collection($fees)->response()->getData(true));
    }

    public function categories(School $school): JsonResponse
    {
        return response()->json(FeeCategory::query()->where('school_id', $school->getKey())->orderBy('name')->get());
    }

    public function storeCategory(Request $request, School $school): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('fee_categories', 'name')->where('school_id', $school->getKey())],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);

        return response()->json(FeeCategory::query()->create([...$data, 'school_id' => $school->getKey()]), 201);
    }

    public function store(Request $request, School $school): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(['registration', 'tuition', 'other'])],
            'amount' => ['required', 'integer', 'min:1'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'due_at' => ['sometimes', 'nullable', 'date'],
            'academic_year_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'school_class_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('school_classes', 'id')->where('school_id', $school->getKey())],
            'fee_category_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('fee_categories', 'id')->where('school_id', $school->getKey())],
        ]);
        $fee = Fee::query()->create([...$data, 'school_id' => $school->getKey(), 'currency' => strtoupper($data['currency'] ?? 'XOF')]);

        return response()->json(FeeResource::make($fee->load(['academicYear', 'schoolClass', 'category'])), 201);
    }

    public function show(School $school, string $feeId): JsonResponse
    {
        $fee = Fee::query()->where('school_id', $school->getKey())->with(['academicYear', 'schoolClass', 'category'])->findOrFail($feeId);

        return response()->json(FeeResource::make($fee));
    }

    public function update(Request $request, School $school, string $feeId): JsonResponse
    {
        $fee = Fee::query()->where('school_id', $school->getKey())->findOrFail($feeId);
        abort_if($fee->allocations()->exists(), 409, 'Un frais ayant déjà reçu un paiement ne peut plus être modifié.');
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'type' => ['sometimes', 'required', Rule::in(['registration', 'tuition', 'other'])],
            'amount' => ['sometimes', 'required', 'integer', 'min:1'],
            'currency' => ['sometimes', 'required', 'string', 'size:3'],
            'due_at' => ['sometimes', 'nullable', 'date'],
            'academic_year_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'school_class_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('school_classes', 'id')->where('school_id', $school->getKey())],
            'fee_category_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('fee_categories', 'id')->where('school_id', $school->getKey())],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        if (isset($data['currency'])) {
            $data['currency'] = strtoupper($data['currency']);
        }
        $fee->update($data);

        return response()->json(FeeResource::make($fee->refresh()->load(['academicYear', 'schoolClass', 'category'])));
    }

    public function destroy(School $school, string $feeId): JsonResponse
    {
        $fee = Fee::query()->where('school_id', $school->getKey())->findOrFail($feeId);
        abort_if($fee->allocations()->exists(), 409, 'Un frais ayant des transactions doit être archivé, pas supprimé.');
        $fee->update(['is_active' => false]);

        return response()->json(['message' => 'Frais archivé.']);
    }
}
