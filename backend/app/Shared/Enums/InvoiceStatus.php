<?php

namespace App\Shared\Enums;

enum InvoiceStatus: string
{
    case BelumBayar = 'belum_bayar';
    case Lunas = 'lunas';
    case Batal = 'batal';
}
