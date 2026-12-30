<?php

namespace App\Modules\Inventory\Contracts;

use App\Modules\Inventory\Models\StockMutation;
use App\Shared\Enums\MutationType;

interface InventoryContract
{
    /**
     * Record a single stock movement and update the item's current stock.
     *
     * The caller is responsible for wrapping multi-item operations in a database
     * transaction; this method uses its own transaction (nesting is safe).
     */
    public function recordMutation(
        int $itemId,
        MutationType $type,
        int $quantity,
        string $referenceNumber,
        ?string $notes = null,
    ): StockMutation;
}
