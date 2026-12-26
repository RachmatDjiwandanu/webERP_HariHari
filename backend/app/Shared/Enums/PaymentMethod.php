<?php

namespace App\Shared\Enums;

enum PaymentMethod: string
{
    case Tunai = 'tunai';
    case Qris = 'qris';
    case Transfer = 'transfer';
    case Debit = 'debit';
}
