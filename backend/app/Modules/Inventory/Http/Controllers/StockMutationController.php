<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Actions\SummarizeStockMutationsAction;
use App\Modules\Inventory\Contracts\InventoryContract;
use App\Modules\Inventory\Http\Requests\StoreStockMutationRequest;
use App\Modules\Inventory\Http\Resources\StockMutationResource;
use App\Modules\Inventory\Models\StockMutation;
use App\Shared\Enums\MutationType;
use App\Shared\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StockMutationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tanggal_dari' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'tanggal_sampai' => array_filter([
                'sometimes',
                'nullable',
                'date_format:Y-m-d',
                $request->filled('tanggal_dari') ? 'after_or_equal:tanggal_dari' : null,
            ]),
            'jenis_mutasi' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(array_map(static fn (MutationType $type): string => $type->value, MutationType::cases())),
            ],
            'id_item' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'no_referensi' => ['sometimes', 'nullable', 'string', 'max:30'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $perPage = (int) ($validated['per_page'] ?? 10);
        $reference = trim((string) ($validated['no_referensi'] ?? ''));

        $mutations = StockMutation::query()
            ->with('item')
            ->when(! empty($validated['tanggal_dari']), function (Builder $query) use ($validated): void {
                $query->whereDate('tanggal_mutasi', '>=', (string) $validated['tanggal_dari']);
            })
            ->when(! empty($validated['tanggal_sampai']), function (Builder $query) use ($validated): void {
                $query->whereDate('tanggal_mutasi', '<=', (string) $validated['tanggal_sampai']);
            })
            ->when(! empty($validated['jenis_mutasi']), function (Builder $query) use ($validated): void {
                $query->where('jenis_mutasi', (string) $validated['jenis_mutasi']);
            })
            ->when(! empty($validated['id_item']), function (Builder $query) use ($validated): void {
                $query->where('id_item', (int) $validated['id_item']);
            })
            ->when($reference !== '', function (Builder $query) use ($reference): void {
                $query->where('no_referensi', 'like', '%'.$reference.'%');
            })
            ->orderByDesc('tanggal_mutasi')
            ->orderByDesc('id_mutasi')
            ->paginate($perPage);

        return ApiResponse::success(
            StockMutationResource::collection($mutations->items()),
            'Daftar mutasi stok berhasil diambil.',
            [
                'current_page' => $mutations->currentPage(),
                'last_page' => $mutations->lastPage(),
                'per_page' => $mutations->perPage(),
                'total' => $mutations->total(),
            ],
        );
    }

    public function summary(Request $request, SummarizeStockMutationsAction $action): JsonResponse
    {
        $validated = $request->validate([
            'tanggal_dari' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'tanggal_sampai' => array_filter([
                'sometimes',
                'nullable',
                'date_format:Y-m-d',
                $request->filled('tanggal_dari') ? 'after_or_equal:tanggal_dari' : null,
            ]),
            'id_item' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ]);

        $summary = $action->handle(
            $validated['tanggal_dari'] ?? null,
            $validated['tanggal_sampai'] ?? null,
            isset($validated['id_item']) ? (int) $validated['id_item'] : null,
        );

        return ApiResponse::success($summary, 'Ringkasan mutasi stok berhasil diambil.');
    }

    public function store(StoreStockMutationRequest $request, InventoryContract $inventory): JsonResponse
    {
        $validated = $request->validated();

        $mutation = $inventory->recordMutation(
            (int) $validated['id_item'],
            MutationType::from((string) $validated['jenis_mutasi']),
            (int) $validated['qty'],
            (string) $validated['no_referensi'],
            isset($validated['keterangan']) ? (string) $validated['keterangan'] : null,
        );

        $mutation->load('item');

        return ApiResponse::success(
            new StockMutationResource($mutation),
            $mutation->jenis_mutasi === MutationType::Masuk
                ? 'Barang masuk berhasil dicatat.'
                : 'Barang keluar berhasil dicatat.',
            null,
            201,
        );
    }
}
