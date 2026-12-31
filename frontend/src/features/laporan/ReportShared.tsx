import type { ReactNode } from 'react'
import { Alert } from '../../components/ui/Alert'
import { Badge, type BadgeTone } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { IconClose, IconDownload, IconSearch, MaterialSymbol } from '../../components/ui/icons'
import { Input } from '../../components/ui/Input'
import { Pagination, type PaginationMeta } from '../../components/ui/Pagination'
import { Spinner } from '../../components/ui/Spinner'
import { TH } from '../../components/ui/Table'
import { cn } from '../../lib/cn'
import { formatNumber } from '../../lib/formatters'
import {
  activeStatusLabel,
  customerTypeLabel,
  mutationTypeLabel,
  orderStatusLabel,
  paymentMethodLabel,
  saleStatusLabel,
  stockStatusLabel,
} from './report-utils'
import type { SortDir } from './types'

function saleStatusTone(status: string): BadgeTone {
  if (status === 'lunas') return 'success'
  if (status === 'pending') return 'warning'
  if (status === 'batal') return 'danger'
  return 'neutral'
}

export function SaleStatusBadge({ status }: { status: string }) {
  return (
    <Badge tone={saleStatusTone(status)} dot>
      {saleStatusLabel(status)}
    </Badge>
  )
}

export function OrderStatusBadge({ status }: { status: string }) {
  const tone: BadgeTone =
    status === 'selesai'
      ? 'success'
      : status === 'pending'
        ? 'warning'
        : status === 'batal'
          ? 'danger'
          : 'neutral'

  return (
    <Badge tone={tone} dot>
      {orderStatusLabel(status)}
    </Badge>
  )
}

export function StockStatusReportBadge({ status }: { status: string }) {
  const tone: BadgeTone =
    status === 'aman'
      ? 'success'
      : status === 'menipis'
        ? 'warning'
        : status === 'kritis' || status === 'habis'
          ? 'danger'
          : 'neutral'

  return (
    <Badge tone={tone} dot>
      {stockStatusLabel(status)}
    </Badge>
  )
}

export function MutationTypeBadge({ type }: { type: string }) {
  const incoming = type === 'masuk'
  return (
    <Badge tone={incoming ? 'success' : 'danger'} dot>
      {mutationTypeLabel(type)}
    </Badge>
  )
}

export function ActiveStatusBadge({ status }: { status: string }) {
  return (
    <Badge tone={status === 'aktif' ? 'success' : 'neutral'} dot>
      {activeStatusLabel(status)}
    </Badge>
  )
}

export function CustomerTypeBadge({ type }: { type: string }) {
  return <Badge tone={type === 'member' ? 'brand' : 'neutral'}>{customerTypeLabel(type)}</Badge>
}

export function PaymentMethodBadge({ method }: { method: string }) {
  return <Badge tone="neutral">{paymentMethodLabel(method)}</Badge>
}

interface ReportSearchInputProps {
  value: string
  onChange: (value: string) => void
  placeholder: string
  ariaLabel: string
}

export function ReportSearchInput({
  value,
  onChange,
  placeholder,
  ariaLabel,
}: ReportSearchInputProps) {
  return (
    <Input
      aria-label={ariaLabel}
      placeholder={placeholder}
      value={value}
      onChange={(event) => onChange(event.target.value)}
      leading={<IconSearch className="text-title-md" />}
      trailing={
        value !== '' ? (
          <button
            type="button"
            onClick={() => onChange('')}
            aria-label="Hapus pencarian"
            className="inline-flex size-7 items-center justify-center rounded text-slate-muted transition-colors hover:bg-light-surface-container hover:text-deep-navy"
          >
            <IconClose className="text-title-md" />
          </button>
        ) : undefined
      }
      containerClassName="min-w-[220px] flex-1 sm:max-w-sm"
    />
  )
}

interface SortableTHProps {
  label: string
  column: string
  sortBy: string
  sortDir: SortDir
  onSort: (column: string) => void
  align?: 'left' | 'right'
  className?: string
}

