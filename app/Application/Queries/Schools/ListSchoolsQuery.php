<?php

namespace App\Application\Queries\Schools;

use App\Models\Domain\Schools\Models\School;
use App\Models\User;
use App\Repositories\Contracts\Schools\SchoolRepositoryInterface;
use Illuminate\Support\Collection;

final readonly class ListSchoolsQuery
{
    public function __construct(private SchoolRepositoryInterface $schools) {}

    /** @return Collection<int, School> */
    public function handle(User $user): Collection
    {
        return $this->schools->forUser($user);
    }
}
