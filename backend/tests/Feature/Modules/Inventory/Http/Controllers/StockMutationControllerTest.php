<?php

namespace Tests\Feature\Modules\Inventory\Http\Controllers;

use App\Modules\Auth\Models\User;
use App\Modules\Inventory\Contracts\InventoryContract;
use App\Modules\Inventory\Models\Item;
use App\Modules\Inventory\Models\StockMutation;
use App\Shared\Enums\MutationType;
use App\Shared\Enums\UserRole;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StockMutationControllerTest extends TestCase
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

    private function makeMutation(
        Item $item,
        MutationType $type,
        string $reference,
        string $date,
        int $stockBefore,
        int $qty,
    ): StockMutation {
        $stockAfter = $type === MutationType::Masuk ? $stockBefore + $qty : $stockBefore - $qty;

        return StockMutation::factory()->create([
            'id_item' => $item->id_item,
            'jenis_mutasi' => $type,
            'no_referensi' => $reference,
            'stok_awal' => $stockBefore,
            'qty' => $qty,
            'stok_akhir' => $stockAfter,
            'tanggal_mutasi' => $date,
        ]);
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
    public static function forbiddenWriteRoles(): array
    {
        return [
            'Kasir' => [UserRole::Kasir],
            'Staff Pembelian' => [UserRole::StaffPembelian],
            'Manajer' => [UserRole::Manajer],
        ];
    }

    #[DataProvider('readRoles')]
    public function test_allowed_roles_can_list_mutations(UserRole $role): void
    {
        $user = $this->createUser($role);
        $item = Item::factory()->create(['nama_item' => 'Kopi Bubuk']);
        $this->makeMutation($item, MutationType::Masuk, 'STOK-AWAL', '2026-01-05 08:00:00', 0, 10);

        $this->withToken($this->tokenFor($user))
            ->getJson('/api/v1/stock-mutations')
            ->assertOk()
            ->assertJsonPath('message', 'Daftar mutasi stok berhasil diambil.')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.jenis_mutasi', 'masuk')
            ->assertJsonPath('data.0.no_referensi', 'STOK-AWAL')
            ->assertJsonPath('data.0.item.nama_item', 'Kopi Bubuk');
    }

    public function test_mutations_can_be_filtered_by_date_type_item_and_reference(): void
    {
        $user = $this->createUser(UserRole::Manajer);
        $token = $this->tokenFor($user);
        $itemA = Item::factory()->create(['nama_item' => 'Item A', 'stok_sekarang' => 15]);
        $itemB = Item::factory()->create(['nama_item' => 'Item B', 'stok_sekarang' => 4]);

        $first = $this->makeMutation($itemA, MutationType::Masuk, 'PO-001', '2026-01-05 08:00:00', 0, 20);
        $second = $this->makeMutation($itemA, MutationType::Keluar, 'TRX-001', '2026-01-10 09:00:00', 20, 5);
        $third = $this->makeMutation($itemB, MutationType::Masuk, 'PO-002', '2026-01-15 10:00:00', 0, 4);

        $this->withToken($token)
            ->getJson('/api/v1/stock-mutations')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id_mutasi', $third->id_mutasi)
            ->assertJsonPath('data.1.id_mutasi', $second->id_mutasi)
            ->assertJsonPath('data.2.id_mutasi', $first->id_mutasi)
            ->assertJsonPath('data.0.item.id_item', $itemB->id_item)
            ->assertJsonPath('data.1.stok_awal', 20)
            ->assertJsonPath('data.1.qty', 5)
            ->assertJsonPath('data.1.stok_akhir', 15);

        $this->withToken($token)
            ->getJson('/api/v1/stock-mutations?tanggal_dari=2026-01-06&tanggal_sampai=2026-01-12')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id_mutasi', $second->id_mutasi);

        $this->withToken($token)
            ->getJson('/api/v1/stock-mutations?jenis_mutasi=masuk')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->withToken($token)
            ->getJson("/api/v1/stock-mutations?id_item={$itemA->id_item}")
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->withToken($token)
            ->getJson('/api/v1/stock-mutations?no_referensi=TRX')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.no_referensi', 'TRX-001');

        $this->withToken($token)
            ->getJson('/api/v1/stock-mutations?per_page=2&page=2')
            ->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_mutasi', $first->id_mutasi);
    }

    public function test_mutation_index_validates_filters(): void
    {
        $user = $this->createUser(UserRole::Admin);
        $token = $this->tokenFor($user);

        $this->withToken($token)
            ->getJson('/api/v1/stock-mutations?tanggal_dari=2026-01-10&tanggal_sampai=2026-01-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tanggal_sampai']);

        $this->withToken($token)
            ->getJson('/api/v1/stock-mutations?jenis_mutasi=transfer')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['jenis_mutasi']);

        $this->withToken($token)
            ->getJson('/api/v1/stock-mutations?tanggal_dari=10-01-2026')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tanggal_dari']);
    }

    public function test_mutation_summary_calculates_opening_ending_and_totals(): void
    {
        $user = $this->createUser(UserRole::Manajer);
        $token = $this->tokenFor($user);
        $item = Item::factory()->create([
            'nama_item' => 'Item Ringkasan',
            'stok_awal' => 20,
            'stok_sekarang' => 15,
        ]);
        $this->makeMutation($item, MutationType::Masuk, 'STOK-AWAL', '2026-01-01 08:00:00', 0, 20);
        $this->makeMutation($item, MutationType::Keluar, 'TRX-001', '2026-01-05 09:00:00', 20, 5);

        $this->withToken($token)
            ->getJson('/api/v1/stock-mutations/summary')
            ->assertOk()
            ->assertJsonPath('message', 'Ringkasan mutasi stok berhasil diambil.')
            ->assertJsonPath('data.stok_awal', 0)
            ->assertJsonPath('data.stok_akhir', 15)
            ->assertJsonPath('data.total_masuk', 20)
            ->assertJsonPath('data.total_keluar', 5)
            ->assertJsonPath('data.selisih', 15)
            ->assertJsonPath('data.jumlah_mutasi', 2)
            ->assertJsonPath('data.total_transaksi', 2);

        $this->withToken($token)
            ->getJson('/api/v1/stock-mutations/summary?tanggal_dari=2026-01-05&tanggal_sampai=2026-01-31')
            ->assertOk()
            ->assertJsonPath('data.stok_awal', 20)
            ->assertJsonPath('data.stok_akhir', 15)
            ->assertJsonPath('data.total_masuk', 0)
            ->assertJsonPath('data.total_keluar', 5)
            ->assertJsonPath('data.selisih', -5)
            ->assertJsonPath('data.jumlah_mutasi', 1)
            ->assertJsonPath('data.total_transaksi', 1);

        $this->withToken($token)
            ->getJson('/api/v1/stock-mutations/summary?tanggal_dari=2026-01-01&tanggal_sampai=2026-01-03')
            ->assertOk()
            ->assertJsonPath('data.stok_awal', 0)
            ->assertJsonPath('data.stok_akhir', 20)
            ->assertJsonPath('data.total_masuk', 20)
            ->assertJsonPath('data.total_keluar', 0)
            ->assertJsonPath('data.selisih', 20)
            ->assertJsonPath('data.jumlah_mutasi', 1);
    }

    public function test_mutation_summary_can_be_filtered_by_item_and_validates_dates(): void
    {
        $user = $this->createUser(UserRole::Admin);
        $token = $this->tokenFor($user);
        $itemA = Item::factory()->create(['stok_sekarang' => 15]);
        $itemB = Item::factory()->create(['stok_sekarang' => 4]);
        $this->makeMutation($itemA, MutationType::Masuk, 'STOK-AWAL', '2026-01-01 08:00:00', 0, 20);
        $this->makeMutation($itemA, MutationType::Keluar, 'TRX-001', '2026-01-05 09:00:00', 20, 5);
        $this->makeMutation($itemB, MutationType::Masuk, 'STOK-AWAL', '2026-01-02 08:00:00', 0, 4);

        $this->withToken($token)
            ->getJson("/api/v1/stock-mutations/summary?id_item={$itemB->id_item}")
            ->assertOk()
            ->assertJsonPath('data.stok_awal', 0)
            ->assertJsonPath('data.stok_akhir', 4)
            ->assertJsonPath('data.total_masuk', 4)
            ->assertJsonPath('data.total_keluar', 0)
            ->assertJsonPath('data.selisih', 4)
            ->assertJsonPath('data.jumlah_mutasi', 1);

        $this->withToken($token)
            ->getJson('/api/v1/stock-mutations/summary?tanggal_dari=2026-01-10&tanggal_sampai=2026-01-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tanggal_sampai']);
    }

    #[DataProvider('writeRoles')]
    public function test_authorized_roles_can_record_incoming_and_outgoing_stock(UserRole $role): void
    {
        $user = $this->createUser($role);
        $token = $this->tokenFor($user);
        $item = Item::factory()->create([
            'nama_item' => 'Beras Premium',
            'stok_awal' => 10,
            'stok_sekarang' => 10,
        ]);

        $incoming = $this->withToken($token)
            ->postJson('/api/v1/stock-mutations', [
                'id_item' => $item->id_item,
                'jenis_mutasi' => 'masuk',
                'qty' => 4,
                'no_referensi' => '  MANUAL-001  ',
                'keterangan' => '  Penyesuaian stok  ',
            ]);

        $incoming->assertCreated()
            ->assertJsonPath('message', 'Barang masuk berhasil dicatat.')
            ->assertJsonPath('data.id_item', $item->id_item)
            ->assertJsonPath('data.jenis_mutasi', 'masuk')
            ->assertJsonPath('data.no_referensi', 'MANUAL-001')
            ->assertJsonPath('data.stok_awal', 10)
            ->assertJsonPath('data.qty', 4)
            ->assertJsonPath('data.stok_akhir', 14)
            ->assertJsonPath('data.keterangan', 'Penyesuaian stok')
            ->assertJsonPath('data.item.nama_item', 'Beras Premium');

        $this->assertSame(14, $item->refresh()->stok_sekarang);

        $outgoing = $this->withToken($token)
            ->postJson('/api/v1/stock-mutations', [
                'id_item' => $item->id_item,
                'jenis_mutasi' => 'keluar',
                'qty' => 5,
                'no_referensi' => 'MANUAL-002',
            ]);

        $outgoing->assertCreated()
            ->assertJsonPath('message', 'Barang keluar berhasil dicatat.')
            ->assertJsonPath('data.jenis_mutasi', 'keluar')
            ->assertJsonPath('data.stok_awal', 14)
            ->assertJsonPath('data.stok_akhir', 9);

        $this->assertSame(9, $item->refresh()->stok_sekarang);
        $this->assertDatabaseCount('stock_mutations', 2);
    }

    public function test_recording_outgoing_stock_beyond_available_fails_without_changes(): void
    {
        $user = $this->createUser(UserRole::StaffGudang);
        $token = $this->tokenFor($user);
        $item = Item::factory()->create([
            'nama_item' => 'Gula Pasir',
            'stok_awal' => 3,
            'stok_sekarang' => 3,
        ]);

        $this->withToken($token)
            ->postJson('/api/v1/stock-mutations', [
                'id_item' => $item->id_item,
                'jenis_mutasi' => 'keluar',
                'qty' => 10,
                'no_referensi' => 'MANUAL-OVER',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['qty'])
            ->assertJsonPath('errors.qty.0', 'Stok barang Gula Pasir tidak mencukupi. Tersedia 3, diminta 10.');

        $this->assertSame(3, $item->refresh()->stok_sekarang);
        $this->assertDatabaseCount('stock_mutations', 0);
    }

    public function test_recording_stock_mutation_validates_payload(): void
    {
        $user = $this->createUser(UserRole::Admin);
        $token = $this->tokenFor($user);
        $item = Item::factory()->create(['stok_sekarang' => 5]);

        $this->withToken($token)
            ->postJson('/api/v1/stock-mutations', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['id_item', 'jenis_mutasi', 'qty', 'no_referensi']);

        $this->withToken($token)
            ->postJson('/api/v1/stock-mutations', [
                'id_item' => $item->id_item,
                'jenis_mutasi' => 'transfer',
                'qty' => 0,
                'no_referensi' => str_repeat('R', 31),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['jenis_mutasi', 'qty', 'no_referensi']);

        $this->withToken($token)
            ->postJson('/api/v1/stock-mutations', [
                'id_item' => 999999,
                'jenis_mutasi' => 'masuk',
                'qty' => 1,
                'no_referensi' => 'MANUAL-404',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['id_item']);

        $this->assertDatabaseCount('stock_mutations', 0);
    }

    public function test_stock_mutations_contract_flow_keeps_stock_and_records_consistent(): void
    {
        $item = Item::factory()->create([
            'stok_awal' => 0,
            'stok_sekarang' => 0,
        ]);

        app(InventoryContract::class)->recordMutation(
            $item->id_item,
            MutationType::Masuk,
            6,
            'PO-100',
        );

        $this->assertSame(6, $item->refresh()->stok_sekarang);
        $this->assertDatabaseHas('stock_mutations', [
            'id_item' => $item->id_item,
            'no_referensi' => 'PO-100',
            'jenis_mutasi' => 'masuk',
            'stok_awal' => 0,
            'qty' => 6,
            'stok_akhir' => 6,
        ]);
    }

    #[DataProvider('forbiddenWriteRoles')]
    public function test_unauthorized_roles_cannot_record_stock_mutations(UserRole $role): void
    {
        $user = $this->createUser($role);
        $item = Item::factory()->create(['stok_sekarang' => 5]);

        $this->withToken($this->tokenFor($user))
            ->postJson('/api/v1/stock-mutations', [
                'id_item' => $item->id_item,
                'jenis_mutasi' => 'masuk',
                'qty' => 1,
                'no_referensi' => 'MANUAL-403',
            ])
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda tidak memiliki akses ke fitur ini.');

        $this->assertSame(5, $item->refresh()->stok_sekarang);
    }

    public function test_kasir_cannot_read_mutations(): void
    {
        $kasir = $this->createUser(UserRole::Kasir);
        $token = $this->tokenFor($kasir);

        $this->withToken($token)->getJson('/api/v1/stock-mutations')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/stock-mutations/summary')->assertForbidden();
    }

    public function test_guests_are_unauthenticated_when_accessing_mutations(): void
    {
        $this->getJson('/api/v1/stock-mutations')->assertUnauthorized();
        $this->postJson('/api/v1/stock-mutations', [])->assertUnauthorized();
    }
}