export function SortableTH({
  label,
  column,
  sortBy,
  sortDir,
  onSort,
  align = 'left',
  className,
}: SortableTHProps) {
  const active = sortBy === column
  const icon = active ? (sortDir === 'asc' ? 'arrow_upward' : 'arrow_downward') : 'unfold_more'

  return (
    <TH
      aria-sort={active ? (sortDir === 'asc' ? 'ascending' : 'descending') : 'none'}
      className={cn(align === 'right' && 'text-right', className)}
    >
      <button
        type="button"
        onClick={() => onSort(column)}
        className={cn(
          'inline-flex items-center gap-1 font-label text-label-md transition-colors hover:text-deep-navy',
          active ? 'text-deep-navy' : 'text-slate-muted',
          align === 'right' && 'flex-row-reverse',
        )}
      >
        {label}
        <MaterialSymbol name={icon} className={cn('text-title-sm', !active && 'opacity-50')} />
      </button>
    </TH>
  )
}

export type SummaryStatTone = 'default' | 'success' | 'warning' | 'danger' | 'info'

export interface SummaryStat {
  label: string
  value: string
  hint?: string
  tone?: SummaryStatTone
}

const statToneClasses: Record<SummaryStatTone, string> = {
  default: 'border-slate-border bg-light-surface-container-low text-deep-navy',
  success: 'border-light-success/25 bg-success-tint text-light-success',
  warning: 'border-light-warning/25 bg-warning-tint text-light-warning',
  danger: 'border-light-error/25 bg-error-tint text-light-error',
  info: 'border-accent-blue/20 bg-blue-tint text-accent-blue',
}

export function ReportSummaryStrip({ stats }: { stats: SummaryStat[] }) {
  const gridClass =
    stats.length === 3
      ? 'sm:grid-cols-3'
      : stats.length >= 5
        ? 'sm:grid-cols-2 lg:grid-cols-5'
        : 'sm:grid-cols-2 lg:grid-cols-4'

  return (
    <dl className={cn('grid gap-3', gridClass)}>
      {stats.map((stat) => {
        const tone = stat.tone ?? 'default'
        return (
          <div key={stat.label} className={cn('rounded border p-4', statToneClasses[tone])}>
            <dt className="font-label text-label-md opacity-90">{stat.label}</dt>
            <dd className="mt-1 font-headline text-headline-md break-words tabular-nums">
              {stat.value}
            </dd>
            {stat.hint && (
              <p className="mt-1 font-body text-body-sm text-slate-muted">{stat.hint}</p>
            )}
          </div>
        )
      })}
    </dl>
  )
}

interface ReportEmptyStateProps {
  icon: string
  title: string
  description: string
  action?: ReactNode
}

export function ReportEmptyState({ icon, title, description, action }: ReportEmptyStateProps) {
  return (
    <div className="flex flex-col items-center px-5 py-14 text-center">
      <span className="flex size-12 items-center justify-center rounded-full bg-light-surface-container text-slate-muted">
        <MaterialSymbol name={icon} className="text-headline-md" />
      </span>
      <p className="mt-3 font-title text-title-md text-deep-navy">{title}</p>
      <p className="mt-1 max-w-md font-body text-body-sm text-slate-muted">{description}</p>
      {action && <div className="mt-4">{action}</div>}
    </div>
  )
}

export function ReportLoading({ label }: { label: string }) {
  return (
    <div className="flex items-center justify-center gap-2.5 px-5 py-16 font-body text-body-sm text-slate-muted">
      <Spinner className="size-4 text-accent-blue" />
      {label}
    </div>
  )
}

interface ReportLoadErrorProps {
  title: string
  message: string
  onRetry: () => void
}

export function ReportLoadError({ title, message, onRetry }: ReportLoadErrorProps) {
  return (
    <div className="p-5">
      <Alert
        tone="danger"
        title={title}
        action={
          <Button size="sm" variant="secondary" onClick={onRetry}>
            Coba lagi
          </Button>
        }
      >
        {message}
      </Alert>
    </div>
  )
}

export interface ActiveFilterTag {
  label: string
  value: string
}

interface ReportToolbarProps {
  searchValue: string
  onSearchChange: (value: string) => void
  searchPlaceholder: string
  searchAriaLabel: string
  filters?: ReactNode
  totalLabel: string
  totalValue?: number
  previewDisabled?: boolean
  onPreview: () => void
  exporting: boolean
  onExport: () => void
  activeFilters?: ActiveFilterTag[]
  onResetFilters?: () => void
}

