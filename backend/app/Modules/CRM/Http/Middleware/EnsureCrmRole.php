<?php

namespace App\Modules\CRM\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureCrmRole
{
    /**
     * Fallback role map aligned with db_hari_hari.sql `roles` table.
     *
     * @var array<int, string>
     */
    private const array DEFAULT_ROLE_MAP = [
        1 => 'Admin',
        2 => 'Kasir',
        3 => 'Staff Gudang',
        4 => 'Staff Pembelian',
        5 => 'Manajer',
    ];

    public function handle(Request $request, Closure $next, string ...$allowedRoles): Response
    {
        $user = $request->user();

        if ($user === null) {
            return response()->json([
                'data' => null,
                'message' => 'Unauthenticated.',
                'meta' => null,
            ], Response::HTTP_UNAUTHORIZED);
        }

        $status = $user->getAttribute('status');

        if ($status !== null && strtolower((string) $status) !== 'aktif') {
            return response()->json([
                'data' => null,
                'message' => 'Akun pengguna tidak aktif.',
                'meta' => null,
            ], Response::HTTP_FORBIDDEN);
        }

        $userRole = self::resolveUserRole($user);

        if ($userRole === null) {
            return response()->json([
                'data' => null,
                'message' => 'Peran pengguna tidak ditemukan.',
                'meta' => null,
            ], Response::HTTP_FORBIDDEN);
        }

        $normalizedAllowed = array_map(
            static fn (string $role): ?string => self::normalizeRole($role),
            $allowedRoles,
        );

        if (! in_array($userRole, $normalizedAllowed, true)) {
            return response()->json([
                'data' => null,
                'message' => 'Akses ditolak untuk peran Anda.',
                'meta' => null,
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }

    public static function resolveUserRole(mixed $user): ?string
    {
        if (! is_object($user)) {
            return null;
        }

        if (method_exists($user, 'relationLoaded') && $user->relationLoaded('role')) {
            $relatedRole = $user->getRelation('role');

            if (is_object($relatedRole) && isset($relatedRole->nama_role)) {
                return self::normalizeRole((string) $relatedRole->nama_role);
            }
        }

        $idRole = method_exists($user, 'getAttribute') ? $user->getAttribute('id_role') : ($user->id_role ?? null);

        if ($idRole !== null) {
            $roleId = (int) $idRole;

            if (Schema::hasTable('roles')) {
                $roleName = DB::table('roles')
                    ->where('id_role', $roleId)
                    ->value('nama_role');

                if (is_string($roleName) && trim($roleName) !== '') {
                    return self::normalizeRole($roleName);
                }
            }

            if (isset(self::DEFAULT_ROLE_MAP[$roleId])) {
                return self::normalizeRole(self::DEFAULT_ROLE_MAP[$roleId]);
            }
        }

        $rawRole = method_exists($user, 'getAttribute') ? $user->getAttribute('role') : ($user->role ?? null);

        if (is_string($rawRole) && trim($rawRole) !== '') {
            return self::normalizeRole($rawRole);
        }

        return null;
    }

    public static function normalizeRole(?string $role): ?string
    {
        if ($role === null) {
            return null;
        }

        $normalized = strtolower(trim(preg_replace('/\s+/', ' ', $role) ?? $role));

        return match ($normalized) {
            'admin' => 'admin',
            'kasir' => 'kasir',
            'manajer', 'manager' => 'manajer',
            'staff gudang', 'staf gudang', 'gudang' => 'staff gudang',
            'staff pembelian', 'staf pembelian', 'pembelian' => 'staff pembelian',
            default => $normalized !== '' ? $normalized : null,
        };
    }
}
