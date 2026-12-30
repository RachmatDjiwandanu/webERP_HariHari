<?php

namespace App\Modules\CRM\Enums;

enum CustomerType: string
{
    case Umum = 'umum';
    case Member = 'member';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
