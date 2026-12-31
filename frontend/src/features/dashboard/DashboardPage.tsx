import { useEffect, useState, type ReactNode } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { Alert } from '../../components/ui/Alert'
import { Badge, type BadgeTone } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { Card, CardHeader } from '../../components/ui/Card'
import { IconArrowRight, MaterialSymbol } from '../../components/ui/icons'
import { PageHeader } from '../../components/ui/PageHeader'
import { Spinner } from '../../components/ui/Spinner'
import { Table, TableWrap, TBody, TD, TH, THead, TR } from '../../components/ui/Table'
import { TrendBarChart } from '../../components/ui/TrendBarChart'
import { getApiErrorMessage } from '../../lib/api'
import { cn } from '../../lib/cn'
import { formatDate, formatDateTime, formatNumber, formatRupiah } from '../../lib/formatters'
import { getRolesForPath, hasRoleAccess } from '../../routes/menu'
import { useAuth } from '../auth/auth-context'
import { dashboardApi } from './api'
import type {
  DashboardActivity,
  DashboardLowStockItem,
  DashboardSummary,
  TrendPeriod,
} from './types'

const TREND_OPTIONS: Array<{ value: TrendPeriod; label: string }> = [
  { value: '7d', label: '7 Hari' },
  { value: '30d', label: '30 Hari' },
  { value: '12m', label: '12 Bulan' },
]

interface SummaryResult {
  key: string
  data: DashboardSummary | null
  error: string | null
}

interface KpiCardProps {
  label: string
  value: string
  caption: string
  icon: string
  iconClassName: string
  footer?: ReactNode
}

function KpiCard({ label, value, caption, icon, iconClassName, footer }: KpiCardProps) {
  return (
    <Card className="p-4">
      <div className="flex items-start gap-4">
        <span
          className={cn('flex size-11 shrink-0 items-center justify-center rounded', iconClassName)}
        >
          <MaterialSymbol name={icon} className="text-headline-md" />
        </span>
        <div className="min-w-0 flex-1">
          <p className="font-label text-label-md text-slate-muted">{label}</p>
          <p className="mt-0.5 font-headline text-headline-md break-words text-deep-navy tabular-nums">
            {value}
          </p>
          <p className="mt-0.5 font-body text-body-sm text-slate-muted">{caption}</p>
          {footer && <div className="mt-2">{footer}</div>}
        </div>
      </div>
    </Card>
  )
}

function activityStatusLabel(status: string): string {
  switch (status) {
    case 'lunas':
      return 'Lunas'
    case 'selesai':
      return 'Selesai'
    case 'pending':
      return 'Pending'
    case 'batal':
      return 'Batal'
    default:
      return status
  }
}

function activityStatusTone(status: string): BadgeTone {
  if (status === 'lunas' || status === 'selesai') return 'success'
  if (status === 'pending') return 'warning'
  if (status === 'batal') return 'danger'
  return 'neutral'
}

function lowStockBadge(item: DashboardLowStockItem) {
  if (item.is_habis) {
    return (
      <Badge tone="danger" dot>
        Habis
      </Badge>
    )
  }

  if (item.status === 'kritis') {
    return (
      <Badge tone="danger" dot>
        Kritis
      </Badge>
    )
  }

  return (
    <Badge tone="warning" dot>
      Menipis
    </Badge>
  )
}

function ActivityRow({ activity }: { activity: DashboardActivity }) {
  const isSale = activity.jenis === 'penjualan'

  return (
    <TR>
      <TD className="whitespace-nowrap tabular-nums">{formatDateTime(activity.waktu)}</TD>
      <TD>
        <span className="font-mono text-mono-sm text-accent-blue">{activity.no_referensi}</span>
      </TD>
      <TD>
        <Badge tone={isSale ? 'brand' : 'neutral'}>{isSale ? 'Jual' : 'Beli'}</Badge>
      </TD>
      <TD>{activity.pihak}</TD>
      <TD className="text-right font-label text-label-md whitespace-nowrap tabular-nums">
        {formatRupiah(activity.nilai)}
      </TD>
      <TD>
        <Badge tone={activityStatusTone(activity.status)} dot>
          {activityStatusLabel(activity.status)}
        </Badge>
      </TD>
    </TR>
  )
}

