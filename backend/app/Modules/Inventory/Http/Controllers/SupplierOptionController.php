<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SCM\Models\Supplier;
use App\Shared\Enums\ActiveStatus;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class SupplierOptionController extends Controller
{
    public function index(): JsonResponse
    {
        $suppliers = Supplier::query()
            ->where('status', ActiveStatus::Aktif->value)
            ->orderBy('nama_supplier')
            ->orderBy('id_supplier')
            ->get(['id_supplier', 'kode_supplier', 'nama_supplier']);

        return ApiResponse::success(
            $suppliers->map(static fn (Supplier $supplier): array => [
                'id_supplier' => $supplier->id_supplier,
                'kode_supplier' => $supplier->kode_supplier,
                'nama_supplier' => $supplier->nama_supplier,
            ])->all(),
            'Daftar supplier berhasil diambil.',
            ['total' => $suppliers->count()],
        );
    }
}
