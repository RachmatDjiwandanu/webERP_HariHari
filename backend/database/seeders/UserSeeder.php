<?php

namespace Database\Seeders;

use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Models\User;
use App\Shared\Enums\ActiveStatus;
use App\Shared\Enums\UserRole;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $roleIds = Role::query()->pluck('id_role', 'nama_role');

        $accounts = [
            ['role' => UserRole::Admin, 'nama_lengkap' => 'Administrator Hari Hari', 'username' => 'admin', 'email' => 'admin@harihari.test'],
            ['role' => UserRole::Kasir, 'nama_lengkap' => 'Kasir Hari Hari', 'username' => 'kasir', 'email' => 'kasir@harihari.test'],
            ['role' => UserRole::StaffGudang, 'nama_lengkap' => 'Staff Gudang Hari Hari', 'username' => 'gudang', 'email' => 'gudang@harihari.test'],
            ['role' => UserRole::StaffPembelian, 'nama_lengkap' => 'Staff Pembelian Hari Hari', 'username' => 'pembelian', 'email' => 'pembelian@harihari.test'],
            ['role' => UserRole::Manajer, 'nama_lengkap' => 'Manajer Hari Hari', 'username' => 'manajer', 'email' => 'manajer@harihari.test'],
        ];

        foreach ($accounts as $account) {
            User::query()->updateOrCreate(
                ['username' => $account['username']],
                [
                    'id_role' => $roleIds[$account['role']->value],
                    'nama_lengkap' => $account['nama_lengkap'],
                    'email' => $account['email'],
                    'password' => 'password',
                    'status' => ActiveStatus::Aktif,
                ],
            );
        }
    }
}
