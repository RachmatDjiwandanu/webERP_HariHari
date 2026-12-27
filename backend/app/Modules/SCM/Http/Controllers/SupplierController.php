<?php

namespace App\Modules\SCM\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SCM\Http\Requests\StoreSupplierRequest;
use App\Modules\SCM\Http\Requests\UpdateSupplierRequest;
use App\Modules\SCM\Http\Requests\UpdateSupplierStatusRequest;
use App\Modules\SCM\Http\Resources\SupplierResource;
use App\Modules\SCM\Models\Supplier;
use App\Shared\Enums\ActiveStatus;
use App\Shared\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $searchInput = $request->query('search', '');
        $search = is_string($searchInput) ? trim($searchInput) : '';

        $statusInput = $request->query('status', '');
        $statusFilter = is_string($statusInput) ? trim($statusInput) : '';
        $validStatus = ActiveStatus::tryFrom($statusFilter);

        $perPageInput = $request->query('per_page', 10);
        $perPage = is_numeric($perPageInput) ? (int) $perPageInput : 10;
        $perPage = max(1, min($perPage, 100));

        $suppliers = Supplier::query()
            ->withCount('orders')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.$search.'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('kode_supplier', 'like', $term)
                        ->orWhere('nama_supplier', 'like', $term)
                        ->orWhere('kontak_person', 'like', $term)
                        ->orWhere('no_telepon', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->when($validStatus !== null, function (Builder $query) use ($validStatus): void {
                $query->where('status', $validStatus->value);
            })
            ->orderBy('nama_supplier')
            ->orderBy('id_supplier')
            ->paginate($perPage);

        return ApiResponse::success(
            SupplierResource::collection($suppliers->items()),
            'Daftar supplier berhasil diambil.',
            [
                'current_page' => $suppliers->currentPage(),
                'last_page' => $suppliers->lastPage(),
                'per_page' => $suppliers->perPage(),
                'total' => $suppliers->total(),
            ],
        );
    }

    public function show(Supplier $supplier): JsonResponse
    {
        $supplier->loadCount('orders');

        return ApiResponse::success(
            new SupplierResource($supplier),
            'Detail supplier berhasil diambil.',
        );
    }

    public function store(StoreSupplierRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $kode = isset($validated['kode_supplier']) && trim((string) $validated['kode_supplier']) !== ''
            ? trim((string) $validated['kode_supplier'])
            : $this->generateNextCode();

        $supplier = Supplier::query()->create([
            'kode_supplier' => $kode,
            'nama_supplier' => $validated['nama_supplier'],
            'kontak_person' => $validated['kontak_person'] ?? null,
            'no_telepon' => $validated['no_telepon'],
            'email' => $validated['email'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
            'status' => $validated['status'] ?? ActiveStatus::Aktif->value,
        ]);

        $supplier->loadCount('orders');

        return ApiResponse::success(
            new SupplierResource($supplier),
            'Supplier berhasil ditambahkan.',
            null,
            201,
        );
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier): JsonResponse
    {
        $supplier->update($request->validated());
        $supplier->loadCount('orders');

        return ApiResponse::success(
            new SupplierResource($supplier),
            'Data supplier berhasil diperbarui.',
        );
    }

    public function updateStatus(UpdateSupplierStatusRequest $request, Supplier $supplier): JsonResponse
    {
        $status = ActiveStatus::from((string) $request->validated('status'));

        $supplier->update(['status' => $status]);
        $supplier->loadCount('orders');

        return ApiResponse::success(
            new SupplierResource($supplier),
            $status === ActiveStatus::Aktif
                ? 'Supplier berhasil diaktifkan.'
                : 'Supplier berhasil dinonaktifkan.',
        );
    }

    public function destroy(Supplier $supplier): JsonResponse
    {
        if ($supplier->orders()->exists() || $supplier->items()->exists()) {
            return ApiResponse::error(
                'Supplier tidak dapat dihapus karena masih memiliki data barang atau pesanan. Nonaktifkan status supplier sebagai gantinya.',
                422,
            );
        }

        $supplier->delete();

        return ApiResponse::success(
            null,
            'Supplier berhasil dihapus.',
        );
    }

    private function generateNextCode(): string
    {
        $nextNumber = ((int) Supplier::query()->max('id_supplier')) + 1;

        do {
            $candidate = sprintf('SUP-%03d', $nextNumber);
            $nextNumber++;
        } while (Supplier::query()->where('kode_supplier', $candidate)->exists());

        return $candidate;
    }
}
