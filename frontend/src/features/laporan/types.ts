export type SortDir = 'asc' | 'desc'

export type OverviewGroupBy = 'day' | 'week' | 'month'

export interface OverviewReport {
  period: {
    start_date: string
    end_date: string
    group_by: OverviewGroupBy
  }
  summary: {
    total_penjualan: number
    total_pembelian: number
    total_stok: number
    total_transaksi: number
    total_produk: number
    nilai_persediaan: number
    po_aktif: number
  }
  trend: Array<{
    key: string
    label: string
    penjualan: number
    pembelian: number
  }>
  top_products: BestSellerRow[]
}

export interface SalesReportRow {
  id_sale: number
  no_transaksi: string
  tanggal_transaksi: string | null
  nama_kasir: string | null
  nama_customer: string | null
  kode_customer: string | null
  jumlah_produk: number
  total_belanja: number
  diskon: number
  total_bayar: number
  metode_pembayaran: string
  status: string
}

export interface SalesSummary {
  total_transaksi: number
  total_penjualan: number
  total_diskon: number
  total_produk: number
}

export interface PurchaseReportRow {
  id_order: number
  no_order: string
  tanggal_order: string | null
  kode_supplier: string | null
  nama_supplier: string | null
  jumlah_produk: number
  total_order: number
  status: string
  tanggal_penerimaan: string | null
  nama_petugas: string | null
  keterangan: string | null
}

export interface PurchaseSummary {
  total_po: number
  total_pembelian: number
  po_aktif: number
  po_selesai: number
  total_produk: number
}

export type StockStatus = 'aman' | 'menipis' | 'kritis' | 'habis'

export interface InventoryReportRow {
  id_item: number
  kode_barcode: string
  nama_item: string
  satuan: string
  kategori: string | null
  harga_beli: number
  harga_jual: number
  stok_awal: number
  stok_sekarang: number
  stok_minimum: number
  nilai_persediaan: number
  status_stok: StockStatus
  stok_menipis: boolean
}

export interface InventorySummary {
  total_produk: number
  total_stok: number
  nilai_persediaan: number
  stok_minimum: number
  kritis: number
  menipis: number
  habis: number
  aman: number
}

export interface StockMutationReportRow {
  id_mutasi: number
  no_referensi: string
  tanggal_mutasi: string | null
  jenis_mutasi: string
  id_item: number
  kode_barcode: string
  nama_item: string
  satuan: string
  stok_awal: number
  qty: number
  stok_akhir: number
  sumber_tujuan: string
  petugas: string | null
  keterangan: string | null
}

export interface StockMutationSummary {
  jumlah_mutasi: number
  total_masuk: number
  total_keluar: number
  selisih: number
}

export interface BestSellerRow {
  peringkat: number
  id_item: number
  kode_barcode: string
  nama_item: string
  satuan: string
  kategori: string | null
  qty_terjual: number
  total_omzet: number
  kontribusi: number
}

export interface BestSellerSummary {
  total_qty_terjual: number
  total_omzet: number
  jumlah_produk: number
}

export interface CustomerReportRow {
  id_sale: number
  no_transaksi: string
  tanggal_transaksi: string | null
  id_customer: number | null
  kode_customer: string | null
  nama_customer: string | null
  nama_pelanggan: string
  tipe_pelanggan: string
  poin_member: number
  jumlah_produk: number
  total_belanja: number
  diskon: number
  total_bayar: number
  metode_pembayaran: string
  status: string
  nama_kasir: string | null
}

export interface CustomerSummary {
  total_transaksi: number
  total_belanja: number
  total_diskon: number
  jumlah_pelanggan: number
  total_produk: number
}

export interface PromotionReportRow {
  id_promotion: number
  kode_promo: string
  nama_promo: string
  tipe_diskon: string
  nilai_diskon: number
  min_belanja: number
  target_pelanggan: string
  tanggal_mulai: string | null
  tanggal_selesai: string | null
  status: string
  jumlah_transaksi: number
  total_diskon: number
  total_penjualan: number
}

export interface PromotionSummary {
  total_promosi: number
  promosi_aktif: number
  total_transaksi: number
  total_diskon: number
  total_penjualan: number
}
