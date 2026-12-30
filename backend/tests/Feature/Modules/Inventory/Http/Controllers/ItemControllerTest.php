<?php

namespace Tests\Feature\Modules\Inventory\Http\Controllers;

use App\Modules\Auth\Models\User;
use App\Modules\Inventory\Models\Category;
use App\Modules\Inventory\Models\Item;
use App\Modules\SCM\Models\Supplier;
use App\Shared\Enums\MutationType;
use App\Shared\Enums\UserRole;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ItemControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function createUser(UserRole $role): User
    {
        $this->seed(RoleSeeder::class);

        return User::factory()->withRole($role)->create();
    }

    private function tokenFor(User $user): string
    {
        return $user->createToken('test')->plainTextToken;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function itemPayload(array $overrides = []): array
    {
        $category = Category::factory()->create();
        $supplier = Supplier::factory()->create();

        return array_merge([
            'kode_barcode' => '8991234567890',
            'nama_item' => 'Indomie Goreng',
            'id_kategori' => $category->id_kategori,
            'id_supplier' => $supplier->id_supplier,
            'satuan' => 'pcs',
            'harga_beli' => 2500,
            'harga_jual' => 3500,
            'stok_awal' => 10,
            'stok_minimum' => 5,
        ], $overrides);
    }

    /**
     * @return array<string, array{UserRole}>
     */
    public static function readRoles(): array
    {
        return [
            'Admin' => [UserRole::Admin],
            'Staff Gudang' => [UserRole::StaffGudang],
            'Staff Pembelian' => [UserRole::StaffPembelian],
            'Manajer' => [UserRole::Manajer],
        ];
    }

    /**
     * @return array<string, array{UserRole}>
     */
    public static function writeRoles(): array
    {
        return [
            'Admin' => [UserRole::Admin],
            'Staff Gudang' => [UserRole::StaffGudang],
        ];
    }

    /**
     * @return array<string, array{UserRole}>
     */
    public static function readOnlyRoles(): array
    {
        return [
            'Staff Pembelian' => [UserRole::StaffPembelian],
            'Manajer' => [UserRole::Manajer],
        ];
    }

    #[DataProvider('readRoles')]
    public function test_allowed_roles_can_list_items(UserRole $role): void
    {
        $user = $this->createUser($role);
        Item::factory()->create(['nama_item' => 'Aqua 600ml']);

        $this->withToken($this->tokenFor($user))
            ->getJson('/api/v1/items')
            ->assertOk()
            ->assertJsonPath('message', 'Daftar barang berhasil diambil.')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_item', 'Aqua 600ml');
    }

    public function test_items_can_be_searched_filtered_and_paginated(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $token = $this->tokenFor($admin);

        $makanan = Category::factory()->create(['nama_kategori' => 'Makanan']);
        $minuman = Category::factory()->create(['nama_kategori' => 'Minuman']);
        $supplier = Supplier::factory()->create();

        $indomie = Item::factory()->forCategory($makanan)->forSupplier($supplier)->create([
            'kode_barcode' => '8990000000011',
            'nama_item' => 'Indomie Goreng',
            'stok_sekarang' => 20,
            'stok_minimum' => 5,
        ]);
        Item::factory()->forCategory($minuman)->forSupplier($supplier)->create([
            'kode_barcode' => '8990000000028',
            'nama_item' => 'Aqua 600ml',
            'stok_sekarang' => 10,
            'stok_minimum' => 5,
        ]);
        $sabun = Item::factory()->forCategory($makanan)->forSupplier($supplier)->create([
            'kode_barcode' => '8990000000035',
            'nama_item' => 'Sabun Mandi',
            'stok_sekarang' => 2,
            'stok_minimum' => 5,
        ]);

        $this->withToken($token)
            ->getJson('/api/v1/items?search=indomie')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id_item', $indomie->id_item)
            ->assertJsonPath('data.0.kategori.nama_kategori', 'Makanan')
            ->assertJsonPath('data.0.supplier.id_supplier', $supplier->id_supplier)
            ->assertJsonPath('data.0.stok_menipis', false);

        $this->withToken($token)
            ->getJson('/api/v1/items?search=8990000000028')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.nama_item', 'Aqua 600ml');

        $this->withToken($token)
            ->getJson("/api/v1/items?id_kategori={$makanan->id_kategori}")
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->withToken($token)
            ->getJson('/api/v1/items?low_stock=1')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id_item', $sabun->id_item)
            ->assertJsonPath('data.0.stok_menipis', true);

        $this->withToken($token)
            ->getJson('/api/v1/items?per_page=1&page=2')
            ->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonCount(1, 'data');
    }

    public function test_items_summary_and_low_stock_endpoints(): void
    {
        $user = $this->createUser(UserRole::Manajer);
        $token = $this->tokenFor($user);
        $category = Category::factory()->create();

        Item::factory()->forCategory($category)->create([
            'nama_item' => 'Barang Aman',
            'stok_sekarang' => 10,
            'stok_minimum' => 5,
        ]);
        Item::factory()->forCategory($category)->create([
            'nama_item' => 'Barang Menipis',
            'stok_sekarang' => 3,
            'stok_minimum' => 5,
        ]);
        Item::factory()->forCategory($category)->create([
            'nama_item' => 'Barang Habis',
            'stok_sekarang' => 0,
            'stok_minimum' => 5,
        ]);

        $this->withToken($token)
            ->getJson('/api/v1/items/summary')
            ->assertOk()
            ->assertJsonPath('message', 'Ringkasan inventaris berhasil diambil.')
            ->assertJsonPath('data.total_produk', 3)
            ->assertJsonPath('data.total_stok', 13)
            ->assertJsonPath('data.stok_menipis', 2)
            ->assertJsonPath('data.total_kategori', 1);

        $this->withToken($token)
            ->getJson('/api/v1/items/low-stock')
            ->assertOk()
            ->assertJsonPath('message', 'Daftar barang stok menipis berhasil diambil.')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nama_item', 'Barang Habis')
            ->assertJsonPath('data.1.nama_item', 'Barang Menipis');
    }

    public function test_item_detail_and_barcode_lookup(): void
    {
        $user = $this->createUser(UserRole::StaffPembelian);
        $token = $this->tokenFor($user);
        $item = Item::factory()->create([
            'kode_barcode' => '8997777777777',
            'nama_item' => 'Kopi Bubuk',
            'stok_sekarang' => 8,
        ]);

        $this->withToken($token)
            ->getJson("/api/v1/items/{$item->id_item}")
            ->assertOk()
            ->assertJsonPath('message', 'Detail barang berhasil diambil.')
            ->assertJsonPath('data.id_item', $item->id_item)
            ->assertJsonPath('data.kode_barcode', '8997777777777')
            ->assertJsonPath('data.kategori.id_kategori', $item->id_kategori)
            ->assertJsonPath('data.supplier.id_supplier', $item->id_supplier);

        $this->withToken($token)
            ->getJson('/api/v1/items/barcode/8997777777777')
            ->assertOk()
            ->assertJsonPath('data.id_item', $item->id_item);

        $this->withToken($token)
            ->getJson('/api/v1/items/barcode/0000000000000')
            ->assertNotFound()
            ->assertJsonPath('message', 'Sumber daya tidak ditemukan.');
    }

    #[DataProvider('writeRoles')]
    public function test_authorized_roles_can_create_item_with_initial_stock_mutation(UserRole $role): void
    {
        $user = $this->createUser($role);
        $payload = $this->itemPayload(['stok_awal' => 12]);

        $response = $this->withToken($this->tokenFor($user))
            ->postJson('/api/v1/items', $payload);

        $response->assertCreated()
            ->assertJsonPath('message', 'Barang berhasil ditambahkan.')
            ->assertJsonPath('data.kode_barcode', '8991234567890')
            ->assertJsonPath('data.nama_item', 'Indomie Goreng')
            ->assertJsonPath('data.stok_awal', 12)
            ->assertJsonPath('data.stok_sekarang', 12)
            ->assertJsonPath('data.stok_minimum', 5)
            ->assertJsonPath('data.stok_menipis', false)
            ->assertJsonPath('data.kategori.nama_kategori', Category::query()->firstOrFail()->nama_kategori);

        $itemId = $response->json('data.id_item');

        $this->assertDatabaseHas('items', [
            'id_item' => $itemId,
            'stok_awal' => 12,
            'stok_sekarang' => 12,
        ]);
        $this->assertDatabaseHas('stock_mutations', [
            'id_item' => $itemId,
            'jenis_mutasi' => 'masuk',
            'no_referensi' => 'STOK-AWAL',
            'stok_awal' => 0,
            'qty' => 12,
            'stok_akhir' => 12,
        ]);
        $this->assertDatabaseCount('stock_mutations', 1);
    }

    public function test_create_item_with_zero_initial_stock_records_no_mutation(): void
    {
        $user = $this->createUser(UserRole::Admin);
        $payload = $this->itemPayload(['stok_awal' => 0]);

        $this->withToken($this->tokenFor($user))
            ->postJson('/api/v1/items', $payload)
            ->assertCreated()
            ->assertJsonPath('data.stok_awal', 0)
            ->assertJsonPath('data.stok_sekarang', 0)
            ->assertJsonPath('data.stok_menipis', true);

        $this->assertDatabaseCount('stock_mutations', 0);
    }

    public function test_create_item_validates_payload(): void
    {
        $user = $this->createUser(UserRole::Admin);
        $token = $this->tokenFor($user);

        $this->withToken($token)
            ->postJson('/api/v1/items', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'kode_barcode',
                'nama_item',
                'id_kategori',
                'id_supplier',
                'satuan',
                'harga_beli',
                'harga_jual',
            ]);

        $payload = $this->itemPayload(['stok_awal' => -1, 'stok_minimum' => -2]);
        $this->withToken($token)
            ->postJson('/api/v1/items', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['stok_awal', 'stok_minimum']);

        $existing = Item::factory()->create(['kode_barcode' => '8991234567890']);
        $duplicatePayload = $this->itemPayload(['kode_barcode' => $existing->kode_barcode]);
        $this->withToken($token)
            ->postJson('/api/v1/items', $duplicatePayload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kode_barcode'])
            ->assertJsonPath('errors.kode_barcode.0', 'Kode barcode sudah digunakan.');

        $invalidRelations = $this->itemPayload([
            'id_kategori' => 999999,
            'id_supplier' => 999999,
        ]);
        $this->withToken($token)
            ->postJson('/api/v1/items', $invalidRelations)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['id_kategori', 'id_supplier']);

        $this->assertDatabaseCount('items', 1);
        $this->assertDatabaseCount('stock_mutations', 0);
    }

    public function test_update_item_changes_master_data_without_touching_stock(): void
    {
        $user = $this->createUser(UserRole::Admin);
        $item = Item::factory()->create([
            'kode_barcode' => '8995555555555',
            'nama_item' => 'Nama Lama',
            'stok_awal' => 9,
            'stok_sekarang' => 9,
            'stok_minimum' => 5,
            'harga_beli' => 1000,
            'harga_jual' => 1500,
        ]);
        $payload = $this->itemPayload([
            'kode_barcode' => '8995555555555',
            'nama_item' => 'Nama Baru',
            'id_kategori' => $item->id_kategori,
            'id_supplier' => $item->id_supplier,
            'harga_beli' => 2000,
            'harga_jual' => 3000,
            'stok_minimum' => 8,
            'stok_awal' => 999,
        ]);

        $this->withToken($this->tokenFor($user))
            ->putJson("/api/v1/items/{$item->id_item}", $payload)
            ->assertOk()
            ->assertJsonPath('message', 'Barang berhasil diperbarui.')
            ->assertJsonPath('data.nama_item', 'Nama Baru')
            ->assertJsonPath('data.harga_beli', 2000)
            ->assertJsonPath('data.harga_jual', 3000)
            ->assertJsonPath('data.stok_minimum', 8)
            ->assertJsonPath('data.stok_awal', 9)
            ->assertJsonPath('data.stok_sekarang', 9);

        $this->assertDatabaseHas('items', [
            'id_item' => $item->id_item,
            'stok_awal' => 9,
            'stok_sekarang' => 9,
        ]);
        $this->assertDatabaseCount('stock_mutations', 0);
    }

    public function test_update_item_rejects_barcode_owned_by_another_item(): void
    {
        $user = $this->createUser(UserRole::Admin);
        $item = Item::factory()->create(['kode_barcode' => '8994444444444']);
        Item::factory()->create(['kode_barcode' => '8993333333333']);
        $payload = $this->itemPayload([
            'kode_barcode' => '8993333333333',
            'id_kategori' => $item->id_kategori,
            'id_supplier' => $item->id_supplier,
        ]);

        $this->withToken($this->tokenFor($user))
            ->putJson("/api/v1/items/{$item->id_item}", $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kode_barcode']);
    }

    public function test_item_without_history_can_be_deleted_but_item_with_mutations_cannot(): void
    {
        $user = $this->createUser(UserRole::Admin);
        $token = $this->tokenFor($user);

        $plainItem = Item::factory()->create(['stok_awal' => 0, 'stok_sekarang' => 0]);
        $itemWithMutation = Item::factory()->create(['stok_awal' => 5, 'stok_sekarang' => 5]);
        $itemWithMutation->stockMutations()->create([
            'jenis_mutasi' => MutationType::Masuk,
            'no_referensi' => 'STOK-AWAL',
            'stok_awal' => 0,
            'qty' => 5,
            'stok_akhir' => 5,
            'tanggal_mutasi' => now(),
        ]);

        $this->withToken($token)
            ->deleteJson("/api/v1/items/{$plainItem->id_item}")
            ->assertOk()
            ->assertJsonPath('message', 'Barang berhasil dihapus.')
            ->assertJsonPath('data', null);

        $this->assertDatabaseMissing('items', ['id_item' => $plainItem->id_item]);

        $this->withToken($token)
            ->deleteJson("/api/v1/items/{$itemWithMutation->id_item}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['item'])
            ->assertJsonPath(
                'message',
                'Barang tidak dapat dihapus karena sudah memiliki riwayat mutasi stok atau transaksi.',
            );

        $this->assertDatabaseHas('items', ['id_item' => $itemWithMutation->id_item]);
    }

    #[DataProvider('readOnlyRoles')]
    public function test_read_only_roles_cannot_modify_items(UserRole $role): void
    {
        $user = $this->createUser($role);
        $token = $this->tokenFor($user);
        $item = Item::factory()->create();
        $payload = $this->itemPayload([
            'id_kategori' => $item->id_kategori,
            'id_supplier' => $item->id_supplier,
        ]);

        $this->withToken($token)->postJson('/api/v1/items', $payload)->assertForbidden();
        $this->withToken($token)->putJson("/api/v1/items/{$item->id_item}", $payload)->assertForbidden();
        $this->withToken($token)->deleteJson("/api/v1/items/{$item->id_item}")->assertForbidden();
    }

    public function test_kasir_cannot_access_items(): void
    {
        $kasir = $this->createUser(UserRole::Kasir);
        $token = $this->tokenFor($kasir);
        $item = Item::factory()->create();

        $this->withToken($token)->getJson('/api/v1/items')->assertForbidden();
        $this->withToken($token)->getJson("/api/v1/items/{$item->id_item}")->assertForbidden();
    }

    public function test_guests_are_unauthenticated_when_accessing_items(): void
    {
        $this->getJson('/api/v1/items')->assertUnauthorized();
        $this->postJson('/api/v1/items', [])->assertUnauthorized();
    }
}
