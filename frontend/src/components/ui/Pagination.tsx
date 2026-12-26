import { cn } from '../../lib/cn'
import { formatNumber } from '../../lib/formatters'
import { IconChevronLeft, IconChevronRight } from './icons'

export interface PaginationMeta {
  current_page: number
  last_page: number
  per_page: number
  total: number
}

interface PaginationProps {
  meta: PaginationMeta | null
  onPageChange: (page: number) => void
  disabled?: boolean
  className?: string
}

type PageItem = number | 'ellipsis-start' | 'ellipsis-end'

function buildPageItems(current: number, last: number): PageItem[] {
  if (last <= 7) {
    return Array.from({ length: last }, (_, index) => index + 1)
  }

  const pages = new Set<number>([1, last])
  for (let page = current - 1; page <= current + 1; page += 1) {
    if (page > 1 && page < last) pages.add(page)
  }

  const sorted = [...pages].sort((a, b) => a - b)
  const items: PageItem[] = []
  let previous = 0

  for (const page of sorted) {
    if (previous !== 0 && page - previous > 1) {
      items.push(previous === 1 ? 'ellipsis-start' : 'ellipsis-end')
    }
    items.push(page)
    previous = page
  }

  return items
}

const stepButtonClasses =
  'inline-flex size-8 items-center justify-center rounded border border-slate-border bg-light-surface text-slate-muted transition-colors hover:bg-light-surface-container hover:text-deep-navy disabled:cursor-not-allowed disabled:opacity-50'

export function Pagination({ meta, onPageChange, disabled = false, className }: PaginationProps) {
  if (!meta || meta.total === 0 || meta.last_page <= 1) {
    if (!meta || meta.total === 0) return null
    return (
      <div
        className={cn(
          'flex flex-wrap items-center justify-between gap-3 border-t border-slate-border px-5 py-3.5 font-body text-body-sm text-slate-muted',
          className,
        )}
      >
        <p className="tabular-nums">
          Menampilkan {formatNumber(meta.total)} dari {formatNumber(meta.total)} data
        </p>
      </div>
    )
  }

  const current = Math.min(Math.max(meta.current_page, 1), meta.last_page)
  const from = (current - 1) * meta.per_page + 1
  const to = Math.min(current * meta.per_page, meta.total)
  const items = buildPageItems(current, meta.last_page)

  return (
    <nav
      aria-label="Navigasi halaman"
      className={cn(
        'flex flex-wrap items-center justify-between gap-3 border-t border-slate-border px-5 py-3.5',
        className,
      )}
    >
      <p className="font-body text-body-sm text-slate-muted tabular-nums">
        Menampilkan{' '}
        <span className="font-label text-label-md text-deep-navy">{formatNumber(from)}</span>–
        <span className="font-label text-label-md text-deep-navy">{formatNumber(to)}</span> dari{' '}
        <span className="font-label text-label-md text-deep-navy">{formatNumber(meta.total)}</span>{' '}
        data
      </p>

      <div className="flex items-center gap-1.5">
        <button
          type="button"
          onClick={() => onPageChange(current - 1)}
          disabled={disabled || current <= 1}
          aria-label="Halaman sebelumnya"
          className={stepButtonClasses}
        >
          <IconChevronLeft className="text-title-sm" />
        </button>

        <div className="flex items-center gap-1">
          {items.map((item) =>
            typeof item === 'number' ? (
              <button
                key={item}
                type="button"
                onClick={() => onPageChange(item)}
                disabled={disabled}
                aria-current={item === current ? 'page' : undefined}
                aria-label={`Halaman ${item}`}
                className={cn(
                  'inline-flex size-8 items-center justify-center rounded border font-label text-label-md tabular-nums transition-colors disabled:cursor-not-allowed disabled:opacity-60',
                  item === current
                    ? 'border-transparent bg-light-primary text-light-on-primary'
                    : 'border-slate-border bg-light-surface text-deep-navy hover:bg-light-surface-container',
                )}
              >
                {item}
              </button>
            ) : (
              <span
                key={item}
                aria-hidden="true"
                className="inline-flex h-8 w-6 items-center justify-center font-body text-body-sm text-slate-muted"
              >
                …
              </span>
            ),
          )}
        </div>

        <button
          type="button"
          onClick={() => onPageChange(current + 1)}
          disabled={disabled || current >= meta.last_page}
          aria-label="Halaman berikutnya"
          className={stepButtonClasses}
        >
          <IconChevronRight className="text-title-sm" />
        </button>
      </div>
    </nav>
  )
}
