import { useEffect, useId, useState, type FormEvent } from 'react'
import { Alert } from '../../components/ui/Alert'
import { Button } from '../../components/ui/Button'
import { Input } from '../../components/ui/Input'
import { Modal } from '../../components/ui/Modal'
import { Select } from '../../components/ui/Select'
import { Spinner } from '../../components/ui/Spinner'
import { useToast } from '../../components/ui/toast-context'
import { getApiErrorMessage, getApiFieldErrors } from '../../lib/api'
import { inventoryApi } from './api'
import type { Category, Item, ItemPayload, SupplierOption } from './types'

interface ItemFormModalProps {
  open: boolean
  item: Item | null
  onClose: () => void
  onSaved: () => void
}

type ItemFormContentProps = Omit<ItemFormModalProps, 'open'>

interface ItemFormState {
  kode_barcode: string
  nama_item: string
  id_kategori: string
  id_supplier: string
  satuan: string
  harga_beli: string
  harga_jual: string
  stok_awal: string
  stok_minimum: string
}

type ItemFormField = keyof ItemFormState
type ItemFormErrors = Partial<Record<ItemFormField, string>>

const EMPTY_FORM: ItemFormState = {
  kode_barcode: '',
  nama_item: '',
  id_kategori: '',
  id_supplier: '',
  satuan: '',
  harga_beli: '',
  harga_jual: '',
  stok_awal: '0',
  stok_minimum: '5',
}

const KNOWN_FIELDS: ItemFormField[] = [
  'kode_barcode',
  'nama_item',
  'id_kategori',
  'id_supplier',
  'satuan',
  'harga_beli',
  'harga_jual',
  'stok_awal',
  'stok_minimum',
]

function toFormState(item: Item): ItemFormState {
  return {
    kode_barcode: item.kode_barcode,
    nama_item: item.nama_item,
    id_kategori: String(item.id_kategori),
    id_supplier: String(item.id_supplier),
    satuan: item.satuan,
    harga_beli: String(item.harga_beli),
    harga_jual: String(item.harga_jual),
    stok_awal: String(item.stok_awal),
    stok_minimum: String(item.stok_minimum),
  }
}

function parseNonNegativeNumber(value: string): number | null {
  const trimmed = value.trim()
  if (trimmed === '') return null
  const parsed = Number(trimmed)
  if (!Number.isFinite(parsed) || parsed < 0) return null
  return parsed
}

function parseStockValue(value: string): number | null {
  const trimmed = value.trim()
  if (!/^\d+$/.test(trimmed)) return null
  const parsed = Number(trimmed)
  if (!Number.isSafeInteger(parsed) || parsed > 1_000_000) return null
  return parsed
}

