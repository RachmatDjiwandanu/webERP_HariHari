<?php

namespace App\Modules\Reporting\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Reporting\Http\Requests\DashboardSummaryRequest;
use App\Modules\Reporting\Queries\DashboardSummaryQuery;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function summary(DashboardSummaryRequest $request, DashboardSummaryQuery $query): JsonResponse
    {
        return ApiResponse::success(
            $query->handle($request->validated()),
            'Ringkasan dashboard berhasil diambil.',
        );
    }
}
