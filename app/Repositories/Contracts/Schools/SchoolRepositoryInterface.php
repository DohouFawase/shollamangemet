<?php

namespace App\Repositories\Contracts\Schools;

use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Schools\Models\SchoolMembership;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

interface SchoolRepositoryInterface
{
    /** @return Collection<int, School> */
    public function forUser(User $user): Collection;

    /** @param array{name: string, slug: string} $attributes */
    public function create(array $attributes): School;

    /** @param array{user_id: string, school_id: string, status: string, joined_at: Carbon} $attributes */
    public function createMembership(array $attributes): SchoolMembership;
}
