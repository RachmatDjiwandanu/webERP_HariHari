<?php

namespace App\Shared\Enums;

enum UserRole: string
{
    case Admin = 'Admin';
    case Kasir = 'Kasir';
    case StaffGudang = 'Staff Gudang';
    case StaffPembelian = 'Staff Pembelian';
    case Manajer = 'Manajer';
}
