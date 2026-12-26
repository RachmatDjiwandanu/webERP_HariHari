<?php

namespace Database\Factories;

use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Models\User;
use App\Shared\Enums\ActiveStatus;
use App\Shared\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_role' => fn (): ?int => Role::query()->where('nama_role', UserRole::Kasir->value)->value('id_role'),
            'nama_lengkap' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'status' => ActiveStatus::Aktif,
        ];
    }

    public function withRole(UserRole $role): static
    {
        return $this->state(fn (): array => [
            'id_role' => Role::query()->where('nama_role', $role->value)->value('id_role'),
        ]);
    }

    public function admin(): static
    {
        return $this->withRole(UserRole::Admin);
    }

    public function kasir(): static
    {
        return $this->withRole(UserRole::Kasir);
    }

    public function staffGudang(): static
    {
        return $this->withRole(UserRole::StaffGudang);
    }

    public function staffPembelian(): static
    {
        return $this->withRole(UserRole::StaffPembelian);
    }

    public function manajer(): static
    {
        return $this->withRole(UserRole::Manajer);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'status' => ActiveStatus::Nonaktif,
        ]);
    }
}
