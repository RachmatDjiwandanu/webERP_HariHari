<?php

namespace Database\Seeders;

use App\Modules\Auth\Models\Role;
use App\Shared\Enums\UserRole;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['id_role' => 1, 'nama_role' => UserRole::Admin->value, 'deskripsi' => 'Mengelola data master dan akun pengguna'],
            ['id_role' => 2, 'nama_role' => UserRole::Kasir->value, 'deskripsi' => 'Memproses transaksi penjualan dan struk'],
            ['id_role' => 3, 'nama_role' => UserRole::StaffGudang->value, 'deskripsi' => 'Mengelola stok, penerimaan barang, serta barang masuk dan keluar'],
            ['id_role' => 4, 'nama_role' => UserRole::StaffPembelian->value, 'deskripsi' => 'Mengelola data supplier dan pesanan pembelian'],
            ['id_role' => 5, 'nama_role' => UserRole::Manajer->value, 'deskripsi' => 'Memantau dashboard, laporan, dan aktivitas operasional'],
        ];

        Role::query()->upsert($roles, ['id_role'], ['nama_role', 'deskripsi']);
    }
}
