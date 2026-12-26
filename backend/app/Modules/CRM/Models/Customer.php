<?php

namespace App\Modules\CRM\Models;

use App\Modules\Sales\Models\Sale;
use App\Shared\Enums\CustomerType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'customers', key: 'id_customer')]
#[Fillable([
    'kode_customer',
    'nama_customer',
    'no_telepon',
    'email',
    'alamat',
    'tipe_pelanggan',
    'poin_member',
    'tanggal_daftar',
])]
class Customer extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipe_pelanggan' => CustomerType::class,
            'poin_member' => 'integer',
            'tanggal_daftar' => 'date',
        ];
    }

    /**
     * @return HasMany<Sale, $this>
     */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'id_customer', 'id_customer');
    }
}
