<?php

namespace App\Http\Middleware;

use App\Models\Domain\Schools\Models\School;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RequireUniversitySchoolType
{
    public function handle(Request $request, Closure $next): Response
    {
        $school = $request->attributes->get('current_school');
        if (! $school instanceof School) {
            $routeSchool = $request->route('school');
            $school = $routeSchool instanceof School ? $routeSchool : School::query()->findOrFail($routeSchool);
        }

        if ($request->route('resource') === 'school-capabilities') {
            abort_unless($request->user('api')?->can('schools.update'), 403);
        } else {
            $enabledByType = in_array($school->school_type, ['university', 'higher_institute'], true);
            $enabledBySchool = DB::table('school_capabilities')
                ->where('school_id', $school->getKey())->where('capability_key', 'university_academics')->where('enabled', true)->exists();
            abort_unless($enabledByType || $enabledBySchool, 404);
        }

        return $next($request);
    }
}
