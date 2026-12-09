<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

#[Fillable(['user_id', 'code_hash', 'expires_at', 'attempts'])]
class EmailVerificationCode extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    public static function issueFor(User $user): string
    {
        $code = (string) random_int(100000, 999999);

        self::updateOrCreate(
            ['user_id' => $user->getKey()],
            [
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(10),
                'attempts' => 0,
            ],
        );

        return $code;
    }
}
