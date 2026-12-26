<?php

namespace App\Shared\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Selesai = 'selesai';
    case Batal = 'batal';
}
