import type { HTMLAttributes } from 'react'
import { cn } from '../../lib/cn'

export type BadgeTone = 'neutral' | 'brand' | 'success' | 'warning' | 'danger' | 'info'

const toneClasses: Record<BadgeTone, string> = {
  neutral: 'bg-light-surface-container text-slate-muted',
  brand: 'bg-blue-tint text-accent-blue',
  success: 'bg-success-tint text-light-success',
  warning: 'bg-warning-tint text-light-warning',
  danger: 'bg-error-tint text-light-error',
  info: 'bg-blue-tint text-accent-blue',
}

const dotClasses: Record<BadgeTone, string> = {
  neutral: 'bg-slate-muted',
  brand: 'bg-accent-blue',
  success: 'bg-light-success',
  warning: 'bg-light-warning',
  danger: 'bg-light-error',
  info: 'bg-accent-blue',
}

interface BadgeProps extends HTMLAttributes<HTMLSpanElement> {
  tone?: BadgeTone
  dot?: boolean
}

export function Badge({
  tone = 'neutral',
  dot = false,
  className,
  children,
  ...props
}: BadgeProps) {
  return (
    <span
      className={cn(
        'inline-flex items-center gap-1.5 rounded-sm px-2.5 py-0.5 font-label text-label-md whitespace-nowrap',
        toneClasses[tone],
        className,
      )}
      {...props}
    >
      {dot && <span aria-hidden="true" className={cn('size-1.5 rounded-full', dotClasses[tone])} />}
      {children}
    </span>
  )
}
