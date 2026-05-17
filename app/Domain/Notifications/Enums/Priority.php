<?php

namespace App\Domain\Notifications\Enums;

enum Priority: string
{
    case Transactional = 'transactional';
    case Marketing = 'marketing';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
