<?php

namespace Tests\Feature\Modules\Auth\Http\Controllers;

use App\Modules\Auth\Models\User;
use App\Shared\Enums\ActiveStatus;
use App\Shared\Enums\UserRole;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createUser(UserRole $role = UserRole::Kasir, array $overrides = []): User
    {
        $this->seed(RoleSeeder::class);

        return User::factory()->withRole($role)->create($overrides);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function loginIdentifiers(): array
    {
        return [
            'email' => ['email'],
            'username' => ['username'],
        ];
    }

    #[DataProvider('loginIdentifiers')]
    public function test_login_with_valid_credentials_returns_token_and_user(string $identifierField): void
    {
        $user = $this->createUser(UserRole::Kasir, [
            'nama_lengkap' => 'Siti Kasir',
            'username' => 'kasir.siti',
            'email' => 'siti@harihari.test',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'login' => $user->{$identifierField},
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Berhasil masuk.')
            ->assertJsonPath('meta', null)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.id_user', $user->id_user)
            ->assertJsonPath('data.user.nama_lengkap', 'Siti Kasir')
            ->assertJsonPath('data.user.username', 'kasir.siti')
            ->assertJsonPath('data.user.email', 'siti@harihari.test')
            ->assertJsonPath('data.user.status', 'aktif')
            ->assertJsonPath('data.user.role.id_role', $user->id_role)
            ->assertJsonPath('data.user.role.nama_role', 'Kasir')
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'token_type',
                    'user' => [
                        'id_user',
                        'id_role',
                        'nama_lengkap',
                        'username',
                        'email',
                        'status',
                        'role' => ['id_role', 'nama_role'],
                    ],
                ],
                'message',
                'meta',
            ]);

        $this->assertIsString($response->json('data.token'));
        $this->assertNotSame('', $response->json('data.token'));
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => User::class,
            'tokenable_id' => $user->id_user,
            'name' => 'web',
        ]);
    }

    public function test_login_with_wrong_password_returns_422_and_creates_no_token(): void
    {
        $user = $this->createUser(UserRole::Admin, ['username' => 'admin']);

        $response = $this->postJson('/api/v1/auth/login', [
            'login' => $user->email,
            'password' => 'password-salah',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['login'])
            ->assertJsonPath('errors.login.0', 'Email/username atau kata sandi salah.')
            ->assertJsonPath('message', 'Email/username atau kata sandi salah.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_with_unknown_identifier_returns_422(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'login' => 'tidak.ada@harihari.test',
            'password' => 'password',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['login'])
            ->assertJsonPath('errors.login.0', 'Email/username atau kata sandi salah.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_with_inactive_account_returns_403_and_creates_no_token(): void
    {
        $user = $this->createUser(UserRole::Kasir, [
            'status' => ActiveStatus::Nonaktif,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'login' => $user->username,
            'password' => 'password',
        ]);

        $response->assertForbidden()
            ->assertJsonPath('message', 'Akun Anda tidak aktif. Hubungi administrator.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_with_empty_payload_returns_422_validation_errors(): void
    {
        $response = $this->postJson('/api/v1/auth/login', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['login', 'password'])
            ->assertJsonPath('errors.login.0', 'Email atau username wajib diisi.')
            ->assertJsonPath('errors.password.0', 'Kata sandi wajib diisi.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_is_throttled_after_five_failed_attempts(): void
    {
        $user = $this->createUser(UserRole::Kasir);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/v1/auth/login', [
                'login' => $user->username,
                'password' => 'password-salah',
            ])->assertUnprocessable();
        }

        $response = $this->postJson('/api/v1/auth/login', [
            'login' => $user->username,
            'password' => 'password',
        ]);

        $response->assertTooManyRequests()
            ->assertHeader('Retry-After')
            ->assertJsonPath('message', 'Terlalu banyak percobaan. Silakan coba lagi dalam beberapa saat.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_me_returns_authenticated_user_profile(): void
    {
        $user = $this->createUser(UserRole::Manajer, [
            'nama_lengkap' => 'Manajer Toko',
            'username' => 'manajer.toko',
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/v1/auth/me');

        $response->assertOk()
            ->assertJsonPath('message', 'Profil pengguna berhasil diambil.')
            ->assertJsonPath('meta', null)
            ->assertJsonPath('data.id_user', $user->id_user)
            ->assertJsonPath('data.nama_lengkap', 'Manajer Toko')
            ->assertJsonPath('data.role.nama_role', 'Manajer')
            ->assertJsonMissingPath('data.password');
    }

    public function test_me_returns_401_when_no_token_is_provided(): void
    {
        $response = $this->getJson('/api/v1/auth/me');

        $response->assertUnauthorized()
            ->assertJsonPath('message', 'Sesi Anda telah berakhir. Silakan masuk kembali.')
            ->assertJsonMissingPath('data');
    }

    public function test_logout_returns_401_when_no_token_is_provided(): void
    {
        $this->postJson('/api/v1/auth/logout')->assertUnauthorized();
    }

    public function test_logout_revokes_current_token_only(): void
    {
        $user = $this->createUser(UserRole::Admin);
        $currentToken = $user->createToken('web');
        $otherToken = $user->createToken('mobile');

        $response = $this->withToken($currentToken->plainTextToken)
            ->postJson('/api/v1/auth/logout');

        $response->assertOk()
            ->assertJsonPath('message', 'Berhasil keluar.')
            ->assertJsonPath('data', null);

        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $currentToken->accessToken->id]);

        $this->app['auth']->forgetGuards();

        $this->withToken($currentToken->plainTextToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();

        $this->app['auth']->forgetGuards();

        $this->withToken($otherToken->plainTextToken)
            ->getJson('/api/v1/auth/me')
            ->assertOk();
    }
}
