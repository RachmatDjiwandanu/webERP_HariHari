import {
  Fragment,
  useEffect,
  useMemo,
  useRef,
  useState,
  type FocusEvent,
  type KeyboardEvent,
} from 'react'
import { Link, NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom'
import { Spinner } from '../components/ui/Spinner'
import {
  IconAlert,
  IconCalendar,
  IconChevronDown,
  IconLogout,
  IconMenu,
  IconSearch,
  IconStorefront,
} from '../components/ui/icons'
import { useToast } from '../components/ui/toast-context'
import { useAuth } from '../features/auth/auth-context'
import type { AuthUser, UserRole } from '../features/auth/types'
import { cn } from '../lib/cn'
import { formatDate, formatMonthYear, initials } from '../lib/formatters'
import { getDefaultLandingPath, getMenuForRole, hasRoleAccess } from '../routes/menu'

const STOCK_ALERT_ROLES: UserRole[] = ['Admin', 'Staff Gudang', 'Staff Pembelian', 'Manajer']

interface SidebarContentProps {
  user: AuthUser
  periodLabel: string
  onNavigate?: () => void
  onSignOut: () => void
  signingOut: boolean
}

function SidebarContent({
  user,
  periodLabel,
  onNavigate,
  onSignOut,
  signingOut,
}: SidebarContentProps) {
  const { pathname } = useLocation()
  const menuItems = useMemo(() => getMenuForRole(user.role.nama_role), [user.role.nama_role])
  const homePath = getDefaultLandingPath(user)

  const [expandedMenus, setExpandedMenus] = useState<Record<string, boolean>>({})

  function isMenuExpanded(path: string, isParentActive: boolean): boolean {
    if (path in expandedMenus) return expandedMenus[path]
    return isParentActive
  }

  function toggleMenu(path: string, isParentActive: boolean) {
    setExpandedMenus((prev) => {
      const current = path in prev ? prev[path] : isParentActive
      return { ...prev, [path]: !current }
    })
  }

  return (
    <>
      <div className="flex min-h-0 flex-1 flex-col">
        <div className="flex h-16 shrink-0 items-center border-b border-slate-border px-5">
          <Link
            to={homePath}
            onClick={onNavigate}
            aria-label="Swalayan Hari Hari — kembali ke beranda"
            className="flex min-w-0 items-center gap-3 rounded-sm focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:outline-none"
          >
            <span className="flex size-9 shrink-0 items-center justify-center rounded bg-deep-navy text-light-on-secondary">
              <IconStorefront className="text-title-md" />
            </span>
            <span className="flex min-w-0 flex-col">
              <span className="truncate font-title text-title-sm leading-tight text-deep-navy">
                Swalayan Hari Hari
              </span>
              <span className="truncate font-label text-label-sm text-slate-muted">
                PT Karya Ritel Mandiri
              </span>
            </span>
          </Link>
        </div>

        <nav
          aria-label="Navigasi Utama WebERP"
          className="flex flex-1 flex-col gap-1 overflow-y-auto p-3"
        >
          {menuItems.map((item, index) => {
            const Icon = item.icon
            const showSectionDivider = item.group === 'Administrasi' && index > 0
            const hasChildren = Boolean(item.children && item.children.length > 0)

            if (hasChildren && item.children) {
              const isParentActive =
                pathname === item.path || pathname.startsWith(`${item.path}/`)
              const isExpanded = isMenuExpanded(item.path, isParentActive)
              const submenuId = `submenu-${item.path.replace(/\W+/g, '')}`

              return (
                <Fragment key={item.path}>
                  {showSectionDivider && (
                    <div className="my-1.5 h-px bg-slate-border" aria-hidden="true" />
                  )}
                  <div className="flex flex-col gap-0.5">
                    <button
                      type="button"
                      onClick={() => toggleMenu(item.path, isParentActive)}
                      aria-expanded={isExpanded}
                      aria-controls={submenuId}
                      className={cn(
                        'group flex w-full items-center gap-3 rounded-sm px-3 py-2.5 text-left transition-colors duration-150 focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:outline-none',
                        isParentActive
                          ? 'bg-blue-tint text-accent-blue'
                          : 'text-slate-muted hover:bg-light-surface-container hover:text-deep-navy',
                      )}
                    >
                      <Icon
                        className={cn(
                          'text-title-md',
                          isParentActive
                            ? 'text-accent-blue'
                            : 'text-slate-muted group-hover:text-deep-navy',
                        )}
                        filled={isParentActive}
                      />
                      <span className="min-w-0 flex-1 truncate font-label text-label-lg">
                        {item.label}
                      </span>
                      <IconChevronDown
                        className={cn(
                          'text-title-sm transition-transform duration-150',
                          isParentActive
                            ? 'text-accent-blue'
                            : 'text-slate-muted group-hover:text-deep-navy',
                          isExpanded && 'rotate-180',
                        )}
                      />
                    </button>

                    {isExpanded && (
                      <div
                        id={submenuId}
                        className="mt-0.5 ml-5 flex flex-col gap-0.5 border-l border-slate-border pl-2.5"
                      >
                        {item.children.map((child) => (
                          <NavLink
                            key={child.path}
                            to={child.path}
                            end
                            onClick={onNavigate}
                            className={({ isActive }) =>
                              cn(
                                'rounded-sm px-2.5 py-2 font-label text-label-md transition-colors duration-150 focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:outline-none',
                                isActive
                                  ? 'bg-blue-tint text-accent-blue'
                                  : 'text-slate-muted hover:bg-light-surface-container hover:text-deep-navy',
                              )
                            }
                          >
                            <span className="truncate">{child.label}</span>
                          </NavLink>
                        ))}
                      </div>
                    )}
                  </div>
                </Fragment>
              )
            }

            return (
              <Fragment key={item.path}>
                {showSectionDivider && (
                  <div className="my-1.5 h-px bg-slate-border" aria-hidden="true" />
                )}
                <NavLink
                  to={item.path}
                  end
                  onClick={onNavigate}
                  className={({ isActive }) =>
                    cn(
                      'group flex items-center gap-3 rounded-sm px-3 py-2.5 transition-colors duration-150 focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:outline-none',
                      isActive
                        ? 'bg-blue-tint text-accent-blue'
                        : 'text-slate-muted hover:bg-light-surface-container hover:text-deep-navy',
                    )
                  }
                >
                  {({ isActive }) => (
                    <>
                      <Icon
                        className={cn(
                          'text-title-md',
                          isActive
                            ? 'text-accent-blue'
                            : 'text-slate-muted group-hover:text-deep-navy',
                        )}
                        filled={isActive}
                      />
                      <span className="truncate font-label text-label-lg">{item.label}</span>
                    </>
                  )}
                </NavLink>
              </Fragment>
            )
          })}
        </nav>
      </div>

      <div className="shrink-0 border-t border-slate-border p-4">
        <div className="flex flex-col gap-1 rounded border border-slate-border bg-light-surface-container-low p-3">
          <div className="flex items-center gap-2">
            <span
              role="status"
              aria-label="Sinkronisasi aktif"
              className="inline-block size-2 shrink-0 rounded-full bg-light-success"
            />
            <span className="truncate font-label text-label-md text-deep-navy">
              Cabang Pusat JKT-01
            </span>
          </div>
          <span className="font-body text-body-sm text-slate-muted">
            Periode Buku: {periodLabel}
          </span>
        </div>
        <button
          type="button"
          onClick={onSignOut}
          disabled={signingOut}
          className="mt-2 flex w-full items-center gap-3 rounded px-3 py-2 font-label text-label-md text-slate-muted transition-colors hover:bg-light-surface-container hover:text-deep-navy focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
        >
          {signingOut ? (
            <Spinner className="size-4 text-accent-blue" />
          ) : (
            <IconLogout className="text-title-md" />
          )}
          <span>{signingOut ? 'Mengakhiri sesi…' : 'Keluar'}</span>
        </button>
      </div>
    </>
  )
}

export function SidebarLayout() {
  const { user, signOut } = useAuth()
  const toast = useToast()
  const navigate = useNavigate()

  const [mobileOpen, setMobileOpen] = useState(false)
  const [signingOut, setSigningOut] = useState(false)
  const [profileOpen, setProfileOpen] = useState(false)
  const [searchQuery, setSearchQuery] = useState('')
  const [searchOpen, setSearchOpen] = useState(false)
  const [highlightedIndex, setHighlightedIndex] = useState(0)
  const [todayLabel] = useState(() => formatDate(new Date()))
  const [periodLabel] = useState(() => formatMonthYear(new Date()))

  const profileRef = useRef<HTMLDivElement>(null)
  const searchRef = useRef<HTMLDivElement>(null)

  const menuItems = useMemo(() => getMenuForRole(user?.role.nama_role), [user?.role.nama_role])
  const searchableMenuItems = useMemo(
    () =>
      menuItems.flatMap((item) => {
        if (!item.children?.length) return [item]
        const childEntries = item.children.map((child) => ({
          path: child.path,
          label: `${item.label} — ${child.label}`,
          icon: item.icon,
          roles: child.roles,
          group: item.group,
        }))
        return childEntries
      }),
    [menuItems],
  )
  const trimmedQuery = searchQuery.trim()
  const searchResults = useMemo(() => {
    if (!trimmedQuery) return []
    const query = trimmedQuery.toLowerCase()
    return searchableMenuItems.filter((item) => item.label.toLowerCase().includes(query))
  }, [searchableMenuItems, trimmedQuery])

  useEffect(() => {
    if (!mobileOpen) return

    const previousOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'

    const closeDrawer = () => setMobileOpen(false)
    const handleKeyDown = (event: globalThis.KeyboardEvent) => {
      if (event.key === 'Escape') closeDrawer()
    }
    window.addEventListener('keydown', handleKeyDown)
    window.addEventListener('popstate', closeDrawer)

    return () => {
      document.body.style.overflow = previousOverflow
      window.removeEventListener('keydown', handleKeyDown)
      window.removeEventListener('popstate', closeDrawer)
    }
  }, [mobileOpen])

  useEffect(() => {
    if (!profileOpen) return

    const handlePointerDown = (event: PointerEvent) => {
      if (profileRef.current && !profileRef.current.contains(event.target as Node)) {
        setProfileOpen(false)
      }
    }
    const handleKeyDown = (event: globalThis.KeyboardEvent) => {
      if (event.key === 'Escape') setProfileOpen(false)
    }

    document.addEventListener('pointerdown', handlePointerDown)
    window.addEventListener('keydown', handleKeyDown)
    return () => {
      document.removeEventListener('pointerdown', handlePointerDown)
      window.removeEventListener('keydown', handleKeyDown)
    }
  }, [profileOpen])

  if (!user) return null

  const homePath = getDefaultLandingPath(user)
  const canViewStockAlerts = hasRoleAccess(user.role.nama_role, STOCK_ALERT_ROLES)

  async function handleSignOut() {
    setSigningOut(true)
    setProfileOpen(false)
    try {
      await signOut()
      toast.info('Berhasil keluar.', 'Sampai jumpa kembali.')
    } finally {
      setSigningOut(false)
    }
  }

  function goToSearchResult(path: string) {
    navigate(path)
    setSearchQuery('')
    setSearchOpen(false)
    setHighlightedIndex(0)
  }

  function handleSearchKeyDown(event: KeyboardEvent<HTMLInputElement>) {
    if (event.key === 'Escape') {
      setSearchOpen(false)
      return
    }

    if (!trimmedQuery) return

    if (event.key === 'ArrowDown') {
      event.preventDefault()
      setSearchOpen(true)
      setHighlightedIndex((index) =>
        searchResults.length === 0 ? 0 : Math.min(index + 1, searchResults.length - 1),
      )
      return
    }

    if (event.key === 'ArrowUp') {
      event.preventDefault()
      setSearchOpen(true)
      setHighlightedIndex((index) => Math.max(index - 1, 0))
      return
    }

    if (event.key === 'Enter') {
      event.preventDefault()
      const target = searchResults[highlightedIndex] ?? searchResults[0]
      if (target) goToSearchResult(target.path)
    }
  }

  function handleSearchBlur(event: FocusEvent<HTMLDivElement>) {
    if (!event.currentTarget.contains(event.relatedTarget as Node | null)) {
      setSearchOpen(false)
    }
  }

  return (
    <div className="min-h-svh bg-soft-slate text-deep-navy lg:pl-56">
      <aside
        aria-label="Navigasi utama"
        className="fixed inset-y-0 left-0 z-30 hidden w-56 flex-col justify-between border-r border-slate-border bg-light-surface lg:flex"
      >
        <SidebarContent
          user={user}
          periodLabel={periodLabel}
          onSignOut={handleSignOut}
          signingOut={signingOut}
        />
      </aside>

      {mobileOpen && (
        <div
          role="dialog"
          aria-modal="true"
          aria-label="Menu navigasi"
          className="fixed inset-0 z-50 lg:hidden"
        >
          <button
            type="button"
            tabIndex={-1}
            aria-label="Tutup menu navigasi"
            onClick={() => setMobileOpen(false)}
            className="absolute inset-0 h-full w-full cursor-default bg-deep-navy/40"
          />
          <aside
            id="mobile-sidebar"
            className="absolute inset-y-0 left-0 flex w-56 max-w-[85vw] flex-col justify-between border-r border-slate-border bg-light-surface shadow-xl"
          >
            <SidebarContent
              user={user}
              periodLabel={periodLabel}
              onNavigate={() => setMobileOpen(false)}
              onSignOut={handleSignOut}
              signingOut={signingOut}
            />
          </aside>
        </div>
      )}

      <div className="flex min-h-svh flex-col">
        <header className="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-slate-border bg-light-surface px-4 sm:gap-4 sm:px-6">
          <div className="flex min-w-0 flex-1 items-center gap-2">
            <button
              type="button"
              onClick={() => setMobileOpen(true)}
              aria-label="Buka menu navigasi"
              aria-expanded={mobileOpen}
              aria-controls="mobile-sidebar"
              className="-ml-1 inline-flex size-9 shrink-0 items-center justify-center rounded text-slate-muted transition-colors hover:bg-light-surface-container hover:text-deep-navy focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:outline-none lg:hidden"
            >
              <IconMenu className="text-headline-md" />
            </button>

            <Link
              to={homePath}
              aria-label="Swalayan Hari Hari — kembali ke beranda"
              className="flex min-w-0 items-center gap-2 rounded-sm focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:outline-none md:hidden"
            >
              <span className="flex size-8 shrink-0 items-center justify-center rounded bg-deep-navy text-light-on-secondary">
                <IconStorefront className="text-title-md" />
              </span>
              <span className="truncate font-title text-title-sm text-deep-navy">
                Swalayan Hari Hari
              </span>
            </Link>

            <div
              ref={searchRef}
              onBlur={handleSearchBlur}
              className="relative hidden min-w-0 max-w-md flex-1 md:block"
            >
              <IconSearch className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-title-md text-slate-muted" />
              <input
                type="search"
                value={searchQuery}
                onChange={(event) => {
                  const value = event.target.value
                  setSearchQuery(value)
                  setSearchOpen(value.trim() !== '')
                  setHighlightedIndex(0)
                }}
                onFocus={() => {
                  if (trimmedQuery) setSearchOpen(true)
                }}
                onKeyDown={handleSearchKeyDown}
                placeholder="Cari kode SKU, barcode, atau nama produk..."
                aria-label="Cari kode SKU, barcode, atau nama produk"
                aria-controls="global-search-results"
                aria-expanded={searchOpen && trimmedQuery !== ''}
                autoComplete="off"
                className="w-full rounded border border-slate-border bg-light-surface-container-low py-2 pr-4 pl-10 font-body text-body-sm text-deep-navy transition-colors duration-150 placeholder:text-slate-muted focus:border-light-primary focus:bg-light-surface focus:ring-1 focus:ring-light-primary focus:outline-none"
              />

              {searchOpen && trimmedQuery !== '' && (
                <div
                  id="global-search-results"
                  aria-label="Hasil pencarian menu"
                  className="absolute top-full right-0 left-0 z-40 mt-1.5 overflow-hidden rounded border border-slate-border bg-light-surface py-1 shadow-lg"
                >
                  {searchResults.length > 0 ? (
                    searchResults.map((item, index) => {
                      const Icon = item.icon
                      const highlighted = index === highlightedIndex

                      return (
                        <button
                          key={item.path}
                          type="button"
                          onMouseEnter={() => setHighlightedIndex(index)}
                          onClick={() => goToSearchResult(item.path)}
                          className={cn(
                            'flex w-full items-center gap-3 px-3 py-2 text-left font-label text-label-md transition-colors',
                            highlighted
                              ? 'bg-blue-tint text-accent-blue'
                              : 'text-deep-navy hover:bg-light-surface-container',
                          )}
                        >
                          <Icon
                            className={cn(
                              'text-title-md',
                              highlighted ? 'text-accent-blue' : 'text-slate-muted',
                            )}
                            filled={highlighted}
                          />
                          <span className="truncate">{item.label}</span>
                        </button>
                      )
                    })
                  ) : (
                    <p className="px-3 py-2.5 font-body text-body-sm text-slate-muted">
                      Tidak ada menu yang cocok. Pencarian data produk &amp; transaksi hadir di fase
                      berikutnya.
                    </p>
                  )}
                </div>
              )}
            </div>
          </div>

          <div className="flex shrink-0 items-center gap-2 sm:gap-3">
            <div className="hidden items-center gap-2 rounded border border-slate-border bg-light-surface-container-low px-3 py-1.5 md:flex">
              <IconCalendar className="text-title-sm text-accent-blue" />
              <span className="font-label text-label-md text-deep-navy tabular-nums">
                {todayLabel}
              </span>
            </div>

            {canViewStockAlerts && (
              <>
                <Link
                  to="/inventaris"
                  aria-label="Lihat peringatan stok menipis"
                  className="inline-flex items-center gap-2 rounded-full border border-light-warning bg-warning-tint px-2.5 py-1.5 font-label text-label-md text-light-warning transition-colors hover:bg-light-surface-container sm:px-3"
                >
                  <IconAlert filled className="text-title-sm" />
                  <span className="hidden sm:inline">Stok Menipis</span>
                </Link>
                <div className="hidden h-6 w-px bg-slate-border sm:block" aria-hidden="true" />
              </>
            )}

            <div ref={profileRef} className="relative">
              <button
                type="button"
                onClick={() => setProfileOpen((open) => !open)}
                aria-haspopup="menu"
                aria-expanded={profileOpen}
                aria-label={`Menu akun ${user.nama_lengkap}`}
                className="flex items-center gap-2.5 rounded px-1 py-1 text-left transition-colors hover:bg-light-surface-container focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:outline-none"
              >
                <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-deep-navy font-label text-label-md text-light-on-secondary">
                  {initials(user.nama_lengkap)}
                </span>
                <span className="hidden flex-col items-start sm:flex">
                  <span className="font-label text-label-md leading-tight text-deep-navy">
                    {user.nama_lengkap}
                  </span>
                  <span className="font-body text-body-sm leading-tight text-slate-muted">
                    {user.role.nama_role}
                  </span>
                </span>
                <IconChevronDown
                  className={cn(
                    'hidden text-title-sm text-slate-muted transition-transform duration-150 sm:block',
                    profileOpen && 'rotate-180',
                  )}
                />
              </button>

              {profileOpen && (
                <div
                  role="menu"
                  aria-label="Menu akun"
                  className="absolute top-full right-0 z-40 mt-2 w-64 rounded-md border border-slate-border bg-light-surface p-2 shadow-lg"
                >
                  <div className="px-2.5 py-2">
                    <p className="truncate font-title text-title-sm text-deep-navy">
                      {user.nama_lengkap}
                    </p>
                    <p className="truncate font-body text-body-sm text-slate-muted">{user.email}</p>
                    <span className="mt-2 inline-flex items-center rounded-sm bg-blue-tint px-2.5 py-0.5 font-label text-label-md text-accent-blue">
                      {user.role.nama_role}
                    </span>
                  </div>
                  <div className="my-1.5 h-px bg-slate-border" aria-hidden="true" />
                  <button
                    type="button"
                    role="menuitem"
                    disabled={signingOut}
                    onClick={handleSignOut}
                    className="flex w-full items-center gap-2.5 rounded px-2.5 py-2 font-label text-label-md text-slate-muted transition-colors hover:bg-error-tint hover:text-light-error focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                  >
                    {signingOut ? (
                      <Spinner className="size-4 text-accent-blue" />
                    ) : (
                      <IconLogout className="text-title-md" />
                    )}
                    <span>{signingOut ? 'Mengakhiri sesi…' : 'Keluar'}</span>
                  </button>
                </div>
              )}
            </div>
          </div>
        </header>

        <main className="flex flex-1 flex-col gap-6 p-4 pb-20 sm:p-6">
          <Outlet />
        </main>
      </div>
    </div>
  )
}
