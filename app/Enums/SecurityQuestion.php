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

    public function label(): string
    {
        return match ($this) {
            self::FirstPet => __('workspace.security_questions.first_pet'),
            self::BirthCity => __('workspace.security_questions.birth_city'),
            self::FirstSchool => __('workspace.security_questions.first_school'),
            self::MotherMaidenName => __('workspace.security_questions.mother_maiden_name'),
            self::ChildhoodNickname => __('workspace.security_questions.childhood_nickname')
        };
    }
}
