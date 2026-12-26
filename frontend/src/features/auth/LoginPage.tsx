import { useState, type FormEvent } from 'react'
import { Navigate, useLocation } from 'react-router-dom'
import { Alert } from '../../components/ui/Alert'
import { Button } from '../../components/ui/Button'
import {
  IconCrm,
  IconEye,
  IconEyeOff,
  IconInventory,
  IconPos,
  IconReport,
  IconStorefront,
} from '../../components/ui/icons'
import { Input } from '../../components/ui/Input'
import { useToast } from '../../components/ui/toast-context'
import { getApiErrorMessage, getApiFieldErrors } from '../../lib/api'
import { cn } from '../../lib/cn'
import { resolveLandingPath } from '../../routes/menu'
import { useAuth } from './auth-context'

interface DemoAccount {
  role: string
  username: string
  summary: string
}

const DEMO_ACCOUNTS: DemoAccount[] = [
  { role: 'Admin', username: 'admin', summary: 'Data master & pengguna' },
  { role: 'Kasir', username: 'kasir', summary: 'Transaksi penjualan' },
  { role: 'Staff Gudang', username: 'gudang', summary: 'Stok & barang masuk' },
  { role: 'Staff Pembelian', username: 'pembelian', summary: 'Supplier & pesanan' },
  { role: 'Manajer', username: 'manajer', summary: 'Dashboard & laporan' },
]

const DEMO_PASSWORD = 'password'

const CAPABILITIES = [
  {
    icon: IconPos,
    title: 'Kasir & POS',
    summary: 'Transaksi penjualan dan struk',
  },
  {
    icon: IconInventory,
    title: 'Stok & pengadaan',
    summary: 'Mutasi barang dan pesanan supplier',
  },
  {
    icon: IconCrm,
    title: 'Pelanggan & promo',
    summary: 'Member, poin, dan diskon',
  },
  {
    icon: IconReport,
    title: 'Laporan',
    summary: 'Penjualan, stok, dan operasional',
  },
]

function getFromLocation(state: unknown): string | null {
  if (typeof state !== 'object' || state === null) return null
  const from = (state as { from?: unknown }).from
  if (typeof from !== 'string') return null
  if (!from.startsWith('/') || from.startsWith('//') || from.startsWith('/login')) return null
  return from
}

function getDemoInitials(role: string): string {
  return role
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0]?.toUpperCase() ?? '')
    .join('')
}

