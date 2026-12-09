<?php

namespace App\Repositories\Contracts\Identity;

use App\Models\User;

interface UserRepositoryInterface
{
    /** @param array{name: string, email: string, password: string} $attributes */
    public function create(array $attributes): User;
}
