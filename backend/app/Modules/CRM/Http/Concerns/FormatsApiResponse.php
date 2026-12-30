<?php

namespace App\Modules\CRM\Http\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

trait FormatsApiResponse
{
    protected function successResponse(
        mixed $data,
        string $message,
        mixed $meta = null,
        int $status = 200,
    ): JsonResponse {
        return response()->json([
            'data' => $data,
            'message' => $message,
            'meta' => $meta,
        ], $status);
    }

    protected function errorResponse(
        string $message,
        int $status = 400,
        mixed $meta = null,
    ): JsonResponse {
        return response()->json([
            'data' => null,
            'message' => $message,
            'meta' => $meta,
        ], $status);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    protected function paginatedMeta(LengthAwarePaginator $paginator, array $extra = []): array
    {
        return array_merge([
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
        ], $extra);
    }
}
