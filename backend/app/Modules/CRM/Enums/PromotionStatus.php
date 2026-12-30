<?php

namespace App\Modules\CRM\Enums;

enum PromotionStatus: string
{
    case Aktif = 'aktif';
    case Nonaktif = 'nonaktif';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
