import { useEffect, useState } from 'react'
import { Alert } from '../../components/ui/Alert'
import { Badge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { Card, CardHeader } from '../../components/ui/Card'
import { IconArrowRight, MaterialSymbol } from '../../components/ui/icons'
import { Spinner } from '../../components/ui/Spinner'
import { Table, TableWrap, TBody, TD, TH, THead, TR } from '../../components/ui/Table'
import { TrendBarChart } from '../../components/ui/TrendBarChart'
import { getApiErrorMessage } from '../../lib/api'
import { cn } from '../../lib/cn'
import { formatDate, formatNumber, formatRupiah } from '../../lib/formatters'
import { reportApi } from './api'
import type { AppliedReportFilter } from './report-hooks'
import { ReportEmptyState } from './ReportShared'
import type { ReportTabConfig, ReportTabKey } from './report-config'
import type { OverviewGroupBy, OverviewReport } from './types'

const GROUP_OPTIONS: Array<{ value: OverviewGroupBy; label: string }> = [
  { value: 'day', label: 'Harian' },
  { value: 'week', label: 'Mingguan' },
  { value: 'month', label: 'Bulanan' },
]

interface OverviewResult {
  key: string
  data: OverviewReport | null
  error: string | null
}

interface OverviewTabProps {
  applied: AppliedReportFilter
  tabs: ReportTabConfig[]
  onOpenTab: (tab: ReportTabKey) => void
}

export function OverviewTab({ applied, tabs, onOpenTab }: OverviewTabProps) {
  const [groupBy, setGroupBy] = useState<OverviewGroupBy>('day')
  const [reloadKey, setReloadKey] = useState(0)
  const [result, setResult] = useState<OverviewResult | null>(null)

  const requestKey = `${applied.key}|${applied.start_date}|${applied.end_date}|${groupBy}|${reloadKey}`
  const loading = result?.key !== requestKey
  const data = result?.data ?? null
  const error = loading ? null : (result?.error ?? null)

  useEffect(() => {
    const controller = new AbortController()
    const key = `${applied.key}|${applied.start_date}|${applied.end_date}|${groupBy}|${reloadKey}`

    reportApi
      .overview(
        {
          start_date: applied.start_date,
          end_date: applied.end_date,
          group_by: groupBy,
        },
        controller.signal,
      )
      .then((response) => {
        if (controller.signal.aborted) return
        setResult({ key, data: response.data.data, error: null })
      })
      .catch((caught: unknown) => {
        if (controller.signal.aborted) return
        setResult((previous) => ({
          key,
          data: previous?.data ?? null,
          error: getApiErrorMessage(caught),
        }))
      })

    return () => controller.abort()
  }, [applied.key, applied.start_date, applied.end_date, groupBy, reloadKey])

  const quickTabs = tabs.filter((tab) => tab.jenis !== null)
  const periodLabel = `${formatDate(applied.start_date)} – ${formatDate(applied.end_date)}`
  const groupLabel = GROUP_OPTIONS.find((option) => option.value === groupBy)?.label ?? 'Harian'

  const totalPenjualan = data?.trend.reduce((total, point) => total + point.penjualan, 0) ?? 0
  const totalPembelian = data?.trend.reduce((total, point) => total + point.pembelian, 0) ?? 0

  if (!data && loading) {
    return (
      <div aria-hidden="true" className="flex flex-col gap-6">
        <Card className="h-80 animate-pulse" />
        <div className="grid gap-6 xl:grid-cols-2">
          <Card className="h-64 animate-pulse" />
          <Card className="h-64 animate-pulse" />
        </div>
      </div>
    )
  }

  if (error && !data) {
    return (
      <Card className="p-5">
        <Alert
          tone="danger"
          title="Gagal memuat ringkasan laporan"
          action={
            <Button size="sm" variant="secondary" onClick={() => setReloadKey((key) => key + 1)}>
              Coba lagi
            </Button>
          }
        >
          {error}
        </Alert>
      </Card>
    )
  }

  return (
    <div className="flex flex-col gap-6">
      {error && (
        <Alert
          tone="danger"
          title="Gagal memperbarui ringkasan laporan"
          action={
            <Button size="sm" variant="secondary" onClick={() => setReloadKey((key) => key + 1)}>
              Coba lagi
            </Button>
          }
        >
          {error}
        </Alert>
      )}

      {data && (
        <div
          aria-busy={loading}
          className={cn('flex flex-col gap-6', loading && 'opacity-60 transition-opacity')}
        >
          <Card>
            <CardHeader
              title="Perbandingan Penjualan & Pembelian"
              description={`${groupLabel} · Periode ${periodLabel} · Penjualan ${formatRupiah(totalPenjualan)} vs pembelian ${formatRupiah(totalPembelian)}.`}
              action={
                <div
                  role="group"
                  aria-label="Pilih pengelompokan grafik"
                  className="inline-flex rounded border border-slate-border bg-light-surface-container-low p-0.5"
                >
                  {GROUP_OPTIONS.map((option) => {
                    const active = option.value === groupBy
                    return (
                      <button
                        key={option.value}
                        type="button"
                        aria-pressed={active}
                        onClick={() => setGroupBy(option.value)}
                        className={cn(
                          'inline-flex h-7 items-center rounded-sm px-2.5 font-label text-label-md transition-colors focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:outline-none',
                          active
                            ? 'bg-light-primary text-light-on-primary'
                            : 'text-slate-muted hover:text-deep-navy',
                        )}
                      >
                        {option.label}
                      </button>
                    )
                  })}
                </div>
              }
            />
            <div className="p-5">
              {loading && (
                <span className="mb-3 inline-flex items-center gap-1.5 font-body text-body-sm text-slate-muted">
                  <Spinner className="size-3.5 text-accent-blue" />
                  Memperbarui grafik.
                </span>
              )}
              <TrendBarChart
                points={data.trend}
                emptyMessage="Belum ada transaksi penjualan maupun pembelian pada periode ini."
              />
              <div className="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-border pt-4">
                <Badge tone="brand">
                  Stok tersedia: {formatNumber(data.summary.total_stok)} unit
                </Badge>
                <Badge tone="neutral">
                  Nilai persediaan: {formatRupiah(data.summary.nilai_persediaan)}
                </Badge>
                <Badge tone="warning">PO aktif: {formatNumber(data.summary.po_aktif)}</Badge>
                <Badge tone="neutral">
                  {formatNumber(data.summary.total_produk)} SKU ·{' '}
                  {formatNumber(data.summary.total_transaksi)} transaksi
                </Badge>
              </div>
            </div>
          </Card>

          <div className="grid gap-6 xl:grid-cols-5">
            <Card className="xl:col-span-2">
              <CardHeader
                title="Akses Cepat Laporan"
                description="Pindah ke laporan operasional lain sesuai peran Anda."
              />
              <div className="grid gap-2 p-4 sm:grid-cols-2 xl:grid-cols-1">
                {quickTabs.map((tab) => (
                  <button
                    key={tab.key}
                    type="button"
                    onClick={() => onOpenTab(tab.key)}
                    className="group flex items-center gap-3 rounded border border-transparent px-3 py-2.5 text-left transition-colors hover:border-slate-border hover:bg-light-surface-container-low focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:outline-none"
                  >
                    <span className="flex size-9 shrink-0 items-center justify-center rounded bg-blue-tint text-accent-blue">
                      <MaterialSymbol name={tab.icon} className="text-title-lg" />
                    </span>
                    <span className="min-w-0 flex-1">
                      <span className="block font-label text-label-md text-deep-navy">
                        {tab.label}
                      </span>
                      <span className="block truncate font-body text-body-sm text-slate-muted">
                        {tab.description}
                      </span>
                    </span>
                    <IconArrowRight className="shrink-0 text-title-sm text-slate-muted transition-colors group-hover:text-accent-blue" />
                  </button>
                ))}
              </div>
            </Card>

            <Card className="overflow-hidden xl:col-span-3">
              <CardHeader
                title="Top 5 Produk Terlaris"
                description="Produk dengan penjualan tertinggi pada periode terpilih."
              />
              {data.top_products.length === 0 ? (
                <ReportEmptyState
                  icon="trending_up"
                  title="Belum ada produk terjual"
                  description="Belum ada transaksi penjualan lunas pada periode ini."
                />
              ) : (
                <TableWrap>
                  <Table>
                    <THead>
                      <tr>
                        <TH className="w-14 text-center">#</TH>
                        <TH>Produk</TH>
                        <TH>Kategori</TH>
                        <TH className="text-right">Terjual</TH>
                        <TH className="text-right">Omzet</TH>
                        <TH className="text-right">Kontribusi</TH>
                      </tr>
                    </THead>
                    <TBody>
                      {data.top_products.map((product) => (
                        <TR key={product.id_item}>
                          <TD className="text-center">
                            <span className="inline-flex size-7 items-center justify-center rounded-full bg-blue-tint font-label text-label-md text-accent-blue tabular-nums">
                              {product.peringkat}
                            </span>
                          </TD>
                          <TD>
                            <p className="font-label text-label-md text-deep-navy">
                              {product.nama_item}
                            </p>
                            <p className="font-mono text-mono-sm text-accent-blue">
                              {product.kode_barcode}
                            </p>
                          </TD>
                          <TD className="whitespace-nowrap">{product.kategori ?? '-'}</TD>
                          <TD className="text-right whitespace-nowrap tabular-nums">
                            {formatNumber(product.qty_terjual)} {product.satuan}
                          </TD>
                          <TD className="text-right whitespace-nowrap tabular-nums">
                            {formatRupiah(product.total_omzet)}
                          </TD>
                          <TD className="text-right font-label text-label-md tabular-nums">
                            {formatNumber(product.kontribusi, 1)}%
                          </TD>
                        </TR>
                      ))}
                    </TBody>
                  </Table>
                </TableWrap>
              )}
            </Card>
          </div>
        </div>
      )}
    </div>
  )
}
