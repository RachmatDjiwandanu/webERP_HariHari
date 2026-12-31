import { useEffect, useRef, useState } from 'react'
import { useToast } from '../../components/ui/toast-context'
import { getApiErrorMessage } from '../../lib/api'
import { formatDateTime } from '../../lib/formatters'
import { inventoryApi } from '../inventaris/api'
import type { Category, SupplierOption } from '../inventaris/types'
import {
  downloadReportCsv,
  getReportErrorMessage,
  reportApi,
  type ReportMeta,
  type ReportQueryParams,
} from './api'
import type { ReportJenis } from './report-config'
import type { SortDir } from './types'

export interface AppliedReportFilter {
  start_date: string
  end_date: string
  key: number
}

export function buildReportQuery(options: {
  applied: AppliedReportFilter
  filters?: Record<string, string>
  search?: string
  sortBy?: string
  sortDir?: SortDir
}): ReportQueryParams {
  return {
    start_date: options.applied.start_date,
    end_date: options.applied.end_date,
    search: options.search || undefined,
    sort_by: options.sortBy,
    sort_dir: options.sortDir,
    ...options.filters,
  }
}

interface ListResult<T, S> {
  key: string
  rows: T[]
  meta: ReportMeta<S> | null
  error: string | null
}

interface UseReportListOptions {
  jenis: ReportJenis
  params: ReportQueryParams
  requestKey: number
  reloadKey?: number
  onClampPage: (lastPage: number) => void
}

export interface ReportListState<T, S> {
  key: string
  loading: boolean
  rows: T[]
  meta: ReportMeta<S> | null
  error: string | null
}

export function useReportList<T, S>(options: UseReportListOptions): ReportListState<T, S> {
  const [result, setResult] = useState<ListResult<T, S> | null>(null)

  const key = JSON.stringify([
    options.jenis,
    options.params,
    options.requestKey,
    options.reloadKey ?? 0,
  ])

  useEffect(() => {
    const controller = new AbortController()

    reportApi
      .list<T, S>(options.jenis, options.params, controller.signal)
      .then((response) => {
        if (controller.signal.aborted) return

        const nextMeta = response.data.meta
        const requestedPage = Number(options.params.page ?? 1)
        if (nextMeta && nextMeta.last_page >= 1 && requestedPage > nextMeta.last_page) {
          options.onClampPage(nextMeta.last_page)
          return
        }

        setResult({
          key,
          rows: response.data.data,
          meta: nextMeta,
          error: null,
        })
      })
      .catch((error: unknown) => {
        if (controller.signal.aborted) return
        setResult((previous) => ({
          key,
          rows: previous?.rows ?? [],
          meta: previous?.meta ?? null,
          error: getApiErrorMessage(error),
        }))
      })

    return () => controller.abort()
    // key merangkum seluruh parameter request sehingga efek hanya berjalan saat parameter berubah.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [key])

  const loading = result?.key !== key

  return {
    key,
    loading,
    rows: result?.rows ?? [],
    meta: result?.meta ?? null,
    error: loading ? null : (result?.error ?? null),
  }
}

export function useSearchInput(onQueryChange?: () => void) {
  const [input, setInput] = useState('')
  const [query, setQuery] = useState('')
  const committedRef = useRef('')
  const onQueryChangeRef = useRef(onQueryChange)

  useEffect(() => {
    onQueryChangeRef.current = onQueryChange
  }, [onQueryChange])

  useEffect(() => {
    const timer = window.setTimeout(() => {
      const trimmed = input.trim()
      if (trimmed === committedRef.current) return
      committedRef.current = trimmed
      setQuery(trimmed)
      onQueryChangeRef.current?.()
    }, 350)

    return () => window.clearTimeout(timer)
  }, [input])

  function clear() {
    committedRef.current = ''
    setInput('')
    setQuery('')
  }

  return { input, setInput, query, clear }
}

export function useCategoryOptions(): Category[] {
  const [categories, setCategories] = useState<Category[]>([])

  useEffect(() => {
    const controller = new AbortController()

    inventoryApi
      .listCategories(undefined, controller.signal)
      .then((response) => {
        if (controller.signal.aborted) return
        setCategories(response.data.data)
      })
      .catch(() => {
        // Filter kategori tetap dapat digunakan tanpa daftar kategori.
      })

    return () => controller.abort()
  }, [])

  return categories
}

export function useSupplierOptions(): SupplierOption[] {
  const [suppliers, setSuppliers] = useState<SupplierOption[]>([])

  useEffect(() => {
    const controller = new AbortController()

    inventoryApi
      .supplierOptions(controller.signal)
      .then((response) => {
        if (controller.signal.aborted) return
        setSuppliers(response.data.data)
      })
      .catch(() => {
        // Filter supplier tetap dapat digunakan tanpa daftar supplier.
      })

    return () => controller.abort()
  }, [])

  return suppliers
}

export function useReportSort(
  defaultSortBy: string,
  defaultSortDir: SortDir,
  defaultDirs: Record<string, SortDir> = {},
) {
  const [sortBy, setSortBy] = useState(defaultSortBy)
  const [sortDir, setSortDir] = useState<SortDir>(defaultSortDir)

  function toggleSort(column: string) {
    if (column === sortBy) {
      setSortDir((previous) => (previous === 'asc' ? 'desc' : 'asc'))
      return
    }

    setSortBy(column)
    setSortDir(defaultDirs[column] ?? defaultSortDir)
  }

  return { sortBy, sortDir, toggleSort }
}

export function useReportPreview() {
  const [printedAt, setPrintedAt] = useState<string | null>(null)

  return {
    previewOpen: printedAt !== null,
    previewPrintedAt: printedAt ?? '',
    openPreview: () => setPrintedAt(formatDateTime(new Date())),
    closePreview: () => setPrintedAt(null),
  }
}

export function useReportExport(
  jenis: ReportJenis,
  params: ReportQueryParams,
  successMessage = 'File CSV laporan berhasil diunduh.',
) {
  const toast = useToast()
  const [exporting, setExporting] = useState(false)

  async function exportReport() {
    if (exporting) return
    setExporting(true)

    try {
      await downloadReportCsv(jenis, params)
      toast.success('Laporan berhasil diekspor.', successMessage)
    } catch (error) {
      const message = await getReportErrorMessage(error, 'Gagal mengekspor laporan.')
      toast.error('Gagal mengekspor laporan', message)
    } finally {
      setExporting(false)
    }
  }

  return { exporting, exportReport }
}
