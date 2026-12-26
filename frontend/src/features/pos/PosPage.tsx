import { ModulePlaceholder } from '../../components/ModulePlaceholder'

export function PosPage() {
  return (
    <ModulePlaceholder
      path="/pos"
      phase="Fase 5 (Sales & POS)"
      description="Proses transaksi penjualan cepat dengan pencarian produk, promo, dan pembayaran."
      features={[
        'Pencarian produk & pemindaian barcode',
        'Keranjang belanja & hitung promo',
        'Pembayaran tunai, QRIS, transfer, dan debit',
        'Cetak struk & invoice otomatis',
      ]}
    />
  )
}
