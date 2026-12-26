import type { ButtonHTMLAttributes, ReactNode } from 'react'
import { cn } from '../../lib/cn'
import { Spinner } from './Spinner'

export type ButtonVariant = 'primary' | 'secondary' | 'ghost' | 'danger' | 'danger-ghost'
export type ButtonSize = 'sm' | 'md'

const variantClasses: Record<ButtonVariant, string> = {
  primary: 'border-transparent bg-light-primary text-light-on-primary hover:bg-deep-navy',
  secondary: 'border-slate-border bg-light-surface text-deep-navy hover:bg-light-surface-container',
  ghost:
    'border-transparent bg-transparent text-slate-muted hover:bg-light-surface-container hover:text-deep-navy',
  danger: 'border-transparent bg-light-error text-light-on-error hover:bg-[#991b1b]',
  'danger-ghost': 'border-transparent bg-transparent text-light-error hover:bg-error-tint',
}

const sizeClasses: Record<ButtonSize, string> = {
  sm: 'h-8 gap-1.5 px-3 text-label-md',
  md: 'h-10 gap-2 px-4 text-label-lg',
}

export interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
  variant?: ButtonVariant
  size?: ButtonSize
  loading?: boolean
  fullWidth?: boolean
  leftIcon?: ReactNode
  rightIcon?: ReactNode
}

export function Button({
  variant = 'primary',
  size = 'md',
  loading = false,
  fullWidth = false,
  leftIcon,
  rightIcon,
  disabled,
  className,
  children,
  type = 'button',
  ...props
}: ButtonProps) {
  return (
    <button
      type={type}
      disabled={disabled || loading}
      className={cn(
        'inline-flex shrink-0 items-center justify-center rounded border font-label whitespace-nowrap transition-colors duration-150 focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:ring-offset-2 focus-visible:outline-none',
        'disabled:cursor-not-allowed disabled:opacity-50',
        variantClasses[variant],
        sizeClasses[size],
        fullWidth && 'w-full',
        className,
      )}
      {...props}
    >
      {loading ? (
        <Spinner className={size === 'sm' ? 'size-3.5' : 'size-4'} />
      ) : (
        leftIcon && <span className="inline-flex shrink-0">{leftIcon}</span>
      )}
      {children}
      {rightIcon && !loading && <span className="inline-flex shrink-0">{rightIcon}</span>}
    </button>
  )
}
