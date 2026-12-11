<?php

use App\Http\Middleware\RequireChangedStudentPassword;
use App\Http\Middleware\ResolveSchoolContext;
use App\Http\Middleware\ResolveSchoolSubdomain;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/v1/auth.php'))
                ->group(base_path('routes/v1/parent.php'))
                ->group(base_path('routes/v1/enrollment.php'))
                ->group(base_path('routes/v1/school.php'))
                ->group(base_path('routes/v1/student.php'))
                ->group(base_path('routes/v1/class.php'))
                ->group(base_path('routes/v1/subject.php'))
                ->group(base_path('routes/v1/teacher.php'))
                ->group(base_path('routes/v1/attendance.php'))
                ->group(base_path('routes/v1/homework.php'))
                ->group(base_path('routes/v1/academic.php'))
                ->group(base_path('routes/v1/finance.php'))
                ->group(base_path('routes/v1/reports.php'))
                ->group(base_path('routes/v1/notifications.php'))
                ->group(base_path('routes/v1/documents.php'));

            Route::middleware('api')->prefix('api')->group(base_path('routes/v1/university.php'));

        },
    )
    ->withCommands([app_path('Console/Commands')])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'school.context' => ResolveSchoolContext::class,
            'school.subdomain' => ResolveSchoolSubdomain::class,
            'student.password.changed' => RequireChangedStudentPassword::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
