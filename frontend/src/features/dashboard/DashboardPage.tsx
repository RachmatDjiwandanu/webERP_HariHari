import { ModulePlaceholder } from '../../components/ModulePlaceholder'

export function DashboardPage() {
  return (
    <ModulePlaceholder
      path="/dashboard"
      phase="Fase Reporting"
      description="Ringkasan performa penjualan, pergerakan stok, dan aktivitas toko dalam satu layar."
      features={[
        'Ringkasan penjualan & jumlah transaksi',
        'Peringatan stok menipis',
        'Produk terlaris & tren penjualan',
        'Aktivitas terbaru toko',
      ]}
    />
  )
}
