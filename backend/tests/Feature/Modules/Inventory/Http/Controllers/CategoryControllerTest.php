<?php

namespace Tests\Feature\Modules\Inventory\Http\Controllers;

use App\Modules\Auth\Models\User;
use App\Modules\Inventory\Models\Category;
use App\Modules\Inventory\Models\Item;
use App\Shared\Enums\UserRole;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CategoryControllerTest extends TestCase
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

    /**
     * @return array<string, array{UserRole}>
     */
    public static function readRoles(): array
    {
        return [
            'Admin' => [UserRole::Admin],
            'Staff Gudang' => [UserRole::StaffGudang],
            'Staff Pembelian' => [UserRole::StaffPembelian],
            'Manajer' => [UserRole::Manajer],
        ];
    }

    /**
     * @return array<string, array{UserRole}>
     */
    public static function writeRoles(): array
    {
        return [
            'Admin' => [UserRole::Admin],
            'Staff Gudang' => [UserRole::StaffGudang],
        ];
    }

    /**
     * @return array<string, array{UserRole}>
     */
    public static function readOnlyRoles(): array
    {
        return [
            'Staff Pembelian' => [UserRole::StaffPembelian],
            'Manajer' => [UserRole::Manajer],
        ];
    }

    #[DataProvider('readRoles')]
    public function test_allowed_roles_can_list_categories_with_item_counts(UserRole $role): void
    {
        $user = $this->createUser($role);
        $makanan = Category::factory()->create(['nama_kategori' => 'Makanan']);
        $minuman = Category::factory()->create(['nama_kategori' => 'Minuman']);
        Item::factory()->forCategory($makanan)->count(2)->create();

        $response = $this->withToken($this->tokenFor($user))
            ->getJson('/api/v1/categories');

        $response->assertOk()
            ->assertJsonPath('message', 'Daftar kategori berhasil diambil.')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id_kategori', $makanan->id_kategori)
            ->assertJsonPath('data.0.nama_kategori', 'Makanan')
            ->assertJsonPath('data.0.items_count', 2)
            ->assertJsonPath('data.1.id_kategori', $minuman->id_kategori)
            ->assertJsonPath('data.1.items_count', 0);
    }

    public function test_categories_can_be_searched_by_name(): void
    {
        $user = $this->createUser(UserRole::Admin);
        Category::factory()->create(['nama_kategori' => 'Makanan & Minuman']);
        Category::factory()->create(['nama_kategori' => 'Elektronik']);

        $this->withToken($this->tokenFor($user))
            ->getJson('/api/v1/categories?search=makan')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_kategori', 'Makanan & Minuman');
    }

    #[DataProvider('writeRoles')]
    public function test_authorized_roles_can_create_update_and_delete_category(UserRole $role): void
    {
        $user = $this->createUser($role);
        $token = $this->tokenFor($user);

        $createResponse = $this->withToken($token)
            ->postJson('/api/v1/categories', ['nama_kategori' => '  Produk Segar  ']);

        $createResponse->assertCreated()
            ->assertJsonPath('message', 'Kategori berhasil ditambahkan.')
            ->assertJsonPath('data.nama_kategori', 'Produk Segar')
            ->assertJsonPath('data.items_count', 0);

        $categoryId = $createResponse->json('data.id_kategori');

        $this->withToken($token)
            ->putJson("/api/v1/categories/{$categoryId}", ['nama_kategori' => 'Sayur & Buah'])
            ->assertOk()
            ->assertJsonPath('message', 'Kategori berhasil diperbarui.')
            ->assertJsonPath('data.nama_kategori', 'Sayur & Buah');

        $this->withToken($token)
            ->deleteJson("/api/v1/categories/{$categoryId}")
            ->assertOk()
            ->assertJsonPath('message', 'Kategori berhasil dihapus.')
            ->assertJsonPath('data', null);

        $this->assertDatabaseMissing('categories', ['id_kategori' => $categoryId]);
    }

    public function test_create_category_validates_required_and_unique_name(): void
    {
        $user = $this->createUser(UserRole::Admin);
        Category::factory()->create(['nama_kategori' => 'Elektronik']);

        $this->withToken($this->tokenFor($user))
            ->postJson('/api/v1/categories', ['nama_kategori' => '   '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nama_kategori'])
            ->assertJsonPath('errors.nama_kategori.0', 'Nama kategori wajib diisi.');

        $this->withToken($this->tokenFor($user))
            ->postJson('/api/v1/categories', ['nama_kategori' => 'Elektronik'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nama_kategori'])
            ->assertJsonPath('errors.nama_kategori.0', 'Nama kategori sudah digunakan.');
    }

    public function test_update_category_can_keep_its_own_name_but_not_duplicate_another(): void
    {
        $user = $this->createUser(UserRole::Admin);
        $category = Category::factory()->create(['nama_kategori' => 'Elektronik']);
        Category::factory()->create(['nama_kategori' => 'ATK']);

        $this->withToken($this->tokenFor($user))
            ->putJson("/api/v1/categories/{$category->id_kategori}", ['nama_kategori' => 'Elektronik'])
            ->assertOk()
            ->assertJsonPath('data.nama_kategori', 'Elektronik');

        $this->withToken($this->tokenFor($user))
            ->putJson("/api/v1/categories/{$category->id_kategori}", ['nama_kategori' => 'ATK'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nama_kategori']);
    }

    public function test_category_in_use_cannot_be_deleted(): void
    {
        $user = $this->createUser(UserRole::Admin);
        $category = Category::factory()->create();
        Item::factory()->forCategory($category)->create();

        $this->withToken($this->tokenFor($user))
            ->deleteJson("/api/v1/categories/{$category->id_kategori}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kategori'])
            ->assertJsonPath('message', 'Kategori tidak dapat dihapus karena masih digunakan oleh barang.');

        $this->assertDatabaseHas('categories', ['id_kategori' => $category->id_kategori]);
    }

    #[DataProvider('readOnlyRoles')]
    public function test_read_only_roles_cannot_modify_categories(UserRole $role): void
    {
        $user = $this->createUser($role);
        $category = Category::factory()->create();

        $this->withToken($this->tokenFor($user))
            ->postJson('/api/v1/categories', ['nama_kategori' => 'Baru'])
            ->assertForbidden();

        $this->withToken($this->tokenFor($user))
            ->putJson("/api/v1/categories/{$category->id_kategori}", ['nama_kategori' => 'Ubah'])
            ->assertForbidden();

        $this->withToken($this->tokenFor($user))
            ->deleteJson("/api/v1/categories/{$category->id_kategori}")
            ->assertForbidden();
    }

    public function test_kasir_cannot_access_categories(): void
    {
        $kasir = $this->createUser(UserRole::Kasir);

        $this->withToken($this->tokenFor($kasir))
            ->getJson('/api/v1/categories')
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda tidak memiliki akses ke fitur ini.');
    }

    public function test_guests_are_unauthenticated_when_accessing_categories(): void
    {
        $this->getJson('/api/v1/categories')->assertUnauthorized();
    }
}
