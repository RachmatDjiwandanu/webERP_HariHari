import { useEffect, useState } from 'react'
import { Alert } from '../../components/ui/Alert'
import { Badge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { IconClose, IconSearch, IconUsers } from '../../components/ui/icons'
import { Input } from '../../components/ui/Input'
import { Modal } from '../../components/ui/Modal'
import { PageHeader } from '../../components/ui/PageHeader'
import { Pagination, type PaginationMeta } from '../../components/ui/Pagination'
import { Spinner } from '../../components/ui/Spinner'
import { Table, TableWrap, TBody, TD, TH, THead, TR } from '../../components/ui/Table'
import { useToast } from '../../components/ui/toast-context'
import { getApiErrorMessage } from '../../lib/api'
import { formatDate, initials } from '../../lib/formatters'
import { authApi } from './api'
import { useAuth } from './auth-context'
import type { ActiveStatus, AuthUser } from './types'

const PER_PAGE = 10

interface UsersResult {
  key: string
  users: AuthUser[]
  meta: PaginationMeta | null
  error: string | null
}

export function UsersPage() {
  const { user: currentUser } = useAuth()
  const toast = useToast()

  const [searchInput, setSearchInput] = useState('')
  const [searchQuery, setSearchQuery] = useState('')
  const [page, setPage] = useState(1)
  const [reloadKey, setReloadKey] = useState(0)
  const [result, setResult] = useState<UsersResult | null>(null)

  const [target, setTarget] = useState<AuthUser | null>(null)
  const [updating, setUpdating] = useState(false)
  const [updateError, setUpdateError] = useState<string | null>(null)

  const requestKey = `${page}|${searchQuery}|${reloadKey}`
  const loading = result?.key !== requestKey
  const users = result?.users ?? []
  const meta = result?.meta ?? null
  const loadError = loading ? null : (result?.error ?? null)

  useEffect(() => {
    const timer = window.setTimeout(() => {
      setSearchQuery(searchInput.trim())
      setPage(1)
    }, 350)

    return () => window.clearTimeout(timer)
  }, [searchInput])

  useEffect(() => {
    const controller = new AbortController()
    const key = `${page}|${searchQuery}|${reloadKey}`

    authApi
      .listUsers({ page, per_page: PER_PAGE, search: searchQuery || undefined }, controller.signal)
      .then((response) => {
        if (controller.signal.aborted) return

        const nextMeta = response.data.meta
        if (nextMeta && nextMeta.last_page >= 1 && page > nextMeta.last_page) {
          setPage(nextMeta.last_page)
          return
        }

        setResult({ key, users: response.data.data, meta: nextMeta, error: null })
      })
      .catch((error: unknown) => {
        if (controller.signal.aborted) return
        setResult((previous) => ({
          key,
          users: previous?.users ?? [],
          meta: previous?.meta ?? null,
          error: getApiErrorMessage(error),
        }))
      })

    return () => controller.abort()
  }, [page, searchQuery, reloadKey])

  function openStatusModal(targetUser: AuthUser) {
    setTarget(targetUser)
    setUpdateError(null)
  }

  function closeStatusModal() {
    if (updating) return
    setTarget(null)
    setUpdateError(null)
  }

  async function handleConfirmStatus() {
    if (!target) return

    const nextStatus: ActiveStatus = target.status === 'aktif' ? 'nonaktif' : 'aktif'

    setUpdating(true)
    setUpdateError(null)

    try {
      const response = await authApi.updateUserStatus(target.id_user, nextStatus)
      const updated = response.data.data

      setResult((previous) =>
        previous
          ? {
              ...previous,
              users: previous.users.map((item) =>
                item.id_user === updated.id_user ? updated : item,
              ),
            }
          : previous,
      )
      toast.success(response.data.message)
      setTarget(null)
    } catch (error) {
      setUpdateError(getApiErrorMessage(error))
    } finally {
      setUpdating(false)
    }
  }

  const deactivating = target?.status === 'aktif'
  const hasSearch = searchQuery !== ''

  return (
    <div className="flex flex-col gap-6">
      <PageHeader
        title="Pengguna"
        description="Kelola akun dan status aktif pengguna Swalayan Hari Hari. Menonaktifkan akun langsung menghentikan semua sesi aktifnya."
      />

      <Card className="overflow-hidden">
        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-border px-5 py-4">
          <Input
            aria-label="Cari pengguna"
            placeholder="Cari nama, username, atau email…"
            value={searchInput}
            onChange={(event) => setSearchInput(event.target.value)}
            leading={<IconSearch className="text-title-md" />}
            trailing={
              searchInput !== '' ? (
                <button
                  type="button"
                  onClick={() => setSearchInput('')}
                  aria-label="Hapus pencarian"
                  className="inline-flex size-7 items-center justify-center rounded text-slate-muted transition-colors hover:bg-light-surface-container hover:text-deep-navy"
                >
                  <IconClose className="text-title-md" />
                </button>
              ) : undefined
            }
            containerClassName="w-full sm:max-w-sm"
          />
          {meta && (
            <p className="font-body text-body-sm text-slate-muted">
              Total <span className="font-label text-label-md text-deep-navy">{meta.total}</span>{' '}
              akun
            </p>
          )}
        </div>

        {loading && users.length === 0 ? (
          <div className="flex items-center justify-center gap-2.5 px-5 py-16 font-body text-body-sm text-slate-muted">
            <Spinner className="size-4 text-accent-blue" />
            Memuat data pengguna…
          </div>
        ) : loadError ? (
          <div className="p-5">
            <Alert
              tone="danger"
              title="Gagal memuat data pengguna"
              action={
                <Button
                  size="sm"
                  variant="secondary"
                  onClick={() => setReloadKey((key) => key + 1)}
                >
                  Coba lagi
                </Button>
              }
            >
              {loadError}
            </Alert>
          </div>
        ) : users.length === 0 ? (
          <div className="flex flex-col items-center px-5 py-16 text-center">
            <span className="flex size-12 items-center justify-center rounded bg-blue-tint text-accent-blue">
              <IconUsers className="text-headline-md" />
            </span>
            <h2 className="mt-4 font-headline text-headline-md text-deep-navy">
              {hasSearch ? 'Pengguna tidak ditemukan' : 'Belum ada pengguna'}
            </h2>
            <p className="mt-1 max-w-sm font-body text-body-sm text-slate-muted">
              {hasSearch
                ? `Tidak ada akun yang cocok dengan pencarian "${searchQuery}".`
                : 'Akun pengguna yang ditambahkan akan muncul di sini.'}
            </p>
            {hasSearch && (
              <Button
                variant="secondary"
                size="sm"
                className="mt-4"
                onClick={() => setSearchInput('')}
              >
                Hapus pencarian
              </Button>
            )}
          </div>
        ) : (
          <div className={loading ? 'opacity-60 transition-opacity' : 'transition-opacity'}>
            <ul className="divide-y divide-slate-border md:hidden">
              {users.map((item) => {
                const isSelf = currentUser?.id_user === item.id_user
                const isActive = item.status === 'aktif'

                return (
                  <li key={item.id_user} className="px-4 py-4 sm:px-5">
                    <div className="flex items-start gap-3">
                      <span
                        aria-hidden="true"
                        className="flex size-9 shrink-0 items-center justify-center rounded-full bg-deep-navy font-label text-label-md text-light-on-secondary"
                      >
                        {initials(item.nama_lengkap)}
                      </span>
                      <div className="min-w-0 flex-1">
                        <p className="font-title text-title-sm text-deep-navy">
                          {item.nama_lengkap}
                        </p>
                        <p className="truncate font-body text-body-sm text-slate-muted">
                          {item.email}
                        </p>
                        <p className="mt-1 font-body text-body-sm text-slate-muted">
                          <span className="font-mono text-mono-sm text-accent-blue">
                            {item.username}
                          </span>{' '}
                          · {formatDate(item.created_at)}
                        </p>
                      </div>
                      <Badge tone={isActive ? 'success' : 'neutral'} dot>
                        {isActive ? 'Aktif' : 'Nonaktif'}
                      </Badge>
                    </div>
                    <div className="mt-3 flex flex-wrap items-center justify-between gap-2">
                      <Badge tone="brand">{item.role.nama_role}</Badge>
                      {isSelf ? (
                        <span className="font-body text-body-sm text-slate-muted">Akun Anda</span>
                      ) : isActive ? (
                        <Button
                          size="sm"
                          variant="danger-ghost"
                          onClick={() => openStatusModal(item)}
                        >
                          Nonaktifkan
                        </Button>
                      ) : (
                        <Button size="sm" variant="secondary" onClick={() => openStatusModal(item)}>
                          Aktifkan
                        </Button>
                      )}
                    </div>
                  </li>
                )
              })}
            </ul>

            <TableWrap className="hidden md:block">
              <Table>
                <THead>
                  <tr>
                    <TH>Pengguna</TH>
                    <TH>Username</TH>
                    <TH>Peran</TH>
                    <TH>Status</TH>
                    <TH className="hidden whitespace-nowrap lg:table-cell">Dibuat</TH>
                    <TH className="text-right">Aksi</TH>
                  </tr>
                </THead>
                <TBody>
                  {users.map((item) => {
                    const isSelf = currentUser?.id_user === item.id_user
                    const isActive = item.status === 'aktif'

                    return (
                      <TR key={item.id_user}>
                        <TD>
                          <div className="flex items-center gap-3">
                            <span
                              aria-hidden="true"
                              className="flex size-9 shrink-0 items-center justify-center rounded-full bg-deep-navy font-label text-label-md text-light-on-secondary"
                            >
                              {initials(item.nama_lengkap)}
                            </span>
                            <div className="min-w-0">
                              <p className="font-title text-title-sm text-deep-navy">
                                {item.nama_lengkap}
                              </p>
                              <p className="truncate font-body text-body-sm text-slate-muted">
                                {item.email}
                              </p>
                            </div>
                          </div>
                        </TD>
                        <TD>
                          <span className="font-mono text-mono-sm text-accent-blue">
                            {item.username}
                          </span>
                        </TD>
                        <TD>
                          <Badge tone="brand">{item.role.nama_role}</Badge>
                        </TD>
                        <TD>
                          <Badge tone={isActive ? 'success' : 'neutral'} dot>
                            {isActive ? 'Aktif' : 'Nonaktif'}
                          </Badge>
                        </TD>
                        <TD className="hidden whitespace-nowrap text-slate-muted tabular-nums lg:table-cell">
                          {formatDate(item.created_at)}
                        </TD>
                        <TD className="text-right">
                          {isSelf ? (
                            <span className="font-body text-body-sm text-slate-muted">
                              Akun Anda
                            </span>
                          ) : isActive ? (
                            <Button
                              size="sm"
                              variant="danger-ghost"
                              onClick={() => openStatusModal(item)}
                            >
                              Nonaktifkan
                            </Button>
                          ) : (
                            <Button
                              size="sm"
                              variant="secondary"
                              onClick={() => openStatusModal(item)}
                            >
                              Aktifkan
                            </Button>
                          )}
                        </TD>
                      </TR>
                    )
                  })}
                </TBody>
              </Table>
            </TableWrap>
          </div>
        )}

        <Pagination meta={meta} onPageChange={setPage} disabled={loading} />
      </Card>

      <Modal
        open={target !== null}
        onClose={closeStatusModal}
        title={deactivating ? 'Nonaktifkan pengguna?' : 'Aktifkan pengguna?'}
        description={
          target
            ? deactivating
              ? `${target.nama_lengkap} (@${target.username}) tidak akan bisa masuk lagi dan semua sesi aktifnya langsung dihentikan.`
              : `${target.nama_lengkap} (@${target.username}) akan bisa masuk kembali menggunakan akunnya.`
            : undefined
        }
        footer={
          <>
            <Button variant="secondary" onClick={closeStatusModal} disabled={updating}>
              Batal
            </Button>
            <Button
              variant={deactivating ? 'danger' : 'primary'}
              loading={updating}
              onClick={handleConfirmStatus}
            >
              {deactivating ? 'Ya, nonaktifkan' : 'Ya, aktifkan'}
            </Button>
          </>
        }
      >
        {updateError && <Alert tone="danger">{updateError}</Alert>}
      </Modal>
    </div>
  )
}
