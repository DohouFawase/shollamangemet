<?php

namespace App\Models;

use App\Models\Domain\Parents\Models\ParentProfile;
use App\Models\Domain\Schools\Models\SchoolMembership;
use App\Models\Domain\Students\Models\StudentProfile;
use Database\Factories\UserFactory;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Tymon\JWTAuth\Contracts\JWTSubject;

#[Fillable(['name', 'email', 'password', 'is_active', 'must_change_password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements JWTSubject, MustVerifyEmail
{
    protected string $guard_name = 'api';

    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, HasUuids, MustVerifyEmailTrait, Notifiable;

    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    public function schoolMemberships(): HasMany
    {
        return $this->hasMany(SchoolMembership::class);
    }

    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    public function parentProfile(): HasOne
    {
        return $this->hasOne(ParentProfile::class);
    }

    public function isSuperAdmin(): bool
    {
        $roleTable = config('permission.table_names.roles');
        $modelHasRolesTable = config('permission.table_names.model_has_roles');
        $rolePivotKey = config('permission.column_names.role_pivot_key') ?: 'role_id';
        $modelMorphKey = config('permission.column_names.model_morph_key');
        $teamForeignKey = config('permission.column_names.team_foreign_key');

        return DB::table($modelHasRolesTable)
            ->join($roleTable, "{$roleTable}.id", '=', "{$modelHasRolesTable}.{$rolePivotKey}")
            ->where("{$modelHasRolesTable}.{$modelMorphKey}", $this->getKey())
            ->where("{$modelHasRolesTable}.model_type", $this->getMorphClass())
            ->whereNull("{$modelHasRolesTable}.{$teamForeignKey}")
            ->whereNull("{$roleTable}.{$teamForeignKey}")
            ->where("{$roleTable}.name", config('school.super_admin_role', 'Super Admin'))
            ->where("{$roleTable}.guard_name", 'api')
            ->exists();
    }

    /**
     * @return array<string, mixed>
     */
    public function getJWTCustomClaims(): array
    {
        return [];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }
}
