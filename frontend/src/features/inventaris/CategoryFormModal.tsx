import { useId, useState, type FormEvent } from 'react'
import { Alert } from '../../components/ui/Alert'
import { Button } from '../../components/ui/Button'
import { Input } from '../../components/ui/Input'
import { Modal } from '../../components/ui/Modal'
import { useToast } from '../../components/ui/toast-context'
import { getApiErrorMessage, getApiFieldErrors } from '../../lib/api'
import { inventoryApi } from './api'
import type { Category } from './types'

interface CategoryFormModalProps {
  open: boolean
  category: Category | null
  onClose: () => void
  onSaved: () => void
}

type CategoryFormContentProps = Omit<CategoryFormModalProps, 'open'>

function CategoryFormContent({ category, onClose, onSaved }: CategoryFormContentProps) {
  const toast = useToast()
  const formId = useId()
  const editing = category !== null

  const [name, setName] = useState(category?.nama_kategori ?? '')
  const [nameError, setNameError] = useState<string | undefined>()
  const [formError, setFormError] = useState<string | null>(null)
  const [submitting, setSubmitting] = useState(false)

  function handleClose() {
    if (submitting) return
    onClose()
  }

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()

    const trimmed = name.trim()
    if (!trimmed) {
      setNameError('Nama kategori wajib diisi.')
      return
    }
    if (trimmed.length > 100) {
      setNameError('Nama kategori maksimal 100 karakter.')
      return
    }

    setSubmitting(true)
    setNameError(undefined)
    setFormError(null)

    try {
      const response = category
        ? await inventoryApi.updateCategory(category.id_kategori, trimmed)
        : await inventoryApi.createCategory(trimmed)

      toast.success(response.data.message)
      onSaved()
    } catch (error) {
      const serverErrors = getApiFieldErrors(error)
      if (serverErrors.nama_kategori) {
        setNameError(serverErrors.nama_kategori)
      } else {
        setFormError(getApiErrorMessage(error))
      }
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <Modal
      open
      onClose={handleClose}
      title={editing ? 'Edit Kategori' : 'Tambah Kategori'}
      description={
        editing
          ? 'Perbarui nama kategori produk. Nama kategori harus unik.'
          : 'Kelompokkan produk agar lebih mudah dicari dan dilaporkan.'
      }
      size="md"
      footer={
        <>
          <Button variant="secondary" onClick={handleClose} disabled={submitting}>
            Batal
          </Button>
          <Button type="submit" form={formId} loading={submitting}>
            {editing ? 'Simpan Perubahan' : 'Tambah Kategori'}
          </Button>
        </>
      }
    >
      <form id={formId} noValidate onSubmit={handleSubmit} className="flex flex-col gap-4">
        {formError && <Alert tone="danger">{formError}</Alert>}
        <Input
          label="Nama kategori"
          value={name}
          onChange={(event) => {
            setName(event.target.value)
            if (nameError) setNameError(undefined)
            setFormError(null)
          }}
          placeholder="Contoh: Makanan & Minuman"
          maxLength={100}
          autoComplete="off"
          disabled={submitting}
          error={nameError}
        />
      </form>
    </Modal>
  )
}

export function CategoryFormModal({ open, category, onClose, onSaved }: CategoryFormModalProps) {
  if (!open) return null

  return (
    <CategoryFormContent
      key={category ? category.id_kategori : 'new'}
      category={category}
      onClose={onClose}
      onSaved={onSaved}
    />
  )
}
