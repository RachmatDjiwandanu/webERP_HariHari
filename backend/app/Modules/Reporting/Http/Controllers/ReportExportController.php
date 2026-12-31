<?php

namespace App\Modules\Reporting\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Models\User;
use App\Modules\Reporting\Exports\ReportExporter;
use App\Modules\Reporting\Http\Requests\ReportExportRequest;
use App\Shared\Enums\UserRole;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    /**
     * Reports visible for each export type. Admin and Manajer may export every report;
     * Staff Gudang is limited to inventory/stock mutation reports and Staff Pembelian to purchases.
     *
     * @var array<string, list<UserRole>>
     */
    private const EXPORT_ROLES = [
        'sales' => [UserRole::Admin, UserRole::Manajer],
        'best-sellers' => [UserRole::Admin, UserRole::Manajer],
        'customers' => [UserRole::Admin, UserRole::Manajer],
        'promotions' => [UserRole::Admin, UserRole::Manajer],
        'inventory' => [UserRole::Admin, UserRole::Manajer, UserRole::StaffGudang],
        'stock-mutations' => [UserRole::Admin, UserRole::Manajer, UserRole::StaffGudang],
        'purchases' => [UserRole::Admin, UserRole::Manajer, UserRole::StaffPembelian],
    ];

    public function __invoke(ReportExportRequest $request, string $jenis, ReportExporter $exporter): StreamedResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        $roleName = $user?->role?->nama_role;
        $allowedRoles = array_map(
            static fn (UserRole $role): string => $role->value,
            self::EXPORT_ROLES[$jenis] ?? [],
        );

        if ($roleName === null || ! in_array($roleName, $allowedRoles, true)) {
            abort(403, 'Anda tidak memiliki akses ke fitur ini.');
        }

        return $exporter->export($jenis, $request->validated());
    }
}
