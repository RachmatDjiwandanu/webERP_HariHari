import { useEffect, useState } from 'react'
import { Alert } from '../../components/ui/Alert'
import { Badge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { IconClose, IconPlus, IconSearch, MaterialSymbol } from '../../components/ui/icons'
import { Input } from '../../components/ui/Input'
import { Modal } from '../../components/ui/Modal'
import { Pagination, type PaginationMeta } from '../../components/ui/Pagination'
import { Select } from '../../components/ui/Select'
import { Spinner } from '../../components/ui/Spinner'
import { Table, TableWrap, TBody, TD, TH, THead, TR } from '../../components/ui/Table'
import { useToast } from '../../components/ui/toast-context'
import { getApiErrorMessage } from '../../lib/api'
import { cn } from '../../lib/cn'
import { formatNumber, formatRupiah } from '../../lib/formatters'
import { inventoryApi } from './api'
import { InventoryEmptyState, StockStatusBadge } from './InventoryShared'
import { ItemFormModal } from './ItemFormModal'
import type { Category, Item } from './types'

const PER_PAGE = 10

interface ProductsTabProps {
  canWrite: boolean
  refreshKey: number
  onChanged: () => void
}

interface ItemsResult {
  key: string
  items: Item[]
  meta: PaginationMeta | null
  error: string | null
}

export function ProductsTab({ canWrite, refreshKey, onChanged }: ProductsTabProps) {
  const toast = useToast()

  const [searchInput, setSearchInput] = useState('')
  const [searchQuery, setSearchQuery] = useState('')
  const [categoryFilter, setCategoryFilter] = useState('')
  const [lowStockOnly, setLowStockOnly] = useState(false)
  const [page, setPage] = useState(1)
  const [reloadKey, setReloadKey] = useState(0)
  const [result, setResult] = useState<ItemsResult | null>(null)

  const [categories, setCategories] = useState<Category[]>([])
  const [modalOpen, setModalOpen] = useState(false)
  const [editingItem, setEditingItem] = useState<Item | null>(null)

  const [deleteTarget, setDeleteTarget] = useState<Item | null>(null)
  const [deleting, setDeleting] = useState(false)
  const [deleteError, setDeleteError] = useState<string | null>(null)

  const requestKey = `${page}|${searchQuery}|${categoryFilter}|${lowStockOnly ? '1' : '0'}|${refreshKey}|${reloadKey}`
  const loading = result?.key !== requestKey
  const items = result?.items ?? []
  const meta = result?.meta ?? null
  const loadError = loading ? null : (result?.error ?? null)
  const hasFilter = searchQuery !== '' || categoryFilter !== '' || lowStockOnly

  useEffect(() => {
    const timer = window.setTimeout(() => {
      setSearchQuery(searchInput.trim())
      setPage(1)
    }, 350)

    return () => window.clearTimeout(timer)
  }, [searchInput])

  useEffect(() => {
    const controller = new AbortController()

    inventoryApi
      .listCategories(undefined, controller.signal)
      .then((response) => {
        if (controller.signal.aborted) return
        setCategories(response.data.data)
      })
      .catch(() => {
        // The filter dropdown stays usable without categories if this auxiliary request fails.
      })

    return () => controller.abort()
  }, [refreshKey])

  useEffect(() => {
    const controller = new AbortController()
    const key = `${page}|${searchQuery}|${categoryFilter}|${lowStockOnly ? '1' : '0'}|${refreshKey}|${reloadKey}`

    inventoryApi
      .listItems(
        {
          page,
          per_page: PER_PAGE,
          search: searchQuery || undefined,
          id_kategori: categoryFilter ? Number(categoryFilter) : undefined,
          low_stock: lowStockOnly ? true : undefined,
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

        setResult({ key, items: response.data.data, meta: nextMeta, error: null })
      })
      .catch((error: unknown) => {
        if (controller.signal.aborted) return
        setResult((previous) => ({
          key,
          items: previous?.items ?? [],
          meta: previous?.meta ?? null,
          error: getApiErrorMessage(error),
        }))
      })

    return () => controller.abort()
  }, [page, searchQuery, categoryFilter, lowStockOnly, refreshKey, reloadKey])

  function openCreateModal() {
    setEditingItem(null)
    setModalOpen(true)
  }

  function openEditModal(item: Item) {
    setEditingItem(item)
    setModalOpen(true)
  }

  function closeItemModal() {
    setModalOpen(false)
    setEditingItem(null)
  }

  function handleSaved() {
    closeItemModal()
    onChanged()
  }

  function clearFilters() {
    setSearchInput('')
    setSearchQuery('')
    setCategoryFilter('')
    setLowStockOnly(false)
    setPage(1)
  }

  async function handleConfirmDelete() {
    if (!deleteTarget) return

    setDeleting(true)
    setDeleteError(null)

    try {
      const response = await inventoryApi.deleteItem(deleteTarget.id_item)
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
        <div className="flex flex-col gap-3 border-b border-slate-border px-5 py-4">
          <div className="flex flex-wrap items-end justify-between gap-3">
            <div className="flex flex-1 flex-wrap items-end gap-3">
              <Input
                aria-label="Cari produk"
                placeholder="Cari nama barang atau barcode..."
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
                containerClassName="min-w-[220px] flex-1 sm:max-w-sm"
              />

              <Select
                aria-label="Filter kategori"
                value={categoryFilter}
                onChange={(event) => {
                  setCategoryFilter(event.target.value)
                  setPage(1)
                }}
                containerClassName="w-full sm:w-48"
              >
                <option value="">Semua kategori</option>
                {categories.map((category) => (
                  <option key={category.id_kategori} value={category.id_kategori}>
                    {category.nama_kategori}
                  </option>
                ))}
              </Select>

              <label className="inline-flex h-9 cursor-pointer items-center gap-2 rounded border border-slate-border bg-light-surface px-3 font-label text-label-md text-slate-muted transition-colors hover:bg-light-surface-container has-[:checked]:border-accent-blue has-[:checked]:bg-blue-tint has-[:checked]:text-accent-blue">
                <input
                  type="checkbox"
                  checked={lowStockOnly}
                  onChange={(event) => {
                    setLowStockOnly(event.target.checked)
                    setPage(1)
                  }}
                  className="size-3.5 accent-[#1d4ed8]"
                />
                Stok menipis
              </label>
            </div>

            <div className="flex items-center gap-3">
              {meta && (
                <p className="font-body text-body-sm text-slate-muted">
                  Total{' '}
                  <span className="font-label text-label-md text-deep-navy tabular-nums">
                    {formatNumber(meta.total)}
                  </span>{' '}
                  produk
                </p>
              )}
              {canWrite && (
                <Button leftIcon={<IconPlus className="text-title-md" />} onClick={openCreateModal}>
                  Tambah Produk
                </Button>
              )}
            </div>
          </div>

          {hasFilter && (
            <div className="flex flex-wrap items-center gap-2">
              <span className="font-body text-body-sm text-slate-muted">Filter aktif:</span>
              {searchQuery && <Badge tone="brand">Cari: {searchQuery}</Badge>}
              {categoryFilter && (
                <Badge tone="brand">
                  Kategori:{' '}
                  {categories.find((category) => String(category.id_kategori) === categoryFilter)
                    ?.nama_kategori ?? categoryFilter}
                </Badge>
              )}
              {lowStockOnly && (
                <Badge tone="warning" dot>
                  Stok menipis
                </Badge>
              )}
              <button
                type="button"
                onClick={clearFilters}
                className="font-label text-label-md text-accent-blue underline-offset-2 hover:underline"
              >
                Reset filter
              </button>
            </div>
          )}
        </div>

        {loading && items.length === 0 ? (
          <div className="flex items-center justify-center gap-2.5 px-5 py-16 font-body text-body-sm text-slate-muted">
            <Spinner className="size-4 text-accent-blue" />
            Memuat data produk.
          </div>
        ) : loadError ? (
          <div className="p-5">
            <Alert
              tone="danger"
              title="Gagal memuat data produk"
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
        ) : items.length === 0 ? (
          <InventoryEmptyState
            icon="inventory_2"
            title={hasFilter ? 'Produk tidak ditemukan' : 'Belum ada produk'}
            description={
              hasFilter
                ? 'Tidak ada produk yang sesuai dengan pencarian atau filter yang dipilih.'
                : canWrite
                  ? 'Tambahkan produk pertama untuk mulai mengelola persediaan barang.'
                  : 'Produk yang ditambahkan akan tampil di daftar ini.'
            }
            action={
              hasFilter ? (
                <Button variant="secondary" size="sm" onClick={clearFilters}>
                  Reset filter
                </Button>
              ) : canWrite ? (
                <Button
                  size="sm"
                  leftIcon={<IconPlus className="text-title-md" />}
                  onClick={openCreateModal}
                >
                  Tambah Produk
                </Button>
              ) : undefined
            }
          />
        ) : (
          <div className={loading ? 'opacity-60 transition-opacity' : 'transition-opacity'}>
            <ul className="divide-y divide-slate-border md:hidden">
              {items.map((item) => (
                <li key={item.id_item} className="px-4 py-4 sm:px-5">
                  <div className="flex items-start justify-between gap-3">
                    <div className="min-w-0">
                      <p className="font-title text-title-sm text-deep-navy">{item.nama_item}</p>
                      <p className="mt-0.5 font-mono text-mono-sm text-accent-blue">
                        {item.kode_barcode}
                      </p>
                    </div>
                    <StockStatusBadge item={item} />
                  </div>
                  <dl className="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 font-body text-body-sm">
                    <div>
                      <dt className="text-slate-muted">Kategori</dt>
                      <dd className="text-deep-navy">{item.kategori.nama_kategori}</dd>
                    </div>
                    <div>
                      <dt className="text-slate-muted">Supplier</dt>
                      <dd className="truncate text-deep-navy">{item.supplier.nama_supplier}</dd>
                    </div>
                    <div>
                      <dt className="text-slate-muted">Stok saat ini</dt>
                      <dd className="font-label text-label-md text-deep-navy tabular-nums">
                        {formatNumber(item.stok_sekarang)} {item.satuan}
                      </dd>
                    </div>
                    <div>
                      <dt className="text-slate-muted">Stok minimum</dt>
                      <dd className="text-deep-navy tabular-nums">
                        {formatNumber(item.stok_minimum)} {item.satuan}
                      </dd>
                    </div>
                    <div>
                      <dt className="text-slate-muted">Harga beli</dt>
                      <dd className="text-deep-navy tabular-nums">
                        {formatRupiah(item.harga_beli)}
                      </dd>
                    </div>
                    <div>
                      <dt className="text-slate-muted">Harga jual</dt>
                      <dd className="text-deep-navy tabular-nums">
                        {formatRupiah(item.harga_jual)}
                      </dd>
                    </div>
                  </dl>
                  {canWrite && (
                    <div className="mt-3 flex justify-end gap-2">
                      <Button size="sm" variant="secondary" onClick={() => openEditModal(item)}>
                        Edit
                      </Button>
                      <Button
                        size="sm"
                        variant="danger-ghost"
                        onClick={() => {
                          setDeleteError(null)
                          setDeleteTarget(item)
                        }}
                      >
                        Hapus
                      </Button>
                    </div>
                  )}
                </li>
              ))}
            </ul>

            <TableWrap className="hidden md:block">
              <Table>
                <THead>
                  <tr>
                    <TH>Produk</TH>
                    <TH>Kategori</TH>
                    <TH className="text-right">Harga Beli</TH>
                    <TH className="text-right">Harga Jual</TH>
                    <TH>Stok</TH>
                    <TH className="text-right">Stok Min.</TH>
                    <TH>Status</TH>
                    {canWrite && <TH className="text-right">Aksi</TH>}
                  </tr>
                </THead>
                <TBody>
                  {items.map((item) => (
                    <TR key={item.id_item}>
                      <TD>
                        <p className="font-title text-title-sm text-deep-navy">{item.nama_item}</p>
                        <p className="mt-0.5 font-mono text-mono-sm text-accent-blue">
                          {item.kode_barcode}
                        </p>
                        <p className="mt-0.5 font-body text-body-sm text-slate-muted">
                          {item.supplier.nama_supplier}
                        </p>
                      </TD>
                      <TD>
                        <Badge tone="neutral">{item.kategori.nama_kategori}</Badge>
                      </TD>
                      <TD className="text-right whitespace-nowrap tabular-nums">
                        {formatRupiah(item.harga_beli)}
                      </TD>
                      <TD className="text-right whitespace-nowrap tabular-nums">
                        {formatRupiah(item.harga_jual)}
                      </TD>
                      <TD className="whitespace-nowrap">
                        <span
                          className={cn(
                            'font-label text-label-lg tabular-nums',
                            item.stok_sekarang <= 0 ? 'text-light-error' : 'text-deep-navy',
                          )}
                        >
                          {formatNumber(item.stok_sekarang)}
                        </span>{' '}
                        <span className="font-body text-body-sm text-slate-muted">
                          {item.satuan}
                        </span>
                      </TD>
                      <TD className="text-right whitespace-nowrap tabular-nums">
                        {formatNumber(item.stok_minimum)}
                      </TD>
                      <TD>
                        <StockStatusBadge item={item} />
                      </TD>
                      {canWrite && (
                        <TD className="text-right whitespace-nowrap">
                          <div className="inline-flex items-center gap-1">
                            <Button size="sm" variant="ghost" onClick={() => openEditModal(item)}>
                              <MaterialSymbol name="edit" className="text-title-md" />
                              Edit
                            </Button>
                            <Button
                              size="sm"
                              variant="danger-ghost"
                              onClick={() => {
                                setDeleteError(null)
                                setDeleteTarget(item)
                              }}
                            >
                              Hapus
                            </Button>
                          </div>
                        </TD>
                      )}
                    </TR>
                  ))}
                </TBody>
              </Table>
            </TableWrap>
          </div>
        )}

        <Pagination meta={meta} onPageChange={setPage} disabled={loading} />
      </Card>

      <ItemFormModal
        open={modalOpen}
        item={editingItem}
        onClose={closeItemModal}
        onSaved={handleSaved}
      />

      <Modal
        open={deleteTarget !== null}
        onClose={() => {
          if (!deleting) setDeleteTarget(null)
        }}
        title="Hapus produk?"
        description={
          deleteTarget
            ? `${deleteTarget.nama_item} (${deleteTarget.kode_barcode}) akan dihapus permanen. Produk yang sudah memiliki riwayat mutasi stok atau transaksi tidak dapat dihapus.`
            : undefined
        }
        footer={
          <>
            <Button variant="secondary" onClick={() => setDeleteTarget(null)} disabled={deleting}>
              Batal
            </Button>
            <Button variant="danger" loading={deleting} onClick={handleConfirmDelete}>
              Ya, hapus produk
            </Button>
          </>
        }
      >
        {deleteError && <Alert tone="danger">{deleteError}</Alert>}
      </Modal>
    </>
  )
}
