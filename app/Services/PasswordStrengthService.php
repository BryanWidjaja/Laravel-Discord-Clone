<?php

namespace App\Services;

class PasswordStrengthService
{
    private const POINTS_PER_CHARACTER = 4;

    private const MAX_LENGTH_POINTS = 40;

    private const UPPERCASE_POINTS = 15;

    private const LOWERCASE_POINTS = 10;

    private const DIGIT_POINTS = 15;

    private const SPECIAL_POINTS = 20;

    public function score(string $password): int
    {
        $rawLengthPoints = strlen($password) * self::POINTS_PER_CHARACTER;
        $lengthPoints = min($rawLengthPoints, self::MAX_LENGTH_POINTS);
        $totalScore = $lengthPoints;

        if (preg_match('/[A-Z]/', $password) === 1) {
            $totalScore += self::UPPERCASE_POINTS;
        }

        if (preg_match('/[a-z]/', $password) === 1) {
            $totalScore += self::LOWERCASE_POINTS;
        }

        if (preg_match('/[0-9]/', $password) === 1) {
            $totalScore += self::DIGIT_POINTS;
        }

        if (preg_match('/[^A-Za-z0-9]/', $password) === 1) {
            $totalScore += self::SPECIAL_POINTS;
        }

        return min(100, $totalScore);
    }
}
