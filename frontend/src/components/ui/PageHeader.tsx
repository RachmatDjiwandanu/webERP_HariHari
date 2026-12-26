import type { ReactNode } from 'react'

interface PageHeaderProps {
  eyebrow?: string
  title: string
  description?: ReactNode
  actions?: ReactNode
}

export function PageHeader({ eyebrow, title, description, actions }: PageHeaderProps) {
  return (
    <header className="flex flex-wrap items-center justify-between gap-4">
      <div className="flex min-w-0 flex-col gap-1">
        {eyebrow && (
          <p className="font-label text-label-sm tracking-[0.14em] text-accent-blue uppercase">
            {eyebrow}
          </p>
        )}
        <h1 className="font-headline text-headline-lg text-deep-navy">{title}</h1>
        {description && (
          <p className="max-w-3xl font-body text-body-md text-slate-muted">{description}</p>
        )}
      </div>
      {actions && <div className="flex shrink-0 flex-wrap items-center gap-3">{actions}</div>}
    </header>
  )
}
