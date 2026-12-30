import { useEffect, useId, useRef, useState, type FormEvent } from 'react'
import { Alert } from '../../components/ui/Alert'
import { Badge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { IconClose, IconSearch } from '../../components/ui/icons'
import { Input } from '../../components/ui/Input'
import { Modal } from '../../components/ui/Modal'
import { Select } from '../../components/ui/Select'
import { Spinner } from '../../components/ui/Spinner'
import { useToast } from '../../components/ui/toast-context'
import { getApiErrorMessage, getApiFieldErrors } from '../../lib/api'
import { formatNumber } from '../../lib/formatters'
import { inventoryApi } from './api'
import type { Item, MutationKind, StockMutationPayload } from './types'

interface StockMutationFormModalProps {
  kind: MutationKind
  open: boolean
  onClose: () => void
  onSaved: () => void
}

type StockMutationFormContentProps = Omit<StockMutationFormModalProps, 'open'>

type MutationField = 'id_item' | 'qty' | 'no_referensi' | 'keterangan'
type MutationFieldErrors = Partial<Record<MutationField, string>>

const KNOWN_FIELDS: MutationField[] = ['id_item', 'qty', 'no_referensi', 'keterangan']

const textareaClasses =
  'min-h-20 w-full rounded border border-slate-border bg-light-surface px-3 py-2 font-body text-body-sm text-deep-navy transition-colors duration-150 placeholder:text-slate-muted hover:border-light-outline focus:border-light-primary focus:ring-1 focus:ring-light-primary focus:outline-none disabled:cursor-not-allowed disabled:bg-light-surface-container disabled:text-slate-muted'

function StockMutationFormContent({ kind, onClose, onSaved }: StockMutationFormContentProps) {
  const toast = useToast()
  const formId = useId()
  const selectId = useId()
  const lastSearchQueryRef = useRef('')

  const [selectedItem, setSelectedItem] = useState<Item | null>(null)
  const [itemSearch, setItemSearch] = useState('')
  const [itemSearchQuery, setItemSearchQuery] = useState('')
  const [items, setItems] = useState<Item[]>([])
  const [itemsLoading, setItemsLoading] = useState(true)
  const [itemsError, setItemsError] = useState<string | null>(null)
  const [itemsReloadKey, setItemsReloadKey] = useState(0)

  const [qty, setQty] = useState('')
  const [noReferensi, setNoReferensi] = useState('')
  const [keterangan, setKeterangan] = useState('')
  const [fieldErrors, setFieldErrors] = useState<MutationFieldErrors>({})
  const [formError, setFormError] = useState<string | null>(null)
  const [submitting, setSubmitting] = useState(false)

  const isIncoming = kind === 'masuk'

  useEffect(() => {
    const timer = window.setTimeout(() => {
      const nextQuery = itemSearch.trim()
      if (nextQuery === lastSearchQueryRef.current) return

      lastSearchQueryRef.current = nextQuery
      setItemsLoading(true)
      setItemsError(null)
      setItemSearchQuery(nextQuery)
    }, 300)

    return () => window.clearTimeout(timer)
  }, [itemSearch])

  useEffect(() => {
    const controller = new AbortController()

    inventoryApi
      .listItems(
        {
          page: 1,
          per_page: 25,
          search: itemSearchQuery || undefined,
        },
        controller.signal,
      )
      .then((response) => {
        if (controller.signal.aborted) return
        setItems(response.data.data)
      })
      .catch((error: unknown) => {
        if (controller.signal.aborted) return
        setItemsError(getApiErrorMessage(error))
      })
      .finally(() => {
        if (!controller.signal.aborted) setItemsLoading(false)
      })

    return () => controller.abort()
  }, [itemSearchQuery, itemsReloadKey])

  const optionItems =
    selectedItem && !items.some((item) => item.id_item === selectedItem.id_item)
      ? [selectedItem, ...items]
      : items

  function handleClose() {
    if (submitting) return
    onClose()
  }

  function retryItems() {
    setItemsLoading(true)
    setItemsError(null)
    setItemsReloadKey((key) => key + 1)
  }

  function clearFieldError(field: MutationField) {
    setFieldErrors((previous) => {
      if (!previous[field]) return previous
      const next = { ...previous }
      delete next[field]
      return next
    })
    setFormError(null)
  }

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()

    const errors: MutationFieldErrors = {}
    const trimmedQty = qty.trim()
    const trimmedReference = noReferensi.trim()
    const trimmedNotes = keterangan.trim()
    const parsedQty = /^\d+$/.test(trimmedQty) ? Number(trimmedQty) : NaN

    if (!selectedItem) {
      errors.id_item = 'Barang wajib dipilih.'
    }

    if (!/^\d+$/.test(trimmedQty) || !Number.isSafeInteger(parsedQty) || parsedQty < 1) {
      errors.qty = 'Jumlah harus berupa bilangan bulat minimal 1.'
    } else if (parsedQty > 1_000_000) {
      errors.qty = 'Jumlah maksimal 1.000.000.'
    } else if (!isIncoming && selectedItem && parsedQty > selectedItem.stok_sekarang) {
      errors.qty = `Stok tidak mencukupi. Tersedia ${formatNumber(selectedItem.stok_sekarang)} ${selectedItem.satuan}.`
    }

    if (!trimmedReference) {
      errors.no_referensi = 'Nomor referensi wajib diisi.'
    } else if (trimmedReference.length > 30) {
      errors.no_referensi = 'Nomor referensi maksimal 30 karakter.'
    }

    if (trimmedNotes.length > 255) {
      errors.keterangan = 'Keterangan maksimal 255 karakter.'
    }

    setFieldErrors(errors)
    setFormError(null)

    if (Object.keys(errors).length > 0 || !selectedItem) return

    const payload: StockMutationPayload = {
      id_item: selectedItem.id_item,
      jenis_mutasi: kind,
      qty: parsedQty,
      no_referensi: trimmedReference,
      ...(trimmedNotes ? { keterangan: trimmedNotes } : {}),
    }

    setSubmitting(true)

    try {
      const response = await inventoryApi.recordMutation(payload)
      toast.success(response.data.message)
      onSaved()
    } catch (error) {
      const serverFieldErrors = getApiFieldErrors(error)
      const nextErrors: MutationFieldErrors = {}

      for (const field of KNOWN_FIELDS) {
        if (serverFieldErrors[field]) nextErrors[field] = serverFieldErrors[field]
      }

      if (Object.keys(nextErrors).length > 0) {
        setFieldErrors(nextErrors)
      } else {
        setFormError(getApiErrorMessage(error))
      }
    } finally {
      setSubmitting(false)
    }
  }

  const hasActiveSearch = itemSearchQuery !== ''

  return (
    <Modal
      open
      onClose={handleClose}
      title={isIncoming ? 'Catat Barang Masuk' : 'Catat Barang Keluar'}
      description={
        isIncoming
          ? 'Tambahkan stok barang dan catat sebagai mutasi masuk.'
          : 'Kurangi stok barang dan catat sebagai mutasi keluar. Stok tidak boleh negatif.'
      }
      size="lg"
      footer={
        <>
          <Button variant="secondary" onClick={handleClose} disabled={submitting}>
            Batal
          </Button>
          <Button type="submit" form={formId} loading={submitting}>
            {isIncoming ? 'Simpan Barang Masuk' : 'Simpan Barang Keluar'}
          </Button>
        </>
      }
    >
      <form id={formId} noValidate onSubmit={handleSubmit} className="flex flex-col gap-4">
        <div className="flex items-center gap-2">
          <Badge tone={isIncoming ? 'success' : 'danger'} dot>
            {isIncoming ? 'Mutasi Masuk' : 'Mutasi Keluar'}
          </Badge>
          <span className="font-body text-body-sm text-slate-muted">
            {isIncoming
              ? 'Stok barang akan bertambah sesuai jumlah.'
              : 'Stok barang akan berkurang sesuai jumlah.'}
          </span>
        </div>

        {formError && <Alert tone="danger">{formError}</Alert>}

        <div className="flex flex-col gap-1.5">
          <label htmlFor={selectId} className="font-label text-label-md text-deep-navy">
            Barang
          </label>
          <Input
            aria-label="Cari barang"
            placeholder="Cari nama atau barcode untuk mempersempit pilihan..."
            value={itemSearch}
            onChange={(event) => setItemSearch(event.target.value)}
            leading={<IconSearch className="text-title-md" />}
            trailing={
              itemSearch !== '' ? (
                <button
                  type="button"
                  onClick={() => setItemSearch('')}
                  aria-label="Hapus pencarian barang"
                  className="inline-flex size-7 items-center justify-center rounded text-slate-muted transition-colors hover:bg-light-surface-container hover:text-deep-navy"
                >
                  <IconClose className="text-title-md" />
                </button>
              ) : undefined
            }
            disabled={submitting}
          />
          <Select
            id={selectId}
            value={selectedItem ? String(selectedItem.id_item) : ''}
            onChange={(event) => {
              const value = event.target.value
              const nextItem = optionItems.find((item) => String(item.id_item) === value) ?? null
              setSelectedItem(nextItem)
              clearFieldError('id_item')
              clearFieldError('qty')
            }}
            disabled={submitting}
            error={fieldErrors.id_item}
          >
            <option value="">
              {itemsLoading && optionItems.length === 0 ? 'Memuat barang...' : 'Pilih barang'}
            </option>
            {optionItems.map((item) => (
              <option key={item.id_item} value={item.id_item}>
                {item.nama_item} - {item.kode_barcode} (stok {item.stok_sekarang} {item.satuan})
              </option>
            ))}
          </Select>

          {itemsLoading && (
            <span className="inline-flex items-center gap-1.5 font-body text-body-sm text-slate-muted">
              <Spinner className="size-3.5 text-accent-blue" />
              Memuat pilihan barang.
            </span>
          )}
          {!itemsLoading && itemsError && (
            <Alert
              tone="danger"
              action={
                <Button size="sm" variant="secondary" onClick={retryItems}>
                  Coba lagi
                </Button>
              }
            >
              {itemsError}
            </Alert>
          )}
          {!itemsLoading && !itemsError && optionItems.length === 0 && (
            <p className="font-body text-body-sm text-slate-muted">
              {hasActiveSearch
                ? 'Barang tidak ditemukan. Ubah kata kunci pencarian.'
                : 'Belum ada produk. Tambahkan produk terlebih dahulu di tab Data Produk.'}
            </p>
          )}
          {selectedItem && (
            <div className="flex flex-wrap items-center justify-between gap-2 rounded border border-slate-border bg-light-surface-container-low px-3 py-2 font-body text-body-sm text-slate-muted">
              <span>
                Stok saat ini:{' '}
                <span className="font-label text-label-md text-deep-navy tabular-nums">
                  {formatNumber(selectedItem.stok_sekarang)} {selectedItem.satuan}
                </span>
              </span>
              <span>
                Stok minimum:{' '}
                <span className="text-deep-navy tabular-nums">
                  {formatNumber(selectedItem.stok_minimum)} {selectedItem.satuan}
                </span>
              </span>
            </div>
          )}
        </div>

        <div className="grid gap-4 sm:grid-cols-2">
          <Input
            label="Jumlah"
            type="number"
            inputMode="numeric"
            min="1"
            step="1"
            value={qty}
            onChange={(event) => {
              setQty(event.target.value)
              clearFieldError('qty')
            }}
            placeholder="0"
            disabled={submitting}
            error={fieldErrors.qty}
          />

          <Input
            label="Nomor referensi"
            value={noReferensi}
            onChange={(event) => {
              setNoReferensi(event.target.value)
              clearFieldError('no_referensi')
            }}
            placeholder={isIncoming ? 'Contoh: BM-001' : 'Contoh: BK-001'}
            maxLength={30}
            autoComplete="off"
            spellCheck={false}
            disabled={submitting}
            error={fieldErrors.no_referensi}
            hint="Maksimal 30 karakter, dipakai untuk menelusuri mutasi."
          />
        </div>

        <div className="flex flex-col gap-1.5">
          <label
            htmlFor={`${formId}-keterangan`}
            className="font-label text-label-md text-deep-navy"
          >
            Keterangan (opsional)
          </label>
          <textarea
            id={`${formId}-keterangan`}
            value={keterangan}
            onChange={(event) => {
              setKeterangan(event.target.value)
              clearFieldError('keterangan')
            }}
            rows={2}
            maxLength={255}
            placeholder={
              isIncoming
                ? 'Contoh: Penerimaan barang dari supplier'
                : 'Contoh: Barang rusak atau penyesuaian stok'
            }
            disabled={submitting}
            className={textareaClasses}
          />
          {fieldErrors.keterangan ? (
            <p className="font-label text-label-sm text-light-error">{fieldErrors.keterangan}</p>
          ) : (
            <p className="font-body text-body-sm text-slate-muted">
              Catatan singkat alasan mutasi stok.
            </p>
          )}
        </div>
      </form>
    </Modal>
  )
}

export function StockMutationFormModal({
  kind,
  open,
  onClose,
  onSaved,
}: StockMutationFormModalProps) {
  if (!open) return null

  return <StockMutationFormContent key={kind} kind={kind} onClose={onClose} onSaved={onSaved} />
}
