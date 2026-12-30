<?php

namespace Tests\Feature\Modules\Inventory\Actions;

use App\Modules\Inventory\Actions\RecordStockMutationAction;
use App\Modules\Inventory\Contracts\InventoryContract;
use App\Modules\Inventory\Models\Item;
use App\Shared\Enums\MutationType;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Tests\TestCase;

class RecordStockMutationActionTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_inventory_contract_is_bound_to_record_stock_mutation_action(): void
    {
        $this->assertInstanceOf(RecordStockMutationAction::class, app(InventoryContract::class));
    }

    public function test_record_mutation_masuk_increases_stock_and_creates_mutation_record(): void
    {
        $item = Item::factory()->create([
            'nama_item' => 'Beras Premium',
            'stok_awal' => 10,
            'stok_sekarang' => 10,
        ]);

        $mutation = app(InventoryContract::class)->recordMutation(
            $item->id_item,
            MutationType::Masuk,
            5,
            'PO-001',
            'Penerimaan barang',
        );

        $this->assertSame(15, $item->refresh()->stok_sekarang);
        $this->assertSame($item->id_item, $mutation->id_item);
        $this->assertSame(MutationType::Masuk, $mutation->jenis_mutasi);
        $this->assertSame('PO-001', $mutation->no_referensi);
        $this->assertSame(10, $mutation->stok_awal);
        $this->assertSame(5, $mutation->qty);
        $this->assertSame(15, $mutation->stok_akhir);
        $this->assertSame('Penerimaan barang', $mutation->keterangan);

        $this->assertDatabaseHas('stock_mutations', [
            'id_item' => $item->id_item,
            'jenis_mutasi' => 'masuk',
            'no_referensi' => 'PO-001',
            'stok_awal' => 10,
            'qty' => 5,
            'stok_akhir' => 15,
            'keterangan' => 'Penerimaan barang',
        ]);
    }

    public function test_record_mutation_keluar_decreases_stock(): void
    {
        $item = Item::factory()->create([
            'stok_awal' => 20,
            'stok_sekarang' => 20,
        ]);

        $mutation = app(InventoryContract::class)->recordMutation(
            $item->id_item,
            MutationType::Keluar,
            8,
            'TRX-001',
        );

        $this->assertSame(12, $item->refresh()->stok_sekarang);
        $this->assertSame(MutationType::Keluar, $mutation->jenis_mutasi);
        $this->assertSame(20, $mutation->stok_awal);
        $this->assertSame(8, $mutation->qty);
        $this->assertSame(12, $mutation->stok_akhir);
        $this->assertNull($mutation->keterangan);
    }

    public function test_stock_can_be_emptied_but_never_goes_negative(): void
    {
        $item = Item::factory()->create([
            'stok_awal' => 7,
            'stok_sekarang' => 7,
        ]);

        app(InventoryContract::class)->recordMutation(
            $item->id_item,
            MutationType::Keluar,
            7,
            'TRX-002',
        );

        $this->assertSame(0, $item->refresh()->stok_sekarang);
    }

    public function test_keluar_mutation_fails_when_stock_is_insufficient_and_leaves_data_unchanged(): void
    {
        $item = Item::factory()->create([
            'nama_item' => 'Gula Pasir',
            'stok_awal' => 3,
            'stok_sekarang' => 3,
        ]);

        try {
            app(InventoryContract::class)->recordMutation(
                $item->id_item,
                MutationType::Keluar,
                4,
                'TRX-003',
            );

            $this->fail('Mutasi keluar seharusnya gagal saat stok tidak mencukupi.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('qty', $exception->errors());
            $this->assertStringContainsString('tidak mencukupi', $exception->errors()['qty'][0]);
        }

        $this->assertSame(3, $item->refresh()->stok_sekarang);
        $this->assertDatabaseCount('stock_mutations', 0);
    }

    public function test_failed_mutation_rolls_back_the_whole_caller_transaction(): void
    {
        $item = Item::factory()->create([
            'stok_awal' => 10,
            'stok_sekarang' => 10,
        ]);

        try {
            DB::transaction(function () use ($item): void {
                app(InventoryContract::class)->recordMutation(
                    $item->id_item,
                    MutationType::Masuk,
                    5,
                    'PO-ROLLBACK',
                );

                app(InventoryContract::class)->recordMutation(
                    $item->id_item,
                    MutationType::Keluar,
                    999,
                    'TRX-ROLLBACK',
                );
            });

            $this->fail('Transaksi seharusnya gagal karena stok tidak mencukupi.');
        } catch (ValidationException) {
            // Expected: the outer transaction is aborted.
        }

        $this->assertSame(10, $item->refresh()->stok_sekarang);
        $this->assertDatabaseCount('stock_mutations', 0);
    }

    public function test_record_mutation_rejects_zero_or_negative_quantity(): void
    {
        $item = Item::factory()->create([
            'stok_awal' => 5,
            'stok_sekarang' => 5,
        ]);

        foreach ([0, -2] as $qty) {
            try {
                app(InventoryContract::class)->recordMutation(
                    $item->id_item,
                    MutationType::Masuk,
                    $qty,
                    'REF-QTY',
                );

                $this->fail('Jumlah mutasi tidak valid seharusnya ditolak.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('qty', $exception->errors());
            }
        }

        $this->assertSame(5, $item->refresh()->stok_sekarang);
        $this->assertDatabaseCount('stock_mutations', 0);
    }

    public function test_record_mutation_rejects_empty_or_too_long_reference(): void
    {
        $item = Item::factory()->create([
            'stok_awal' => 5,
            'stok_sekarang' => 5,
        ]);

        foreach (['   ', str_repeat('A', 31)] as $reference) {
            try {
                app(InventoryContract::class)->recordMutation(
                    $item->id_item,
                    MutationType::Masuk,
                    1,
                    $reference,
                );

                $this->fail('Nomor referensi tidak valid seharusnya ditolak.');
            } catch (InvalidArgumentException) {
                // Expected.
            }
        }

        $this->assertSame(5, $item->refresh()->stok_sekarang);
        $this->assertDatabaseCount('stock_mutations', 0);
    }
}
