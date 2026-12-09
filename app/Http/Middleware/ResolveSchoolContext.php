<?php

namespace App\Http\Middleware;

use App\Models\Domain\Schools\Models\School;
use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

class ResolveSchoolContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $school = $request->route('school');

        if (! $school instanceof School) {
            $school = School::query()->findOrFail($school);
            $request->route()->setParameter('school', $school);
        }

        $user = $request->user('api');
        $membership = $school->memberships()
            ->where('user_id', $user->getKey())
            ->where('status', 'active')
            ->first();

        if ($membership === null && ! $user->isSuperAdmin()) {
            abort(403, 'You are not an active member of this school.');
        }

        app(PermissionRegistrar::class)->setPermissionsTeamId($school->getKey());
        $user->unsetRelation('roles')->unsetRelation('permissions');

        if ($school->status !== 'active' && ! $user->isSuperAdmin() && ! $user->can('schools.update')) {
            app(PermissionRegistrar::class)->setPermissionsTeamId(null);
            abort(403, 'This school is inactive.');
        }

        $request->attributes->set('current_school', $school);

        try {
            return $next($request);
        } finally {
            app(PermissionRegistrar::class)->setPermissionsTeamId(null);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }
    }
}
