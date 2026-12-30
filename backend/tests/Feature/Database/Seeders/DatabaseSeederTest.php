<?php

namespace Tests\Feature\Database\Seeders;

use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Models\User;
use App\Shared\Enums\ActiveStatus;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeder_populates_five_roles_demo_accounts_and_categories(): void
    {
        $this->seed();

        $this->assertDatabaseCount('roles', 5);
        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('categories', 6);
        $this->assertDatabaseCount('suppliers', 3);

        $this->assertDatabaseHas('roles', ['id_role' => 1, 'nama_role' => 'Admin']);
        $this->assertDatabaseHas('roles', ['id_role' => 2, 'nama_role' => 'Kasir']);
        $this->assertDatabaseHas('roles', ['id_role' => 3, 'nama_role' => 'Staff Gudang']);
        $this->assertDatabaseHas('roles', ['id_role' => 4, 'nama_role' => 'Staff Pembelian']);
        $this->assertDatabaseHas('roles', ['id_role' => 5, 'nama_role' => 'Manajer']);
        $this->assertDatabaseHas('categories', ['nama_kategori' => 'Makanan & Minuman']);
        $this->assertDatabaseHas('categories', ['nama_kategori' => 'Kebutuhan Rumah Tangga']);

        $users = User::query()->with('role')->get();

        foreach ($users as $user) {
            $this->assertTrue($user->status === ActiveStatus::Aktif);
            $this->assertTrue(Hash::check('password', $user->password));
            $this->assertNotNull($user->role);
        }

        $this->assertSame(
            ['Admin', 'Kasir', 'Manajer', 'Staff Gudang', 'Staff Pembelian'],
            $users->pluck('role.nama_role')->sort()->values()->all(),
        );
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function demoAccounts(): array
    {
        return [
            'Admin' => ['admin', 'Admin'],
            'Kasir' => ['kasir', 'Kasir'],
            'Staff Gudang' => ['gudang', 'Staff Gudang'],
            'Staff Pembelian' => ['pembelian', 'Staff Pembelian'],
            'Manajer' => ['manajer', 'Manajer'],
        ];
    }

    #[DataProvider('demoAccounts')]
    public function test_demo_account_can_login_with_username_and_email(string $username, string $roleName): void
    {
        $this->seed();

        $user = User::query()->where('username', $username)->firstOrFail();

        foreach ([$username, $user->email] as $identifier) {
            $this->postJson('/api/v1/auth/login', [
                'login' => $identifier,
                'password' => 'password',
            ])
                ->assertOk()
                ->assertJsonPath('data.user.username', $username)
                ->assertJsonPath('data.user.role.nama_role', $roleName);
        }
    }

    public function test_seeding_twice_does_not_duplicate_records(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('roles', 5);
        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('categories', 6);
        $this->assertDatabaseCount('suppliers', 3);
        $this->assertSame(5, Role::query()->count());
    }
}
