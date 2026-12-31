import { formatRupiah } from '../../lib/formatters'

export interface TrendBarPoint {
  key: string
  label: string
  penjualan: number
  pembelian: number
}

interface TrendBarChartProps {
  points: TrendBarPoint[]
  emptyMessage?: string
}

function barHeight(value: number, max: number): string {
  if (value <= 0 || max <= 0) return '0%'
  return `${Math.max((value / max) * 100, 2)}%`
}

export function TrendBarChart({
  points,
  emptyMessage = 'Belum ada data tren pada periode ini.',
}: TrendBarChartProps) {
  if (points.length === 0) {
    return (
      <div className="flex h-56 items-center justify-center font-body text-body-sm text-slate-muted">
        {emptyMessage}
      </div>
    )
  }

  const maxValue = points.reduce((max, point) => Math.max(max, point.penjualan, point.pembelian), 0)
  const labelStep = Math.max(1, Math.ceil(points.length / 8))

  return (
    <div className="flex flex-col gap-3">
      <div className="flex flex-wrap items-center gap-4 font-label text-label-md text-slate-muted">
        <span className="inline-flex items-center gap-1.5">
          <span aria-hidden="true" className="size-2.5 rounded-sm bg-accent-blue" />
          Penjualan
        </span>
        <span className="inline-flex items-center gap-1.5">
          <span aria-hidden="true" className="size-2.5 rounded-sm bg-light-success" />
          Pembelian
        </span>
      </div>

      <div
        role="img"
        aria-label="Grafik batang perbandingan penjualan dan pembelian"
        className="overflow-x-auto pb-1"
      >
        <div className="flex min-w-[320px] items-stretch gap-1 sm:gap-1.5">
          {points.map((point, index) => {
            const showLabel =
              points.length <= 12 ||
              index === 0 ||
              index === points.length - 1 ||
              index % labelStep === 0

            return (
              <div
                key={point.key}
                title={`${point.label} — Penjualan ${formatRupiah(point.penjualan)}, Pembelian ${formatRupiah(point.pembelian)}`}
                className="group flex min-w-0 flex-1 flex-col gap-1.5"
              >
                <div className="flex h-44 items-end justify-center gap-0.5">
                  <div
                    className="w-full max-w-3.5 rounded-t-sm bg-accent-blue transition-opacity group-hover:opacity-80"
                    style={{ height: barHeight(point.penjualan, maxValue) }}
                  />
                  <div
                    className="w-full max-w-3.5 rounded-t-sm bg-light-success transition-opacity group-hover:opacity-80"
                    style={{ height: barHeight(point.pembelian, maxValue) }}
                  />
                </div>
                <div className="h-4 truncate text-center font-label text-[10px] leading-4 text-slate-muted tabular-nums">
                  {showLabel ? point.label : ''}
                </div>
              </div>
            )
          })}
        </div>
      </div>
    </div>
  )
}
