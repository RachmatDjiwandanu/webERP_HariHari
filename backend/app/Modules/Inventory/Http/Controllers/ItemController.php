<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Actions\CheckLowStockAction;
use App\Modules\Inventory\Actions\CreateItemAction;
use App\Modules\Inventory\Actions\UpdateItemAction;
use App\Modules\Inventory\Http\Requests\StoreItemRequest;
use App\Modules\Inventory\Http\Requests\UpdateItemRequest;
use App\Modules\Inventory\Http\Resources\ItemResource;
use App\Modules\Inventory\Models\Category;
use App\Modules\Inventory\Models\Item;
use App\Shared\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ItemController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'id_kategori' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'low_stock' => ['sometimes', 'nullable', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));
        $perPage = (int) ($validated['per_page'] ?? 10);

        $items = Item::query()
            ->with(['category', 'supplier'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.$search.'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('nama_item', 'like', $term)
                        ->orWhere('kode_barcode', 'like', $term);
                });
            })
            ->when(! empty($validated['id_kategori']), function (Builder $query) use ($validated): void {
                $query->where('id_kategori', (int) $validated['id_kategori']);
            })
            ->when($request->boolean('low_stock'), function (Builder $query): void {
                $query->whereColumn('stok_sekarang', '<=', 'stok_minimum');
            })
            ->orderBy('nama_item')
            ->orderBy('id_item')
            ->paginate($perPage);

        return ApiResponse::success(
            ItemResource::collection($items->items()),
            'Daftar barang berhasil diambil.',
            [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
            ],
        );
    }

    public function summary(CheckLowStockAction $checkLowStock): JsonResponse
    {
        return ApiResponse::success([
            'total_produk' => Item::query()->count(),
            'total_stok' => (int) Item::query()->sum('stok_sekarang'),
            'stok_menipis' => $checkLowStock->count(),
            'total_kategori' => Category::query()->count(),
        ], 'Ringkasan inventaris berhasil diambil.');
    }

    public function lowStock(CheckLowStockAction $checkLowStock): JsonResponse
    {
        $items = $checkLowStock->handle();

        return ApiResponse::success(
            ItemResource::collection($items),
            'Daftar barang stok menipis berhasil diambil.',
            ['total' => $items->count()],
        );
    }

    public function showByBarcode(string $kodeBarcode): JsonResponse
    {
        $item = Item::query()
            ->with(['category', 'supplier'])
            ->where('kode_barcode', $kodeBarcode)
            ->firstOrFail();

        return ApiResponse::success(new ItemResource($item), 'Detail barang berhasil diambil.');
    }

    public function show(Item $item): JsonResponse
    {
        $item->load(['category', 'supplier']);

        return ApiResponse::success(new ItemResource($item), 'Detail barang berhasil diambil.');
    }

    public function store(StoreItemRequest $request, CreateItemAction $action): JsonResponse
    {
        $item = $action->handle($request->validated());

        return ApiResponse::success(
            new ItemResource($item),
            'Barang berhasil ditambahkan.',
            null,
            201,
        );
    }

    public function update(UpdateItemRequest $request, Item $item, UpdateItemAction $action): JsonResponse
    {
        $item = $action->handle($item, $request->validated());

        return ApiResponse::success(
            new ItemResource($item),
            'Barang berhasil diperbarui.',
        );
    }

    public function destroy(Item $item): JsonResponse
    {
        if (
            $item->stockMutations()->exists()
            || $item->orderDetails()->exists()
            || $item->saleDetails()->exists()
        ) {
            throw ValidationException::withMessages([
                'item' => 'Barang tidak dapat dihapus karena sudah memiliki riwayat mutasi stok atau transaksi.',
            ]);
        }

        $item->delete();

        return ApiResponse::success(null, 'Barang berhasil dihapus.');
    }
}
