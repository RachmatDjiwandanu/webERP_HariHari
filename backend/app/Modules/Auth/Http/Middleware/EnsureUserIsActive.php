<?php

namespace App\Modules\Auth\Http\Middleware;

use App\Shared\Enums\ActiveStatus;
use App\Shared\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Reject requests from accounts that were deactivated after login.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->status !== ActiveStatus::Aktif) {
            $user->tokens()->delete();

            return ApiResponse::error('Akun Anda tidak aktif. Hubungi administrator.', 403);
        }

        return $next($request);
    }
}
