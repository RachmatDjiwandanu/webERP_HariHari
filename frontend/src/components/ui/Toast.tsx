import { useCallback, useEffect, useMemo, useRef, useState, type ReactNode } from 'react'
import { cn } from '../../lib/cn'
import { IconAlert, IconCheck, IconClose, IconInfo } from './icons'
import { ToastContext, type ToastApi, type ToastTone } from './toast-context'

interface ToastItem {
  id: number
  tone: ToastTone
  title: string
  description?: string
}

const toneIconClasses: Record<ToastTone, string> = {
  success: 'text-[#4ade80]',
  error: 'text-[#fca5a5]',
  info: 'text-blue-tint',
}

function ToneIcon({ tone }: { tone: ToastTone }) {
  const className = 'text-title-md'
  if (tone === 'success') return <IconCheck filled className={className} />
  if (tone === 'error') return <IconAlert filled className={className} />
  return <IconInfo filled className={className} />
}

export function ToastProvider({ children }: { children: ReactNode }) {
  const [toasts, setToasts] = useState<ToastItem[]>([])
  const nextId = useRef(1)
  const timers = useRef(new Map<number, number>())

  const dismiss = useCallback((id: number) => {
    setToasts((current) => current.filter((toast) => toast.id !== id))
    const timer = timers.current.get(id)
    if (timer !== undefined) {
      window.clearTimeout(timer)
      timers.current.delete(id)
    }
  }, [])

  const push = useCallback(
    (tone: ToastTone, title: string, description?: string) => {
      const id = nextId.current
      nextId.current += 1
      setToasts((current) => [...current.slice(-2), { id, tone, title, description }])
      const timer = window.setTimeout(() => dismiss(id), 4500)
      timers.current.set(id, timer)
    },
    [dismiss],
  )

  useEffect(() => {
    const activeTimers = timers.current
    return () => {
      activeTimers.forEach((timer) => window.clearTimeout(timer))
      activeTimers.clear()
    }
  }, [])

  const api = useMemo<ToastApi>(
    () => ({
      success: (title, description) => push('success', title, description),
      error: (title, description) => push('error', title, description),
      info: (title, description) => push('info', title, description),
    }),
    [push],
  )

  return (
    <ToastContext.Provider value={api}>
      {children}
      <div
        aria-live="polite"
        aria-atomic="false"
        className="pointer-events-none fixed inset-x-0 bottom-0 z-50 flex flex-col items-center gap-2 p-4 sm:items-end sm:p-6"
      >
        {toasts.map((toast) => (
          <div
            key={toast.id}
            role="status"
            className="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded bg-deep-navy px-4 py-3 text-light-on-secondary shadow-lg"
          >
            <span
              className={cn('mt-0.5 inline-flex shrink-0', toneIconClasses[toast.tone])}
              aria-hidden="true"
            >
              <ToneIcon tone={toast.tone} />
            </span>
            <div className="min-w-0 flex-1">
              <p className="font-label text-label-lg">{toast.title}</p>
              {toast.description && (
                <p className="mt-0.5 font-body text-body-sm text-light-outline">
                  {toast.description}
                </p>
              )}
            </div>
            <button
              type="button"
              onClick={() => dismiss(toast.id)}
              aria-label="Tutup notifikasi"
              className="-mt-0.5 -mr-1 inline-flex size-7 shrink-0 items-center justify-center rounded text-light-outline transition-colors hover:bg-white/10 hover:text-light-on-secondary"
            >
              <IconClose className="text-title-sm" />
            </button>
          </div>
        ))}
      </div>
    </ToastContext.Provider>
  )
}
