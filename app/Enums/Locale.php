<?php

namespace App\Enums;

enum Locale: string
{
    case English = 'en';
    case Indonesian = 'id';

    public const COOKIE_NAME = 'discord_locale';

    public const COOKIE_MINUTES = 525600;

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function tryFromInput(?string $value): ?self
    {
        if ($value === null) {
            return null;
        }

        $normalized = strtolower(trim($value));

        if ($normalized === '') {
            return null;
        }

        $primary = explode('-', str_replace('_', '-', $normalized))[0];

        return self::tryFrom($primary);
    }

    public static function default(): self
    {
        return self::tryFromInput(config('app.locale')) ?? self::English;
    }

    public static function current(): self
    {
        return self::tryFromInput(app()->getLocale()) ?? self::default();
    }

    public function intlTag(): string
    {
        return match ($this) {
            self::English => 'en-US',
            self::Indonesian => 'id-ID'
        };
    }

    public function nativeName(): string
    {
        return match ($this) {
            self::English => 'English, US',
            self::Indonesian => 'Bahasa Indonesia'
        };
    }

    public function label(): string
    {
        return __('settings.language.names.' . $this->value);
    }
}
