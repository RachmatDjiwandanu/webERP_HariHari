<?php

namespace Tests\Feature\Modules\Auth\Http\Middleware;

use App\Modules\Auth\Models\User;
use App\Shared\Enums\ActiveStatus;
use App\Shared\Enums\UserRole;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class EnsureUserIsActiveTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function createUser(): User
    {
        $this->seed(RoleSeeder::class);

        return User::factory()->withRole(UserRole::Kasir)->create();
    }

    public function test_active_user_can_access_protected_route(): void
    {
        $user = $this->createUser();
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id_user', $user->id_user);
    }

    public function test_inactive_user_with_existing_token_returns_403_and_token_is_revoked(): void
    {
        $user = $this->createUser();
        $token = $user->createToken('test')->plainTextToken;
        $user->update(['status' => ActiveStatus::Nonaktif]);

        $response = $this->withToken($token)->getJson('/api/v1/auth/me');

        $response->assertForbidden()
            ->assertJsonPath('message', 'Akun Anda tidak aktif. Hubungi administrator.');

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }
}
