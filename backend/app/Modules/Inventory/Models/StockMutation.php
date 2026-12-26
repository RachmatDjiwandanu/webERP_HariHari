<?php

namespace App\Modules\Inventory\Models;

use App\Shared\Enums\MutationType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'stock_mutations', key: 'id_mutasi')]
#[Fillable([
    'id_item',
    'jenis_mutasi',
    'no_referensi',
    'stok_awal',
    'qty',
    'stok_akhir',
    'tanggal_mutasi',
    'keterangan',
])]
class StockMutation extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis_mutasi' => MutationType::class,
            'stok_awal' => 'integer',
            'qty' => 'integer',
            'stok_akhir' => 'integer',
            'tanggal_mutasi' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Item, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'id_item', 'id_item');
    }
}
