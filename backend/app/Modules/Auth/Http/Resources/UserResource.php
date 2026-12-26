<?php

namespace App\Modules\Auth\Http\Resources;

use App\Modules\Auth\Models\User;
use App\Shared\Enums\ActiveStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status;

        return [
            'id_user' => $this->id_user,
            'id_role' => $this->id_role,
            'nama_lengkap' => $this->nama_lengkap,
            'username' => $this->username,
            'email' => $this->email,
            'status' => $status instanceof ActiveStatus ? $status->value : $status,
            'role' => $this->whenLoaded('role', fn (): array => [
                'id_role' => $this->role->id_role,
                'nama_role' => $this->role->nama_role,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
