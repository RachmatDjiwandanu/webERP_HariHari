<?php

namespace Database\Factories;

use App\Modules\SCM\Models\Supplier;
use App\Shared\Enums\ActiveStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    protected $model = Supplier::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode_supplier' => 'SUP-'.fake()->unique()->numerify('####'),
            'nama_supplier' => fake()->company(),
            'kontak_person' => fake()->name(),
            'no_telepon' => fake()->numerify('08##########'),
            'email' => fake()->unique()->safeEmail(),
            'alamat' => fake()->address(),
            'status' => ActiveStatus::Aktif,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'status' => ActiveStatus::Nonaktif,
        ]);
    }
}
