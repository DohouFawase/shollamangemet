<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireChangedStudentPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('sanctum');
        abort_unless($user?->tokenCan('student:portal'), 403, 'This token cannot access the student portal.');
        abort_if($user->must_change_password, 403, 'A password change is required before continuing.');

        return $next($request);
    }
}
