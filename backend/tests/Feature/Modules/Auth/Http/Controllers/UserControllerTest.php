<?php

namespace Tests\Feature\Modules\Auth\Http\Controllers;

use App\Modules\Auth\Models\User;
use App\Shared\Enums\ActiveStatus;
use App\Shared\Enums\UserRole;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function createUser(UserRole $role, array $overrides = []): User
    {
        $this->seed(RoleSeeder::class);

        return User::factory()->withRole($role)->create($overrides);
    }

    private function tokenFor(User $user): string
    {
        return $user->createToken('test')->plainTextToken;
    }

    /**
     * @return array<string, array{UserRole}>
     */
    public static function nonAdminRoles(): array
    {
        return [
            'Kasir' => [UserRole::Kasir],
            'Staff Gudang' => [UserRole::StaffGudang],
            'Staff Pembelian' => [UserRole::StaffPembelian],
            'Manajer' => [UserRole::Manajer],
        ];
    }

    public function test_admin_can_list_users_with_role_and_pagination(): void
    {
        $admin = $this->createUser(UserRole::Admin, [
            'nama_lengkap' => 'Andi Admin',
            'username' => 'andi',
            'email' => 'andi@harihari.test',
        ]);
        $this->createUser(UserRole::Kasir, [
            'nama_lengkap' => 'Budi Kasir',
            'username' => 'budi',
            'email' => 'budi@harihari.test',
        ]);
        $this->createUser(UserRole::Manajer, [
            'nama_lengkap' => 'Citra Manajer',
            'username' => 'citra',
            'email' => 'citra@harihari.test',
        ]);

        $response = $this->withToken($this->tokenFor($admin))
            ->getJson('/api/v1/users?per_page=2&page=1');

        $response->assertOk()
            ->assertJsonPath('message', 'Daftar pengguna berhasil diambil.')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nama_lengkap', 'Andi Admin')
            ->assertJsonPath('data.0.username', 'andi')
            ->assertJsonPath('data.0.status', 'aktif')
            ->assertJsonPath('data.0.role.nama_role', 'Admin')
            ->assertJsonPath('data.1.nama_lengkap', 'Budi Kasir')
            ->assertJsonPath('data.1.role.nama_role', 'Kasir')
            ->assertJsonMissingPath('data.0.password');

        $this->withToken($this->tokenFor($admin))
            ->getJson('/api/v1/users?per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_lengkap', 'Citra Manajer')
            ->assertJsonPath('meta.current_page', 2);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function searchableFields(): array
    {
        return [
            'nama lengkap' => ['nama_lengkap', 'Zaskia Pratiwi'],
            'username' => ['username', 'zaskia.putri'],
            'email' => ['email', 'zaskia@harihari.test'],
        ];
    }

    #[DataProvider('searchableFields')]
    public function test_admin_can_search_users_by_profile_fields(string $field, string $value): void
    {
        $admin = $this->createUser(UserRole::Admin, [
            'nama_lengkap' => 'Admin Pencarian',
            'username' => 'admin.cari',
            'email' => 'admin.cari@harihari.test',
        ]);
        $target = $this->createUser(UserRole::Kasir, array_merge([
            'nama_lengkap' => 'Target Pengguna',
            'username' => 'target.user',
            'email' => 'target@harihari.test',
        ], [$field => $value]));
        $this->createUser(UserRole::Manajer, [
            'nama_lengkap' => 'Orang Lain',
            'username' => 'orang.lain',
            'email' => 'lain@harihari.test',
        ]);

        $response = $this->withToken($this->tokenFor($admin))
            ->getJson('/api/v1/users?search=zaskia');

        $response->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_user', $target->id_user)
            ->assertJsonPath('data.0.'.$field, $value);
    }

    #[DataProvider('nonAdminRoles')]
    public function test_non_admin_roles_receive_403_when_listing_users(UserRole $role): void
    {
        $user = $this->createUser($role);

        $this->withToken($this->tokenFor($user))
            ->getJson('/api/v1/users')
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda tidak memiliki akses ke fitur ini.');
    }

    public function test_listing_users_requires_authentication(): void
    {
        $this->getJson('/api/v1/users')->assertUnauthorized();
    }

    public function test_admin_can_deactivate_another_user_and_revoke_their_tokens(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $target = $this->createUser(UserRole::Kasir, [
            'nama_lengkap' => 'Kasir Nonaktif',
            'username' => 'kasir.nonaktif',
        ]);
        $targetToken = $this->tokenFor($target);

        $response = $this->withToken($this->tokenFor($admin))
            ->patchJson("/api/v1/users/{$target->id_user}/status", [
                'status' => ActiveStatus::Nonaktif->value,
            ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Akun pengguna berhasil dinonaktifkan.')
            ->assertJsonPath('data.id_user', $target->id_user)
            ->assertJsonPath('data.status', 'nonaktif')
            ->assertJsonPath('data.role.nama_role', 'Kasir');

        $this->assertDatabaseHas('users', [
            'id_user' => $target->id_user,
            'status' => ActiveStatus::Nonaktif->value,
        ]);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_type' => User::class,
            'tokenable_id' => $target->id_user,
        ]);

        $this->app['auth']->forgetGuards();

        $this->withToken($targetToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();

        $this->postJson('/api/v1/auth/login', [
            'login' => 'kasir.nonaktif',
            'password' => 'password',
        ])->assertForbidden();
    }

    public function test_admin_can_reactivate_user(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $target = $this->createUser(UserRole::Kasir, [
            'username' => 'kasir.aktif.lagi',
            'status' => ActiveStatus::Nonaktif,
        ]);

        $response = $this->withToken($this->tokenFor($admin))
            ->patchJson("/api/v1/users/{$target->id_user}/status", [
                'status' => ActiveStatus::Aktif->value,
            ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Akun pengguna berhasil diaktifkan.')
            ->assertJsonPath('data.status', 'aktif');

        $this->assertDatabaseHas('users', [
            'id_user' => $target->id_user,
            'status' => ActiveStatus::Aktif->value,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'login' => 'kasir.aktif.lagi',
            'password' => 'password',
        ])->assertOk();
    }

    public function test_admin_cannot_deactivate_own_account_returns_422(): void
    {
        $admin = $this->createUser(UserRole::Admin);

        $response = $this->withToken($this->tokenFor($admin))
            ->patchJson("/api/v1/users/{$admin->id_user}/status", [
                'status' => ActiveStatus::Nonaktif->value,
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['status'])
            ->assertJsonPath('errors.status.0', 'Anda tidak dapat menonaktifkan akun sendiri.');

        $this->assertDatabaseHas('users', [
            'id_user' => $admin->id_user,
            'status' => ActiveStatus::Aktif->value,
        ]);
    }

    public function test_update_status_rejects_invalid_status_returns_422(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $target = $this->createUser(UserRole::Kasir);

        $response = $this->withToken($this->tokenFor($admin))
            ->patchJson("/api/v1/users/{$target->id_user}/status", [
                'status' => 'suspended',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['status'])
            ->assertJsonPath('errors.status.0', 'Status akun harus aktif atau nonaktif.');

        $this->assertDatabaseHas('users', [
            'id_user' => $target->id_user,
            'status' => ActiveStatus::Aktif->value,
        ]);
    }

    public function test_update_status_requires_status_value_returns_422(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $target = $this->createUser(UserRole::Kasir);

        $this->withToken($this->tokenFor($admin))
            ->patchJson("/api/v1/users/{$target->id_user}/status", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status'])
            ->assertJsonPath('errors.status.0', 'Status akun wajib diisi.');
    }

    public function test_update_status_returns_404_for_unknown_user(): void
    {
        $admin = $this->createUser(UserRole::Admin);

        $this->withToken($this->tokenFor($admin))
            ->patchJson('/api/v1/users/999999/status', [
                'status' => ActiveStatus::Nonaktif->value,
            ])
            ->assertNotFound()
            ->assertJsonPath('message', 'Sumber daya tidak ditemukan.');
    }

    #[DataProvider('nonAdminRoles')]
    public function test_non_admin_roles_receive_403_when_updating_user_status(UserRole $role): void
    {
        $actor = $this->createUser($role);
        $target = $this->createUser(UserRole::Kasir);

        $this->withToken($this->tokenFor($actor))
            ->patchJson("/api/v1/users/{$target->id_user}/status", [
                'status' => ActiveStatus::Nonaktif->value,
            ])
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda tidak memiliki akses ke fitur ini.');

        $this->assertDatabaseHas('users', [
            'id_user' => $target->id_user,
            'status' => ActiveStatus::Aktif->value,
        ]);
    }

    public function test_updating_user_status_requires_authentication(): void
    {
        $this->patchJson('/api/v1/users/1/status', [
            'status' => ActiveStatus::Nonaktif->value,
        ])->assertUnauthorized();
    }
}
