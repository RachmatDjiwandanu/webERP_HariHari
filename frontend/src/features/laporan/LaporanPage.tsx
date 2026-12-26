import { ModulePlaceholder } from '../../components/ModulePlaceholder'

export function LaporanPage() {
  return (
    <ModulePlaceholder
      path="/laporan"
      phase="Fase Reporting"
      description="Tujuh laporan operasional dan penjualan dengan filter periode, pencarian, dan ekspor."
      features={[
        'Laporan penjualan & pembelian',
        'Laporan persediaan & mutasi stok',
        'Laporan produk terlaris',
        'Laporan pelanggan & promosi',
        'Filter rentang tanggal & ekspor',
      ]}
    />
  )
}
