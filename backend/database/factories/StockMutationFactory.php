<?php

namespace Database\Factories;

use App\Modules\Inventory\Models\Item;
use App\Modules\Inventory\Models\StockMutation;
use App\Shared\Enums\MutationType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMutation>
 */
class StockMutationFactory extends Factory
{
    protected $model = StockMutation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_item' => fn (): int => Item::factory()->create()->id_item,
            'jenis_mutasi' => MutationType::Masuk,
            'no_referensi' => 'REF-'.fake()->unique()->numerify('####'),
            'stok_awal' => 0,
            'qty' => 1,
            'stok_akhir' => 1,
            'tanggal_mutasi' => now(),
            'keterangan' => null,
        ];
    }
}
