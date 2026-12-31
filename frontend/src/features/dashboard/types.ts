export type TrendPeriod = '7d' | '30d' | '12m'

export interface DashboardTrendPoint {
  key: string
  label: string
  penjualan: number
  pembelian: number
}

export interface DashboardLowStockItem {
  id_item: number
  kode_barcode: string
  nama_item: string
  kategori: string | null
  satuan: string
  stok_sekarang: number
  stok_minimum: number
  is_habis: boolean
  status: 'kritis' | 'menipis'
}

export type DashboardActivityKind = 'penjualan' | 'pembelian'

export interface DashboardActivity {
  jenis: DashboardActivityKind
  waktu: string | null
  no_referensi: string
  pihak: string
  nilai: number
  status: string
}

export interface DashboardSummary {
  period: {
    start_date: string
    end_date: string
  }
  trend_period: TrendPeriod
  kpi: {
    penjualan: {
      total: number
      jumlah_transaksi: number
      pertumbuhan_persen: number
    }
    pembelian: {
      total: number
      jumlah_po: number
      po_aktif: number
    }
    stok: {
      total_unit: number
      total_produk: number
      nilai_persediaan: number
    }
    stok_minimum: {
      total: number
      kritis: number
      menipis: number
      habis: number
    }
  }
  trend: DashboardTrendPoint[]
  stok_minimum: DashboardLowStockItem[]
  aktivitas_terkini: DashboardActivity[]
}
