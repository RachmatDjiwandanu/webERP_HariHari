import type { ReactNode } from 'react'
import { cn } from '../../lib/cn'
import { IconAlert, IconCheck, IconInfo } from './icons'

export type AlertTone = 'info' | 'success' | 'warning' | 'danger'

const toneClasses: Record<AlertTone, string> = {
  info: 'border-accent-blue/20 bg-blue-tint text-accent-blue',
  success: 'border-light-success/25 bg-success-tint text-light-success',
  warning: 'border-light-warning/25 bg-warning-tint text-light-warning',
  danger: 'border-light-error/25 bg-error-tint text-light-error',
}

interface AlertProps {
  tone?: AlertTone
  title?: string
  children: ReactNode
  action?: ReactNode
  className?: string
}

export function Alert({ tone = 'info', title, children, action, className }: AlertProps) {
  return (
    <div
      role={tone === 'danger' ? 'alert' : 'status'}
      className={cn(
        'flex items-start gap-2.5 rounded border px-3.5 py-3',
        toneClasses[tone],
        className,
      )}
    >
      <span className="mt-0.5 shrink-0" aria-hidden="true">
        {tone === 'success' ? (
          <IconCheck filled className="text-title-md" />
        ) : tone === 'info' ? (
          <IconInfo filled className="text-title-md" />
        ) : (
          <IconAlert filled className="text-title-md" />
        )}
      </span>
      <div className="min-w-0 flex-1 font-body text-body-sm">
        {title && <p className="font-label text-label-md">{title}</p>}
        <div className={cn('break-words', title && 'mt-0.5')}>{children}</div>
      </div>
      {action && <div className="shrink-0">{action}</div>}
    </div>
  )
}
