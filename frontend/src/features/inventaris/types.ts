export type MutationKind = 'masuk' | 'keluar'

export interface Category {
  id_kategori: number
  nama_kategori: string
  items_count?: number
  created_at: string | null
  updated_at: string | null
}

export interface SupplierOption {
  id_supplier: number
  kode_supplier: string
  nama_supplier: string
}

export interface Item {
  id_item: number
  kode_barcode: string
  nama_item: string
  id_kategori: number
  id_supplier: number
  satuan: string
  harga_beli: number
  harga_jual: number
  stok_awal: number
  stok_sekarang: number
  stok_minimum: number
  stok_menipis: boolean
  kategori: {
    id_kategori: number
    nama_kategori: string
  }
  supplier: {
    id_supplier: number
    kode_supplier: string
    nama_supplier: string
  }
  created_at: string | null
  updated_at: string | null
}

export interface ItemPayload {
  kode_barcode: string
  nama_item: string
  id_kategori: number
  id_supplier: number
  satuan: string
  harga_beli: number
  harga_jual: number
  stok_awal?: number
  stok_minimum: number
}

export interface InventorySummary {
  total_produk: number
  total_stok: number
  stok_menipis: number
  total_kategori: number
}

export interface StockMutation {
  id_mutasi: number
  id_item: number
  jenis_mutasi: MutationKind
  no_referensi: string
  stok_awal: number
  qty: number
  stok_akhir: number
  tanggal_mutasi: string | null
  keterangan: string | null
  item: {
    id_item: number
    kode_barcode: string
    nama_item: string
    satuan: string
  }
}

export interface StockMutationPayload {
  id_item: number
  jenis_mutasi: MutationKind
  qty: number
  no_referensi: string
  keterangan?: string
}

export interface StockMutationSummary {
  stok_awal: number
  stok_akhir: number
  total_masuk: number
  total_keluar: number
  selisih: number
  jumlah_mutasi: number
  total_transaksi: number
}
