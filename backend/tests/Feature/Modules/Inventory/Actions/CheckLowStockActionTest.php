<?php

namespace Tests\Feature\Modules\Inventory\Actions;

use App\Modules\Inventory\Actions\CheckLowStockAction;
use App\Modules\Inventory\Models\Item;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CheckLowStockActionTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_it_returns_items_whose_current_stock_is_at_or_below_minimum(): void
    {
        $empty = Item::factory()->create([
            'nama_item' => 'Barang Habis',
            'stok_sekarang' => 0,
            'stok_minimum' => 0,
        ]);
        $low = Item::factory()->create([
            'nama_item' => 'Barang Menipis',
            'stok_sekarang' => 4,
            'stok_minimum' => 5,
        ]);
        $equal = Item::factory()->create([
            'nama_item' => 'Barang Pas Minimum',
            'stok_sekarang' => 5,
            'stok_minimum' => 5,
        ]);
        Item::factory()->create([
            'nama_item' => 'Barang Aman',
            'stok_sekarang' => 6,
            'stok_minimum' => 5,
        ]);

        $action = app(CheckLowStockAction::class);
        $items = $action->handle();

        $this->assertSame(3, $action->count());
        $this->assertSame(
            [$empty->id_item, $low->id_item, $equal->id_item],
            $items->pluck('id_item')->all(),
        );
        $this->assertTrue($items->first()->relationLoaded('category'));
        $this->assertTrue($items->first()->relationLoaded('supplier'));
    }

    public function test_it_returns_empty_collection_when_all_stock_is_healthy(): void
    {
        Item::factory()->create([
            'stok_sekarang' => 10,
            'stok_minimum' => 5,
        ]);

        $action = app(CheckLowStockAction::class);

        $this->assertSame(0, $action->count());
        $this->assertCount(0, $action->handle());
    }
}
