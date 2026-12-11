<?php

namespace App\Enums;

enum ServerCategory: string
{
    case Gaming = 'Gaming';
    case Music = 'Music';
    case Education = 'Education';
    case ScienceAndTech = 'Science & Tech';
    case Entertainment = 'Entertainment';
    case Community = 'Community';

    public static function values(): array
    {
        $values = [];

        foreach (self::cases() as $category) {
            $values[] = $category->value;
        }

        return $values;
    }
}
