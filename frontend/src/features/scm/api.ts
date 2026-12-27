import type { PaginationMeta } from '../../components/ui/Pagination'
import api, { type ApiResponse } from '../../lib/api'
import type { ActiveStatus } from '../auth/types'
import type { ListSuppliersParams, Supplier, SupplierPayload } from './types'

export const scmApi = {
  listSuppliers: (params: ListSuppliersParams, signal?: AbortSignal) =>
    api.get<ApiResponse<Supplier[], PaginationMeta>>('/suppliers', { params, signal }),

  getSupplier: (idSupplier: number, signal?: AbortSignal) =>
    api.get<ApiResponse<Supplier>>(`/suppliers/${idSupplier}`, { signal }),

  createSupplier: (payload: SupplierPayload) =>
    api.post<ApiResponse<Supplier>>('/suppliers', payload),

  updateSupplier: (idSupplier: number, payload: SupplierPayload) =>
    api.put<ApiResponse<Supplier>>(`/suppliers/${idSupplier}`, payload),

  updateSupplierStatus: (idSupplier: number, status: ActiveStatus) =>
    api.patch<ApiResponse<Supplier>>(`/suppliers/${idSupplier}/status`, { status }),

  deleteSupplier: (idSupplier: number) =>
    api.delete<ApiResponse<null>>(`/suppliers/${idSupplier}`),
}
