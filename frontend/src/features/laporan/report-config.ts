import { hasRoleAccess } from '../../routes/menu'
import type { UserRole } from '../auth/types'

export type ReportJenis =
  | 'sales'
  | 'purchases'
  | 'inventory'
  | 'stock-mutations'
  | 'best-sellers'
  | 'customers'
  | 'promotions'

export type ReportTabKey =
  'ringkasan' | 'penjualan' | 'pembelian' | 'stok' | 'mutasi' | 'terlaris' | 'pelanggan' | 'promosi'

export interface ReportTabConfig {
  key: ReportTabKey
  label: string
  icon: string
  description: string
  jenis: ReportJenis | null
  roles: UserRole[]
}

/**
 * Mirrors the API role matrix: Admin and Manajer see all reports; Staff Gudang
 * is limited to inventory/stock mutations and Staff Pembelian to purchases.
 */
export const REPORT_TABS: ReportTabConfig[] = [
  {
    key: 'ringkasan',
    label: 'Ringkasan',
    icon: 'dashboard',
    description: 'Perbandingan penjualan & pembelian serta produk terlaris.',
    jenis: null,
    roles: ['Admin', 'Manajer'],
  },
  {
    key: 'penjualan',
    label: 'Penjualan',
    icon: 'receipt_long',
    description: 'Riwayat transaksi penjualan dan omzet kasir.',
    jenis: 'sales',
    roles: ['Admin', 'Manajer'],
  },
  {
    key: 'pembelian',
    label: 'Pembelian',
    icon: 'local_shipping',
    description: 'Purchase Order, supplier, dan tanggal penerimaan barang.',
    jenis: 'purchases',
    roles: ['Admin', 'Manajer', 'Staff Pembelian'],
  },
  {
    key: 'stok',
    label: 'Stok Barang',
    icon: 'inventory_2',
    description: 'Posisi stok terkini dan status persediaan setiap produk.',
    jenis: 'inventory',
    roles: ['Admin', 'Manajer', 'Staff Gudang'],
  },
  {
    key: 'mutasi',
    label: 'Mutasi Stok',
    icon: 'swap_horiz',
    description: 'Barang masuk dan keluar beserta sumber atau tujuannya.',
    jenis: 'stock-mutations',
    roles: ['Admin', 'Manajer', 'Staff Gudang'],
  },
  {
    key: 'terlaris',
    label: 'Produk Terlaris',
    icon: 'trending_up',
    description: 'Peringkat produk berdasarkan jumlah terjual dan omzet.',
    jenis: 'best-sellers',
    roles: ['Admin', 'Manajer'],
  },
  {
    key: 'pelanggan',
    label: 'Pelanggan',
    icon: 'groups',
    description: 'Riwayat belanja member dan pelanggan umum.',
    jenis: 'customers',
    roles: ['Admin', 'Manajer'],
  },
  {
    key: 'promosi',
    label: 'Promosi',
    icon: 'loyalty',
    description: 'Efektivitas program promosi, diskon, dan transaksi.',
    jenis: 'promotions',
    roles: ['Admin', 'Manajer'],
  },
]

export function isReportTabKey(value: string | null): value is ReportTabKey {
  return value !== null && REPORT_TABS.some((tab) => tab.key === value)
}

export function getVisibleReportTabs(roleName: string | null | undefined): ReportTabConfig[] {
  return REPORT_TABS.filter((tab) => hasRoleAccess(roleName, tab.roles))
}
