import { useEffect, useRef, useState, type KeyboardEvent } from 'react'
import { useSearchParams } from 'react-router-dom'
import { Alert } from '../../components/ui/Alert'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { MaterialSymbol } from '../../components/ui/icons'
import { PageHeader } from '../../components/ui/PageHeader'
import { getApiErrorMessage } from '../../lib/api'
import { cn } from '../../lib/cn'
import { formatNumber } from '../../lib/formatters'
import { hasRoleAccess } from '../../routes/menu'
import { useAuth } from '../auth/auth-context'
import { inventoryApi } from './api'
import { CategoriesTab } from './CategoriesTab'
import { MutationsTab } from './MutationsTab'
import { ProductsTab } from './ProductsTab'
import { StockReportTab } from './StockReportTab'
import type { InventorySummary } from './types'

type TabKey = 'produk' | 'kategori' | 'masuk' | 'keluar' | 'laporan'

interface InventoryTab {
  key: TabKey
  label: string
  icon: string
}

const TABS: InventoryTab[] = [
  { key: 'produk', label: 'Data Produk', icon: 'inventory_2' },
  { key: 'kategori', label: 'Kategori Produk', icon: 'category' },
  { key: 'masuk', label: 'Barang Masuk', icon: 'move_to_inbox' },
  { key: 'keluar', label: 'Barang Keluar', icon: 'outbox' },
  { key: 'laporan', label: 'Laporan Persediaan', icon: 'bar_chart' },
]

function isTabKey(value: string | null): value is TabKey {
  return value !== null && TABS.some((tab) => tab.key === value)
}

interface SummaryResult {
  key: string
  data: InventorySummary | null
  error: string | null
}

interface SummaryCardProps {
  label: string
  value: number
  caption: string
  icon: string
  iconClassName: string
  valueClassName?: string
}

function SummaryCard({
  label,
  value,
  caption,
  icon,
  iconClassName,
  valueClassName,
}: SummaryCardProps) {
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
          <p
            className={cn(
              'mt-0.5 font-headline text-headline-lg text-deep-navy tabular-nums',
              valueClassName,
            )}
          >
            {formatNumber(value)}
          </p>
          <p className="mt-0.5 font-body text-body-sm text-slate-muted">{caption}</p>
        </div>
      </div>
    </Card>
  )
}

