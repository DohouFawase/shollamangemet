<?php

namespace App\Http\Middleware;

use App\Models\Domain\Schools\Models\School;
use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

class ResolveSchoolSubdomain
{
    public function handle(Request $request, Closure $next): Response
    {
        $school = School::query()->where('slug', $request->route('schoolSlug'))->firstOrFail();
        abort_unless($school->status === 'active', 403, 'This school is inactive.');

        $registrar = app(PermissionRegistrar::class);
        $previousTeam = $registrar->getPermissionsTeamId();
        $registrar->setPermissionsTeamId($school->getKey());
        $request->attributes->set('current_school', $school);

        if ($user = $request->user('sanctum') ?? $request->user('api')) {
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }

        try {
            return $next($request);
        } finally {
            $registrar->setPermissionsTeamId($previousTeam);
            if ($user ?? null) {
                $user->unsetRelation('roles')->unsetRelation('permissions');
            }
        }
    }
}
