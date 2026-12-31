<?php

namespace Tests\Feature\Modules\SCM\Http\Controllers;

use App\Modules\Auth\Models\User;
use App\Modules\SCM\Models\Order;
use App\Modules\SCM\Models\Supplier;
use App\Shared\Enums\ActiveStatus;
use App\Shared\Enums\OrderStatus;
use App\Shared\Enums\UserRole;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SupplierControllerTest extends TestCase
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

    private function createSupplier(array $overrides = []): Supplier
    {
        static $seq = 1;
        $num = $seq++;

        return Supplier::query()->create(array_merge([
            'kode_supplier' => sprintf('SUP-T%03d', $num),
            'nama_supplier' => "PT Supplier {$num}",
            'kontak_person' => "PIC {$num}",
            'no_telepon' => "081200000{$num}",
            'email' => "supplier{$num}@example.test",
            'alamat' => "Jl. Gudang No. {$num}",
            'status' => ActiveStatus::Aktif,
        ], $overrides));
    }

    /**
     * @return array<string, array{UserRole}>
     */
    public static function readAllowedRoles(): array
    {
        return [
            'Admin' => [UserRole::Admin],
            'Staff Pembelian' => [UserRole::StaffPembelian],
            'Manajer' => [UserRole::Manajer],
        ];
    }

    /**
     * @return array<string, array{UserRole}>
     */
    public static function readForbiddenRoles(): array
    {
        return [
            'Kasir' => [UserRole::Kasir],
            'Staff Gudang' => [UserRole::StaffGudang],
        ];
    }

    /**
     * @return array<string, array{UserRole}>
     */
    public static function writeAllowedRoles(): array
    {
        return [
            'Admin' => [UserRole::Admin],
            'Staff Pembelian' => [UserRole::StaffPembelian],
        ];
    }

    /**
     * @return array<string, array{UserRole}>
     */
    public static function writeForbiddenRoles(): array
    {
        return [
            'Manajer' => [UserRole::Manajer],
            'Kasir' => [UserRole::Kasir],
            'Staff Gudang' => [UserRole::StaffGudang],
        ];
    }

    public function test_unauthenticated_requests_return_401(): void
    {
        $this->getJson('/api/v1/suppliers')->assertUnauthorized();
        $this->postJson('/api/v1/suppliers', [])->assertUnauthorized();
    }

    #[DataProvider('readAllowedRoles')]
    public function test_allowed_roles_can_list_suppliers_with_pagination_search_and_status_filter(UserRole $role): void
    {
        $user = $this->createUser($role);

        $supA = $this->createSupplier([
            'kode_supplier' => 'SUP-101',
            'nama_supplier' => 'PT Alfa Sembako',
            'status' => ActiveStatus::Aktif,
        ]);
        $this->createSupplier([
            'kode_supplier' => 'SUP-102',
            'nama_supplier' => 'PT Beta Minuman',
            'status' => ActiveStatus::Nonaktif,
        ]);

        Order::query()->create([
            'no_order' => 'PO-202612-0001',
            'id_supplier' => $supA->id_supplier,
            'id_user' => $user->id_user,
            'tanggal_order' => now(),
            'total_order' => 500000,
            'status' => OrderStatus::Pending,
        ]);

        $this->withToken($this->tokenFor($user))
            ->getJson('/api/v1/suppliers?per_page=1&page=1')
            ->assertOk()
            ->assertJsonPath('message', 'Daftar supplier berhasil diambil.')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.kode_supplier', 'SUP-101')
            ->assertJsonPath('data.0.total_transaksi', 1);

        $this->withToken($this->tokenFor($user))
            ->getJson('/api/v1/suppliers?search=Beta')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_supplier', 'PT Beta Minuman');

        $this->withToken($this->tokenFor($user))
            ->getJson('/api/v1/suppliers?status=nonaktif')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'nonaktif');
    }

    #[DataProvider('readForbiddenRoles')]
    public function test_forbidden_roles_cannot_list_or_view_suppliers(UserRole $role): void
    {
        $user = $this->createUser($role);
        $supplier = $this->createSupplier();

        $this->withToken($this->tokenFor($user))
            ->getJson('/api/v1/suppliers')
            ->assertForbidden();

        $this->withToken($this->tokenFor($user))
            ->getJson("/api/v1/suppliers/{$supplier->id_supplier}")
            ->assertForbidden();
    }

    public function test_show_returns_supplier_detail_and_404_when_missing(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $supplier = $this->createSupplier(['kode_supplier' => 'SUP-201']);

        $this->withToken($this->tokenFor($admin))
            ->getJson("/api/v1/suppliers/{$supplier->id_supplier}")
            ->assertOk()
            ->assertJsonPath('data.kode_supplier', 'SUP-201');

        $this->withToken($this->tokenFor($admin))
            ->getJson('/api/v1/suppliers/999999')
            ->assertNotFound();
    }

    #[DataProvider('writeAllowedRoles')]
    public function test_allowed_roles_can_create_supplier_with_auto_generated_code(UserRole $role): void
    {
        $user = $this->createUser($role);

        $response = $this->withToken($this->tokenFor($user))
            ->postJson('/api/v1/suppliers', [
                'nama_supplier' => 'PT Sumber Pangan Jaya',
                'kontak_person' => 'Budi Santoso',
                'no_telepon' => '081234567890',
                'email' => 'budi@sumberpangan.co.id',
                'alamat' => 'Jl. Industri Raya No. 12, Bekasi',
            ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Supplier berhasil ditambahkan.')
            ->assertJsonPath('data.kode_supplier', 'SUP-001')
            ->assertJsonPath('data.nama_supplier', 'PT Sumber Pangan Jaya')
            ->assertJsonPath('data.status', 'aktif')
            ->assertJsonPath('data.total_transaksi', 0);

        $this->assertDatabaseHas('suppliers', [
            'kode_supplier' => 'SUP-001',
            'nama_supplier' => 'PT Sumber Pangan Jaya',
        ]);
    }

    public function test_store_validates_required_and_unique_fields(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $this->createSupplier(['kode_supplier' => 'SUP-DUP']);

        $this->withToken($this->tokenFor($admin))
            ->postJson('/api/v1/suppliers', [
                'kode_supplier' => 'SUP-DUP',
                'email' => 'bukan-email',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kode_supplier', 'nama_supplier', 'no_telepon', 'email']);
    }

    public function test_update_supplier_allows_keeping_same_code(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $supplier = $this->createSupplier([
            'kode_supplier' => 'SUP-301',
            'nama_supplier' => 'PT Lama',
        ]);

        $this->withToken($this->tokenFor($admin))
            ->putJson("/api/v1/suppliers/{$supplier->id_supplier}", [
                'kode_supplier' => 'SUP-301',
                'nama_supplier' => 'PT Baru Sejahtera',
                'kontak_person' => 'Siti Aminah',
                'no_telepon' => '081299998888',
                'email' => 'siti@baru.test',
                'alamat' => 'Bekasi Barat',
                'status' => ActiveStatus::Aktif->value,
            ])
            ->assertOk()
            ->assertJsonPath('data.nama_supplier', 'PT Baru Sejahtera');

        $this->assertDatabaseHas('suppliers', [
            'id_supplier' => $supplier->id_supplier,
            'nama_supplier' => 'PT Baru Sejahtera',
        ]);
    }

    public function test_update_status_toggles_supplier_status(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $supplier = $this->createSupplier(['status' => ActiveStatus::Aktif]);

        $this->withToken($this->tokenFor($admin))
            ->patchJson("/api/v1/suppliers/{$supplier->id_supplier}/status", [
                'status' => ActiveStatus::Nonaktif->value,
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Supplier berhasil dinonaktifkan.')
            ->assertJsonPath('data.status', 'nonaktif');

        $this->assertDatabaseHas('suppliers', [
            'id_supplier' => $supplier->id_supplier,
            'status' => ActiveStatus::Nonaktif->value,
        ]);
    }

    public function test_delete_supplier_succeeds_when_unused_and_blocks_when_referenced_by_order(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $unused = $this->createSupplier(['kode_supplier' => 'SUP-DEL1']);
        $used = $this->createSupplier(['kode_supplier' => 'SUP-DEL2']);

        Order::query()->create([
            'no_order' => 'PO-202612-0002',
            'id_supplier' => $used->id_supplier,
            'id_user' => $admin->id_user,
            'tanggal_order' => now(),
            'total_order' => 250000,
            'status' => OrderStatus::Pending,
        ]);

        $this->withToken($this->tokenFor($admin))
            ->deleteJson("/api/v1/suppliers/{$unused->id_supplier}")
            ->assertOk()
            ->assertJsonPath('message', 'Supplier berhasil dihapus.');

        $this->assertDatabaseMissing('suppliers', ['id_supplier' => $unused->id_supplier]);

        $this->withToken($this->tokenFor($admin))
            ->deleteJson("/api/v1/suppliers/{$used->id_supplier}")
            ->assertUnprocessable();

        $this->assertDatabaseHas('suppliers', ['id_supplier' => $used->id_supplier]);
    }

    #[DataProvider('writeForbiddenRoles')]
    public function test_forbidden_roles_cannot_mutate_suppliers(UserRole $role): void
    {
        $user = $this->createUser($role);
        $supplier = $this->createSupplier();
        $token = $this->tokenFor($user);

        $this->withToken($token)
            ->postJson('/api/v1/suppliers', [
                'nama_supplier' => 'PT Uji',
                'no_telepon' => '0812345',
            ])
            ->assertForbidden();

        $this->withToken($token)
            ->putJson("/api/v1/suppliers/{$supplier->id_supplier}", [
                'nama_supplier' => 'PT Uji',
                'no_telepon' => '0812345',
            ])
            ->assertForbidden();

        $this->withToken($token)
            ->patchJson("/api/v1/suppliers/{$supplier->id_supplier}/status", [
                'status' => ActiveStatus::Nonaktif->value,
            ])
            ->assertForbidden();

        $this->withToken($token)
            ->deleteJson("/api/v1/suppliers/{$supplier->id_supplier}")
            ->assertForbidden();
    }
}