function ItemFormContent({ item, onClose, onSaved }: ItemFormContentProps) {
  const toast = useToast()
  const formId = useId()
  const editing = item !== null

  const [form, setForm] = useState<ItemFormState>(() => (item ? toFormState(item) : EMPTY_FORM))
  const [fieldErrors, setFieldErrors] = useState<ItemFormErrors>({})
  const [formError, setFormError] = useState<string | null>(null)
  const [submitting, setSubmitting] = useState(false)

  const [categories, setCategories] = useState<Category[]>([])
  const [suppliers, setSuppliers] = useState<SupplierOption[]>([])
  const [optionsLoading, setOptionsLoading] = useState(true)
  const [optionsError, setOptionsError] = useState<string | null>(null)
  const [optionsReloadKey, setOptionsReloadKey] = useState(0)

  useEffect(() => {
    const controller = new AbortController()

    Promise.all([
      inventoryApi.listCategories(undefined, controller.signal),
      inventoryApi.supplierOptions(controller.signal),
    ])
      .then(([categoriesResponse, suppliersResponse]) => {
        if (controller.signal.aborted) return

        setCategories(categoriesResponse.data.data)

        const supplierOptions = suppliersResponse.data.data
        if (item && !supplierOptions.some((option) => option.id_supplier === item.id_supplier)) {
          setSuppliers([
            ...supplierOptions,
            {
              id_supplier: item.id_supplier,
              kode_supplier: item.supplier.kode_supplier,
              nama_supplier: item.supplier.nama_supplier,
            },
          ])
        } else {
          setSuppliers(supplierOptions)
        }
      })
      .catch((error: unknown) => {
        if (controller.signal.aborted) return
        setOptionsError(getApiErrorMessage(error))
      })
      .finally(() => {
        if (!controller.signal.aborted) setOptionsLoading(false)
      })

    return () => controller.abort()
  }, [item, optionsReloadKey])

  function handleClose() {
    if (submitting) return
    onClose()
  }

  function retryOptions() {
    setOptionsLoading(true)
    setOptionsError(null)
    setOptionsReloadKey((key) => key + 1)
  }

  function updateField(field: ItemFormField, value: string) {
    setForm((previous) => ({ ...previous, [field]: value }))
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

    const errors: ItemFormErrors = {}
    const kodeBarcode = form.kode_barcode.trim()
    const namaItem = form.nama_item.trim()
    const satuan = form.satuan.trim()
    const hargaBeli = parseNonNegativeNumber(form.harga_beli)
    const hargaJual = parseNonNegativeNumber(form.harga_jual)
    const stokMinimum = parseStockValue(form.stok_minimum)
    const stokAwal = parseStockValue(form.stok_awal)

    if (!kodeBarcode) errors.kode_barcode = 'Kode barcode wajib diisi.'
    else if (kodeBarcode.length > 50) errors.kode_barcode = 'Kode barcode maksimal 50 karakter.'

    if (!namaItem) errors.nama_item = 'Nama barang wajib diisi.'
    else if (namaItem.length > 150) errors.nama_item = 'Nama barang maksimal 150 karakter.'

    if (!form.id_kategori) errors.id_kategori = 'Kategori wajib dipilih.'
    if (!form.id_supplier) errors.id_supplier = 'Supplier wajib dipilih.'

    if (!satuan) errors.satuan = 'Satuan wajib diisi.'
    else if (satuan.length > 20) errors.satuan = 'Satuan maksimal 20 karakter.'

    if (hargaBeli === null) errors.harga_beli = 'Harga beli harus berupa angka 0 atau lebih.'
    if (hargaJual === null) errors.harga_jual = 'Harga jual harus berupa angka 0 atau lebih.'

    if (stokMinimum === null) {
      errors.stok_minimum = 'Stok minimum harus berupa bilangan bulat 0 sampai 1.000.000.'
    }

    if (!editing && stokAwal === null) {
      errors.stok_awal = 'Stok awal harus berupa bilangan bulat 0 sampai 1.000.000.'
    }

    setFieldErrors(errors)
    setFormError(null)

    if (Object.keys(errors).length > 0) return
    if (hargaBeli === null || hargaJual === null || stokMinimum === null) return

    const payload: ItemPayload = {
      kode_barcode: kodeBarcode,
      nama_item: namaItem,
      id_kategori: Number(form.id_kategori),
      id_supplier: Number(form.id_supplier),
      satuan,
      harga_beli: hargaBeli,
      harga_jual: hargaJual,
      stok_minimum: stokMinimum,
      ...(editing ? {} : { stok_awal: stokAwal ?? 0 }),
    }

    setSubmitting(true)

    try {
      const response = item
        ? await inventoryApi.updateItem(item.id_item, payload)
        : await inventoryApi.createItem(payload)

      toast.success(response.data.message)
      onSaved()
    } catch (error) {
      const serverFieldErrors = getApiFieldErrors(error)
      const nextErrors: ItemFormErrors = {}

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

  const noCategories = !optionsLoading && !optionsError && categories.length === 0
  const noSuppliers = !optionsLoading && !optionsError && suppliers.length === 0
  const optionsUnavailable = noCategories || noSuppliers

  return (
    <Modal
      open
      onClose={handleClose}
      title={editing ? 'Edit Produk' : 'Tambah Produk'}
      description={
        editing
          ? 'Perbarui identitas, kategori, harga, dan batas stok minimum barang.'
          : 'Lengkapi data barang. Stok awal akan dicatat sebagai mutasi masuk dengan referensi STOK-AWAL.'
      }
      size="lg"
      footer={
        <>
          <Button variant="secondary" onClick={handleClose} disabled={submitting}>
            Batal
          </Button>
          <Button
            type="submit"
            form={formId}
            loading={submitting}
            disabled={optionsLoading || Boolean(optionsError) || optionsUnavailable}
          >
            {editing ? 'Simpan Perubahan' : 'Tambah Produk'}
          </Button>
        </>
      }
    >
      <form id={formId} noValidate onSubmit={handleSubmit} className="flex flex-col gap-4">
        {formError && <Alert tone="danger">{formError}</Alert>}
        {optionsLoading && (
          <div className="flex items-center gap-2 font-body text-body-sm text-slate-muted">
            <Spinner className="size-4 text-accent-blue" />
            Memuat pilihan kategori dan supplier.
          </div>
        )}
        {optionsError && (
          <Alert
            tone="danger"
            title="Gagal memuat pilihan"
            action={
              <Button size="sm" variant="secondary" onClick={retryOptions}>
                Coba lagi
              </Button>
            }
          >
            {optionsError}
          </Alert>
        )}
        {noCategories && (
          <Alert tone="warning">
            Belum ada kategori produk. Tambahkan kategori terlebih dahulu melalui tab Kategori
            Produk.
          </Alert>
        )}
        {noSuppliers && (
          <Alert tone="warning">
            Belum ada supplier aktif. Data supplier diperlukan untuk menyimpan produk.
          </Alert>
        )}

        <div className="grid gap-4 sm:grid-cols-2">
          <Input
            label="Nama barang"
            value={form.nama_item}
            onChange={(event) => updateField('nama_item', event.target.value)}
            placeholder="Contoh: Indomie Goreng 85gr"
            maxLength={150}
            autoComplete="off"
            disabled={submitting}
            error={fieldErrors.nama_item}
            containerClassName="sm:col-span-2"
          />

          <Input
            label="Kode barcode"
            value={form.kode_barcode}
            onChange={(event) => updateField('kode_barcode', event.target.value)}
            placeholder="Scan atau ketik kode barcode"
            maxLength={50}
            autoComplete="off"
            spellCheck={false}
            disabled={submitting}
            error={fieldErrors.kode_barcode}
          />

          <Input
            label="Satuan"
            value={form.satuan}
            onChange={(event) => updateField('satuan', event.target.value)}
            placeholder="pcs, botol, kg"
            maxLength={20}
            autoComplete="off"
            disabled={submitting}
            error={fieldErrors.satuan}
          />

          <Select
            label="Kategori"
            value={form.id_kategori}
            onChange={(event) => updateField('id_kategori', event.target.value)}
            disabled={submitting || optionsLoading}
            error={fieldErrors.id_kategori}
          >
            <option value="">Pilih kategori</option>
            {categories.map((category) => (
              <option key={category.id_kategori} value={category.id_kategori}>
                {category.nama_kategori}
              </option>
            ))}
          </Select>

          <Select
            label="Supplier"
            value={form.id_supplier}
            onChange={(event) => updateField('id_supplier', event.target.value)}
            disabled={submitting || optionsLoading}
            error={fieldErrors.id_supplier}
          >
            <option value="">Pilih supplier</option>
            {suppliers.map((supplier) => (
              <option key={supplier.id_supplier} value={supplier.id_supplier}>
                {supplier.nama_supplier} ({supplier.kode_supplier})
              </option>
            ))}
          </Select>

          <Input
            label="Harga beli (Rp)"
            type="number"
            inputMode="decimal"
            min="0"
            step="0.01"
            value={form.harga_beli}
            onChange={(event) => updateField('harga_beli', event.target.value)}
            placeholder="0"
            disabled={submitting}
            error={fieldErrors.harga_beli}
          />

          <Input
            label="Harga jual (Rp)"
            type="number"
            inputMode="decimal"
            min="0"
            step="0.01"
            value={form.harga_jual}
            onChange={(event) => updateField('harga_jual', event.target.value)}
            placeholder="0"
            disabled={submitting}
            error={fieldErrors.harga_jual}
          />

          {editing ? (
            <div className="flex flex-col gap-1.5 rounded border border-slate-border bg-light-surface-container-low px-3 py-2.5 sm:col-span-1">
              <span className="font-label text-label-md text-slate-muted">Stok saat ini</span>
              <span className="font-title text-title-md text-deep-navy tabular-nums">
                {item.stok_sekarang} {item.satuan}
              </span>
              <span className="font-body text-body-sm text-slate-muted">
                Perubahan stok dilakukan melalui Barang Masuk atau Barang Keluar.
              </span>
            </div>
          ) : (
            <Input
              label="Stok awal"
              type="number"
              inputMode="numeric"
              min="0"
              step="1"
              value={form.stok_awal}
              onChange={(event) => updateField('stok_awal', event.target.value)}
              hint="Stok awal lebih dari 0 otomatis tercatat sebagai mutasi masuk STOK-AWAL."
              disabled={submitting}
              error={fieldErrors.stok_awal}
            />
          )}

          <Input
            label="Stok minimum"
            type="number"
            inputMode="numeric"
            min="0"
            step="1"
            value={form.stok_minimum}
            onChange={(event) => updateField('stok_minimum', event.target.value)}
            hint="Barang ditandai stok menipis saat stok saat ini sama dengan atau di bawah batas ini."
            disabled={submitting}
            error={fieldErrors.stok_minimum}
            containerClassName={editing ? 'sm:col-span-1' : undefined}
          />
        </div>
      </form>
    </Modal>
  )
}

export function ItemFormModal({ open, item, onClose, onSaved }: ItemFormModalProps) {
  if (!open) return null

  return (
    <ItemFormContent
      key={item ? item.id_item : 'new'}
      item={item}
      onClose={onClose}
      onSaved={onSaved}
    />
  )
}
