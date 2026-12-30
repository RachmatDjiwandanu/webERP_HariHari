<?php

namespace Tests\Feature\Modules\Inventory\Http\Controllers;

use App\Modules\Auth\Models\User;
use App\Modules\SCM\Models\Supplier;
use App\Shared\Enums\UserRole;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SupplierOptionControllerTest extends TestCase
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

    public function test_it_returns_only_active_suppliers_sorted_by_name(): void
    {
        $user = $this->createUser(UserRole::StaffGudang);
        $zeta = Supplier::factory()->create(['nama_supplier' => 'Zeta Supply']);
        $alpha = Supplier::factory()->create(['nama_supplier' => 'Alpha Supply']);
        Supplier::factory()->inactive()->create(['nama_supplier' => 'Nonaktif Supply']);

        $this->withToken($this->tokenFor($user))
            ->getJson('/api/v1/suppliers/options')
            ->assertOk()
            ->assertJsonPath('message', 'Daftar supplier berhasil diambil.')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id_supplier', $alpha->id_supplier)
            ->assertJsonPath('data.0.kode_supplier', $alpha->kode_supplier)
            ->assertJsonPath('data.0.nama_supplier', 'Alpha Supply')
            ->assertJsonPath('data.1.id_supplier', $zeta->id_supplier);
    }

    public function test_kasir_cannot_read_supplier_options(): void
    {
        $kasir = $this->createUser(UserRole::Kasir);

        $this->withToken($this->tokenFor($kasir))
            ->getJson('/api/v1/suppliers/options')
            ->assertForbidden();
    }

    public function test_guests_are_unauthenticated_when_accessing_supplier_options(): void
    {
        $this->getJson('/api/v1/suppliers/options')->assertUnauthorized();
    }
}
