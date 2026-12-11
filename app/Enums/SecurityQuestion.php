<?php

namespace App\Enums;

enum SecurityQuestion: string
{
    case FirstPet = 'What was the name of your first pet?';
    case BirthCity = 'In what city were you born?';
    case FirstSchool = 'What was the name of your first school?';
    case MotherMaidenName = "What is your mother's maiden name?";
    case ChildhoodNickname = 'What was your childhood nickname?';

    public static function values(): array
    {
        $values = [];

        foreach (self::cases() as $question) {
            $values[] = $question->value;
        }

        return $values;
    }
}
