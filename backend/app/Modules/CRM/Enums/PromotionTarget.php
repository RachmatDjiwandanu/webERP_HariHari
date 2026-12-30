<?php

namespace App\Modules\CRM\Enums;

enum PromotionTarget: string
{
    case Semua = 'semua';
    case Member = 'member';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
