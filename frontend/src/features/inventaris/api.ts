import type { PaginationMeta } from '../../components/ui/Pagination'
import api, { type ApiResponse } from '../../lib/api'
import type {
  Category,
  InventorySummary,
  Item,
  ItemPayload,
  MutationKind,
  StockMutation,
  StockMutationPayload,
  StockMutationSummary,
  SupplierOption,
} from './types'

export interface ListItemsParams {
  page?: number
  per_page?: number
  search?: string
  id_kategori?: number
  low_stock?: boolean
}

export interface ListMutationsParams {
  page?: number
  per_page?: number
  tanggal_dari?: string
  tanggal_sampai?: string
  jenis_mutasi?: MutationKind
  id_item?: number
  no_referensi?: string
}

export interface MutationSummaryParams {
  tanggal_dari?: string
  tanggal_sampai?: string
  id_item?: number
}

function compactParams(
  input: Record<string, string | number | boolean | undefined | null>,
): Record<string, string | number | boolean> {
  const output: Record<string, string | number | boolean> = {}

  for (const [key, value] of Object.entries(input)) {
    if (value === undefined || value === null || value === '') continue
    output[key] = value
  }

  return output
}

export const inventoryApi = {
  summary: (signal?: AbortSignal) =>
    api.get<ApiResponse<InventorySummary>>('/items/summary', { signal }),

  listCategories: (search?: string, signal?: AbortSignal) =>
    api.get<ApiResponse<Category[], { total: number }>>('/categories', {
      params: compactParams({ search }),
      signal,
    }),

  createCategory: (namaKategori: string) =>
    api.post<ApiResponse<Category>>('/categories', { nama_kategori: namaKategori }),

  updateCategory: (idKategori: number, namaKategori: string) =>
    api.put<ApiResponse<Category>>(`/categories/${idKategori}`, { nama_kategori: namaKategori }),

  deleteCategory: (idKategori: number) =>
    api.delete<ApiResponse<null>>(`/categories/${idKategori}`),

  listItems: (params: ListItemsParams = {}, signal?: AbortSignal) =>
    api.get<ApiResponse<Item[], PaginationMeta>>('/items', {
      params: compactParams({
        page: params.page,
        per_page: params.per_page,
        search: params.search,
        id_kategori: params.id_kategori,
        low_stock: params.low_stock,
      }),
      signal,
    }),

  lowStockItems: (signal?: AbortSignal) =>
    api.get<ApiResponse<Item[], { total: number }>>('/items/low-stock', { signal }),

  createItem: (payload: ItemPayload) => api.post<ApiResponse<Item>>('/items', payload),

  updateItem: (idItem: number, payload: ItemPayload) =>
    api.put<ApiResponse<Item>>(`/items/${idItem}`, payload),

  deleteItem: (idItem: number) => api.delete<ApiResponse<null>>(`/items/${idItem}`),

  supplierOptions: (signal?: AbortSignal) =>
    api.get<ApiResponse<SupplierOption[], { total: number }>>('/suppliers/options', { signal }),

  listMutations: (params: ListMutationsParams = {}, signal?: AbortSignal) =>
    api.get<ApiResponse<StockMutation[], PaginationMeta>>('/stock-mutations', {
      params: compactParams({
        page: params.page,
        per_page: params.per_page,
        tanggal_dari: params.tanggal_dari,
        tanggal_sampai: params.tanggal_sampai,
        jenis_mutasi: params.jenis_mutasi,
        id_item: params.id_item,
        no_referensi: params.no_referensi,
      }),
      signal,
    }),

  recordMutation: (payload: StockMutationPayload) =>
    api.post<ApiResponse<StockMutation>>('/stock-mutations', payload),

  mutationSummary: (params: MutationSummaryParams = {}, signal?: AbortSignal) =>
    api.get<ApiResponse<StockMutationSummary>>('/stock-mutations/summary', {
      params: compactParams({
        tanggal_dari: params.tanggal_dari,
        tanggal_sampai: params.tanggal_sampai,
        id_item: params.id_item,
      }),
      signal,
    }),
}
