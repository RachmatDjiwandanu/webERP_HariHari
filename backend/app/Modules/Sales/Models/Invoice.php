<?php

namespace App\Modules\Sales\Models;

use App\Shared\Enums\InvoiceStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'invoices', key: 'id_invoice')]
#[Fillable(['no_invoice', 'id_sale', 'tanggal_invoice', 'jatuh_tempo', 'total_tagihan', 'status_pembayaran'])]
class Invoice extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_invoice' => 'datetime',
            'jatuh_tempo' => 'date',
            'total_tagihan' => 'decimal:2',
            'status_pembayaran' => InvoiceStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Sale, $this>
     */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'id_sale', 'id_sale');
    }
}