export function LoginPage() {
  const { user, signIn, sessionExpired } = useAuth()
  const toast = useToast()
  const location = useLocation()

  const [loginValue, setLoginValue] = useState('')
  const [password, setPassword] = useState('')
  const [showPassword, setShowPassword] = useState(false)
  const [submitting, setSubmitting] = useState(false)
  const [formError, setFormError] = useState<string | null>(null)
  const [fieldErrors, setFieldErrors] = useState<{ login?: string; password?: string }>({})

  const from = getFromLocation(location.state)
  const activeDemo =
    DEMO_ACCOUNTS.find(
      (account) => account.username === loginValue.trim() && password === DEMO_PASSWORD,
    )?.username ?? null

  if (user) {
    return <Navigate to={resolveLandingPath(user, from)} replace />
  }

  function fillDemo(username: string) {
    setLoginValue(username)
    setPassword(DEMO_PASSWORD)
    setFieldErrors({})
    setFormError(null)
  }

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()

    const trimmedLogin = loginValue.trim()
    const nextFieldErrors: { login?: string; password?: string } = {}

    if (!trimmedLogin) nextFieldErrors.login = 'Email atau username wajib diisi.'
    if (!password) nextFieldErrors.password = 'Kata sandi wajib diisi.'

    setFieldErrors(nextFieldErrors)
    setFormError(null)

    if (nextFieldErrors.login || nextFieldErrors.password) return

    setSubmitting(true)

    try {
      const signedIn = await signIn(trimmedLogin, password)
      toast.success('Berhasil masuk.', `Selamat datang, ${signedIn.nama_lengkap}.`)
    } catch (error) {
      const serverFieldErrors = getApiFieldErrors(error)
      const nextErrors = {
        login: serverFieldErrors.login,
        password: serverFieldErrors.password,
      }

      if (nextErrors.login || nextErrors.password) {
        setFieldErrors(nextErrors)
      } else {
        setFormError(getApiErrorMessage(error))
      }
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <div className="min-h-svh bg-soft-slate lg:grid lg:grid-cols-[minmax(0,1.04fr)_minmax(0,0.96fr)]">
      <aside className="relative hidden flex-col justify-between overflow-hidden bg-deep-navy px-10 py-10 text-light-on-secondary lg:flex xl:px-14 xl:py-12">
        <div aria-hidden="true" className="pointer-events-none absolute inset-0 overflow-hidden">
          <div className="absolute -top-24 -right-24 size-80 rounded-full bg-light-primary/25 blur-3xl" />
          <div className="absolute -bottom-32 -left-20 size-96 rounded-full bg-light-primary/15 blur-3xl" />
          <div className="absolute inset-0 bg-[linear-gradient(to_right,rgba(255,255,255,0.04)_1px,transparent_1px),linear-gradient(to_bottom,rgba(255,255,255,0.04)_1px,transparent_1px)] bg-[size:48px_48px]" />
        </div>

        <div className="relative flex items-center gap-3">
          <span className="flex size-10 shrink-0 items-center justify-center rounded bg-light-primary text-light-on-primary">
            <IconStorefront className="text-headline-md" />
          </span>
          <div>
            <p className="font-title text-title-md leading-tight">Swalayan Hari Hari</p>
            <p className="font-label text-label-sm text-light-outline">PT Karya Ritel Mandiri</p>
          </div>
        </div>

        <div className="relative max-w-xl py-10">
          <p className="font-label text-label-sm tracking-[0.18em] text-blue-tint uppercase">
            Sistem informasi toko
          </p>
          <h1 className="mt-4 font-display text-display-lg text-light-on-secondary">
            Satu alur kerja untuk toko yang sibuk.
          </h1>
          <p className="mt-5 max-w-md font-body text-body-md text-light-outline">
            Kasir, persediaan barang, pengadaan, pelanggan, hingga laporan penjualan — tercatat rapi
            di satu tempat dan bisa diakses sesuai peran masing-masing.
          </p>
        </div>

        <div className="relative border-t border-white/10 pt-6">
          <dl className="grid grid-cols-2 gap-3">
            {CAPABILITIES.map((capability) => {
              const Icon = capability.icon
              return (
                <div
                  key={capability.title}
                  className="flex items-start gap-3 rounded border border-white/10 bg-white/[0.04] p-3"
                >
                  <span className="flex size-8 shrink-0 items-center justify-center rounded bg-white/[0.07] text-blue-tint">
                    <Icon className="text-title-md" />
                  </span>
                  <div className="min-w-0">
                    <dt className="font-label text-label-md text-light-on-secondary">
                      {capability.title}
                    </dt>
                    <dd className="mt-0.5 font-body text-body-sm text-light-outline">
                      {capability.summary}
                    </dd>
                  </div>
                </div>
              )
            })}
          </dl>
          <p className="mt-6 font-body text-body-sm text-light-outline">
            Swalayan Hari Hari · ERP internal
          </p>
        </div>
      </aside>

      <div className="flex min-h-svh flex-col">
        <div className="flex h-16 items-center gap-3 bg-deep-navy px-5 text-light-on-secondary lg:hidden">
          <span className="flex size-9 shrink-0 items-center justify-center rounded bg-light-primary text-light-on-primary">
            <IconStorefront className="text-title-md" />
          </span>
          <div>
            <p className="font-title text-title-sm leading-tight">Swalayan Hari Hari</p>
            <p className="font-label text-label-sm text-light-outline">PT Karya Ritel Mandiri</p>
          </div>
        </div>

        <main className="flex flex-1 items-start justify-center px-4 py-8 sm:px-8 sm:py-12 lg:items-center">
          <div className="w-full max-w-[440px]">
            <div className="rounded-md border border-slate-border bg-light-surface p-6 shadow-sm sm:p-8">
              <p className="font-label text-label-sm tracking-[0.14em] text-accent-blue uppercase">
                Masuk ke akun
              </p>
              <h2 className="mt-2 font-headline text-headline-lg text-deep-navy">
                Selamat datang kembali
              </h2>
              <p className="mt-2 font-body text-body-md text-slate-muted">
                Gunakan akun yang diberikan administrator untuk melanjutkan ke ruang kerja Anda.
              </p>

              <form onSubmit={handleSubmit} noValidate className="mt-6 flex flex-col gap-4">
                {sessionExpired && !formError && (
                  <Alert tone="info">Sesi Anda telah berakhir. Silakan masuk kembali.</Alert>
                )}
                {formError && <Alert tone="danger">{formError}</Alert>}

                <Input
                  label="Email atau username"
                  name="login"
                  value={loginValue}
                  onChange={(event) => {
                    setLoginValue(event.target.value)
                    setFieldErrors({})
                    setFormError(null)
                  }}
                  placeholder="contoh: admin"
                  autoComplete="username"
                  autoCapitalize="none"
                  spellCheck={false}
                  autoFocus
                  disabled={submitting}
                  error={fieldErrors.login}
                />

                <Input
                  label="Kata sandi"
                  name="password"
                  type={showPassword ? 'text' : 'password'}
                  value={password}
                  onChange={(event) => {
                    setPassword(event.target.value)
                    setFieldErrors({})
                    setFormError(null)
                  }}
                  placeholder="Masukkan kata sandi"
                  autoComplete="current-password"
                  disabled={submitting}
                  error={fieldErrors.password}
                  trailing={
                    <button
                      type="button"
                      onClick={() => setShowPassword((value) => !value)}
                      aria-label={showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
                      aria-pressed={showPassword}
                      className="inline-flex size-7 items-center justify-center rounded text-slate-muted transition-colors hover:bg-light-surface-container hover:text-deep-navy focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:outline-none"
                    >
                      {showPassword ? (
                        <IconEyeOff className="text-title-md" />
                      ) : (
                        <IconEye className="text-title-md" />
                      )}
                    </button>
                  }
                />

                <Button type="submit" fullWidth loading={submitting} className="mt-1">
                  {submitting ? 'Memproses…' : 'Masuk'}
                </Button>
              </form>

              <section
                className="mt-6 border-t border-slate-border pt-5"
                aria-labelledby="demo-accounts-title"
              >
                <div className="flex items-baseline justify-between gap-3">
                  <h3 id="demo-accounts-title" className="font-title text-title-sm text-deep-navy">
                    Akun demo
                  </h3>
                  <span className="font-body text-body-sm text-slate-muted">
                    Klik untuk mengisi formulir
                  </span>
                </div>

                <div className="mt-3 flex flex-col gap-1.5">
                  {DEMO_ACCOUNTS.map((account) => {
                    const isActive = activeDemo === account.username

                    return (
                      <button
                        key={account.username}
                        type="button"
                        onClick={() => fillDemo(account.username)}
                        className={cn(
                          'flex w-full items-center gap-3 rounded border px-3 py-2 text-left transition-colors focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:outline-none',
                          isActive
                            ? 'border-accent-blue bg-blue-tint'
                            : 'border-slate-border bg-light-surface hover:border-light-outline hover:bg-light-surface-container-low',
                        )}
                      >
                        <span
                          className={cn(
                            'flex size-8 shrink-0 items-center justify-center rounded-full font-label text-label-md',
                            isActive
                              ? 'bg-accent-blue text-light-on-primary'
                              : 'bg-deep-navy text-light-on-secondary',
                          )}
                        >
                          {getDemoInitials(account.role)}
                        </span>
                        <span className="min-w-0 flex-1">
                          <span className="flex flex-wrap items-baseline gap-x-2">
                            <span className="font-title text-title-sm text-deep-navy">
                              {account.role}
                            </span>
                            <span className="font-body text-body-sm text-slate-muted">
                              {account.summary}
                            </span>
                          </span>
                          <span className="mt-0.5 block truncate font-mono text-mono-sm text-slate-muted">
                            {account.username} / {DEMO_PASSWORD}
                          </span>
                        </span>
                        <span
                          className={cn(
                            'shrink-0 font-label text-label-md',
                            isActive ? 'text-accent-blue' : 'text-slate-muted',
                          )}
                        >
                          {isActive ? 'Terisi' : 'Gunakan'}
                        </span>
                      </button>
                    )
                  })}
                </div>
              </section>
            </div>
          </div>
        </main>
      </div>
    </div>
  )
}
