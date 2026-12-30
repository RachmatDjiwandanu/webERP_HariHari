import { useEffect, useState } from 'react'
import { Alert } from '../../components/ui/Alert'
import { Badge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { IconClose, IconDownload, IconSearch } from '../../components/ui/icons'
import { Input } from '../../components/ui/Input'
import { Pagination, type PaginationMeta } from '../../components/ui/Pagination'
import { Select } from '../../components/ui/Select'
import { Spinner } from '../../components/ui/Spinner'
import { Table, TableWrap, TBody, TD, TH, THead, TR } from '../../components/ui/Table'
import { useToast } from '../../components/ui/toast-context'
import { getApiErrorMessage } from '../../lib/api'
import { formatNumber, formatRupiah } from '../../lib/formatters'
import { inventoryApi } from './api'
import { InventoryEmptyState, StockStatusBadge } from './InventoryShared'
import type { Category, Item, StockMutationSummary } from './types'

const PER_PAGE = 10

interface StockReportTabProps {
  refreshKey: number
}

interface ItemsResult {
  key: string
  items: Item[]
  meta: PaginationMeta | null
  error: string | null
}

interface SummaryResult {
  key: string
  data: StockMutationSummary | null
  error: string | null
}

function stockStatusLabel(item: Item): string {
  if (item.stok_sekarang <= 0) return 'Habis'
  if (item.stok_menipis) return 'Menipis'
  return 'Aman'
}

function csvTextCell(value: string): string {
  const safe = /^[=+\-@\t\r]/.test(value) ? `'${value}` : value
  return `"${safe.replace(/"/g, '""')}"`
}

function csvNumberCell(value: number): string {
  return Number.isFinite(value) ? String(value) : '0'
}

export function StockReportTab({ refreshKey }: StockReportTabProps) {
  const toast = useToast()

  const [dateFrom, setDateFrom] = useState('')
  const [dateTo, setDateTo] = useState('')
  const [summaryReloadKey, setSummaryReloadKey] = useState(0)
  const [summaryResult, setSummaryResult] = useState<SummaryResult | null>(null)

  const [searchInput, setSearchInput] = useState('')
  const [searchQuery, setSearchQuery] = useState('')
  const [categoryFilter, setCategoryFilter] = useState('')
  const [lowStockOnly, setLowStockOnly] = useState(false)
  const [page, setPage] = useState(1)
  const [reloadKey, setReloadKey] = useState(0)
  const [result, setResult] = useState<ItemsResult | null>(null)
  const [categories, setCategories] = useState<Category[]>([])
  const [exporting, setExporting] = useState(false)

  const dateRangeInvalid = Boolean(dateFrom && dateTo && dateFrom > dateTo)
  const summaryKey = `${dateFrom}|${dateTo}|${refreshKey}|${summaryReloadKey}`
  const summaryLoading = !dateRangeInvalid && summaryResult?.key !== summaryKey
  const summary = summaryResult?.data ?? null
  const summaryError = summaryLoading ? null : (summaryResult?.error ?? null)
  const hasSummaryFilter = dateFrom !== '' || dateTo !== ''

  const requestKey = `${page}|${searchQuery}|${categoryFilter}|${lowStockOnly ? '1' : '0'}|${refreshKey}|${reloadKey}`
  const loading = result?.key !== requestKey
  const items = result?.items ?? []
  const meta = result?.meta ?? null
  const loadError = loading ? null : (result?.error ?? null)
  const hasFilter = searchQuery !== '' || categoryFilter !== '' || lowStockOnly

  useEffect(() => {
    const timer = window.setTimeout(() => {
      setSearchQuery(searchInput.trim())
      setPage(1)
    }, 350)

    return () => window.clearTimeout(timer)
  }, [searchInput])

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
  }, [refreshKey])

  useEffect(() => {
    if (dateRangeInvalid) return

    const controller = new AbortController()
    const key = `${dateFrom}|${dateTo}|${refreshKey}|${summaryReloadKey}`

    inventoryApi
      .mutationSummary(
        {
          tanggal_dari: dateFrom || undefined,
          tanggal_sampai: dateTo || undefined,
        },
        controller.signal,
      )
      .then((response) => {
        if (controller.signal.aborted) return
        setSummaryResult({ key, data: response.data.data, error: null })
      })
      .catch((error: unknown) => {
        if (controller.signal.aborted) return
        setSummaryResult((previous) => ({
          key,
          data: previous?.data ?? null,
          error: getApiErrorMessage(error),
        }))
      })

    return () => controller.abort()
  }, [dateFrom, dateTo, refreshKey, summaryReloadKey, dateRangeInvalid])

  useEffect(() => {
    const controller = new AbortController()
    const key = `${page}|${searchQuery}|${categoryFilter}|${lowStockOnly ? '1' : '0'}|${refreshKey}|${reloadKey}`

    inventoryApi
      .listItems(
        {
          page,
          per_page: PER_PAGE,
          search: searchQuery || undefined,
          id_kategori: categoryFilter ? Number(categoryFilter) : undefined,
          low_stock: lowStockOnly ? true : undefined,
        },
        controller.signal,
      )
      .then((response) => {
        if (controller.signal.aborted) return

        const nextMeta = response.data.meta
        if (nextMeta && nextMeta.last_page >= 1 && page > nextMeta.last_page) {
          setPage(nextMeta.last_page)
          return
        }

        setResult({ key, items: response.data.data, meta: nextMeta, error: null })
      })
      .catch((error: unknown) => {
        if (controller.signal.aborted) return
        setResult((previous) => ({
          key,
          items: previous?.items ?? [],
          meta: previous?.meta ?? null,
          error: getApiErrorMessage(error),
        }))
      })

    return () => controller.abort()
  }, [page, searchQuery, categoryFilter, lowStockOnly, refreshKey, reloadKey])

  function clearFilters() {
    setSearchInput('')
    setSearchQuery('')
    setCategoryFilter('')
    setLowStockOnly(false)
    setPage(1)
  }

  function resetSummaryDates() {
    setDateFrom('')
    setDateTo('')
  }

  async function handleExport() {
    setExporting(true)

    try {
      const baseParams = {
        per_page: 100,
        search: searchQuery || undefined,
        id_kategori: categoryFilter ? Number(categoryFilter) : undefined,
        low_stock: lowStockOnly ? true : undefined,
      }
      const firstResponse = await inventoryApi.listItems({ ...baseParams, page: 1 })
      const allItems = [...firstResponse.data.data]
      const lastPage = firstResponse.data.meta?.last_page ?? 1

      for (let nextPage = 2; nextPage <= lastPage; nextPage += 1) {
        const response = await inventoryApi.listItems({ ...baseParams, page: nextPage })
        allItems.push(...response.data.data)
      }

      if (allItems.length === 0) {
        toast.info('Tidak ada data', 'Tidak ada produk yang cocok untuk diekspor.')
        return
      }

      const header = [
        'Kode Barcode',
        'Nama Produk',
        'Kategori',
        'Supplier',
        'Satuan',
        'Stok Saat Ini',
        'Stok Minimum',
        'Status',
        'Harga Beli',
        'Harga Jual',
        'Nilai Persediaan',
      ]
      const rows = allItems.map((item) =>
        [
          csvTextCell(item.kode_barcode),
          csvTextCell(item.nama_item),
          csvTextCell(item.kategori.nama_kategori),
          csvTextCell(item.supplier.nama_supplier),
          csvTextCell(item.satuan),
          csvNumberCell(item.stok_sekarang),
          csvNumberCell(item.stok_minimum),
          csvTextCell(stockStatusLabel(item)),
          csvNumberCell(item.harga_beli),
          csvNumberCell(item.harga_jual),
          csvNumberCell(item.stok_sekarang * item.harga_beli),
        ].join(','),
      )
      const csv = `\uFEFF${[header.map(csvTextCell).join(','), ...rows].join('\r\n')}\r\n`
      const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' })
      const url = URL.createObjectURL(blob)
      const link = document.createElement('a')

      link.href = url
      link.download = `laporan-persediaan-${new Date().toISOString().slice(0, 10)}.csv`
      document.body.appendChild(link)
      link.click()
      link.remove()
      URL.revokeObjectURL(url)

      toast.success('Laporan persediaan diekspor.', `${allItems.length} produk diekspor ke CSV.`)
    } catch (error) {
      toast.error('Gagal mengekspor laporan', getApiErrorMessage(error))
    } finally {
      setExporting(false)
    }
  }

  return (
    <div className="flex flex-col gap-6">
      <Card>
        <div className="flex flex-wrap items-end justify-between gap-3 border-b border-slate-border px-5 py-4">
          <div className="min-w-0">
            <h2 className="font-title text-title-md text-deep-navy">Ringkasan Mutasi Persediaan</h2>
            <p className="mt-0.5 font-body text-body-sm text-slate-muted">
              Stok awal, barang masuk, barang keluar, dan stok akhir pada rentang tanggal terpilih.
            </p>
          </div>
          <div className="flex flex-wrap items-end gap-3">
            <Input
              label="Dari tanggal"
              type="date"
              value={dateFrom}
              onChange={(event) => setDateFrom(event.target.value)}
              containerClassName="w-full sm:w-40"
            />
            <Input
              label="Sampai tanggal"
              type="date"
              value={dateTo}
              onChange={(event) => setDateTo(event.target.value)}
              containerClassName="w-full sm:w-40"
            />
            {hasSummaryFilter && (
              <Button variant="secondary" onClick={resetSummaryDates}>
                Reset
              </Button>
            )}
          </div>
        </div>

        <div className="p-5">
          {dateRangeInvalid ? (
            <Alert tone="warning" title="Rentang tanggal tidak valid">
              Tanggal akhir harus sama dengan atau setelah tanggal awal.
            </Alert>
          ) : summaryError ? (
            <Alert
              tone="danger"
              title="Gagal memuat ringkasan mutasi"
              action={
                <Button
                  size="sm"
                  variant="secondary"
                  onClick={() => setSummaryReloadKey((key) => key + 1)}
                >
                  Coba lagi
                </Button>
              }
            >
              {summaryError}
            </Alert>
          ) : summaryLoading && !summary ? (
            <div className="flex items-center justify-center gap-2.5 py-8 font-body text-body-sm text-slate-muted">
              <Spinner className="size-4 text-accent-blue" />
              Memuat ringkasan mutasi.
            </div>
          ) : summary ? (
            <div
              className={summaryLoading ? 'opacity-60 transition-opacity' : 'transition-opacity'}
            >
              <dl className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div className="rounded border border-slate-border bg-light-surface-container-low p-4">
                  <dt className="font-label text-label-md text-slate-muted">Stok Awal</dt>
                  <dd className="mt-1 font-headline text-headline-md text-deep-navy tabular-nums">
                    {formatNumber(summary.stok_awal)}
                  </dd>
                  <p className="mt-1 font-body text-body-sm text-slate-muted">
                    Stok sebelum periode
                  </p>
                </div>
                <div className="rounded border border-light-success/25 bg-success-tint p-4">
                  <dt className="font-label text-label-md text-light-success">Barang Masuk</dt>
                  <dd className="mt-1 font-headline text-headline-md text-light-success tabular-nums">
                    +{formatNumber(summary.total_masuk)}
                  </dd>
                  <p className="mt-1 font-body text-body-sm text-slate-muted">
                    Total qty mutasi masuk
                  </p>
                </div>
                <div className="rounded border border-light-error/25 bg-error-tint p-4">
                  <dt className="font-label text-label-md text-light-error">Barang Keluar</dt>
                  <dd className="mt-1 font-headline text-headline-md text-light-error tabular-nums">
                    -{formatNumber(summary.total_keluar)}
                  </dd>
                  <p className="mt-1 font-body text-body-sm text-slate-muted">
                    Total qty mutasi keluar
                  </p>
                </div>
                <div className="rounded border border-accent-blue/20 bg-blue-tint p-4">
                  <dt className="font-label text-label-md text-accent-blue">Stok Akhir</dt>
                  <dd className="mt-1 font-headline text-headline-md text-accent-blue tabular-nums">
                    {formatNumber(summary.stok_akhir)}
                  </dd>
                  <p className="mt-1 font-body text-body-sm text-slate-muted">
                    Selisih periode: {summary.selisih > 0 ? '+' : ''}
                    {formatNumber(summary.selisih)}
                  </p>
                </div>
              </dl>
              <div className="mt-4 flex flex-wrap items-center gap-2 font-body text-body-sm text-slate-muted">
                <Badge tone="neutral">{formatNumber(summary.jumlah_mutasi)} baris mutasi</Badge>
                <Badge tone="neutral">
                  {formatNumber(summary.total_transaksi)} referensi transaksi
                </Badge>
                {summaryLoading && (
                  <span className="inline-flex items-center gap-1.5">
                    <Spinner className="size-3.5 text-accent-blue" />
                    Memperbarui ringkasan.
                  </span>
                )}
              </div>
            </div>
          ) : null}
        </div>
      </Card>

      <Card className="overflow-hidden">
        <div className="flex flex-col gap-3 border-b border-slate-border px-5 py-4">
          <div className="flex flex-wrap items-end justify-between gap-3">
            <div className="flex flex-1 flex-wrap items-end gap-3">
              <Input
                aria-label="Cari produk pada laporan"
                placeholder="Cari nama barang atau barcode..."
                value={searchInput}
                onChange={(event) => setSearchInput(event.target.value)}
                leading={<IconSearch className="text-title-md" />}
                trailing={
                  searchInput !== '' ? (
                    <button
                      type="button"
                      onClick={() => setSearchInput('')}
                      aria-label="Hapus pencarian"
                      className="inline-flex size-7 items-center justify-center rounded text-slate-muted transition-colors hover:bg-light-surface-container hover:text-deep-navy"
                    >
                      <IconClose className="text-title-md" />
                    </button>
                  ) : undefined
                }
                containerClassName="min-w-[220px] flex-1 sm:max-w-sm"
              />

              <Select
                aria-label="Filter kategori pada laporan"
                value={categoryFilter}
                onChange={(event) => {
                  setCategoryFilter(event.target.value)
                  setPage(1)
                }}
                containerClassName="w-full sm:w-48"
              >
                <option value="">Semua kategori</option>
                {categories.map((category) => (
                  <option key={category.id_kategori} value={category.id_kategori}>
                    {category.nama_kategori}
                  </option>
                ))}
              </Select>

              <label className="inline-flex h-9 cursor-pointer items-center gap-2 rounded border border-slate-border bg-light-surface px-3 font-label text-label-md text-slate-muted transition-colors hover:bg-light-surface-container has-[:checked]:border-accent-blue has-[:checked]:bg-blue-tint has-[:checked]:text-accent-blue">
                <input
                  type="checkbox"
                  checked={lowStockOnly}
                  onChange={(event) => {
                    setLowStockOnly(event.target.checked)
                    setPage(1)
                  }}
                  className="size-3.5 accent-[#1d4ed8]"
                />
                Stok menipis
              </label>
            </div>

            <div className="flex flex-wrap items-center gap-3">
              {meta && (
                <p className="font-body text-body-sm text-slate-muted">
                  Total{' '}
                  <span className="font-label text-label-md text-deep-navy tabular-nums">
                    {formatNumber(meta.total)}
                  </span>{' '}
                  produk
                </p>
              )}
              <Button
                variant="secondary"
                leftIcon={<IconDownload className="text-title-md" />}
                loading={exporting}
                onClick={handleExport}
              >
                Export Laporan
              </Button>
            </div>
          </div>

          {hasFilter && (
            <div className="flex flex-wrap items-center gap-2">
              <span className="font-body text-body-sm text-slate-muted">Filter aktif:</span>
              {searchQuery && <Badge tone="brand">Cari: {searchQuery}</Badge>}
              {categoryFilter && (
                <Badge tone="brand">
                  Kategori:{' '}
                  {categories.find((category) => String(category.id_kategori) === categoryFilter)
                    ?.nama_kategori ?? categoryFilter}
                </Badge>
              )}
              {lowStockOnly && (
                <Badge tone="warning" dot>
                  Stok menipis
                </Badge>
              )}
              <button
                type="button"
                onClick={clearFilters}
                className="font-label text-label-md text-accent-blue underline-offset-2 hover:underline"
              >
                Reset filter
              </button>
            </div>
          )}
        </div>

        {loading && items.length === 0 ? (
          <div className="flex items-center justify-center gap-2.5 px-5 py-16 font-body text-body-sm text-slate-muted">
            <Spinner className="size-4 text-accent-blue" />
            Memuat laporan persediaan.
          </div>
        ) : loadError ? (
          <div className="p-5">
            <Alert
              tone="danger"
              title="Gagal memuat laporan persediaan"
              action={
                <Button
                  size="sm"
                  variant="secondary"
                  onClick={() => setReloadKey((key) => key + 1)}
                >
                  Coba lagi
                </Button>
              }
            >
              {loadError}
            </Alert>
          </div>
        ) : items.length === 0 ? (
          <InventoryEmptyState
            icon="bar_chart"
            title={hasFilter ? 'Produk tidak ditemukan' : 'Belum ada produk untuk dilaporkan'}
            description={
              hasFilter
                ? 'Tidak ada produk yang sesuai dengan filter laporan yang dipilih.'
                : 'Data persediaan produk akan tampil di sini setelah produk ditambahkan.'
            }
            action={
              hasFilter ? (
                <Button variant="secondary" size="sm" onClick={clearFilters}>
                  Reset filter
                </Button>
              ) : undefined
            }
          />
        ) : (
          <div className={loading ? 'opacity-60 transition-opacity' : 'transition-opacity'}>
            <ul className="divide-y divide-slate-border md:hidden">
              {items.map((item) => (
                <li key={item.id_item} className="px-4 py-4 sm:px-5">
                  <div className="flex items-start justify-between gap-3">
                    <div className="min-w-0">
                      <p className="font-title text-title-sm text-deep-navy">{item.nama_item}</p>
                      <p className="mt-0.5 font-mono text-mono-sm text-accent-blue">
                        {item.kode_barcode}
                      </p>
                    </div>
                    <StockStatusBadge item={item} />
                  </div>
                  <dl className="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 font-body text-body-sm">
                    <div>
                      <dt className="text-slate-muted">Kategori</dt>
                      <dd className="text-deep-navy">{item.kategori.nama_kategori}</dd>
                    </div>
                    <div>
                      <dt className="text-slate-muted">Stok saat ini</dt>
                      <dd className="font-label text-label-md text-deep-navy tabular-nums">
                        {formatNumber(item.stok_sekarang)} {item.satuan}
                      </dd>
                    </div>
                    <div>
                      <dt className="text-slate-muted">Stok minimum</dt>
                      <dd className="text-deep-navy tabular-nums">
                        {formatNumber(item.stok_minimum)} {item.satuan}
                      </dd>
                    </div>
                    <div>
                      <dt className="text-slate-muted">Nilai persediaan</dt>
                      <dd className="text-deep-navy tabular-nums">
                        {formatRupiah(item.stok_sekarang * item.harga_beli)}
                      </dd>
                    </div>
                  </dl>
                </li>
              ))}
            </ul>

            <TableWrap className="hidden md:block">
              <Table>
                <THead>
                  <tr>
                    <TH>Produk</TH>
                    <TH>Kategori</TH>
                    <TH className="text-right">Stok Saat Ini</TH>
                    <TH className="text-right">Stok Min.</TH>
                    <TH>Status</TH>
                    <TH className="text-right">Nilai Persediaan</TH>
                  </tr>
                </THead>
                <TBody>
                  {items.map((item) => (
                    <TR key={item.id_item}>
                      <TD>
                        <p className="font-title text-title-sm text-deep-navy">{item.nama_item}</p>
                        <p className="mt-0.5 font-mono text-mono-sm text-accent-blue">
                          {item.kode_barcode}
                        </p>
                        <p className="mt-0.5 font-body text-body-sm text-slate-muted">
                          {item.supplier.nama_supplier}
                        </p>
                      </TD>
                      <TD>
                        <Badge tone="neutral">{item.kategori.nama_kategori}</Badge>
                      </TD>
                      <TD className="text-right whitespace-nowrap tabular-nums">
                        {formatNumber(item.stok_sekarang)} {item.satuan}
                      </TD>
                      <TD className="text-right whitespace-nowrap tabular-nums">
                        {formatNumber(item.stok_minimum)} {item.satuan}
                      </TD>
                      <TD>
                        <StockStatusBadge item={item} />
                      </TD>
                      <TD className="text-right whitespace-nowrap font-label text-label-md tabular-nums">
                        {formatRupiah(item.stok_sekarang * item.harga_beli)}
                      </TD>
                    </TR>
                  ))}
                </TBody>
              </Table>
            </TableWrap>
          </div>
        )}

        <Pagination meta={meta} onPageChange={setPage} disabled={loading} />
      </Card>
    </div>
  )
}
