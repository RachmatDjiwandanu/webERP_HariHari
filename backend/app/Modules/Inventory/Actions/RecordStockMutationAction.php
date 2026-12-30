<?php

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Contracts\InventoryContract;
use App\Modules\Inventory\Models\Item;
use App\Modules\Inventory\Models\StockMutation;
use App\Shared\Enums\MutationType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class RecordStockMutationAction implements InventoryContract
{
    public function recordMutation(
        int $itemId,
        MutationType $type,
        int $quantity,
        string $referenceNumber,
        ?string $notes = null,
    ): StockMutation {
        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'qty' => 'Jumlah mutasi stok harus lebih dari 0.',
            ]);
        }

        $reference = trim($referenceNumber);

        if ($reference === '' || mb_strlen($reference) > 30) {
            throw new InvalidArgumentException('Nomor referensi mutasi wajib diisi dan maksimal 30 karakter.');
        }

        return DB::transaction(function () use ($itemId, $type, $quantity, $reference, $notes): StockMutation {
            $item = Item::query()
                ->whereKey($itemId)
                ->lockForUpdate()
                ->firstOrFail();

            $stockBefore = (int) $item->stok_sekarang;

            if ($type === MutationType::Keluar && $quantity > $stockBefore) {
                throw ValidationException::withMessages([
                    'qty' => "Stok barang {$item->nama_item} tidak mencukupi. Tersedia {$stockBefore}, diminta {$quantity}.",
                ]);
            }

            $stockAfter = $type === MutationType::Masuk
                ? $stockBefore + $quantity
                : $stockBefore - $quantity;

            $item->update(['stok_sekarang' => $stockAfter]);

            return StockMutation::query()->create([
                'id_item' => $item->id_item,
                'jenis_mutasi' => $type,
                'no_referensi' => $reference,
                'stok_awal' => $stockBefore,
                'qty' => $quantity,
                'stok_akhir' => $stockAfter,
                'tanggal_mutasi' => now(),
                'keterangan' => $notes,
            ]);
        });
    }
}
