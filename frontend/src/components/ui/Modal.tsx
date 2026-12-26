import { useEffect, useId, useRef, type ReactNode } from 'react'
import { cn } from '../../lib/cn'
import { IconClose } from './icons'

interface ModalProps {
  open: boolean
  onClose: () => void
  title: string
  description?: string
  children?: ReactNode
  footer?: ReactNode
  size?: 'sm' | 'md' | 'lg'
}

const sizeClasses = {
  sm: 'max-w-sm',
  md: 'max-w-md',
  lg: 'max-w-2xl',
}

export function Modal({
  open,
  onClose,
  title,
  description,
  children,
  footer,
  size = 'md',
}: ModalProps) {
  const dialogRef = useRef<HTMLDialogElement>(null)
  const titleId = useId()

  useEffect(() => {
    const dialog = dialogRef.current
    if (!dialog) return

    if (open && !dialog.open) {
      dialog.showModal()
    } else if (!open && dialog.open) {
      dialog.close()
    }
  }, [open])

  useEffect(() => {
    if (!open) return
    const previousOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    return () => {
      document.body.style.overflow = previousOverflow
    }
  }, [open])

  return (
    <dialog
      ref={dialogRef}
      aria-labelledby={titleId}
      onCancel={(event) => {
        event.preventDefault()
        onClose()
      }}
      onClick={(event) => {
        if (event.target === event.currentTarget) onClose()
      }}
      className={cn(
        'm-auto w-[calc(100%-2rem)] overflow-hidden rounded-md border border-slate-border bg-light-surface p-0 text-deep-navy shadow-xl backdrop:bg-deep-navy/40',
        sizeClasses[size],
      )}
    >
      {open && (
        <div className="flex flex-col">
          <div className="flex items-start justify-between gap-4 border-b border-slate-border px-6 py-4">
            <div className="min-w-0">
              <h2 id={titleId} className="font-headline text-headline-md text-deep-navy">
                {title}
              </h2>
              {description && (
                <p className="mt-1 font-body text-body-sm text-slate-muted">{description}</p>
              )}
            </div>
            <button
              type="button"
              onClick={onClose}
              aria-label="Tutup"
              className="-mr-1.5 inline-flex size-8 shrink-0 items-center justify-center rounded text-slate-muted transition-colors hover:bg-light-surface-container hover:text-deep-navy"
            >
              <IconClose className="text-title-md" />
            </button>
          </div>
          {children && (
            <div className="px-6 py-5 font-body text-body-sm text-slate-muted">{children}</div>
          )}
          {footer && (
            <div className="flex flex-wrap justify-end gap-3 border-t border-slate-border px-6 py-4">
              {footer}
            </div>
          )}
        </div>
      )}
    </dialog>
  )
}
