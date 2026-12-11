<?php

namespace Database\Factories;

use App\Enums\PresenceStatus;
use App\Enums\SecurityQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    public function definition(): array
    {
        $username = strtolower(fake()->unique()->userName());
        $cleanUsername = preg_replace('/[^a-z0-9_]/', '', $username);

        if (! is_string($cleanUsername) || strlen($cleanUsername) < 3) {
            $cleanUsername = 'user' . random_int(100, 999);
        }

        return [
            'username' => substr($cleanUsername, 0, 24),
            'discriminator' => str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT),
            'display_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('password123'),
            'google_id' => null,
            'avatar_path' => null,
            'banner_path' => null,
            'bio' => fake()->sentence(),
            'security_question' => SecurityQuestion::FirstPet->value,
            'security_answer_hash' => Hash::make('fluffy'),
            'presence_status' => PresenceStatus::Offline,
            'last_active_at' => now(),
            'remember_token' => Str::random(10)
        ];
    }
}
