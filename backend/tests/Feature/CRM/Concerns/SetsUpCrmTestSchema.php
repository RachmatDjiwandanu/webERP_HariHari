<?php

namespace Tests\Feature\CRM\Concerns;

use App\Modules\Auth\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

trait SetsUpCrmTestSchema
{
    protected function setUpCrmSupportingSchema(): void
    {
        if (! Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table): void {
                $table->increments('id_role');
                $table->string('nama_role', 50)->unique();
                $table->string('deskripsi', 255)->nullable();
                $table->timestamps();
            });

            DB::table('roles')->insert([
                ['id_role' => 1, 'nama_role' => 'Admin', 'deskripsi' => 'Admin'],
                ['id_role' => 2, 'nama_role' => 'Kasir', 'deskripsi' => 'Kasir'],
                ['id_role' => 3, 'nama_role' => 'Staff Gudang', 'deskripsi' => 'Staff Gudang'],
                ['id_role' => 4, 'nama_role' => 'Staff Pembelian', 'deskripsi' => 'Staff Pembelian'],
                ['id_role' => 5, 'nama_role' => 'Manajer', 'deskripsi' => 'Manajer'],
            ]);
        }

        if (! Schema::hasColumn('users', 'id_role')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->unsignedInteger('id_role')->default(1);
                $table->string('status', 20)->default('aktif');
            });
        }

        if (! Schema::hasTable('items')) {
            Schema::create('items', function (Blueprint $table): void {
                $table->increments('id_item');
                $table->string('kode_barcode', 50)->unique();
                $table->string('nama_item', 150);
                $table->string('satuan', 20)->default('pcs');
                $table->decimal('harga_jual', 12, 2)->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('sales')) {
            Schema::create('sales', function (Blueprint $table): void {
                $table->increments('id_sale');
                $table->string('no_transaksi', 30)->unique();
                $table->unsignedInteger('id_customer')->nullable();
                $table->unsignedInteger('id_user')->nullable();
                $table->dateTime('tanggal_transaksi');
                $table->decimal('total_belanja', 12, 2)->default(0);
                $table->unsignedInteger('id_promotion')->nullable();
                $table->decimal('diskon', 12, 2)->default(0);
                $table->decimal('total_bayar', 12, 2)->default(0);
                $table->enum('metode_pembayaran', ['tunai', 'qris', 'transfer', 'debit'])->default('tunai');
                $table->enum('status', ['lunas', 'pending', 'batal'])->default('lunas');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('sale_details')) {
            Schema::create('sale_details', function (Blueprint $table): void {
                $table->increments('id_sale_detail');
                $table->unsignedInteger('id_sale');
                $table->unsignedInteger('id_item');
                $table->integer('qty');
                $table->decimal('harga_jual', 12, 2);
                $table->decimal('subtotal', 12, 2);
            });
        }
    }

    protected function actingAsRole(int $roleId, string $status = 'aktif'): User
    {
        $user = User::query()->create([
            'name' => 'Test User '.$roleId,
            'email' => 'user-'.$roleId.'-'.Str::lower(Str::random(8)).'@example.com',
            'password' => Hash::make('password'),
        ]);

        DB::table('users')
            ->where('id', $user->getKey())
            ->update([
                'id_role' => $roleId,
                'status' => $status,
            ]);

        $user->refresh();

        Sanctum::actingAs($user);

        return $user;
    }
}
