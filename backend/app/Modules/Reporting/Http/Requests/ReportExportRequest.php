<?php

namespace App\Modules\Reporting\Http\Requests;

use App\Shared\Enums\ActiveStatus;
use App\Shared\Enums\CustomerType;
use App\Shared\Enums\MutationType;
use App\Shared\Enums\OrderStatus;
use App\Shared\Enums\PaymentMethod;
use App\Shared\Enums\SaleStatus;
use Illuminate\Validation\Rule;

class ReportExportRequest extends ReportRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = $this->commonRules();
        $jenis = (string) $this->route('jenis');

        $specific = match ($jenis) {
            'sales' => [
                'metode_pembayaran' => [
                    'sometimes', 'nullable', 'string',
                    Rule::in(array_map(static fn (PaymentMethod $method): string => $method->value, PaymentMethod::cases())),
                ],
                'status' => [
                    'sometimes', 'nullable', 'string',
                    Rule::in(array_map(static fn (SaleStatus $status): string => $status->value, SaleStatus::cases())),
                ],
                'id_user' => ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id_user')],
                'sort_by' => ['sometimes', 'nullable', 'string', Rule::in(['tanggal_transaksi', 'no_transaksi', 'total_belanja', 'diskon', 'total_bayar'])],
            ],
            'purchases' => [
                'id_supplier' => ['sometimes', 'nullable', 'integer', Rule::exists('suppliers', 'id_supplier')],
                'status' => [
                    'sometimes', 'nullable', 'string',
                    Rule::in(array_map(static fn (OrderStatus $status): string => $status->value, OrderStatus::cases())),
                ],
                'sort_by' => ['sometimes', 'nullable', 'string', Rule::in(['tanggal_order', 'no_order', 'total_order', 'status'])],
            ],
            'inventory' => [
                'id_kategori' => ['sometimes', 'nullable', 'integer', Rule::exists('categories', 'id_kategori')],
                'status_stok' => ['sometimes', 'nullable', 'string', Rule::in(['aman', 'menipis', 'kritis', 'habis'])],
                'sort_by' => ['sometimes', 'nullable', 'string', Rule::in(['nama_item', 'kode_barcode', 'stok_sekarang', 'stok_minimum', 'nilai_persediaan'])],
            ],
            'stock-mutations' => [
                'jenis_mutasi' => [
                    'sometimes', 'nullable', 'string',
                    Rule::in(array_map(static fn (MutationType $type): string => $type->value, MutationType::cases())),
                ],
                'id_item' => ['sometimes', 'nullable', 'integer', Rule::exists('items', 'id_item')],
                'sort_by' => ['sometimes', 'nullable', 'string', Rule::in(['tanggal_mutasi', 'no_referensi', 'qty', 'stok_akhir'])],
            ],
            'best-sellers' => [
                'id_kategori' => ['sometimes', 'nullable', 'integer', Rule::exists('categories', 'id_kategori')],
                'sort_by' => ['sometimes', 'nullable', 'string', Rule::in(['qty_terjual', 'total_omzet', 'nama_item', 'kode_barcode'])],
            ],
            'customers' => [
                'tipe_pelanggan' => [
                    'sometimes', 'nullable', 'string',
                    Rule::in(array_map(static fn (CustomerType $type): string => $type->value, CustomerType::cases())),
                ],
                'status' => [
                    'sometimes', 'nullable', 'string',
                    Rule::in(array_map(static fn (SaleStatus $status): string => $status->value, SaleStatus::cases())),
                ],
                'id_customer' => ['sometimes', 'nullable', 'integer', Rule::exists('customers', 'id_customer')],
                'sort_by' => ['sometimes', 'nullable', 'string', Rule::in(['tanggal_transaksi', 'no_transaksi', 'total_bayar', 'total_belanja'])],
            ],
            'promotions' => [
                'status' => [
                    'sometimes', 'nullable', 'string',
                    Rule::in(array_map(static fn (ActiveStatus $status): string => $status->value, ActiveStatus::cases())),
                ],
                'sort_by' => [
                    'sometimes', 'nullable', 'string',
                    Rule::in([
                        'nama_promo', 'kode_promo', 'tanggal_mulai', 'tanggal_selesai',
                        'jumlah_transaksi', 'total_diskon', 'total_penjualan',
                    ]),
                ],
            ],
            default => [],
        };

        return array_merge($rules, $specific);
    }
}
