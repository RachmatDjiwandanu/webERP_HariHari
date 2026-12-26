import { ModulePlaceholder } from '../../components/ModulePlaceholder'

export function JualBeliPage() {
  return (
    <ModulePlaceholder
      path="/jual-beli"
      phase="Fase 5 (Sales & POS)"
      description="Pantau transaksi penjualan, tagihan, dan arus barang masuk dan keluar."
      features={[
        'Daftar transaksi penjualan',
        'Invoice & status pembayaran',
        'Ringkasan barang masuk & keluar',
        'Detail transaksi & cetak ulang',
      ]}
    />
  )
}
