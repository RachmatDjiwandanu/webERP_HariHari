import { ModulePlaceholder } from '../../components/ModulePlaceholder'

export function InventarisPage() {
  return (
    <ModulePlaceholder
      path="/inventaris"
      phase="Fase 2 (Inventory)"
      description="Kelola data produk, kategori, serta mutasi stok barang masuk dan keluar."
      features={[
        'Data produk & kategori produk',
        'Barang masuk dan barang keluar',
        'Riwayat mutasi stok',
        'Laporan persediaan & stok menipis',
      ]}
    />
  )
}
