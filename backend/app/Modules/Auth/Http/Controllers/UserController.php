<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Http\Requests\UpdateUserStatusRequest;
use App\Modules\Auth\Http\Resources\UserResource;
use App\Modules\Auth\Models\User;
use App\Shared\Enums\ActiveStatus;
use App\Shared\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $searchInput = $request->query('search', '');
        $search = is_string($searchInput) ? trim($searchInput) : '';
        $perPageInput = $request->query('per_page', 10);
        $perPage = is_numeric($perPageInput) ? (int) $perPageInput : 10;
        $perPage = max(1, min($perPage, 100));

        $users = User::query()
            ->with('role')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.$search.'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('nama_lengkap', 'like', $term)
                        ->orWhere('username', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->orderBy('nama_lengkap')
            ->orderBy('id_user')
            ->paginate($perPage);

        return ApiResponse::success(
            UserResource::collection($users->items()),
            'Daftar pengguna berhasil diambil.',
            [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
        );
    }

    public function updateStatus(UpdateUserStatusRequest $request, User $user): JsonResponse
    {
        $status = ActiveStatus::from((string) $request->validated('status'));

        if ($user->is($request->user()) && $status === ActiveStatus::Nonaktif) {
            throw ValidationException::withMessages([
                'status' => 'Anda tidak dapat menonaktifkan akun sendiri.',
            ]);
        }

        $user->update(['status' => $status]);

        if ($status === ActiveStatus::Nonaktif) {
            $user->tokens()->delete();
        }

        $user->load('role');

        return ApiResponse::success(
            new UserResource($user),
            $status === ActiveStatus::Aktif
                ? 'Akun pengguna berhasil diaktifkan.'
                : 'Akun pengguna berhasil dinonaktifkan.',
        );
    }
}
