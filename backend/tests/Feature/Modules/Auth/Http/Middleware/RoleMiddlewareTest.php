<?php

namespace Tests\Feature\Modules\Auth\Http\Middleware;

use App\Modules\Auth\Models\User;
use App\Shared\Enums\UserRole;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function registerGuardedRoute(): void
    {
        Route::middleware(['auth:sanctum', 'role:Admin,Manajer'])
            ->get('/api/v1/_test/role-guard', fn () => response()->json([
                'data' => ['allowed' => true],
                'message' => 'OK',
                'meta' => null,
            ]));
    }

    private function tokenFor(UserRole $role): string
    {
        $this->seed(RoleSeeder::class);

        $user = User::factory()->withRole($role)->create();

        return $user->createToken('test')->plainTextToken;
    }

    /**
     * @return array<string, array{UserRole}>
     */
    public static function permittedRoles(): array
    {
        return [
            'Admin' => [UserRole::Admin],
            'Manajer' => [UserRole::Manajer],
        ];
    }

    /**
     * @return array<string, array{UserRole}>
     */
    public static function forbiddenRoles(): array
    {
        return [
            'Kasir' => [UserRole::Kasir],
            'Staff Gudang' => [UserRole::StaffGudang],
            'Staff Pembelian' => [UserRole::StaffPembelian],
        ];
    }

    #[DataProvider('permittedRoles')]
    public function test_allows_roles_listed_in_middleware_parameter(UserRole $role): void
    {
        $this->registerGuardedRoute();

        $this->withToken($this->tokenFor($role))
            ->getJson('/api/v1/_test/role-guard')
            ->assertOk()
            ->assertJsonPath('data.allowed', true);
    }

    #[DataProvider('forbiddenRoles')]
    public function test_forbids_roles_not_listed_in_middleware_parameter(UserRole $role): void
    {
        $this->registerGuardedRoute();

        $this->withToken($this->tokenFor($role))
            ->getJson('/api/v1/_test/role-guard')
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda tidak memiliki akses ke fitur ini.');
    }

    public function test_returns_401_when_guarded_route_is_requested_without_token(): void
    {
        $this->registerGuardedRoute();

        $this->getJson('/api/v1/_test/role-guard')->assertUnauthorized();
    }
}
