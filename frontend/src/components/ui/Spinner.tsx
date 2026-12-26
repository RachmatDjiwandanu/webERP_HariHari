import { cn } from '../../lib/cn'
import { IconStorefront } from './icons'

interface SpinnerProps {
  className?: string
  label?: string
}

export function Spinner({ className, label }: SpinnerProps) {
  return (
    <span className="inline-flex items-center gap-2" role="status">
      <svg
        viewBox="0 0 24 24"
        fill="none"
        aria-hidden="true"
        className={cn('size-5 animate-spin text-current', className)}
      >
        <circle cx="12" cy="12" r="9" stroke="currentColor" strokeOpacity="0.2" strokeWidth="3" />
        <path
          d="M21 12a9 9 0 0 0-9-9"
          stroke="currentColor"
          strokeWidth="3"
          strokeLinecap="round"
        />
      </svg>
      {label ? (
        <span className="font-body text-body-sm">{label}</span>
      ) : (
        <span className="sr-only">Memuat…</span>
      )}
    </span>
  )
}

export function FullPageLoader({ label = 'Memuat…' }: { label?: string }) {
  return (
    <div className="flex min-h-svh flex-col items-center justify-center gap-5 bg-soft-slate text-slate-muted">
      <div className="flex items-center gap-3">
        <span className="flex size-10 shrink-0 items-center justify-center rounded bg-deep-navy text-light-on-secondary">
          <IconStorefront className="text-headline-md" />
        </span>
        <div className="flex flex-col">
          <span className="font-title text-title-md leading-tight text-deep-navy">
            Swalayan Hari Hari
          </span>
          <span className="font-label text-label-sm text-slate-muted">PT Karya Ritel Mandiri</span>
        </div>
      </div>
      <Spinner className="size-4 text-accent-blue" label={label} />
    </div>
  )
}
