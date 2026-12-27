import { useEffect, useId, useState, type FormEvent } from 'react'
import { Alert } from '../../components/ui/Alert'
import { Badge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { IconClose, IconPlus, IconScm, IconSearch } from '../../components/ui/icons'
import { Input, inputClasses } from '../../components/ui/Input'
import { Modal } from '../../components/ui/Modal'
import { PageHeader } from '../../components/ui/PageHeader'
import { Pagination, type PaginationMeta } from '../../components/ui/Pagination'
import { Select } from '../../components/ui/Select'
import { Spinner } from '../../components/ui/Spinner'
import { Table, TableWrap, TBody, TD, TH, THead, TR } from '../../components/ui/Table'
import { useToast } from '../../components/ui/toast-context'
import { getApiErrorMessage, getApiFieldErrors } from '../../lib/api'
import { cn } from '../../lib/cn'
import { hasRoleAccess } from '../../routes/menu'
import { useAuth } from '../auth/auth-context'
import type { ActiveStatus, UserRole } from '../auth/types'
import { scmApi } from './api'
import type { Supplier, SupplierPayload } from './types'

const PER_PAGE = 10
const WRITE_ROLES: UserRole[] = ['Admin', 'Staff Pembelian']

interface SuppliersResult {
  key: string
  suppliers: Supplier[]
  meta: PaginationMeta | null
  error: string | null
}

interface SupplierFormState {
  kode_supplier: string
  nama_supplier: string
  kontak_person: string
  no_telepon: string
  email: string
  alamat: string
  status: ActiveStatus
}

const EMPTY_FORM: SupplierFormState = {
  kode_supplier: '',
  nama_supplier: '',
  kontak_person: '',
  no_telepon: '',
  email: '',
  alamat: '',
  status: 'aktif',
}

function supplierToForm(supplier: Supplier): SupplierFormState {
  return {
    kode_supplier: supplier.kode_supplier,
    nama_supplier: supplier.nama_supplier,
    kontak_person: supplier.kontak_person ?? '',
    no_telepon: supplier.no_telepon,
    email: supplier.email ?? '',
    alamat: supplier.alamat ?? '',
    status: supplier.status,
  }
}

export function SuppliersPage() {
  const { user } = useAuth()
  const toast = useToast()
  const addressId = useId()

  const canManage = hasRoleAccess(user?.role.nama_role, WRITE_ROLES)

  const [searchInput, setSearchInput] = useState('')
  const [searchQuery, setSearchQuery] = useState('')
  const [statusFilter, setStatusFilter] = useState<'' | ActiveStatus>('')
  const [page, setPage] = useState(1)
  const [reloadKey, setReloadKey] = useState(0)
  const [result, setResult] = useState<SuppliersResult | null>(null)

  const [formOpen, setFormOpen] = useState(false)
  const [editing, setEditing] = useState<Supplier | null>(null)
  const [form, setForm] = useState<SupplierFormState>(EMPTY_FORM)
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({})
  const [formError, setFormError] = useState<string | null>(null)
  const [saving, setSaving] = useState(false)

  const [statusTarget, setStatusTarget] = useState<Supplier | null>(null)
  const [statusError, setStatusError] = useState<string | null>(null)
  const [updatingStatus, setUpdatingStatus] = useState(false)

  const [deleteTarget, setDeleteTarget] = useState<Supplier | null>(null)
  const [deleteError, setDeleteError] = useState<string | null>(null)
  const [deleting, setDeleting] = useState(false)

  const requestKey = `${page}|${searchQuery}|${statusFilter}|${reloadKey}`
  const loading = result?.key !== requestKey
  const suppliers = result?.suppliers ?? []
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
    const key = `${page}|${searchQuery}|${statusFilter}|${reloadKey}`

    scmApi
      .listSuppliers(
        {
          page,
          per_page: PER_PAGE,
          search: searchQuery || undefined,
          status: statusFilter || undefined,
        },
        controller.signal,
      )
      .then((response) => {
        if (controller.signal.aborted) return

        const nextMeta = response.data.meta
        if (nextMeta && nextMeta.last_page >= 1 && page > nextMeta.last_page) {
          setPage(nextMeta.last_page)
          return
        }

        setResult({ key, suppliers: response.data.data, meta: nextMeta, error: null })
      })
      .catch((error: unknown) => {
        if (controller.signal.aborted) return
        setResult((previous) => ({
          key,
          suppliers: previous?.suppliers ?? [],
          meta: previous?.meta ?? null,
          error: getApiErrorMessage(error),
        }))
      })

    return () => controller.abort()
  }, [page, searchQuery, statusFilter, reloadKey])

  function openCreateModal() {
    setEditing(null)
    setForm(EMPTY_FORM)
    setFieldErrors({})
    setFormError(null)
    setFormOpen(true)
  }

  function openEditModal(supplier: Supplier) {
    setEditing(supplier)
    setForm(supplierToForm(supplier))
    setFieldErrors({})
    setFormError(null)
    setFormOpen(true)
  }

  function closeFormModal() {
    if (saving) return
    setFormOpen(false)
    setEditing(null)
    setFieldErrors({})
    setFormError(null)
  }

  function updateField<K extends keyof SupplierFormState>(field: K, value: SupplierFormState[K]) {
    setForm((prev) => ({ ...prev, [field]: value }))
    if (fieldErrors[field]) {
      setFieldErrors((prev) => {
        const next = { ...prev }
        delete next[field]
        return next
      })
    }
  }

  async function handleFormSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()

    const clientErrors: Record<string, string> = {}
    if (!form.nama_supplier.trim()) {
      clientErrors.nama_supplier = 'Nama supplier wajib diisi.'
    }
    if (!form.no_telepon.trim()) {
      clientErrors.no_telepon = 'Nomor telepon wajib diisi.'
    }
    if (editing && !form.kode_supplier.trim()) {
      clientErrors.kode_supplier = 'Kode supplier wajib diisi.'
    }

    if (Object.keys(clientErrors).length > 0) {
      setFieldErrors(clientErrors)
      return
    }

    const payload: SupplierPayload = {
      nama_supplier: form.nama_supplier.trim(),
      no_telepon: form.no_telepon.trim(),
      kontak_person: form.kontak_person.trim() || undefined,
      email: form.email.trim() || undefined,
      alamat: form.alamat.trim() || undefined,
      status: form.status,
    }

    if (form.kode_supplier.trim() !== '') {
      payload.kode_supplier = form.kode_supplier.trim()
    }

    setSaving(true)
    setFieldErrors({})
    setFormError(null)

    try {
      const response = editing
        ? await scmApi.updateSupplier(editing.id_supplier, payload)
        : await scmApi.createSupplier(payload)

      toast.success(response.data.message)
      setFormOpen(false)
      setEditing(null)
      setReloadKey((key) => key + 1)
    } catch (error) {
      const errors = getApiFieldErrors(error)
      if (Object.keys(errors).length > 0) {
        setFieldErrors(errors)
      } else {
        setFormError(getApiErrorMessage(error))
      }
    } finally {
      setSaving(false)
    }
  }

  function openStatusModal(supplier: Supplier) {
    setStatusTarget(supplier)
    setStatusError(null)
  }

  function closeStatusModal() {
    if (updatingStatus) return
    setStatusTarget(null)
    setStatusError(null)
  }

  async function handleConfirmStatus() {
    if (!statusTarget) return

    const nextStatus: ActiveStatus = statusTarget.status === 'aktif' ? 'nonaktif' : 'aktif'
    setUpdatingStatus(true)
    setStatusError(null)

    try {
      const response = await scmApi.updateSupplierStatus(statusTarget.id_supplier, nextStatus)
      toast.success(response.data.message)
      setStatusTarget(null)
      setReloadKey((key) => key + 1)
    } catch (error) {
      setStatusError(getApiErrorMessage(error))
    } finally {
      setUpdatingStatus(false)
    }
  }

  function openDeleteModal(supplier: Supplier) {
    setDeleteTarget(supplier)
    setDeleteError(null)
  }

  function closeDeleteModal() {
    if (deleting) return
    setDeleteTarget(null)
    setDeleteError(null)
  }

  async function handleConfirmDelete() {
    if (!deleteTarget) return

    setDeleting(true)
    setDeleteError(null)

    try {
      const response = await scmApi.deleteSupplier(deleteTarget.id_supplier)
      toast.success(response.data.message)
      setDeleteTarget(null)
      setReloadKey((key) => key + 1)
    } catch (error) {
      setDeleteError(getApiErrorMessage(error))
    } finally {
      setDeleting(false)
    }
  }

  function resetFilters() {
    setSearchInput('')
    setSearchQuery('')
    setStatusFilter('')
    setPage(1)
  }

  const hasFilters = searchQuery !== '' || statusFilter !== ''
  const deactivating = statusTarget?.status === 'aktif'

  return (
    <div className="flex flex-col gap-6">
      <PageHeader
        title="Data Supplier"
        description="Kelola profil pemasok, kontak PIC, dan status aktif supplier untuk pengadaan barang Swalayan Hari Hari."
        actions={
          canManage ? (
            <Button onClick={openCreateModal}>
              <IconPlus className="text-title-md" />
              <span>Tambah Supplier</span>
            </Button>
          ) : undefined
        }
      />

      <Card className="overflow-hidden">
        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-border px-5 py-4">
          <div className="flex w-full flex-wrap items-center gap-3 sm:w-auto sm:flex-1">
            <Input
              aria-label="Cari supplier"
              placeholder="Cari kode, nama supplier, PIC, atau telepon…"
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
            <Select
              aria-label="Filter status supplier"
              value={statusFilter}
              onChange={(event) => {
                setStatusFilter(event.target.value as '' | ActiveStatus)
                setPage(1)
              }}
              containerClassName="w-full sm:w-44"
            >
              <option value="">Semua status</option>
              <option value="aktif">Aktif</option>
              <option value="nonaktif">Nonaktif</option>
            </Select>
          </div>
          {meta && (
            <p className="font-body text-body-sm text-slate-muted">
              Total{' '}
              <span className="font-label text-label-md text-deep-navy tabular-nums">
                {meta.total}
              </span>{' '}
              supplier
            </p>
          )}
        </div>

        {loading && suppliers.length === 0 ? (
          <div className="flex items-center justify-center gap-2.5 px-5 py-16 font-body text-body-sm text-slate-muted">
            <Spinner className="size-4 text-accent-blue" />
            Memuat data supplier…
          </div>
        ) : loadError ? (
          <div className="p-5">
            <Alert
              tone="danger"
              title="Gagal memuat data supplier"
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
        ) : suppliers.length === 0 ? (
          <div className="flex flex-col items-center px-5 py-16 text-center">
            <span className="flex size-12 items-center justify-center rounded bg-blue-tint text-accent-blue">
              <IconScm className="text-headline-md" />
            </span>
            <h2 className="mt-4 font-headline text-headline-md text-deep-navy">
              {hasFilters ? 'Supplier tidak ditemukan' : 'Belum ada data supplier'}
            </h2>
            <p className="mt-1 max-w-sm font-body text-body-sm text-slate-muted">
              {hasFilters
                ? 'Tidak ada supplier yang sesuai dengan pencarian atau filter status saat ini.'
                : 'Tambahkan pemasok pertama untuk mulai mencatat Purchase Order.'}
            </p>
            <div className="mt-4 flex flex-wrap justify-center gap-2">
              {hasFilters && (
                <Button variant="secondary" size="sm" onClick={resetFilters}>
                  Reset filter
                </Button>
              )}
              {!hasFilters && canManage && (
                <Button size="sm" onClick={openCreateModal}>
                  <IconPlus className="text-title-sm" />
                  <span>Tambah Supplier</span>
                </Button>
              )}
            </div>
          </div>
        ) : (
          <div className={loading ? 'opacity-60 transition-opacity' : 'transition-opacity'}>
            <ul className="divide-y divide-slate-border md:hidden">
              {suppliers.map((item) => {
                const isActive = item.status === 'aktif'

                return (
                  <li key={item.id_supplier} className="px-4 py-4 sm:px-5">
                    <div className="flex items-start justify-between gap-3">
                      <div className="min-w-0 flex-1">
                        <span className="font-mono text-mono-sm text-accent-blue">
                          {item.kode_supplier}
                        </span>
                        <p className="mt-0.5 font-title text-title-sm text-deep-navy">
                          {item.nama_supplier}
                        </p>
                        <p className="mt-1 font-body text-body-sm text-slate-muted">
                          {item.kontak_person ? `PIC: ${item.kontak_person}` : 'PIC belum diisi'} ·{' '}
                          <span className="tabular-nums">{item.no_telepon}</span>
                        </p>
                        {item.alamat && (
                          <p className="mt-1 line-clamp-2 font-body text-body-sm text-slate-muted">
                            {item.alamat}
                          </p>
                        )}
                      </div>
                      <Badge tone={isActive ? 'success' : 'neutral'} dot>
                        {isActive ? 'Aktif' : 'Nonaktif'}
                      </Badge>
                    </div>
                    <div className="mt-3 flex flex-wrap items-center justify-between gap-2">
                      <span className="font-body text-body-sm text-slate-muted tabular-nums">
                        {item.total_transaksi} transaksi PO
                      </span>
                      {canManage && (
                        <div className="flex flex-wrap items-center gap-2">
                          <Button size="sm" variant="secondary" onClick={() => openEditModal(item)}>
                            Edit
                          </Button>
                          <Button
                            size="sm"
                            variant={isActive ? 'danger-ghost' : 'secondary'}
                            onClick={() => openStatusModal(item)}
                          >
                            {isActive ? 'Nonaktifkan' : 'Aktifkan'}
                          </Button>
                          <Button
                            size="sm"
                            variant="danger-ghost"
                            onClick={() => openDeleteModal(item)}
                          >
                            Hapus
                          </Button>
                        </div>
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
                    <TH>Kode</TH>
                    <TH>Nama Supplier</TH>
                    <TH>Kontak &amp; Telepon</TH>
                    <TH className="hidden xl:table-cell">Alamat</TH>
                    <TH className="text-right whitespace-nowrap">Total PO</TH>
                    <TH>Status</TH>
                    {canManage && <TH className="text-right">Aksi</TH>}
                  </tr>
                </THead>
                <TBody>
                  {suppliers.map((item) => {
                    const isActive = item.status === 'aktif'

                    return (
                      <TR key={item.id_supplier}>
                        <TD className="whitespace-nowrap">
                          <span className="font-mono text-mono-sm text-accent-blue">
                            {item.kode_supplier}
                          </span>
                        </TD>
                        <TD>
                          <div className="min-w-0">
                            <p className="font-title text-title-sm text-deep-navy">
                              {item.nama_supplier}
                            </p>
                            {item.email && (
                              <p className="truncate font-body text-body-sm text-slate-muted">
                                {item.email}
                              </p>
                            )}
                          </div>
                        </TD>
                        <TD>
                          <p className="font-body text-body-sm text-deep-navy">
                            {item.kontak_person || '-'}
                          </p>
                          <p className="font-body text-body-sm text-slate-muted tabular-nums">
                            {item.no_telepon}
                          </p>
                        </TD>
                        <TD className="hidden max-w-xs truncate text-slate-muted xl:table-cell">
                          {item.alamat || '-'}
                        </TD>
                        <TD className="text-right font-label text-label-md text-deep-navy tabular-nums">
                          {item.total_transaksi}
                        </TD>
                        <TD>
                          <Badge tone={isActive ? 'success' : 'neutral'} dot>
                            {isActive ? 'Aktif' : 'Nonaktif'}
                          </Badge>
                        </TD>
                        {canManage && (
                          <TD className="text-right whitespace-nowrap">
                            <div className="inline-flex items-center justify-end gap-1.5">
                              <Button
                                size="sm"
                                variant="secondary"
                                onClick={() => openEditModal(item)}
                              >
                                Edit
                              </Button>
                              <Button
                                size="sm"
                                variant={isActive ? 'danger-ghost' : 'secondary'}
                                onClick={() => openStatusModal(item)}
                              >
                                {isActive ? 'Nonaktifkan' : 'Aktifkan'}
                              </Button>
                              <Button
                                size="sm"
                                variant="danger-ghost"
                                onClick={() => openDeleteModal(item)}
                              >
                                Hapus
                              </Button>
                            </div>
                          </TD>
                        )}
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
        open={formOpen}
        onClose={closeFormModal}
        size="lg"
        title={editing ? 'Edit Supplier' : 'Tambah Supplier Baru'}
        description={
          editing
            ? `Perbarui data profil untuk ${editing.nama_supplier}.`
            : 'Isi data pemasok. Kode supplier dibuat otomatis jika dibiarkan kosong.'
        }
        footer={
          <>
            <Button variant="secondary" onClick={closeFormModal} disabled={saving}>
              Batal
            </Button>
            <Button type="submit" form="supplier-form" loading={saving}>
              {editing ? 'Simpan Perubahan' : 'Simpan Supplier'}
            </Button>
          </>
        }
      >
        <form id="supplier-form" onSubmit={handleFormSubmit} className="flex flex-col gap-4" noValidate>
          {formError && <Alert tone="danger">{formError}</Alert>}

          <div className="grid gap-4 sm:grid-cols-2">
            <Input
              label="Kode Supplier"
              placeholder="Otomatis (mis. SUP-001)"
              hint={editing ? undefined : 'Kosongkan untuk kode otomatis.'}
              value={form.kode_supplier}
              onChange={(event) => updateField('kode_supplier', event.target.value)}
              error={fieldErrors.kode_supplier}
              maxLength={20}
              disabled={saving}
            />
            <Input
              label="Nama Supplier"
              placeholder="PT Sumber Pangan Jaya"
              value={form.nama_supplier}
              onChange={(event) => updateField('nama_supplier', event.target.value)}
              error={fieldErrors.nama_supplier}
              maxLength={100}
              required
              disabled={saving}
            />
          </div>

          <div className="grid gap-4 sm:grid-cols-2">
            <Input
              label="Nama PIC (Kontak Person)"
              placeholder="Budi Santoso"
              value={form.kontak_person}
              onChange={(event) => updateField('kontak_person', event.target.value)}
              error={fieldErrors.kontak_person}
              maxLength={100}
              disabled={saving}
            />
            <Input
              label="Nomor Telepon"
              type="tel"
              placeholder="081234567890"
              value={form.no_telepon}
              onChange={(event) => updateField('no_telepon', event.target.value)}
              error={fieldErrors.no_telepon}
              maxLength={20}
              required
              disabled={saving}
            />
          </div>

          <div className="grid gap-4 sm:grid-cols-2">
            <Input
              label="Email"
              type="email"
              placeholder="pic@supplier.co.id"
              value={form.email}
              onChange={(event) => updateField('email', event.target.value)}
              error={fieldErrors.email}
              maxLength={100}
              disabled={saving}
            />
            <Select
              label="Status"
              value={form.status}
              onChange={(event) => updateField('status', event.target.value as ActiveStatus)}
              error={fieldErrors.status}
              disabled={saving}
            >
              <option value="aktif">Aktif</option>
              <option value="nonaktif">Nonaktif</option>
            </Select>
          </div>

          <div className="flex flex-col gap-1.5">
            <label htmlFor={addressId} className="font-label text-label-md text-deep-navy">
              Alamat Gudang / Kantor
            </label>
            <textarea
              id={addressId}
              rows={3}
              placeholder="Jl. Industri Raya No. 12, Bekasi"
              value={form.alamat}
              onChange={(event) => updateField('alamat', event.target.value)}
              disabled={saving}
              className={cn(
                inputClasses,
                'h-auto py-2',
                fieldErrors.alamat
                  ? 'border-light-error focus:border-light-error focus:ring-light-error'
                  : 'border-slate-border',
              )}
            />
            {fieldErrors.alamat && (
              <p className="font-label text-label-sm text-light-error">{fieldErrors.alamat}</p>
            )}
          </div>
        </form>
      </Modal>

      <Modal
        open={statusTarget !== null}
        onClose={closeStatusModal}
        title={deactivating ? 'Nonaktifkan supplier?' : 'Aktifkan supplier?'}
        description={
          statusTarget
            ? deactivating
              ? `${statusTarget.nama_supplier} (${statusTarget.kode_supplier}) tidak akan muncul sebagai pilihan aktif saat membuat Purchase Order baru.`
              : `${statusTarget.nama_supplier} (${statusTarget.kode_supplier}) akan aktif kembali untuk transaksi pengadaan.`
            : undefined
        }
        footer={
          <>
            <Button variant="secondary" onClick={closeStatusModal} disabled={updatingStatus}>
              Batal
            </Button>
            <Button
              variant={deactivating ? 'danger' : 'primary'}
              loading={updatingStatus}
              onClick={handleConfirmStatus}
            >
              {deactivating ? 'Ya, nonaktifkan' : 'Ya, aktifkan'}
            </Button>
          </>
        }
      >
        {statusError && <Alert tone="danger">{statusError}</Alert>}
      </Modal>

      <Modal
        open={deleteTarget !== null}
        onClose={closeDeleteModal}
        title="Hapus supplier?"
        description={
          deleteTarget
            ? `Data ${deleteTarget.nama_supplier} (${deleteTarget.kode_supplier}) akan dihapus permanen. Supplier yang sudah memiliki barang atau Purchase Order tidak dapat dihapus.`
            : undefined
        }
        footer={
          <>
            <Button variant="secondary" onClick={closeDeleteModal} disabled={deleting}>
              Batal
            </Button>
            <Button variant="danger" loading={deleting} onClick={handleConfirmDelete}>
              Ya, hapus
            </Button>
          </>
        }
      >
        {deleteError && <Alert tone="danger">{deleteError}</Alert>}
      </Modal>
    </div>
  )
}
