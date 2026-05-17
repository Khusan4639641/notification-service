<?php

namespace App\Domain\Notifications\Enums;

enum Channel: string
{
    case Sms = 'sms';
    case Email = 'email';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
