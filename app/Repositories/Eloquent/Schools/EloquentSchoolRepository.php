<?php

namespace App\Repositories\Eloquent\Schools;

use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Schools\Models\SchoolMembership;
use App\Models\User;
use App\Repositories\Contracts\Schools\SchoolRepositoryInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class EloquentSchoolRepository implements SchoolRepositoryInterface
{
    /** @return Collection<int, School> */
    public function forUser(User $user): Collection
    {
        if ($user->isSuperAdmin()) {
            return School::query()->get();
        }

        return School::query()
            ->whereHas('memberships', fn ($query) => $query
                ->where('user_id', $user->getKey())
                ->where('status', 'active'))
            ->get();
    }

    /** @param array{name: string, slug: string} $attributes */
    public function create(array $attributes): School
    {
        return School::query()->create($attributes);
    }

    /** @param array{user_id: string, school_id: string, status: string, joined_at: Carbon} $attributes */
    public function createMembership(array $attributes): SchoolMembership
    {
        return SchoolMembership::query()->create($attributes);
    }
}
