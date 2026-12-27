import { ModulePlaceholder } from '../../components/ModulePlaceholder'

export type ScmSection =
  | 'overview'
  | 'suppliers'
  | 'orders'
  | 'status'
  | 'receiving'
  | 'history'

interface ScmSectionConfig {
  path: string
  description: string
  features: string[]
}

const SCM_SECTIONS: Record<ScmSection, ScmSectionConfig> = {
  overview: {
    path: '/scm',
    description: 'Ringkasan aktivitas pengadaan, status Purchase Order, dan peringatan stok.',
    features: [
      'KPI total supplier, pesanan aktif, menunggu penerimaan, total pengadaan bulan ini',
      'Grafik aktivitas pengadaan 7 hari terakhir',
      'Ringkasan status PO (Dibuat, Diproses, Selesai, Tertunda)',
      'Tabel pesanan terbaru',
    ],
  },
  suppliers: {
    path: '/scm/suppliers',
    description: 'Kelola profil pemasok/distributor yang memasok barang ke Swalayan Hari Hari.',
    features: [
      'Daftar & pencarian supplier',
      'Tambah dan ubah profil supplier',
      'Kontak PIC, telepon, email, dan alamat',
      'Status aktif/nonaktif & total transaksi',
    ],
  },
  orders: {
    path: '/scm/orders',
    description: 'Buat dan kelola Purchase Order (PO) pembelian barang kepada supplier.',
    features: [
      'Daftar Purchase Order (PO-YYYYMM-XXXX)',
      'Modal Buat Purchase Order',
      'Auto-hitung subtotal & total PO',
      'Draft dan kirim pesanan pembelian',
    ],
  },
  status: {
    path: '/scm/status',
    description: 'Pantau progres dan estimasi kedatangan Purchase Order aktif.',
    features: [
      'Pelacakan status PO aktif',
      'Informasi supplier, produk utama, dan estimasi tiba',
      'Filter berdasarkan status pesanan',
      'Tautan pantau detail PO',
    ],
  },
  receiving: {
    path: '/scm/receiving',
    description: 'Verifikasi barang datang dari PO dan konfirmasi penerimaan ke gudang.',
    features: [
      'Daftar PO siap diperiksa gudang',
      'Modal konfirmasi jumlah & kondisi barang diterima',
      'Penambahan stok otomatis di tabel items',
      'Pencatatan mutasi masuk di stock_mutations',
    ],
  },
  history: {
    path: '/scm/history',
    description: 'Arsip seluruh Purchase Order yang selesai maupun dibatalkan.',
    features: [
      'Riwayat pengadaan per supplier & tanggal',
      'Filter berdasarkan nomor dokumen dan status',
      'Detail item setiap PO lampau',
      'Export Excel & PDF',
    ],
  },
}

interface ScmPageProps {
  section?: ScmSection
}

export function ScmPage({ section = 'overview' }: ScmPageProps) {
  const config = SCM_SECTIONS[section]

  return (
    <ModulePlaceholder
      path={config.path}
      phase="Fase 3 (SCM)"
      description={config.description}
      features={config.features}
    />
  )
}
