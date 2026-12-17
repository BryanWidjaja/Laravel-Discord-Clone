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

    public function label(): string
    {
        return match ($this) {
            self::Gaming => __('workspace.categories.gaming'),
            self::Music => __('workspace.categories.music'),
            self::Education => __('workspace.categories.education'),
            self::ScienceAndTech => __('workspace.categories.science_and_tech'),
            self::Entertainment => __('workspace.categories.entertainment'),
            self::Community => __('workspace.categories.community')
        };
    }
}
