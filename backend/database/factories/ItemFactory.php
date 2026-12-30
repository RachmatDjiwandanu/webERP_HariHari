<?php

namespace Database\Factories;

use App\Modules\Inventory\Models\Category;
use App\Modules\Inventory\Models\Item;
use App\Modules\SCM\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    protected $model = Item::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $hargaBeli = fake()->numberBetween(1000, 50000);

        return [
            'kode_barcode' => fake()->unique()->ean13(),
            'nama_item' => fake()->unique()->words(3, true),
            'id_kategori' => fn (): int => Category::factory()->create()->id_kategori,
            'id_supplier' => fn (): int => Supplier::factory()->create()->id_supplier,
            'satuan' => 'pcs',
            'harga_beli' => $hargaBeli,
            'harga_jual' => $hargaBeli + 2000,
            'stok_awal' => 0,
            'stok_sekarang' => 0,
            'stok_minimum' => 5,
        ];
    }

    public function forCategory(Category $category): static
    {
        return $this->state(fn (): array => [
            'id_kategori' => $category->id_kategori,
        ]);
    }

    public function forSupplier(Supplier $supplier): static
    {
        return $this->state(fn (): array => [
            'id_supplier' => $supplier->id_supplier,
        ]);
    }
}
