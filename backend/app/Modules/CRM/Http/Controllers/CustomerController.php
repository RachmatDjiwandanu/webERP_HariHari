<?php

namespace App\Modules\CRM\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CRM\Actions\CreateCustomerAction;
use App\Modules\CRM\Actions\UpdateCustomerAction;
use App\Modules\CRM\Actions\UpgradeToMemberAction;
use App\Modules\CRM\Contracts\CustomerLoyaltyContract;
use App\Modules\CRM\Enums\CustomerType;
use App\Modules\CRM\Http\Concerns\FormatsApiResponse;
use App\Modules\CRM\Http\Middleware\EnsureCrmRole;
use App\Modules\CRM\Http\Requests\AdjustPointsRequest;
use App\Modules\CRM\Http\Requests\StoreCustomerRequest;
use App\Modules\CRM\Http\Requests\UpdateCustomerRequest;
use App\Modules\CRM\Http\Resources\CustomerResource;
use App\Modules\CRM\Models\Customer;
use App\Modules\CRM\Queries\CustomerTransactionQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    use FormatsApiResponse;

    private const array SORTABLE_COLUMNS = [
        'nama_customer',
        'kode_customer',
        'poin_member',
        'tanggal_daftar',
        'created_at',
    ];

    public function __construct(
        private readonly CreateCustomerAction $createCustomer,
        private readonly UpdateCustomerAction $updateCustomer,
        private readonly UpgradeToMemberAction $upgradeToMember,
        private readonly CustomerLoyaltyContract $loyalty,
        private readonly CustomerTransactionQuery $transactionQuery,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $sortBy = in_array($request->query('sort_by'), self::SORTABLE_COLUMNS, true)
            ? (string) $request->query('sort_by')
            : 'created_at';

        $sortDir = strtolower((string) $request->query('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $paginator = Customer::query()
            ->search($request->query('search'))
            ->tipe($request->query('tipe_pelanggan'))
            ->orderBy($sortBy, $sortDir)
            ->orderByDesc('id_customer')
            ->paginate($perPage);

        $summary = [
            'total_customers' => Customer::query()->count(),
            'total_members' => Customer::query()->where('tipe_pelanggan', CustomerType::Member->value)->count(),
            'total_umum' => Customer::query()->where('tipe_pelanggan', CustomerType::Umum->value)->count(),
        ];

        return $this->successResponse(
            data: CustomerResource::collection($paginator->getCollection())->resolve($request),
            message: 'Daftar pelanggan berhasil diambil.',
            meta: $this->paginatedMeta($paginator, ['summary' => $summary]),
        );
    }

    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $customer = $this->createCustomer->execute($request->validated());

        return $this->successResponse(
            data: (new CustomerResource($customer))->resolve($request),
            message: 'Pelanggan berhasil ditambahkan.',
            status: 201,
        );
    }

    public function show(Request $request, Customer $customer): JsonResponse
    {
        $summary = $this->transactionQuery->getSummaryForCustomer($customer->id_customer);

        return $this->successResponse(
            data: (new CustomerResource($customer))->withSummary($summary)->resolve($request),
            message: 'Detail pelanggan berhasil diambil.',
        );
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): JsonResponse
    {
        $updated = $this->updateCustomer->execute($customer, $request->validated());

        return $this->successResponse(
            data: (new CustomerResource($updated))->resolve($request),
            message: 'Data pelanggan berhasil diperbarui.',
        );
    }

    public function destroy(Customer $customer): JsonResponse
    {
        $customer->delete();

        return $this->successResponse(
            data: null,
            message: 'Pelanggan berhasil dihapus.',
        );
    }

    public function upgradeMember(Request $request, Customer $customer): JsonResponse
    {
        $validated = $request->validate([
            'tanggal_daftar' => ['nullable', 'date'],
        ]);

        $upgraded = $this->upgradeToMember->execute(
            $customer,
            $validated['tanggal_daftar'] ?? null,
        );

        return $this->successResponse(
            data: (new CustomerResource($upgraded))->resolve($request),
            message: 'Pelanggan berhasil ditingkatkan menjadi member.',
        );
    }

    public function adjustPoints(AdjustPointsRequest $request, Customer $customer): JsonResponse
    {
        $validated = $request->validated();
        $operation = $validated['operation'];

        if ($operation === 'add' && EnsureCrmRole::resolveUserRole($request->user()) !== 'admin') {
            return $this->errorResponse(
                message: 'Hanya Admin yang dapat menambahkan poin secara manual.',
                status: 403,
            );
        }

        if ($operation === 'earn') {
            if (! $customer->isMember()) {
                throw ValidationException::withMessages([
                    'customer' => ['Hanya pelanggan member yang dapat memperoleh poin loyalitas.'],
                ]);
            }

            $earnedPoints = $this->loyalty->awardFromTransaction($customer, (float) $validated['amount']);

            return $this->successResponse(
                data: (new CustomerResource($customer))->resolve($request),
                message: 'Perolehan poin member berhasil diproses.',
                meta: [
                    'operation' => 'earn',
                    'points_changed' => $earnedPoints,
                ],
            );
        }

        $points = (int) $validated['points'];
        $updated = $this->loyalty->adjustPoints($customer, $operation, $points);

        return $this->successResponse(
            data: (new CustomerResource($updated))->resolve($request),
            message: $operation === 'redeem'
                ? 'Penukaran poin member berhasil diproses.'
                : 'Penambahan poin member berhasil diproses.',
            meta: [
                'operation' => $operation,
                'points_changed' => $operation === 'redeem' ? -$points : $points,
            ],
        );
    }

    public function transactions(Request $request, Customer $customer): JsonResponse
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'status' => ['nullable', 'string', Rule::in(['lunas', 'pending', 'batal'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $perPage = (int) ($validated['per_page'] ?? 15);
        $paginator = $this->transactionQuery->paginateForCustomer(
            $customer->id_customer,
            [
                'date_from' => $validated['date_from'] ?? null,
                'date_to' => $validated['date_to'] ?? null,
                'status' => $validated['status'] ?? null,
            ],
            $perPage,
        );

        $summary = $this->transactionQuery->getSummaryForCustomer($customer->id_customer);

        return $this->successResponse(
            data: $paginator->getCollection()->values()->all(),
            message: 'Riwayat transaksi pelanggan berhasil diambil.',
            meta: $this->paginatedMeta($paginator, [
                'customer' => [
                    'id_customer' => $customer->id_customer,
                    'kode_customer' => $customer->kode_customer,
                    'nama_customer' => $customer->nama_customer,
                    'tipe_pelanggan' => $customer->tipe_pelanggan,
                    'poin_member' => $customer->poin_member,
                ],
                'summary' => $summary,
            ]),
        );
    }
}