export function DashboardPage() {
  const { user } = useAuth()
  const navigate = useNavigate()

  const [trendPeriod, setTrendPeriod] = useState<TrendPeriod>('7d')
  const [reloadKey, setReloadKey] = useState(0)
  const [result, setResult] = useState<SummaryResult | null>(null)

  const requestKey = `${trendPeriod}|${reloadKey}`
  const loading = result?.key !== requestKey
  const summary = result?.data ?? null
  const error = loading ? null : (result?.error ?? null)

  const canOpenTrade = hasRoleAccess(user?.role.nama_role, getRolesForPath('/jual-beli'))
  const canCreateOrder = hasRoleAccess(user?.role.nama_role, getRolesForPath('/scm/orders'))

  useEffect(() => {
    const controller = new AbortController()
    const key = `${trendPeriod}|${reloadKey}`

    dashboardApi
      .summary({ trend_period: trendPeriod }, controller.signal)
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
  }, [trendPeriod, reloadKey])

  const kpi = summary?.kpi
  const growth = kpi?.penjualan.pertumbuhan_persen ?? 0
  const growthPositive = growth > 0
  const growthNegative = growth < 0

  const trendPenjualan = summary?.trend.reduce((total, point) => total + point.penjualan, 0) ?? 0
  const trendPembelian = summary?.trend.reduce((total, point) => total + point.pembelian, 0) ?? 0
  const trendLabel =
    TREND_OPTIONS.find((option) => option.value === (summary?.trend_period ?? trendPeriod))
      ?.label ?? '7 Hari'

  return (
    <div className="flex flex-col gap-6">
      <PageHeader
        eyebrow="Operasional"
        title="Dashboard Operasional"
        description={
          summary
            ? `Ringkasan performa penjualan, pembelian, stok, dan aktivitas toko untuk periode ${formatDate(summary.period.start_date)} – ${formatDate(summary.period.end_date)}.`
            : 'Ringkasan performa penjualan, pembelian, stok, dan aktivitas toko dalam satu layar.'
        }
        actions={
          <Button
            variant="secondary"
            leftIcon={<MaterialSymbol name="refresh" className="text-title-md" />}
            loading={loading && summary !== null}
            onClick={() => setReloadKey((key) => key + 1)}
          >
            Muat ulang
          </Button>
        }
      />

      {error && (
        <Alert
          tone="danger"
          title="Gagal memuat ringkasan dashboard"
          action={
            <Button size="sm" variant="secondary" onClick={() => setReloadKey((key) => key + 1)}>
              Coba lagi
            </Button>
          }
        >
          {error}
        </Alert>
      )}

      {!summary && loading ? (
        <div aria-hidden="true" className="flex flex-col gap-6">
          <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {Array.from({ length: 4 }, (_, index) => (
              <Card key={index} className="animate-pulse p-4">
                <div className="flex items-start gap-4">
                  <div className="size-11 shrink-0 rounded bg-light-surface-container" />
                  <div className="flex-1 space-y-2">
                    <div className="h-3 w-24 rounded bg-light-surface-container" />
                    <div className="h-6 w-28 rounded bg-light-surface-container" />
                    <div className="h-3 w-32 rounded bg-light-surface-container" />
                  </div>
                </div>
              </Card>
            ))}
          </div>
          <div className="grid gap-6 xl:grid-cols-3">
            <Card className="h-80 animate-pulse xl:col-span-2" />
            <Card className="h-80 animate-pulse" />
          </div>
          <Card className="h-72 animate-pulse" />
        </div>
      ) : summary && kpi ? (
        <div
          aria-busy={loading}
          className={cn('flex flex-col gap-6', loading && 'opacity-60 transition-opacity')}
        >
          <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <KpiCard
              label="Total Penjualan"
              value={formatRupiah(kpi.penjualan.total)}
              caption={`${formatNumber(kpi.penjualan.jumlah_transaksi)} transaksi lunas`}
              icon="payments"
              iconClassName="bg-blue-tint text-accent-blue"
              footer={
                <span
                  className={cn(
                    'inline-flex items-center gap-1 rounded-sm px-2 py-0.5 font-label text-label-md',
                    growthPositive && 'bg-success-tint text-light-success',
                    growthNegative && 'bg-error-tint text-light-error',
                    !growthPositive &&
                      !growthNegative &&
                      'bg-light-surface-container text-slate-muted',
                  )}
                >
                  <MaterialSymbol
                    name={growthNegative ? 'trending_down' : 'trending_up'}
                    className="text-title-sm"
                  />
                  {growthPositive ? '+' : growthNegative ? '-' : ''}
                  {formatNumber(Math.abs(growth), 1)}% vs periode sebelumnya
                </span>
              }
            />

            <KpiCard
              label="Ringkasan Pembelian"
              value={formatRupiah(kpi.pembelian.total)}
              caption={`${formatNumber(kpi.pembelian.jumlah_po)} PO dibuat`}
              icon="local_shipping"
              iconClassName="bg-success-tint text-light-success"
              footer={
                <Badge tone={kpi.pembelian.po_aktif > 0 ? 'warning' : 'neutral'} dot>
                  {formatNumber(kpi.pembelian.po_aktif)} PO menunggu penerimaan
                </Badge>
              }
            />

            <KpiCard
              label="Stok Tersedia"
              value={formatNumber(kpi.stok.total_unit)}
              caption={`${formatNumber(kpi.stok.total_produk)} SKU aktif`}
              icon="inventory_2"
              iconClassName="bg-light-surface-container text-deep-navy"
              footer={
                <span className="font-body text-body-sm text-slate-muted">
                  Nilai persediaan{' '}
                  <span className="font-label text-label-md text-deep-navy tabular-nums">
                    {formatRupiah(kpi.stok.nilai_persediaan)}
                  </span>
                </span>
              }
            />

            <KpiCard
              label="Produk Stok Minimum"
              value={formatNumber(kpi.stok_minimum.total)}
              caption={`Kritis ${formatNumber(kpi.stok_minimum.kritis)} (${formatNumber(kpi.stok_minimum.habis)} habis) · Menipis ${formatNumber(kpi.stok_minimum.menipis)}`}
              icon="warning"
              iconClassName={
                kpi.stok_minimum.total > 0
                  ? 'bg-warning-tint text-light-warning'
                  : 'bg-success-tint text-light-success'
              }
              footer={
                kpi.stok_minimum.total > 0 ? (
                  <Badge tone="warning" dot>
                    Perlu Restok
                  </Badge>
                ) : (
                  <Badge tone="success" dot>
                    Stok Aman
                  </Badge>
                )
              }
            />
          </div>

          <div className="grid gap-6 xl:grid-cols-3">
            <Card className="xl:col-span-2">
              <CardHeader
                title="Tren Penjualan & Pembelian"
                description={`Total penjualan ${formatRupiah(trendPenjualan)} dan pembelian ${formatRupiah(trendPembelian)} dalam ${trendLabel} terakhir.`}
                action={
                  <div
                    role="group"
                    aria-label="Pilih periode tren"
                    className="inline-flex rounded border border-slate-border bg-light-surface-container-low p-0.5"
                  >
                    {TREND_OPTIONS.map((option) => {
                      const active = option.value === trendPeriod
                      return (
                        <button
                          key={option.value}
                          type="button"
                          aria-pressed={active}
                          onClick={() => setTrendPeriod(option.value)}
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
                    Memperbarui grafik tren.
                  </span>
                )}
                <TrendBarChart points={summary.trend} />
              </div>
            </Card>

            <Card className="flex flex-col">
              <CardHeader
                title="Peringatan Stok Minimum"
                description={`${formatNumber(kpi.stok_minimum.total)} SKU berada pada atau di bawah stok minimum.`}
                action={
                  canCreateOrder ? (
                    <Button
                      size="sm"
                      leftIcon={<MaterialSymbol name="shopping_cart" className="text-title-md" />}
                      onClick={() => navigate('/scm/orders')}
                    >
                      Buat PO Restok
                    </Button>
                  ) : undefined
                }
              />
              {summary.stok_minimum.length === 0 ? (
                <div className="flex flex-1 flex-col items-center justify-center gap-2 px-5 py-10 text-center">
                  <span className="flex size-11 items-center justify-center rounded-full bg-success-tint text-light-success">
                    <MaterialSymbol name="check_circle" filled className="text-headline-md" />
                  </span>
                  <p className="font-title text-title-sm text-deep-navy">Semua stok aman</p>
                  <p className="font-body text-body-sm text-slate-muted">
                    Tidak ada produk yang berada di bawah batas stok minimum.
                  </p>
                </div>
              ) : (
                <ul className="max-h-[22rem] flex-1 divide-y divide-slate-border overflow-y-auto">
                  {summary.stok_minimum.map((item) => (
                    <li
                      key={item.id_item}
                      className="flex items-start justify-between gap-3 px-5 py-3"
                    >
                      <div className="min-w-0">
                        <p className="truncate font-title text-title-sm text-deep-navy">
                          {item.nama_item}
                        </p>
                        <p className="mt-0.5 font-mono text-mono-sm text-accent-blue">
                          {item.kode_barcode}
                        </p>
                        <p className="mt-0.5 font-body text-body-sm text-slate-muted">
                          {item.kategori ?? 'Tanpa kategori'} · Stok{' '}
                          <span className="font-label text-label-md text-deep-navy tabular-nums">
                            {formatNumber(item.stok_sekarang)}
                          </span>{' '}
                          / min{' '}
                          <span className="tabular-nums">{formatNumber(item.stok_minimum)}</span>{' '}
                          {item.satuan}
                        </p>
                      </div>
                      <div className="shrink-0">{lowStockBadge(item)}</div>
                    </li>
                  ))}
                </ul>
              )}
            </Card>
          </div>

          <Card className="overflow-hidden">
            <CardHeader
              title="Aktivitas Transaksi Terkini"
              description="Sepuluh transaksi penjualan dan pembelian terbaru."
              action={
                canOpenTrade ? (
                  <Link
                    to="/jual-beli"
                    className="inline-flex items-center gap-1.5 font-label text-label-md text-accent-blue hover:underline"
                  >
                    Buka Modul Jual Beli
                    <IconArrowRight className="text-title-sm" />
                  </Link>
                ) : undefined
              }
            />
            {summary.aktivitas_terkini.length === 0 ? (
              <div className="flex flex-col items-center gap-2 px-5 py-12 text-center">
                <span className="flex size-11 items-center justify-center rounded-full bg-light-surface-container text-slate-muted">
                  <MaterialSymbol name="history" className="text-headline-md" />
                </span>
                <p className="font-title text-title-sm text-deep-navy">Belum ada aktivitas</p>
                <p className="font-body text-body-sm text-slate-muted">
                  Transaksi penjualan dan pembelian terbaru akan tampil di sini.
                </p>
              </div>
            ) : (
              <TableWrap>
                <Table>
                  <THead>
                    <tr>
                      <TH>Waktu</TH>
                      <TH>No. Faktur</TH>
                      <TH>Jenis</TH>
                      <TH>Pihak Terkait</TH>
                      <TH className="text-right">Nilai Transaksi</TH>
                      <TH>Status</TH>
                    </tr>
                  </THead>
                  <TBody>
                    {summary.aktivitas_terkini.map((activity) => (
                      <ActivityRow
                        key={`${activity.jenis}-${activity.no_referensi}`}
                        activity={activity}
                      />
                    ))}
                  </TBody>
                </Table>
              </TableWrap>
            )}
          </Card>
        </div>
      ) : null}
    </div>
  )
}
