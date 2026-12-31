import { useEffect, useRef, useState, type KeyboardEvent } from 'react'
import { useSearchParams } from 'react-router-dom'
import { Alert } from '../../components/ui/Alert'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { MaterialSymbol } from '../../components/ui/icons'
import { Input } from '../../components/ui/Input'
import { PageHeader } from '../../components/ui/PageHeader'
import { getApiErrorMessage } from '../../lib/api'
import { cn } from '../../lib/cn'
import { formatDate, formatNumber, formatRupiah } from '../../lib/formatters'
import { useAuth } from '../auth/auth-context'
import type { DashboardSummary } from '../dashboard/types'
import { reportApi } from './api'
import { BestSellersTab } from './BestSellersTab'
import { CustomersTab } from './CustomersTab'
import { InventoryTab } from './InventoryTab'
import { OverviewTab } from './OverviewTab'
import { PromotionsTab } from './PromotionsTab'
import { PurchasesTab } from './PurchasesTab'
import {
  PERIOD_PRESETS,
  detectPreset,
  presetRange,
  validatePeriod,
  type PeriodPresetKey,
} from './report-utils'
import type { AppliedReportFilter } from './report-hooks'
import { getVisibleReportTabs, isReportTabKey, type ReportTabKey } from './report-config'
import { ReportKpiCard } from './ReportShared'
import { SalesTab } from './SalesTab'
import { StockMutationsTab } from './StockMutationsTab'

interface KpiResult {
  key: string
  data: DashboardSummary | null
  error: string | null
}

const initialRange = presetRange('month')

