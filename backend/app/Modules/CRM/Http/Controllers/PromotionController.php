<?php

namespace App\Modules\CRM\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CRM\Contracts\PromotionContract;
use App\Modules\CRM\DTOs\PromoCalculationResult;
use App\Modules\CRM\Enums\PromotionStatus;
use App\Modules\CRM\Http\Concerns\FormatsApiResponse;
use App\Modules\CRM\Http\Requests\CalculatePromotionRequest;
use App\Modules\CRM\Http\Requests\StorePromotionRequest;
use App\Modules\CRM\Http\Requests\UpdatePromotionRequest;
use App\Modules\CRM\Http\Requests\UpdatePromotionStatusRequest;
use App\Modules\CRM\Http\Resources\PromotionResource;
use App\Modules\CRM\Models\Customer;
use App\Modules\CRM\Models\Promotion;
use App\Modules\CRM\Queries\CustomerTransactionQuery;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PromotionController extends Controller
{
    use FormatsApiResponse;

    private const array SORTABLE_COLUMNS = [
        'kode_promo',
        'nama_promo',
        'nilai_diskon',
        'min_belanja',
        'tanggal_mulai',
        'tanggal_selesai',
        'created_at',
    ];

    public function __construct(
        private readonly PromotionContract $promotionService,
        private readonly CustomerTransactionQuery $transactionQuery,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $sortBy = in_array($request->query('sort_by'), self::SORTABLE_COLUMNS, true)
            ? (string) $request->query('sort_by')
            : 'created_at';

        $sortDir = strtolower((string) $request->query('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $query = Promotion::query()
            ->search($request->query('search'))
            ->status($request->query('status'))
            ->target($request->query('target_pelanggan'))
            ->tipeDiskon($request->query('tipe_diskon'));

        if ($request->boolean('active_now')) {
            $query->activeOn();
        }

        $paginator = $query
            ->orderBy($sortBy, $sortDir)
            ->orderByDesc('id_promotion')
            ->paginate($perPage);

        $summary = [
            'total_promotions' => Promotion::query()->count(),
            'active_now_count' => Promotion::query()->activeOn()->count(),
            'inactive_count' => Promotion::query()->where('status', PromotionStatus::Nonaktif->value)->count(),
        ];

        return $this->successResponse(
            data: PromotionResource::collection($paginator->getCollection())->resolve($request),
            message: 'Daftar promosi berhasil diambil.',
            meta: $this->paginatedMeta($paginator, ['summary' => $summary]),
        );
    }

    public function store(StorePromotionRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $promotion = Promotion::query()->create([
            'kode_promo' => $validated['kode_promo'],
            'nama_promo' => trim((string) $validated['nama_promo']),
            'tipe_diskon' => $validated['tipe_diskon'],
            'nilai_diskon' => $validated['nilai_diskon'],
            'min_belanja' => $validated['min_belanja'] ?? 0.00,
            'target_pelanggan' => $validated['target_pelanggan'],
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'],
            'status' => $validated['status'] ?? PromotionStatus::Aktif->value,
        ]);

        return $this->successResponse(
            data: (new PromotionResource($promotion))->resolve($request),
            message: 'Promosi berhasil ditambahkan.',
            status: 201,
        );
    }

    public function show(Request $request, Promotion $promotion): JsonResponse
    {
        $usageCount = $this->transactionQuery->getPromotionUsageCount($promotion->id_promotion);

        return $this->successResponse(
            data: (new PromotionResource($promotion))->withUsageCount($usageCount)->resolve($request),
            message: 'Detail promosi berhasil diambil.',
        );
    }

    public function update(UpdatePromotionRequest $request, Promotion $promotion): JsonResponse
    {
        $validated = $request->validated();

        if (isset($validated['nama_promo'])) {
            $validated['nama_promo'] = trim((string) $validated['nama_promo']);
        }

        if (array_key_exists('min_belanja', $validated) && $validated['min_belanja'] === null) {
            $validated['min_belanja'] = 0.00;
        }

        $promotion->fill($validated);
        $promotion->save();

        return $this->successResponse(
            data: (new PromotionResource($promotion->refresh()))->resolve($request),
            message: 'Promosi berhasil diperbarui.',
        );
    }

    public function updateStatus(UpdatePromotionStatusRequest $request, Promotion $promotion): JsonResponse
    {
        $promotion->status = $request->validated()['status'];
        $promotion->save();

        return $this->successResponse(
            data: (new PromotionResource($promotion->refresh()))->resolve($request),
            message: 'Status promosi berhasil diperbarui.',
        );
    }

    public function destroy(Promotion $promotion): JsonResponse
    {
        $promotion->delete();

        return $this->successResponse(
            data: null,
            message: 'Promosi berhasil dihapus.',
        );
    }

    public function calculate(CalculatePromotionRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $identifier = ! empty($validated['id_promotion'])
            ? (int) $validated['id_promotion']
            : (string) $validated['kode_promo'];

        $customer = ! empty($validated['id_customer'])
            ? Customer::query()->find((int) $validated['id_customer'])
            : null;

        $date = ! empty($validated['tanggal'])
            ? Carbon::parse((string) $validated['tanggal'])
            : null;

        $result = $this->promotionService->calculate(
            $identifier,
            (float) $validated['total_belanja'],
            $customer,
            $date,
        );

        return $this->successResponse(
            data: $result->toArray(),
            message: $result->eligible
                ? 'Promo berlaku dan diskon berhasil dihitung.'
                : ($result->reason ?? 'Promo tidak memenuhi syarat.'),
        );
    }

    public function eligible(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'total_belanja' => ['required', 'numeric', 'min:0'],
            'id_customer' => ['nullable', 'integer', 'exists:customers,id_customer'],
            'tanggal' => ['nullable', 'date'],
        ]);

        $customer = ! empty($validated['id_customer'])
            ? Customer::query()->find((int) $validated['id_customer'])
            : null;

        $date = ! empty($validated['tanggal'])
            ? Carbon::parse((string) $validated['tanggal'])
            : null;

        $results = $this->promotionService->getEligiblePromotions(
            (float) $validated['total_belanja'],
            $customer,
            $date,
        );

        return $this->successResponse(
            data: $results->map(fn (PromoCalculationResult $item): array => $item->toArray())->all(),
            message: 'Daftar promosi yang memenuhi syarat berhasil diambil.',
            meta: [
                'total_eligible' => $results->count(),
            ],
        );
    }
}
