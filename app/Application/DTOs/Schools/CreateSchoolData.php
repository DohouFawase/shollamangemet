<?php

namespace App\Application\DTOs\Schools;

final readonly class CreateSchoolData
{
    public function __construct(
        public string $name,
        public string $slug,
        public ?string $schoolType = null,
    ) {}
}