export function LaporanPage() {
  const { user } = useAuth()
  const [searchParams, setSearchParams] = useSearchParams()
  const tabRefs = useRef<Array<HTMLButtonElement | null>>([])

  const visibleTabs = getVisibleReportTabs(user?.role.nama_role)
  const defaultTabKey = visibleTabs[0]?.key ?? 'ringkasan'
  const tabParam = searchParams.get('tab')
  const activeTab: ReportTabKey =
    isReportTabKey(tabParam) && visibleTabs.some((tab) => tab.key === tabParam)
      ? tabParam
      : defaultTabKey

  const [draftStart, setDraftStart] = useState(initialRange.start)
  const [draftEnd, setDraftEnd] = useState(initialRange.end)
  const [filterError, setFilterError] = useState<string | null>(null)
  const [applied, setApplied] = useState<AppliedReportFilter>({
    start_date: initialRange.start,
    end_date: initialRange.end,
    key: 0,
  })

  const [kpiReloadKey, setKpiReloadKey] = useState(0)
  const [kpiResult, setKpiResult] = useState<KpiResult | null>(null)

  const kpiKey = `${applied.start_date}|${applied.end_date}|${applied.key}|${kpiReloadKey}`
  const kpiLoading = kpiResult?.key !== kpiKey
  const kpiSummary = kpiResult?.data ?? null
  const kpiError = kpiLoading ? null : (kpiResult?.error ?? null)

  useEffect(() => {
    const controller = new AbortController()
    const key = `${applied.start_date}|${applied.end_date}|${applied.key}|${kpiReloadKey}`

    reportApi
      .globalSummary(
        { start_date: applied.start_date, end_date: applied.end_date },
        controller.signal,
      )
      .then((response) => {
        if (controller.signal.aborted) return
        setKpiResult({ key, data: response.data.data, error: null })
      })
      .catch((error: unknown) => {
        if (controller.signal.aborted) return
        setKpiResult((previous) => ({
          key,
          data: previous?.data ?? null,
          error: getApiErrorMessage(error),
        }))
      })

    return () => controller.abort()
  }, [applied.start_date, applied.end_date, applied.key, kpiReloadKey])

  const activePreset = detectPreset({ start: draftStart, end: draftEnd })
  const isPrivilegedRole = visibleTabs.some((tab) => tab.key === 'ringkasan')

  function handleTabChange(nextTab: ReportTabKey) {
    setSearchParams(
      (previous) => {
        const params = new URLSearchParams(previous)
        if (nextTab === defaultTabKey) {
          params.delete('tab')
        } else {
          params.set('tab', nextTab)
        }
        return params
      },
      { replace: true },
    )
  }

  function handleTabKeyDown(event: KeyboardEvent<HTMLButtonElement>, index: number) {
    if (visibleTabs.length === 0) return

    let nextIndex: number | null = null

    if (event.key === 'ArrowRight') {
      nextIndex = (index + 1) % visibleTabs.length
    } else if (event.key === 'ArrowLeft') {
      nextIndex = (index - 1 + visibleTabs.length) % visibleTabs.length
    } else if (event.key === 'Home') {
      nextIndex = 0
    } else if (event.key === 'End') {
      nextIndex = visibleTabs.length - 1
    }

    if (nextIndex === null) return

    event.preventDefault()
    handleTabChange(visibleTabs[nextIndex].key)
    tabRefs.current[nextIndex]?.focus()
  }

  function applyRange(nextStart: string, nextEnd: string) {
    const validation = validatePeriod({ start: nextStart, end: nextEnd })
    if (validation) {
      setFilterError(validation)
      return
    }

    setFilterError(null)
    setDraftStart(nextStart)
    setDraftEnd(nextEnd)
    setApplied((previous) => ({
      start_date: nextStart,
      end_date: nextEnd,
      key: previous.key + 1,
    }))
  }

  function handlePresetClick(key: PeriodPresetKey) {
    const range = presetRange(key)
    applyRange(range.start, range.end)
  }

  function handleReload() {
    setApplied((previous) => ({ ...previous, key: previous.key + 1 }))
  }

  const kpi = kpiSummary?.kpi

  return (
    <div className="flex flex-col gap-6">
      <PageHeader
        eyebrow="Analitik"
        title="Laporan Operasional"
        description="Analisis penjualan, pembelian, persediaan, dan pelanggan lintas modul Swalayan Hari Hari secara read-only."
        actions={
          <Button
            variant="secondary"
            leftIcon={<MaterialSymbol name="refresh" className="text-title-md" />}
            loading={kpiLoading && kpiSummary !== null}
            onClick={handleReload}
          >
            Muat ulang
          </Button>
        }
      />

      <Card className="p-4">
        <div className="flex flex-wrap items-end gap-3">
          <div className="flex flex-col gap-1.5">
            <span className="font-label text-label-md text-deep-navy">Periode</span>
            <div
              role="group"
              aria-label="Preset periode laporan"
              className="inline-flex flex-wrap rounded border border-slate-border bg-light-surface-container-low p-0.5"
            >
              {PERIOD_PRESETS.map((preset) => {
                const active = activePreset === preset.key
                return (
                  <button
                    key={preset.key}
                    type="button"
                    aria-pressed={active}
                    onClick={() => handlePresetClick(preset.key)}
                    className={cn(
                      'inline-flex h-7 items-center rounded-sm px-3 font-label text-label-md transition-colors focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:outline-none',
                      active
                        ? 'bg-light-primary text-light-on-primary'
                        : 'text-slate-muted hover:text-deep-navy',
                    )}
                  >
                    {preset.label}
                  </button>
                )
              })}
            </div>
          </div>

          <Input
            label="Mulai"
            type="date"
            value={draftStart}
            onChange={(event) => {
              setDraftStart(event.target.value)
              setFilterError(null)
            }}
            containerClassName="w-full sm:w-40"
          />
          <Input
            label="Akhir"
            type="date"
            value={draftEnd}
            onChange={(event) => {
              setDraftEnd(event.target.value)
              setFilterError(null)
            }}
            containerClassName="w-full sm:w-40"
          />
          <Button
            leftIcon={<MaterialSymbol name="filter_alt" className="text-title-md" />}
            onClick={() => applyRange(draftStart, draftEnd)}
          >
            Terapkan Filter
          </Button>

          <p className="ml-auto pb-2 font-body text-body-sm text-slate-muted">
            Periode aktif:{' '}
            <span className="font-label text-label-md text-deep-navy tabular-nums">
              {formatDate(applied.start_date)} – {formatDate(applied.end_date)}
            </span>
          </p>
        </div>

        {filterError && (
          <Alert tone="warning" title="Filter periode tidak valid" className="mt-3">
            {filterError}
          </Alert>
        )}
      </Card>

      {kpiError && (
        <Alert
          tone="danger"
          title="Gagal memuat KPI ringkasan"
          action={
            <Button size="sm" variant="secondary" onClick={() => setKpiReloadKey((key) => key + 1)}>
              Coba lagi
            </Button>
          }
        >
          {kpiError}
        </Alert>
      )}

      {!kpi && kpiLoading ? (
        <div aria-hidden="true" className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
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
      ) : kpi ? (
        <div
          className={cn(
            'grid gap-4 sm:grid-cols-2 xl:grid-cols-4',
            kpiLoading && 'opacity-60 transition-opacity',
          )}
        >
          <ReportKpiCard
            label="Total Penjualan"
            value={formatRupiah(kpi.penjualan.total)}
            caption={`${formatNumber(kpi.penjualan.jumlah_transaksi)} transaksi lunas`}
            icon="payments"
            iconClassName="bg-blue-tint text-accent-blue"
          />
          <ReportKpiCard
            label="Total Pembelian"
            value={formatRupiah(kpi.pembelian.total)}
            caption={`${formatNumber(kpi.pembelian.jumlah_po)} PO · ${formatNumber(kpi.pembelian.po_aktif)} PO aktif`}
            icon="local_shipping"
            iconClassName="bg-success-tint text-light-success"
          />
          <ReportKpiCard
            label="Total Stok Tersedia"
            value={formatNumber(kpi.stok.total_unit)}
            caption={`${formatNumber(kpi.stok.total_produk)} SKU · ${formatRupiah(kpi.stok.nilai_persediaan)}`}
            icon="inventory_2"
            iconClassName="bg-light-surface-container text-deep-navy"
          />
          <ReportKpiCard
            label="Total Transaksi"
            value={formatNumber(kpi.penjualan.jumlah_transaksi)}
            caption={`${formatNumber(kpi.stok_minimum.total)} SKU perlu restok`}
            icon="receipt_long"
            iconClassName="bg-warning-tint text-light-warning"
          />
        </div>
      ) : null}

      {!isPrivilegedRole && (
        <Alert tone="info">
          Anda masuk sebagai {user?.role.nama_role ?? 'pengguna'}. Daftar laporan yang dapat diakses
          mengikuti peran Anda; laporan lain hanya tersedia untuk Admin dan Manajer.
        </Alert>
      )}

      {visibleTabs.length === 0 ? (
        <Alert tone="warning" title="Tidak ada laporan yang dapat diakses">
          Peran Anda tidak memiliki akses ke laporan operasional.
        </Alert>
      ) : (
        <div className="flex flex-col gap-4">
          <div className="rounded-md border border-slate-border bg-light-surface p-1 shadow-sm">
            <div
              role="tablist"
              aria-label="Jenis laporan operasional"
              className="flex items-center gap-1 overflow-x-auto"
            >
              {visibleTabs.map((tab, index) => {
                const active = tab.key === activeTab

                return (
                  <button
                    key={tab.key}
                    ref={(element) => {
                      tabRefs.current[index] = element
                    }}
                    id={`tab-${tab.key}`}
                    type="button"
                    role="tab"
                    aria-selected={active}
                    aria-controls={`tabpanel-${tab.key}`}
                    tabIndex={active ? 0 : -1}
                    onClick={() => handleTabChange(tab.key)}
                    onKeyDown={(event) => handleTabKeyDown(event, index)}
                    className={cn(
                      'inline-flex h-9 shrink-0 items-center gap-2 rounded px-3 font-label text-label-md whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:ring-offset-1 focus-visible:outline-none',
                      active
                        ? 'bg-light-primary text-light-on-primary'
                        : 'text-slate-muted hover:bg-light-surface-container hover:text-deep-navy',
                    )}
                  >
                    <MaterialSymbol name={tab.icon} className="text-title-md" />
                    {tab.label}
                  </button>
                )
              })}
            </div>
          </div>

          <div
            id={`tabpanel-${activeTab}`}
            role="tabpanel"
            aria-labelledby={`tab-${activeTab}`}
            className="min-w-0"
          >
            {activeTab === 'ringkasan' && (
              <OverviewTab applied={applied} tabs={visibleTabs} onOpenTab={handleTabChange} />
            )}
            {activeTab === 'penjualan' && <SalesTab applied={applied} />}
            {activeTab === 'pembelian' && <PurchasesTab applied={applied} />}
            {activeTab === 'stok' && <InventoryTab applied={applied} />}
            {activeTab === 'mutasi' && <StockMutationsTab applied={applied} />}
            {activeTab === 'terlaris' && <BestSellersTab applied={applied} />}
            {activeTab === 'pelanggan' && <CustomersTab applied={applied} />}
            {activeTab === 'promosi' && <PromotionsTab applied={applied} />}
          </div>
        </div>
      )}
    </div>
  )
}
