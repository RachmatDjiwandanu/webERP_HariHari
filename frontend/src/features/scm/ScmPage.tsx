import { ModulePlaceholder } from '../../components/ModulePlaceholder'

export function ScmPage() {
  return (
    <ModulePlaceholder
      path="/scm"
      phase="Fase 3 (SCM)"
      description="Kelola supplier, pesanan pembelian, dan penerimaan barang ke gudang."
      features={[
        'Data supplier',
        'Pesanan pembelian (PO)',
        'Penerimaan barang & tambah stok',
        'Saran pembelian dari stok menipis',
      ]}
    />
  )
}
