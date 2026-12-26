import { useId, type SelectHTMLAttributes } from 'react'
import { cn } from '../../lib/cn'

export interface SelectProps extends SelectHTMLAttributes<HTMLSelectElement> {
  label?: string
  error?: string
  hint?: string
  containerClassName?: string
}

export function Select({
  label,
  error,
  hint,
  id,
  className,
  containerClassName,
  children,
  ...props
}: SelectProps) {
  const generatedId = useId()
  const selectId = id ?? generatedId
  const errorId = `${selectId}-error`
  const hintId = `${selectId}-hint`

  return (
    <div className={cn('flex flex-col gap-1.5', containerClassName)}>
      {label && (
        <label htmlFor={selectId} className="font-label text-label-md text-deep-navy">
          {label}
        </label>
      )}
      <select
        id={selectId}
        aria-invalid={error ? true : undefined}
        aria-describedby={error ? errorId : hint ? hintId : undefined}
        className={cn(
          'h-9 w-full appearance-none rounded border bg-light-surface bg-no-repeat px-3 pr-9 font-body text-body-sm text-deep-navy transition-colors duration-150 hover:border-light-outline focus:border-light-primary focus:ring-1 focus:ring-light-primary focus:outline-none disabled:cursor-not-allowed disabled:bg-light-surface-container disabled:text-slate-muted',
          error ? 'border-light-error' : 'border-slate-border',
          className,
        )}
        style={{
          backgroundImage:
            "url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%23475569' stroke-width='1.75' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m5.5 8 4.5 4.5L14.5 8'/%3E%3C/svg%3E\")",
          backgroundPosition: 'right 0.65rem center',
          backgroundSize: '16px 16px',
        }}
        {...props}
      >
        {children}
      </select>
      {error ? (
        <p id={errorId} className="font-label text-label-sm text-light-error">
          {error}
        </p>
      ) : (
        hint && (
          <p id={hintId} className="font-body text-body-sm text-slate-muted">
            {hint}
          </p>
        )
      )}
    </div>
  )
}
