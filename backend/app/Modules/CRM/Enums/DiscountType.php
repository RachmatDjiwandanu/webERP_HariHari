<?php

namespace App\Modules\CRM\Enums;

enum DiscountType: string
{
    case Persen = 'persen';
    case Nominal = 'nominal';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
