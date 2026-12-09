<?php

namespace App\Providers;

use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Grades\Models\Evaluation;
use App\Models\Domain\Grades\Models\Grade;
use App\Models\Domain\Parents\Models\ParentStudent;
use App\Models\Domain\Schools\Models\SchoolMembership;
use App\Models\Domain\Students\Models\Student;
use App\Models\User;
use App\Policies\EnrollmentPolicy;
use App\Observers\Grades\EvaluationObserver;
use App\Observers\Grades\GradeObserver;
use App\Policies\ParentStudentPolicy;
use App\Policies\SchoolMembershipPolicy;
use App\Policies\StudentPortalPolicy;
use App\Repositories\Contracts\Identity\EmailVerificationCodeRepositoryInterface;
use App\Repositories\Contracts\Identity\UserRepositoryInterface;
use App\Repositories\Contracts\Schools\SchoolAuthSettingsRepositoryInterface;
use App\Repositories\Contracts\Schools\SchoolRepositoryInterface;
use App\Repositories\Eloquent\Identity\EloquentEmailVerificationCodeRepository;
use App\Repositories\Eloquent\Identity\EloquentUserRepository;
use App\Repositories\Eloquent\Schools\EloquentSchoolAuthSettingsRepository;
use App\Repositories\Eloquent\Schools\EloquentSchoolRepository;
use Illuminate\Auth\Contracts\CanResetPassword;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SchoolRepositoryInterface::class, EloquentSchoolRepository::class);
        $this->app->bind(SchoolAuthSettingsRepositoryInterface::class, EloquentSchoolAuthSettingsRepository::class);
        $this->app->bind(UserRepositoryInterface::class, EloquentUserRepository::class);
        $this->app->bind(EmailVerificationCodeRepositoryInterface::class, EloquentEmailVerificationCodeRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(SchoolMembership::class, SchoolMembershipPolicy::class);
        Gate::policy(Student::class, StudentPortalPolicy::class);
        Gate::policy(ParentStudent::class, ParentStudentPolicy::class);
        Gate::policy(Enrollment::class, EnrollmentPolicy::class);
        Evaluation::observe(EvaluationObserver::class);
        Grade::observe(GradeObserver::class);
        Gate::before(fn (User $user): ?bool => $user->isSuperAdmin() ? true : null);

        RateLimiter::for('auth', function (Request $request): Limit {
            $email = Str::lower($request->string('email')->toString());

            return Limit::perMinute(5)->by(Str::transliterate($email.'|'.$request->ip()));
        });

        RateLimiter::for('student-auth', function (Request $request): Limit {
            $identifier = Str::lower($request->string('identifier')->toString());

            return Limit::perMinute(5)->by(Str::transliterate($identifier.'|'.$request->ip()));
        });

        ResetPassword::createUrlUsing(function (CanResetPassword $user, string $token): string {
            return rtrim((string) config('app.frontend_url'), '/').'/reset-password?'.http_build_query([
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ]);
        });
    }
}
