import { useEffect, useState } from 'react'
import { Alert } from '../../components/ui/Alert'
import { Badge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { IconClose, IconPlus, IconSearch, MaterialSymbol } from '../../components/ui/icons'
import { Input } from '../../components/ui/Input'
import { Modal } from '../../components/ui/Modal'
import { Spinner } from '../../components/ui/Spinner'
import { Table, TableWrap, TBody, TD, TH, THead, TR } from '../../components/ui/Table'
import { useToast } from '../../components/ui/toast-context'
import { getApiErrorMessage } from '../../lib/api'
import { formatDate, formatNumber } from '../../lib/formatters'
import { inventoryApi } from './api'
import { CategoryFormModal } from './CategoryFormModal'
import { InventoryEmptyState } from './InventoryShared'
import type { Category } from './types'

interface CategoriesTabProps {
  canWrite: boolean
  refreshKey: number
  onChanged: () => void
}

interface CategoriesResult {
  key: string
  categories: Category[]
  total: number
  error: string | null
}

export function CategoriesTab({ canWrite, refreshKey, onChanged }: CategoriesTabProps) {
  const toast = useToast()

  const [searchInput, setSearchInput] = useState('')
  const [searchQuery, setSearchQuery] = useState('')
  const [reloadKey, setReloadKey] = useState(0)
  const [result, setResult] = useState<CategoriesResult | null>(null)

  const [modalOpen, setModalOpen] = useState(false)
  const [editingCategory, setEditingCategory] = useState<Category | null>(null)

  const [deleteTarget, setDeleteTarget] = useState<Category | null>(null)
  const [deleting, setDeleting] = useState(false)
  const [deleteError, setDeleteError] = useState<string | null>(null)

  const requestKey = `${searchQuery}|${refreshKey}|${reloadKey}`
  const loading = result?.key !== requestKey
  const categories = result?.categories ?? []
  const loadError = loading ? null : (result?.error ?? null)
  const meta = result?.total ?? 0
  const hasSearch = searchQuery !== ''

  useEffect(() => {
    const timer = window.setTimeout(() => {
      setSearchQuery(searchInput.trim())
    }, 350)

    return () => window.clearTimeout(timer)
  }, [searchInput])

  useEffect(() => {
    const controller = new AbortController()
    const key = `${searchQuery}|${refreshKey}|${reloadKey}`

    inventoryApi
      .listCategories(searchQuery || undefined, controller.signal)
      .then((response) => {
        if (controller.signal.aborted) return
        setResult({
          key,
          categories: response.data.data,
          total: response.data.meta?.total ?? response.data.data.length,
          error: null,
        })
      })
      .catch((error: unknown) => {
        if (controller.signal.aborted) return
        setResult((previous) => ({
          key,
          categories: previous?.categories ?? [],
          total: previous?.total ?? 0,
          error: getApiErrorMessage(error),
        }))
      })

    return () => controller.abort()
  }, [searchQuery, refreshKey, reloadKey])

  function openCreateModal() {
    setEditingCategory(null)
    setModalOpen(true)
  }

  function openEditModal(category: Category) {
    setEditingCategory(category)
    setModalOpen(true)
  }

  function closeModal() {
    setModalOpen(false)
    setEditingCategory(null)
  }

  function handleSaved() {
    closeModal()
    onChanged()
  }

  async function handleConfirmDelete() {
    if (!deleteTarget) return

    setDeleting(true)
    setDeleteError(null)

    try {
      const response = await inventoryApi.deleteCategory(deleteTarget.id_kategori)
      toast.success(response.data.message)
      setDeleteTarget(null)
      onChanged()
    } catch (error) {
      setDeleteError(getApiErrorMessage(error))
    } finally {
      setDeleting(false)
    }
  }

  return (
    <>
      <Card className="overflow-hidden">
        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-border px-5 py-4">
          <Input
            aria-label="Cari kategori"
            placeholder="Cari nama kategori..."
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

          <div className="flex items-center gap-3">
            <p className="font-body text-body-sm text-slate-muted">
              Total{' '}
              <span className="font-label text-label-md text-deep-navy tabular-nums">
                {formatNumber(meta)}
              </span>{' '}
              kategori
            </p>
            {canWrite && (
              <Button leftIcon={<IconPlus className="text-title-md" />} onClick={openCreateModal}>
                Tambah Kategori
              </Button>
            )}
          </div>
        </div>

        {loading && categories.length === 0 ? (
          <div className="flex items-center justify-center gap-2.5 px-5 py-16 font-body text-body-sm text-slate-muted">
            <Spinner className="size-4 text-accent-blue" />
            Memuat data kategori.
          </div>
        ) : loadError ? (
          <div className="p-5">
            <Alert
              tone="danger"
              title="Gagal memuat data kategori"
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
        ) : categories.length === 0 ? (
          <InventoryEmptyState
            icon="category"
            title={hasSearch ? 'Kategori tidak ditemukan' : 'Belum ada kategori'}
            description={
              hasSearch
                ? `Tidak ada kategori yang cocok dengan pencarian "${searchQuery}".`
                : canWrite
                  ? 'Tambahkan kategori untuk mengelompokkan produk di inventaris.'
                  : 'Kategori produk yang ditambahkan akan tampil di daftar ini.'
            }
            action={
              hasSearch ? (
                <Button variant="secondary" size="sm" onClick={() => setSearchInput('')}>
                  Hapus pencarian
                </Button>
              ) : canWrite ? (
                <Button
                  size="sm"
                  leftIcon={<IconPlus className="text-title-md" />}
                  onClick={openCreateModal}
                >
                  Tambah Kategori
                </Button>
              ) : undefined
            }
          />
        ) : (
          <div className={loading ? 'opacity-60 transition-opacity' : 'transition-opacity'}>
            <ul className="divide-y divide-slate-border md:hidden">
              {categories.map((category) => {
                const inUse = (category.items_count ?? 0) > 0

                return (
                  <li key={category.id_kategori} className="px-4 py-4 sm:px-5">
                    <div className="flex items-start justify-between gap-3">
                      <div className="min-w-0">
                        <p className="font-title text-title-sm text-deep-navy">
                          {category.nama_kategori}
                        </p>
                        <p className="mt-0.5 font-body text-body-sm text-slate-muted">
                          Dibuat {formatDate(category.created_at)}
                        </p>
                      </div>
                      <Badge tone={inUse ? 'brand' : 'neutral'}>
                        {formatNumber(category.items_count ?? 0)} produk
                      </Badge>
                    </div>
                    {canWrite && (
                      <div className="mt-3 flex justify-end gap-2">
                        <Button
                          size="sm"
                          variant="secondary"
                          onClick={() => openEditModal(category)}
                        >
                          Edit
                        </Button>
                        <Button
                          size="sm"
                          variant="danger-ghost"
                          disabled={inUse}
                          title={inUse ? 'Kategori masih digunakan oleh produk.' : undefined}
                          onClick={() => {
                            setDeleteError(null)
                            setDeleteTarget(category)
                          }}
                        >
                          Hapus
                        </Button>
                      </div>
                    )}
                  </li>
                )
              })}
            </ul>

            <TableWrap className="hidden md:block">
              <Table>
                <THead>
                  <tr>
                    <TH>Nama Kategori</TH>
                    <TH>Jumlah Produk</TH>
                    <TH className="hidden whitespace-nowrap lg:table-cell">Dibuat</TH>
                    {canWrite && <TH className="text-right">Aksi</TH>}
                  </tr>
                </THead>
                <TBody>
                  {categories.map((category) => {
                    const inUse = (category.items_count ?? 0) > 0

                    return (
                      <TR key={category.id_kategori}>
                        <TD>
                          <span className="font-title text-title-sm text-deep-navy">
                            {category.nama_kategori}
                          </span>
                        </TD>
                        <TD>
                          <Badge tone={inUse ? 'brand' : 'neutral'}>
                            {formatNumber(category.items_count ?? 0)} produk
                          </Badge>
                        </TD>
                        <TD className="hidden whitespace-nowrap text-slate-muted tabular-nums lg:table-cell">
                          {formatDate(category.created_at)}
                        </TD>
                        {canWrite && (
                          <TD className="text-right whitespace-nowrap">
                            <div className="inline-flex items-center gap-1">
                              <Button
                                size="sm"
                                variant="ghost"
                                onClick={() => openEditModal(category)}
                              >
                                <MaterialSymbol name="edit" className="text-title-md" />
                                Edit
                              </Button>
                              <Button
                                size="sm"
                                variant="danger-ghost"
                                disabled={inUse}
                                title={inUse ? 'Kategori masih digunakan oleh produk.' : undefined}
                                onClick={() => {
                                  setDeleteError(null)
                                  setDeleteTarget(category)
                                }}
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
      </Card>

      {canWrite && (
        <>
          <CategoryFormModal
            open={modalOpen}
            category={editingCategory}
            onClose={closeModal}
            onSaved={handleSaved}
          />

          <Modal
            open={deleteTarget !== null}
            onClose={() => {
              if (!deleting) setDeleteTarget(null)
            }}
            title="Hapus kategori?"
            description={
              deleteTarget
                ? `Kategori "${deleteTarget.nama_kategori}" akan dihapus permanen. Kategori yang masih dipakai produk tidak dapat dihapus.`
                : undefined
            }
            footer={
              <>
                <Button
                  variant="secondary"
                  onClick={() => setDeleteTarget(null)}
                  disabled={deleting}
                >
                  Batal
                </Button>
                <Button variant="danger" loading={deleting} onClick={handleConfirmDelete}>
                  Ya, hapus kategori
                </Button>
              </>
            }
          >
            {deleteError && <Alert tone="danger">{deleteError}</Alert>}
          </Modal>
        </>
      )}
    </>
  )
}
