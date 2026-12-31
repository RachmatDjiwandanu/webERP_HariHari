export interface PeriodRange {
  start: string
  end: string
}

export type PeriodPresetKey = 'month' | '7d' | 'today'

export const PERIOD_PRESETS: Array<{ key: PeriodPresetKey; label: string }> = [
  { key: 'month', label: 'Bulan Ini' },
  { key: '7d', label: '7 Hari Terakhir' },
  { key: 'today', label: 'Hari Ini' },
]

const DAY_MS = 86_400_000

export function toLocalDateString(date: Date): string {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

export function parseLocalDate(value: string): Date | null {
  const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value)
  if (!match) return null

  const year = Number(match[1])
  const month = Number(match[2])
  const day = Number(match[3])
  const date = new Date(year, month - 1, day)

  if (date.getFullYear() !== year || date.getMonth() !== month - 1 || date.getDate() !== day) {
    return null
  }

  return date
}

export function todayLocal(): string {
  return toLocalDateString(new Date())
}

export function addDays(value: string, days: number): string {
  const date = parseLocalDate(value)
  if (!date) return value
  date.setDate(date.getDate() + days)
  return toLocalDateString(date)
}

export function presetRange(key: PeriodPresetKey, today = todayLocal()): PeriodRange {
  if (key === 'today') {
    return { start: today, end: today }
  }

  if (key === '7d') {
    return { start: addDays(today, -6), end: today }
  }

  const base = parseLocalDate(today) ?? new Date()
  const firstDay = new Date(base.getFullYear(), base.getMonth(), 1)
  return { start: toLocalDateString(firstDay), end: today }
}

export function detectPreset(range: PeriodRange): PeriodPresetKey | null {
  const today = todayLocal()

  for (const preset of PERIOD_PRESETS) {
    const candidate = presetRange(preset.key, today)
    if (candidate.start === range.start && candidate.end === range.end) {
      return preset.key
    }
  }

  return null
}

export function validatePeriod(range: PeriodRange): string | null {
  if (!range.start || !range.end) {
    return 'Tanggal mulai dan tanggal akhir wajib diisi.'
  }

  const start = parseLocalDate(range.start)
  const end = parseLocalDate(range.end)

  if (!start || !end) {
    return 'Format tanggal tidak valid.'
  }

  if (start.getTime() > end.getTime()) {
    return 'Tanggal akhir harus sama dengan atau setelah tanggal mulai.'
  }

  const spanDays = Math.round((end.getTime() - start.getTime()) / DAY_MS)
  if (spanDays > 731) {
    return 'Rentang tanggal laporan maksimal 2 tahun.'
  }

  return null
}

export function paymentMethodLabel(value: string): string {
  switch (value) {
    case 'tunai':
      return 'Tunai'
    case 'qris':
      return 'QRIS'
    case 'transfer':
      return 'Transfer'
    case 'debit':
      return 'Debit'
    default:
      return value
  }
}

export function saleStatusLabel(value: string): string {
  switch (value) {
    case 'lunas':
      return 'Lunas'
    case 'pending':
      return 'Pending'
    case 'batal':
      return 'Batal'
    default:
      return value
  }
}

export function orderStatusLabel(value: string): string {
  switch (value) {
    case 'pending':
      return 'Pending'
    case 'selesai':
      return 'Selesai'
    case 'batal':
      return 'Batal'
    default:
      return value
  }
}

export function stockStatusLabel(value: string): string {
  switch (value) {
    case 'aman':
      return 'Aman'
    case 'menipis':
      return 'Menipis'
    case 'kritis':
      return 'Kritis'
    case 'habis':
      return 'Habis'
    default:
      return value
  }
}

export function mutationTypeLabel(value: string): string {
  switch (value) {
    case 'masuk':
      return 'Masuk'
    case 'keluar':
      return 'Keluar'
    default:
      return value
  }
}

export function customerTypeLabel(value: string): string {
  switch (value) {
    case 'umum':
      return 'Umum'
    case 'member':
      return 'Member'
    default:
      return value
  }
}

export function discountTypeLabel(value: string): string {
  return value === 'persen' ? 'Persen' : 'Nominal'
}

export function promotionTargetLabel(value: string): string {
  return value === 'member' ? 'Member' : 'Semua Pelanggan'
}

export function activeStatusLabel(value: string): string {
  return value === 'aktif' ? 'Aktif' : 'Nonaktif'
}
