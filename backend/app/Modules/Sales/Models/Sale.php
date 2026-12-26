<?php

namespace App\Modules\Sales\Models;

use App\Modules\Auth\Models\User;
use App\Modules\CRM\Models\Customer;
use App\Modules\CRM\Models\Promotion;
use App\Shared\Enums\PaymentMethod;
use App\Shared\Enums\SaleStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Table(name: 'sales', key: 'id_sale')]
#[Fillable([
    'no_transaksi',
    'id_customer',
    'id_user',
    'tanggal_transaksi',
    'total_belanja',
    'id_promotion',
    'diskon',
    'total_bayar',
    'metode_pembayaran',
    'status',
])]
class Sale extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_transaksi' => 'datetime',
            'total_belanja' => 'decimal:2',
            'diskon' => 'decimal:2',
            'total_bayar' => 'decimal:2',
            'metode_pembayaran' => PaymentMethod::class,
            'status' => SaleStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'id_customer', 'id_customer');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    /**
     * @return BelongsTo<Promotion, $this>
     */
    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class, 'id_promotion', 'id_promotion');
    }

    /**
     * @return HasMany<SaleDetail, $this>
     */
    public function details(): HasMany
    {
        return $this->hasMany(SaleDetail::class, 'id_sale', 'id_sale');
    }

    /**
     * @return HasOne<Invoice, $this>
     */
    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class, 'id_sale', 'id_sale');
    }
}
