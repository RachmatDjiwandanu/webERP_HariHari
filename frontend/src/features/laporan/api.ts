import axios from 'axios'
import type { PaginationMeta } from '../../components/ui/Pagination'
import api, { getApiErrorMessage, type ApiResponse } from '../../lib/api'
import type { DashboardSummary } from '../dashboard/types'
import { todayLocal } from './report-utils'
import type { ReportJenis } from './report-config'
import type {
  BestSellerRow,
  BestSellerSummary,
  CustomerReportRow,
  CustomerSummary,
  InventoryReportRow,
  InventorySummary,
  OverviewReport,
  PromotionReportRow,
  PromotionSummary,
  PurchaseReportRow,
  PurchaseSummary,
  SalesReportRow,
  SalesSummary,
  StockMutationReportRow,
  StockMutationSummary,
} from './types'

export interface ReportMeta<S> extends PaginationMeta {
  summary: S
}

export type ReportQueryParams = Record<string, string | number | undefined | null>

export function compactParams(input: ReportQueryParams): Record<string, string | number> {
  const output: Record<string, string | number> = {}

  for (const [key, value] of Object.entries(input)) {
    if (value === undefined || value === null || value === '') continue
    output[key] = value
  }

  return output
}

function filenameFromDisposition(header: unknown): string | null {
  if (typeof header !== 'string') return null

  const utf8Match = /filename\*=UTF-8''([^;]+)/i.exec(header)
  if (utf8Match?.[1]) {
    try {
      return decodeURIComponent(utf8Match[1])
    } catch {
      // Gunakan fallback nama file di bawah bila header tidak dapat diurai.
    }
  }

  const plainMatch = /filename="?([^";]+)"?/i.exec(header)
  return plainMatch?.[1]?.trim() ?? null
}

function triggerDownload(blob: Blob, filename: string): void {
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')

  link.href = url
  link.download = filename
  document.body.appendChild(link)
  link.click()
  link.remove()
  URL.revokeObjectURL(url)
}

export const reportApi = {
  globalSummary: (params: { start_date: string; end_date: string }, signal?: AbortSignal) =>
    api.get<ApiResponse<DashboardSummary>>('/dashboard/summary', {
      params: compactParams({
        start_date: params.start_date,
        end_date: params.end_date,
      }),
      signal,
    }),

  overview: (params: ReportQueryParams, signal?: AbortSignal) =>
    api.get<ApiResponse<OverviewReport>>('/reports/overview', {
      params: compactParams(params),
      signal,
    }),

  list: <T, S>(jenis: ReportJenis, params: ReportQueryParams, signal?: AbortSignal) =>
    api.get<ApiResponse<T[], ReportMeta<S>>>(`/reports/${jenis}`, {
      params: compactParams(params),
      signal,
    }),

  sales: (params: ReportQueryParams, signal?: AbortSignal) =>
    api.get<ApiResponse<SalesReportRow[], ReportMeta<SalesSummary>>>('/reports/sales', {
      params: compactParams(params),
      signal,
    }),

  purchases: (params: ReportQueryParams, signal?: AbortSignal) =>
    api.get<ApiResponse<PurchaseReportRow[], ReportMeta<PurchaseSummary>>>('/reports/purchases', {
      params: compactParams(params),
      signal,
    }),

  inventory: (params: ReportQueryParams, signal?: AbortSignal) =>
    api.get<ApiResponse<InventoryReportRow[], ReportMeta<InventorySummary>>>('/reports/inventory', {
      params: compactParams(params),
      signal,
    }),

  stockMutations: (params: ReportQueryParams, signal?: AbortSignal) =>
    api.get<ApiResponse<StockMutationReportRow[], ReportMeta<StockMutationSummary>>>(
      '/reports/stock-mutations',
      { params: compactParams(params), signal },
    ),

  bestSellers: (params: ReportQueryParams, signal?: AbortSignal) =>
    api.get<ApiResponse<BestSellerRow[], ReportMeta<BestSellerSummary>>>('/reports/best-sellers', {
      params: compactParams(params),
      signal,
    }),

  customers: (params: ReportQueryParams, signal?: AbortSignal) =>
    api.get<ApiResponse<CustomerReportRow[], ReportMeta<CustomerSummary>>>('/reports/customers', {
      params: compactParams(params),
      signal,
    }),

  promotions: (params: ReportQueryParams, signal?: AbortSignal) =>
    api.get<ApiResponse<PromotionReportRow[], ReportMeta<PromotionSummary>>>(
      '/reports/promotions',
      {
        params: compactParams(params),
        signal,
      },
    ),

  exportReport: (jenis: ReportJenis, params: ReportQueryParams) =>
    api.get<Blob>(`/reports/${jenis}/export`, {
      params: compactParams(params),
      responseType: 'blob',
    }),
}

export async function downloadReportCsv(
  jenis: ReportJenis,
  params: ReportQueryParams,
): Promise<void> {
  const response = await reportApi.exportReport(jenis, params)
  const fallbackName = `laporan-${jenis}-${todayLocal()}.csv`
  const filename = filenameFromDisposition(response.headers['content-disposition']) ?? fallbackName

  triggerDownload(response.data, filename)
}

export async function getReportErrorMessage(
  error: unknown,
  fallback = 'Terjadi kesalahan. Silakan coba lagi.',
): Promise<string> {
  if (axios.isAxiosError(error)) {
    const payload: unknown = error.response?.data

    if (payload instanceof Blob) {
      try {
        const text = await payload.text()
        const parsed: unknown = JSON.parse(text)
        if (
          parsed !== null &&
          typeof parsed === 'object' &&
          'message' in parsed &&
          typeof (parsed as { message?: unknown }).message === 'string'
        ) {
          return (parsed as { message: string }).message
        }
      } catch {
        // Bukan payload JSON; lanjut ke pesan error standar.
      }
    }
  }

  return getApiErrorMessage(error, fallback)
}
