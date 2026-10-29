<?php

namespace App\Models\Passport;

use Laravel\Passport\AuthCode as PassportAuthCode;

/**
 * @property string $id
 * @property string|null $nonce
 * @property int|null $auth_time
 */
class AuthCode extends PassportAuthCode
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'auth_time' => 'integer',
        ];
    }
}
