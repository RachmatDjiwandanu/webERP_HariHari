type DateInput = Date | string | null | undefined

function toNumber(value: number | string | null | undefined): number {
  if (typeof value === 'number') return Number.isFinite(value) ? value : 0
  if (typeof value === 'string' && value.trim() !== '') {
    const parsed = Number(value)
    return Number.isFinite(parsed) ? parsed : 0
  }
  return 0
}

function numberFormatter(decimals: number): Intl.NumberFormat {
  return new Intl.NumberFormat('id-ID', {
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals,
  })
}

/** Format a number with Indonesian thousand separators, e.g. 12500 -> "12.500". */
export function formatNumber(value: number | string | null | undefined, decimals = 0): string {
  return numberFormatter(decimals).format(toNumber(value))
}

/** Format a number as Rupiah, e.g. 15000 -> "Rp 15.000". */
export function formatRupiah(
  value: number | string | null | undefined,
  options: { decimals?: number } = {},
): string {
  const numeric = toNumber(value)
  const decimals = options.decimals ?? 0
  const formatted = numberFormatter(decimals).format(Math.abs(numeric))
  return `${numeric < 0 ? '-' : ''}Rp ${formatted}`
}

function parseDateValue(value: DateInput): Date | null {
  if (value instanceof Date) {
    return Number.isNaN(value.getTime()) ? null : value
  }
  if (typeof value !== 'string') return null

  const trimmed = value.trim()
  if (trimmed === '') return null

  // Treat plain dates (YYYY-MM-DD) as local calendar dates so the weekday/day never shifts.
  const dateOnly = /^(\d{4})-(\d{2})-(\d{2})$/.exec(trimmed)
  if (dateOnly) {
    const year = Number(dateOnly[1])
    const month = Number(dateOnly[2])
    const day = Number(dateOnly[3])
    const local = new Date(year, month - 1, day)
    return Number.isNaN(local.getTime()) ? null : local
  }

  const parsed = new Date(trimmed)
  return Number.isNaN(parsed.getTime()) ? null : parsed
}

const shortDateFormatter = new Intl.DateTimeFormat('id-ID', {
  day: '2-digit',
  month: 'short',
  year: 'numeric',
})

const longDateFormatter = new Intl.DateTimeFormat('id-ID', {
  weekday: 'long',
  day: 'numeric',
  month: 'long',
  year: 'numeric',
})

const monthYearFormatter = new Intl.DateTimeFormat('id-ID', {
  month: 'short',
  year: 'numeric',
})

const dateTimeFormatter = new Intl.DateTimeFormat('id-ID', {
  day: '2-digit',
  month: 'short',
  year: 'numeric',
  hour: '2-digit',
  minute: '2-digit',
})

/** Format a date as "22 Des 2026". */
export function formatDate(value: DateInput, fallback = '-'): string {
  const date = parseDateValue(value)
  return date ? shortDateFormatter.format(date) : fallback
}

/** Format a date as "Selasa, 22 Desember 2026". */
export function formatDateLong(value: DateInput, fallback = '-'): string {
  const date = parseDateValue(value)
  return date ? longDateFormatter.format(date) : fallback
}

/** Format a date as "Des 2026". */
export function formatMonthYear(value: DateInput, fallback = '-'): string {
  const date = parseDateValue(value)
  return date ? monthYearFormatter.format(date).replace(/\./g, '') : fallback
}

/** Format a date and time as "22 Des 2026, 08.30". */
export function formatDateTime(value: DateInput, fallback = '-'): string {
  const date = parseDateValue(value)
  return date ? dateTimeFormatter.format(date) : fallback
}

/** Build up to two uppercase initials from a display name. */
export function initials(name: string): string {
  const letters = name
    .trim()
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0]?.toUpperCase() ?? '')
    .join('')

  return letters || '?'
}