export function InventarisPage() {
  const { user } = useAuth()
  const [searchParams, setSearchParams] = useSearchParams()

  const [refreshKey, setRefreshKey] = useState(0)
  const [summaryReloadKey, setSummaryReloadKey] = useState(0)
  const [summaryResult, setSummaryResult] = useState<SummaryResult | null>(null)
  const tabRefs = useRef<Array<HTMLButtonElement | null>>([])

  const canWrite = hasRoleAccess(user?.role.nama_role, ['Admin', 'Staff Gudang'])
  const tabParam = searchParams.get('tab')
  const activeTab: TabKey = isTabKey(tabParam) ? tabParam : 'produk'

  const summaryKey = `${refreshKey}|${summaryReloadKey}`
  const summaryLoading = summaryResult?.key !== summaryKey
  const summary = summaryResult?.data ?? null
  const summaryError = summaryLoading ? null : (summaryResult?.error ?? null)

  useEffect(() => {
    const controller = new AbortController()
    const key = `${refreshKey}|${summaryReloadKey}`

    inventoryApi
      .summary(controller.signal)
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
  }, [refreshKey, summaryReloadKey])

  function handleTabChange(nextTab: TabKey) {
    setSearchParams(
      (previous) => {
        const params = new URLSearchParams(previous)
        if (nextTab === 'produk') {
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
    let nextIndex: number | null = null

    if (event.key === 'ArrowRight') {
      nextIndex = (index + 1) % TABS.length
    } else if (event.key === 'ArrowLeft') {
      nextIndex = (index - 1 + TABS.length) % TABS.length
    } else if (event.key === 'Home') {
      nextIndex = 0
    } else if (event.key === 'End') {
      nextIndex = TABS.length - 1
    }

    if (nextIndex === null) return

    event.preventDefault()
    handleTabChange(TABS[nextIndex].key)
    tabRefs.current[nextIndex]?.focus()
  }

  function handleInventoryChanged() {
    setRefreshKey((key) => key + 1)
  }

  return (
    <div className="flex flex-col gap-6">
      <PageHeader
        eyebrow="Operasional"
        title="Manajemen Inventaris"
        description="Kelola data produk, kategori, serta mutasi stok barang masuk dan keluar Swalayan Hari Hari."
        actions={
          <Button
            variant="secondary"
            leftIcon={<MaterialSymbol name="refresh" className="text-title-md" />}
            onClick={handleInventoryChanged}
          >
            Muat ulang
          </Button>
        }
      />

      {summaryError && (
        <Alert
          tone="danger"
          title="Gagal memuat ringkasan inventaris"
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
      )}

      {!summary && summaryLoading ? (
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-hidden="true">
          {Array.from({ length: 4 }, (_, index) => (
            <Card key={index} className="animate-pulse p-4">
              <div className="flex items-start gap-4">
                <div className="size-11 shrink-0 rounded bg-light-surface-container" />
                <div className="flex-1 space-y-2">
                  <div className="h-3 w-24 rounded bg-light-surface-container" />
                  <div className="h-7 w-16 rounded bg-light-surface-container" />
                  <div className="h-3 w-32 rounded bg-light-surface-container" />
                </div>
              </div>
            </Card>
          ))}
        </div>
      ) : summary ? (
        <div
          className={cn(
            'grid gap-4 sm:grid-cols-2 xl:grid-cols-4',
            summaryLoading && 'opacity-60 transition-opacity',
          )}
        >
          <SummaryCard
            label="Total Produk"
            value={summary.total_produk}
            caption="Jenis produk terdaftar"
            icon="inventory_2"
            iconClassName="bg-blue-tint text-accent-blue"
          />
          <SummaryCard
            label="Total Stok Tersedia"
            value={summary.total_stok}
            caption="Akumulasi stok seluruh produk"
            icon="inventory"
            iconClassName="bg-success-tint text-light-success"
          />
          <SummaryCard
            label="Stok Menipis"
            value={summary.stok_menipis}
            caption="Stok sama dengan atau di bawah minimum"
            icon="warning"
            iconClassName={
              summary.stok_menipis > 0
                ? 'bg-warning-tint text-light-warning'
                : 'bg-success-tint text-light-success'
            }
            valueClassName={summary.stok_menipis > 0 ? 'text-light-warning' : undefined}
          />
          <SummaryCard
            label="Total Kategori"
            value={summary.total_kategori}
            caption="Kelompok produk"
            icon="category"
            iconClassName="bg-light-surface-container text-deep-navy"
          />
        </div>
      ) : null}

      {!canWrite && (
        <Alert tone="info">
          Anda masuk sebagai {user?.role.nama_role ?? 'pengguna'}. Halaman inventaris hanya dapat
          dilihat; penambahan atau perubahan produk, kategori, dan mutasi stok hanya dapat dilakukan
          oleh Admin dan Staff Gudang.
        </Alert>
      )}

      <div className="flex flex-col gap-4">
        <div className="rounded-md border border-slate-border bg-light-surface p-1 shadow-sm">
          <div
            role="tablist"
            aria-label="Bagian inventaris"
            className="flex items-center gap-1 overflow-x-auto"
          >
            {TABS.map((tab, index) => {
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
          {activeTab === 'produk' && (
            <ProductsTab
              canWrite={canWrite}
              refreshKey={refreshKey}
              onChanged={handleInventoryChanged}
            />
          )}
          {activeTab === 'kategori' && (
            <CategoriesTab
              canWrite={canWrite}
              refreshKey={refreshKey}
              onChanged={handleInventoryChanged}
            />
          )}
          {activeTab === 'masuk' && (
            <MutationsTab
              key="masuk"
              kind="masuk"
              canWrite={canWrite}
              refreshKey={refreshKey}
              onChanged={handleInventoryChanged}
            />
          )}
          {activeTab === 'keluar' && (
            <MutationsTab
              key="keluar"
              kind="keluar"
              canWrite={canWrite}
              refreshKey={refreshKey}
              onChanged={handleInventoryChanged}
            />
          )}
          {activeTab === 'laporan' && <StockReportTab refreshKey={refreshKey} />}
        </div>
      </div>
    </div>
  )
}
