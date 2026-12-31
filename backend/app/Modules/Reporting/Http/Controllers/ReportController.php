<?php

namespace App\Modules\Reporting\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Reporting\Http\Requests\BestSellerReportRequest;
use App\Modules\Reporting\Http\Requests\CustomerReportRequest;
use App\Modules\Reporting\Http\Requests\InventoryReportRequest;
use App\Modules\Reporting\Http\Requests\OverviewReportRequest;
use App\Modules\Reporting\Http\Requests\PromotionReportRequest;
use App\Modules\Reporting\Http\Requests\PurchaseReportRequest;
use App\Modules\Reporting\Http\Requests\SalesReportRequest;
use App\Modules\Reporting\Http\Requests\StockMutationReportRequest;
use App\Modules\Reporting\Queries\BestSellerReportQuery;
use App\Modules\Reporting\Queries\CustomerReportQuery;
use App\Modules\Reporting\Queries\InventoryReportQuery;
use App\Modules\Reporting\Queries\OverviewReportQuery;
use App\Modules\Reporting\Queries\PromotionReportQuery;
use App\Modules\Reporting\Queries\PurchaseReportQuery;
use App\Modules\Reporting\Queries\SalesReportQuery;
use App\Modules\Reporting\Queries\StockMutationReportQuery;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    public function overview(OverviewReportRequest $request, OverviewReportQuery $query): JsonResponse
    {
        return ApiResponse::success(
            $query->handle($request->validated()),
            'Ringkasan laporan berhasil diambil.',
        );
    }

    public function sales(SalesReportRequest $request, SalesReportQuery $query): JsonResponse
    {
        $result = $query->paginate($request->validated());

        return ApiResponse::success($result['data'], 'Laporan penjualan berhasil diambil.', $result['meta']);
    }

    public function purchases(PurchaseReportRequest $request, PurchaseReportQuery $query): JsonResponse
    {
        $result = $query->paginate($request->validated());

        return ApiResponse::success($result['data'], 'Laporan pembelian berhasil diambil.', $result['meta']);
    }

    public function inventory(InventoryReportRequest $request, InventoryReportQuery $query): JsonResponse
    {
        $result = $query->paginate($request->validated());

        return ApiResponse::success($result['data'], 'Laporan persediaan berhasil diambil.', $result['meta']);
    }

    public function stockMutations(StockMutationReportRequest $request, StockMutationReportQuery $query): JsonResponse
    {
        $result = $query->paginate($request->validated());

        return ApiResponse::success($result['data'], 'Laporan mutasi stok berhasil diambil.', $result['meta']);
    }

    public function bestSellers(BestSellerReportRequest $request, BestSellerReportQuery $query): JsonResponse
    {
        $result = $query->paginate($request->validated());

        return ApiResponse::success($result['data'], 'Laporan produk terlaris berhasil diambil.', $result['meta']);
    }

    public function customers(CustomerReportRequest $request, CustomerReportQuery $query): JsonResponse
    {
        $result = $query->paginate($request->validated());

        return ApiResponse::success($result['data'], 'Laporan pelanggan berhasil diambil.', $result['meta']);
    }

    public function promotions(PromotionReportRequest $request, PromotionReportQuery $query): JsonResponse
    {
        $result = $query->paginate($request->validated());

        return ApiResponse::success($result['data'], 'Laporan promosi berhasil diambil.', $result['meta']);
    }
}
