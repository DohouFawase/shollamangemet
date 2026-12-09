<?php

namespace App\Http\Controllers\Api\V1\Schools;

use App\Application\Actions\Schools\CreateSchoolAction;
use App\Application\DTOs\Schools\CreateSchoolData;
use App\Application\Queries\Schools\ListSchoolsQuery;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Schools\StoreSchoolRequest;
use App\Http\Resources\Api\V1\Schools\SchoolResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SchoolController extends Controller
{
    public function index(Request $request, ListSchoolsQuery $query): JsonResponse
    {
        $schools = $query->handle($request->user());

        return response()->json(SchoolResource::collection($schools));
    }

    public function store(StoreSchoolRequest $request, CreateSchoolAction $action): JsonResponse
    {
        /** @var User $owner */
        $owner = $request->user();
        $data = $request->validated();
        $school = $action->handle(new CreateSchoolData($data['name'], $data['slug']), $owner);

        return response()->json(SchoolResource::make($school), 201);
    }
}
