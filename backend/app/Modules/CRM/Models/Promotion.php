<?php

namespace App\Modules\CRM\Models;

use App\Modules\Sales\Models\Sale;
use App\Shared\Enums\ActiveStatus;
use App\Shared\Enums\DiscountType;
use App\Shared\Enums\PromotionTarget;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'promotions', key: 'id_promotion')]
#[Fillable([
    'kode_promo',
    'nama_promo',
    'tipe_diskon',
    'nilai_diskon',
    'min_belanja',
    'target_pelanggan',
    'tanggal_mulai',
    'tanggal_selesai',
    'status',
])]
class Promotion extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipe_diskon' => DiscountType::class,
            'nilai_diskon' => 'decimal:2',
            'min_belanja' => 'decimal:2',
            'target_pelanggan' => PromotionTarget::class,
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'status' => ActiveStatus::class,
        ];
    }

    /**
     * @return HasMany<Sale, $this>
     */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'id_promotion', 'id_promotion');
    }
}
