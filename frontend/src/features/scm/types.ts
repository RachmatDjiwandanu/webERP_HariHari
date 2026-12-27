import type { ActiveStatus } from '../auth/types'

export interface Supplier {
  id_supplier: number
  kode_supplier: string
  nama_supplier: string
  kontak_person: string | null
  no_telepon: string
  email: string | null
  alamat: string | null
  status: ActiveStatus
  total_transaksi: number
  created_at: string | null
  updated_at: string | null
}

export interface ListSuppliersParams {
  page: number
  per_page?: number
  search?: string
  status?: ActiveStatus
}

export interface SupplierPayload {
  kode_supplier?: string
  nama_supplier: string
  kontak_person?: string
  no_telepon: string
  email?: string
  alamat?: string
  status?: ActiveStatus
}
