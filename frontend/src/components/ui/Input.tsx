import { useId, type InputHTMLAttributes, type ReactNode } from 'react'
import { cn } from '../../lib/cn'

export interface InputProps extends InputHTMLAttributes<HTMLInputElement> {
  label?: string
  error?: string
  hint?: string
  leading?: ReactNode
  trailing?: ReactNode
  containerClassName?: string
}

export const inputClasses =
  'h-9 w-full rounded border bg-light-surface px-3 font-body text-body-sm text-deep-navy transition-colors duration-150 placeholder:text-slate-muted hover:border-light-outline focus:border-light-primary focus:bg-light-surface focus:ring-1 focus:ring-light-primary focus:outline-none disabled:cursor-not-allowed disabled:bg-light-surface-container disabled:text-slate-muted'

export function Input({
  label,
  error,
  hint,
  leading,
  trailing,
  id,
  className,
  containerClassName,
  'aria-describedby': describedBy,
  ...props
}: InputProps) {
  const generatedId = useId()
  const inputId = id ?? generatedId
  const errorId = `${inputId}-error`
  const hintId = `${inputId}-hint`
  const describedByIds = [describedBy, error ? errorId : null, hint && !error ? hintId : null]
    .filter(Boolean)
    .join(' ')

  return (
    <div className={cn('flex flex-col gap-1.5', containerClassName)}>
      {label && (
        <label htmlFor={inputId} className="font-label text-label-md text-deep-navy">
          {label}
        </label>
      )}
      <div className="relative">
        {leading && (
          <span className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-muted">
            {leading}
          </span>
        )}
        <input
          id={inputId}
          aria-invalid={error ? true : undefined}
          aria-describedby={describedByIds || undefined}
          className={cn(
            inputClasses,
            error
              ? 'border-light-error focus:border-light-error focus:ring-light-error'
              : 'border-slate-border',
            leading ? 'pl-10' : null,
            trailing ? 'pr-10' : null,
            className,
          )}
          {...props}
        />
        {trailing && (
          <span className="absolute inset-y-0 right-0 flex items-center pr-1.5">{trailing}</span>
        )}
      </div>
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