export function ReportToolbar({
  searchValue,
  onSearchChange,
  searchPlaceholder,
  searchAriaLabel,
  filters,
  totalLabel,
  totalValue,
  previewDisabled = false,
  onPreview,
  exporting,
  onExport,
  activeFilters = [],
  onResetFilters,
}: ReportToolbarProps) {
  return (
    <div className="flex flex-col gap-3 border-b border-slate-border px-5 py-4">
      <div className="flex flex-wrap items-end justify-between gap-3">
        <div className="flex flex-1 flex-wrap items-end gap-3">
          <ReportSearchInput
            value={searchValue}
            onChange={onSearchChange}
            placeholder={searchPlaceholder}
            ariaLabel={searchAriaLabel}
          />
          {filters}
        </div>

        <div className="flex flex-wrap items-center gap-3">
          {typeof totalValue === 'number' && (
            <p className="font-body text-body-sm text-slate-muted">
              Total{' '}
              <span className="font-label text-label-md text-deep-navy tabular-nums">
                {formatNumber(totalValue)}
              </span>{' '}
              {totalLabel}
            </p>
          )}
          <Button
            variant="secondary"
            leftIcon={<MaterialSymbol name="visibility" className="text-title-md" />}
            onClick={onPreview}
            disabled={previewDisabled}
          >
            Preview
          </Button>
          <Button
            variant="secondary"
            leftIcon={<IconDownload className="text-title-md" />}
            loading={exporting}
            onClick={onExport}
          >
            Export CSV
          </Button>
        </div>
      </div>

      {activeFilters.length > 0 && (
        <div className="flex flex-wrap items-center gap-2">
          <span className="font-body text-body-sm text-slate-muted">Filter aktif:</span>
          {activeFilters.map((filter) => (
            <Badge key={filter.label} tone="brand">
              {filter.label}: {filter.value}
            </Badge>
          ))}
          {onResetFilters && (
            <button
              type="button"
              onClick={onResetFilters}
              className="font-label text-label-md text-accent-blue underline-offset-2 hover:underline"
            >
              Reset filter
            </button>
          )}
        </div>
      )}
    </div>
  )
}

interface ReportTableSectionProps {
  loading: boolean
  hasRows: boolean
  error: string | null
  loadingLabel: string
  errorTitle: string
  onRetry: () => void
  emptyIcon: string
  emptyTitle: string
  emptyDescription: string
  hasFilter: boolean
  onResetFilters: () => void
  meta: PaginationMeta | null
  onPageChange: (page: number) => void
  children: ReactNode
}

export function ReportTableSection({
  loading,
  hasRows,
  error,
  loadingLabel,
  errorTitle,
  onRetry,
  emptyIcon,
  emptyTitle,
  emptyDescription,
  hasFilter,
  onResetFilters,
  meta,
  onPageChange,
  children,
}: ReportTableSectionProps) {
  if (loading && !hasRows) {
    return <ReportLoading label={loadingLabel} />
  }

  if (error) {
    return <ReportLoadError title={errorTitle} message={error} onRetry={onRetry} />
  }

  if (!hasRows) {
    return (
      <ReportEmptyState
        icon={emptyIcon}
        title={hasFilter ? 'Data tidak ditemukan' : emptyTitle}
        description={
          hasFilter
            ? 'Tidak ada data yang sesuai dengan filter atau kata kunci yang dipilih.'
            : emptyDescription
        }
        action={
          hasFilter ? (
            <Button variant="secondary" size="sm" onClick={onResetFilters}>
              Reset filter
            </Button>
          ) : undefined
        }
      />
    )
  }

  return (
    <div className={loading ? 'opacity-60 transition-opacity' : 'transition-opacity'}>
      {children}
      <Pagination meta={meta} onPageChange={onPageChange} disabled={loading} />
    </div>
  )
}

export interface ReportKpiCardProps {
  label: string
  value: string
  caption: string
  icon: string
  iconClassName: string
}

export function ReportKpiCard({ label, value, caption, icon, iconClassName }: ReportKpiCardProps) {
  return (
    <div className="rounded-md border border-slate-border bg-light-surface p-4 shadow-sm">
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
        </div>
      </div>
    </div>
  )
}
