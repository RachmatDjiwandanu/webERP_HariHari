<?php

namespace App\Shared\Enums;

enum SaleStatus: string
{
    case Lunas = 'lunas';
    case Pending = 'pending';
    case Batal = 'batal';
}
