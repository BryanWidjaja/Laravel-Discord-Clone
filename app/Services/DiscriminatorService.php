<?php

namespace App\Services;

use App\Models\User;
use RuntimeException;

class DiscriminatorService
{
    private const MAX_ATTEMPTS = 250;

    public function generateUniqueFor(string $username): string
    {
        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $candidate = str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);

            $exists = User::query()
                ->where('username', $username)
                ->where('discriminator', $candidate)
                ->exists();

            if (! $exists) {
                return $candidate;
            }
        }

        throw new RuntimeException(
            'Unable to allocate a unique discriminator for username: ' . $username
        );
    }
}
