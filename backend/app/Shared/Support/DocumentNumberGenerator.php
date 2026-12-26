<?php

namespace App\Shared\Support;

use Illuminate\Support\Facades\DB;

class DocumentNumberGenerator
{
    public function nextPurchaseOrderNumber(): string
    {
        return $this->nextNumber('orders', 'no_order', 'PO', '-', '-');
    }

    public function nextSaleNumber(): string
    {
        return $this->nextNumber('sales', 'no_transaksi', 'TRX', '-', '-');
    }

    public function nextInvoiceNumber(): string
    {
        return $this->nextNumber('invoices', 'no_invoice', 'INV', '/SHH/', '/');
    }

    /**
     * Build the next zero-padded document number for the current month.
     *
     * Call this inside a database transaction so the row lock protects the sequence.
     */
    private function nextNumber(
        string $table,
        string $column,
        string $prefix,
        string $middle,
        string $separator,
    ): string {
        $period = now()->format('Ym');
        $basePrefix = $prefix.$middle.$period.$separator;

        $latest = DB::table($table)
            ->where($column, 'like', $basePrefix.'%')
            ->orderByRaw("LENGTH({$column}) DESC")
            ->orderByDesc($column)
            ->lockForUpdate()
            ->value($column);

        $lastSequence = $latest === null ? 0 : (int) substr((string) $latest, strlen($basePrefix));

        return $basePrefix.str_pad((string) ($lastSequence + 1), 4, '0', STR_PAD_LEFT);
    }
}
