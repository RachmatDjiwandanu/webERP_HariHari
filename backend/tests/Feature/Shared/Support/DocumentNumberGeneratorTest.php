<?php

namespace Tests\Feature\Shared\Support;

use App\Modules\Sales\Models\Invoice;
use App\Modules\Sales\Models\Sale;
use App\Modules\SCM\Models\Order;
use App\Modules\SCM\Models\Supplier;
use App\Shared\Support\DocumentNumberGenerator;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DocumentNumberGeneratorTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_generates_first_document_numbers_of_the_month(): void
    {
        $this->travelTo('2026-12-22 10:00:00');

        $generator = app(DocumentNumberGenerator::class);

        $this->assertSame('PO-202612-0001', $generator->nextPurchaseOrderNumber());
        $this->assertSame('TRX-202612-0001', $generator->nextSaleNumber());
        $this->assertSame('INV/SHH/202612/0001', $generator->nextInvoiceNumber());
    }

    public function test_generates_next_purchase_order_number_for_current_month(): void
    {
        $this->travelTo('2026-12-22 10:00:00');

        $supplier = Supplier::query()->create([
            'kode_supplier' => 'SUP-001',
            'nama_supplier' => 'PT Sumber Makmur',
            'no_telepon' => '021-5550101',
        ]);

        Order::query()->create([
            'no_order' => 'PO-202611-0009',
            'id_supplier' => $supplier->id_supplier,
        ]);

        $generator = app(DocumentNumberGenerator::class);

        $this->assertSame('PO-202612-0001', $generator->nextPurchaseOrderNumber());

        Order::query()->create([
            'no_order' => 'PO-202612-0001',
            'id_supplier' => $supplier->id_supplier,
        ]);

        $this->assertSame('PO-202612-0002', $generator->nextPurchaseOrderNumber());
    }

    public function test_generates_next_sale_number_for_current_month(): void
    {
        $this->travelTo('2026-12-22 10:00:00');

        Sale::query()->create(['no_transaksi' => 'TRX-202611-0007']);

        $generator = app(DocumentNumberGenerator::class);

        $this->assertSame('TRX-202612-0001', $generator->nextSaleNumber());

        Sale::query()->create(['no_transaksi' => 'TRX-202612-0001']);

        $this->assertSame('TRX-202612-0002', $generator->nextSaleNumber());
    }

    public function test_generates_next_invoice_number_for_current_month(): void
    {
        $this->travelTo('2026-12-22 10:00:00');

        $novemberSale = Sale::query()->create(['no_transaksi' => 'TRX-202611-0001']);
        Invoice::query()->create([
            'no_invoice' => 'INV/SHH/202611/0004',
            'id_sale' => $novemberSale->id_sale,
            'total_tagihan' => 15000,
        ]);

        $generator = app(DocumentNumberGenerator::class);

        $this->assertSame('INV/SHH/202612/0001', $generator->nextInvoiceNumber());

        $decemberSale = Sale::query()->create(['no_transaksi' => 'TRX-202612-0001']);
        Invoice::query()->create([
            'no_invoice' => 'INV/SHH/202612/0001',
            'id_sale' => $decemberSale->id_sale,
            'total_tagihan' => 20000,
        ]);

        $this->assertSame('INV/SHH/202612/0002', $generator->nextInvoiceNumber());
    }
}
