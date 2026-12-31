<?php

namespace Tests\Feature\Modules\Reporting\Http\Controllers;

use App\Shared\Enums\UserRole;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Modules\Reporting\Concerns\CreatesReportingData;
use Tests\TestCase;

class ReportAccessTest extends TestCase
{
    use CreatesReportingData;
    use LazilyRefreshDatabase;

    /**
     * @return array<string, array{string, list<UserRole>}>
     */
    private static function reportEndpoints(): array
    {
        return [
            'overview' => ['/api/v1/reports/overview', [UserRole::Admin, UserRole::Manajer]],
            'sales' => ['/api/v1/reports/sales', [UserRole::Admin, UserRole::Manajer]],
            'purchases' => ['/api/v1/reports/purchases', [UserRole::Admin, UserRole::Manajer, UserRole::StaffPembelian]],
            'inventory' => ['/api/v1/reports/inventory', [UserRole::Admin, UserRole::Manajer, UserRole::StaffGudang]],
            'stock-mutations' => ['/api/v1/reports/stock-mutations', [UserRole::Admin, UserRole::Manajer, UserRole::StaffGudang]],
            'best-sellers' => ['/api/v1/reports/best-sellers', [UserRole::Admin, UserRole::Manajer]],
            'customers' => ['/api/v1/reports/customers', [UserRole::Admin, UserRole::Manajer]],
            'promotions' => ['/api/v1/reports/promotions', [UserRole::Admin, UserRole::Manajer]],
        ];
    }

    /**
     * @return array<string, array{string, UserRole, bool}>
     */
    public static function reportAccessMatrix(): array
    {
        $cases = [];

        foreach (self::reportEndpoints() as $name => [$endpoint, $allowedRoles]) {
            foreach (UserRole::cases() as $role) {
                $label = $name.' / '.$role->value;
                $cases[$label] = [$endpoint, $role, in_array($role, $allowedRoles, true)];
            }
        }

        return $cases;
    }

    /**
     * @return array<string, array{string, list<UserRole>}>
     */
    private static function exportEndpoints(): array
    {
        return [
            'sales' => ['/api/v1/reports/sales/export', [UserRole::Admin, UserRole::Manajer]],
            'purchases' => ['/api/v1/reports/purchases/export', [UserRole::Admin, UserRole::Manajer, UserRole::StaffPembelian]],
            'inventory' => ['/api/v1/reports/inventory/export', [UserRole::Admin, UserRole::Manajer, UserRole::StaffGudang]],
            'stock-mutations' => ['/api/v1/reports/stock-mutations/export', [UserRole::Admin, UserRole::Manajer, UserRole::StaffGudang]],
            'best-sellers' => ['/api/v1/reports/best-sellers/export', [UserRole::Admin, UserRole::Manajer]],
            'customers' => ['/api/v1/reports/customers/export', [UserRole::Admin, UserRole::Manajer]],
            'promotions' => ['/api/v1/reports/promotions/export', [UserRole::Admin, UserRole::Manajer]],
        ];
    }

    /**
     * @return array<string, array{string, UserRole, bool}>
     */
    public static function exportAccessMatrix(): array
    {
        $cases = [];

        foreach (self::exportEndpoints() as $name => [$endpoint, $allowedRoles]) {
            foreach (UserRole::cases() as $role) {
                $label = $name.' / '.$role->value;
                $cases[$label] = [$endpoint, $role, in_array($role, $allowedRoles, true)];
            }
        }

        return $cases;
    }

    /**
     * @return array<string, array{string}>
     */
    public static function readEndpoints(): array
    {
        return array_map(
            static fn (array $entry): array => [$entry[0]],
            self::reportEndpoints(),
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function exportUrls(): array
    {
        return array_map(
            static fn (array $entry): array => [$entry[0]],
            self::exportEndpoints(),
        );
    }

    #[DataProvider('readEndpoints')]
    public function test_unauthenticated_report_requests_return_401(string $endpoint): void
    {
        $this->getJson($endpoint)->assertUnauthorized();
    }

    #[DataProvider('exportUrls')]
    public function test_unauthenticated_export_requests_return_401(string $endpoint): void
    {
        $this->getJson($endpoint)->assertUnauthorized();
    }

    #[DataProvider('reportAccessMatrix')]
    public function test_report_endpoint_enforces_role_matrix(string $endpoint, UserRole $role, bool $allowed): void
    {
        $user = $this->createUser($role);

        $response = $this->withToken($this->tokenFor($user))->getJson($endpoint);

        if ($allowed) {
            $response->assertOk();
        } else {
            $response->assertForbidden()
                ->assertJsonPath('message', 'Anda tidak memiliki akses ke fitur ini.');
        }
    }

    #[DataProvider('exportAccessMatrix')]
    public function test_export_endpoint_enforces_role_matrix(string $endpoint, UserRole $role, bool $allowed): void
    {
        $user = $this->createUser($role);

        $response = $this->withToken($this->tokenFor($user))->get($endpoint);

        if ($allowed) {
            $response->assertOk()
                ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        } else {
            $response->assertForbidden()
                ->assertJsonPath('message', 'Anda tidak memiliki akses ke fitur ini.');
        }
    }
}
