import { useEffect, useState } from 'react'
import { Alert } from '../../components/ui/Alert'
import { Badge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { Card } from '../../components/ui/Card'
import { IconClose, IconPlus, IconSearch } from '../../components/ui/icons'
import { Input } from '../../components/ui/Input'
import { Pagination, type PaginationMeta } from '../../components/ui/Pagination'
import { Spinner } from '../../components/ui/Spinner'
import { Table, TableWrap, TBody, TD, TH, THead, TR } from '../../components/ui/Table'
import { getApiErrorMessage } from '../../lib/api'
import { formatDateTime, formatNumber } from '../../lib/formatters'
import { inventoryApi } from './api'
import { InventoryEmptyState } from './InventoryShared'
import { StockMutationFormModal } from './StockMutationFormModal'
import type { MutationKind, StockMutation } from './types'

const PER_PAGE = 10

interface MutationsTabProps {
  kind: MutationKind
  canWrite: boolean
  refreshKey: number
  onChanged: () => void
}

interface MutationsResult {
  key: string
  mutations: StockMutation[]
  meta: PaginationMeta | null
  error: string | null
}

export function MutationsTab({ kind, canWrite, refreshKey, onChanged }: MutationsTabProps) {
  const isIncoming = kind === 'masuk'

  const [dateFrom, setDateFrom] = useState('')
  const [dateTo, setDateTo] = useState('')
  const [referenceInput, setReferenceInput] = useState('')
  const [referenceQuery, setReferenceQuery] = useState('')
  const [page, setPage] = useState(1)
  const [reloadKey, setReloadKey] = useState(0)
  const [result, setResult] = useState<MutationsResult | null>(null)

  const [modalOpen, setModalOpen] = useState(false)

  const dateRangeInvalid = Boolean(dateFrom && dateTo && dateFrom > dateTo)
  const requestKey = `${kind}|${page}|${dateFrom}|${dateTo}|${referenceQuery}|${refreshKey}|${reloadKey}`
  const loading = result?.key !== requestKey
  const mutations = result?.mutations ?? []
  const meta = result?.meta ?? null
  const loadError = loading ? null : (result?.error ?? null)
  const hasFilter = dateFrom !== '' || dateTo !== '' || referenceQuery !== ''

  useEffect(() => {
    const timer = window.setTimeout(() => {
      setReferenceQuery(referenceInput.trim())
      setPage(1)
    }, 350)

    return () => window.clearTimeout(timer)
  }, [referenceInput])

  useEffect(() => {
    if (dateRangeInvalid) return

    const controller = new AbortController()
    const key = `${kind}|${page}|${dateFrom}|${dateTo}|${referenceQuery}|${refreshKey}|${reloadKey}`

    inventoryApi
      .listMutations(
        {
          page,
          per_page: PER_PAGE,
          jenis_mutasi: kind,
          tanggal_dari: dateFrom || undefined,
          tanggal_sampai: dateTo || undefined,
          no_referensi: referenceQuery || undefined,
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

        setResult({ key, mutations: response.data.data, meta: nextMeta, error: null })
      })
      .catch((error: unknown) => {
        if (controller.signal.aborted) return
        setResult((previous) => ({
          key,
          mutations: previous?.mutations ?? [],
          meta: previous?.meta ?? null,
          error: getApiErrorMessage(error),
        }))
      })

    return () => controller.abort()
  }, [kind, page, dateFrom, dateTo, referenceQuery, refreshKey, reloadKey, dateRangeInvalid])

  function clearFilters() {
    setDateFrom('')
    setDateTo('')
    setReferenceInput('')
    setReferenceQuery('')
    setPage(1)
  }

  function handleSaved() {
    setModalOpen(false)
    onChanged()
  }

  return (
    <>
      <Card className="overflow-hidden">
        <div className="flex flex-col gap-3 border-b border-slate-border px-5 py-4">
          <div className="flex flex-wrap items-end justify-between gap-3">
            <div className="flex flex-1 flex-wrap items-end gap-3">
              <Input
                label="Dari tanggal"
                type="date"
                value={dateFrom}
                onChange={(event) => {
                  setDateFrom(event.target.value)
                  setPage(1)
                }}
                containerClassName="w-full sm:w-40"
              />
              <Input
                label="Sampai tanggal"
                type="date"
                value={dateTo}
                onChange={(event) => {
                  setDateTo(event.target.value)
                  setPage(1)
                }}
                containerClassName="w-full sm:w-40"
              />
              <Input
                label="Referensi"
                placeholder="Cari nomor referensi..."
                value={referenceInput}
                onChange={(event) => setReferenceInput(event.target.value)}
                leading={<IconSearch className="text-title-md" />}
                trailing={
                  referenceInput !== '' ? (
                    <button
                      type="button"
                      onClick={() => setReferenceInput('')}
                      aria-label="Hapus pencarian referensi"
                      className="inline-flex size-7 items-center justify-center rounded text-slate-muted transition-colors hover:bg-light-surface-container hover:text-deep-navy"
                    >
                      <IconClose className="text-title-md" />
                    </button>
                  ) : undefined
                }
                containerClassName="w-full sm:w-56"
              />
            </div>

            <div className="flex flex-wrap items-center gap-3">
              {meta && !dateRangeInvalid && (
                <p className="font-body text-body-sm text-slate-muted">
                  Total{' '}
                  <span className="font-label text-label-md text-deep-navy tabular-nums">
                    {formatNumber(meta.total)}
                  </span>{' '}
                  mutasi
                </p>
              )}
              {canWrite && (
                <Button
                  leftIcon={<IconPlus className="text-title-md" />}
                  onClick={() => setModalOpen(true)}
                >
                  {isIncoming ? 'Catat Barang Masuk' : 'Catat Barang Keluar'}
                </Button>
              )}
            </div>
          </div>

          {hasFilter && (
            <div className="flex flex-wrap items-center gap-2">
              <span className="font-body text-body-sm text-slate-muted">Filter aktif:</span>
              {dateFrom && <Badge tone="brand">Dari {dateFrom}</Badge>}
              {dateTo && <Badge tone="brand">Sampai {dateTo}</Badge>}
              {referenceQuery && <Badge tone="brand">Referensi: {referenceQuery}</Badge>}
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

        {dateRangeInvalid ? (
          <div className="p-5">
            <Alert tone="warning" title="Rentang tanggal tidak valid">
              Tanggal akhir harus sama dengan atau setelah tanggal awal.
            </Alert>
          </div>
        ) : loading && mutations.length === 0 ? (
          <div className="flex items-center justify-center gap-2.5 px-5 py-16 font-body text-body-sm text-slate-muted">
            <Spinner className="size-4 text-accent-blue" />
            Memuat mutasi stok.
          </div>
        ) : loadError ? (
          <div className="p-5">
            <Alert
              tone="danger"
              title="Gagal memuat mutasi stok"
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
        ) : mutations.length === 0 ? (
          <InventoryEmptyState
            icon={isIncoming ? 'move_to_inbox' : 'outbox'}
            title={
              hasFilter
                ? 'Mutasi tidak ditemukan'
                : isIncoming
                  ? 'Belum ada barang masuk'
                  : 'Belum ada barang keluar'
            }
            description={
              hasFilter
                ? 'Tidak ada mutasi yang sesuai dengan filter tanggal atau referensi yang dipilih.'
                : isIncoming
                  ? 'Mutasi masuk dari stok awal, penerimaan barang, atau pencatatan manual akan tampil di sini.'
                  : 'Mutasi keluar dari penjualan atau pencatatan manual akan tampil di sini.'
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
                  onClick={() => setModalOpen(true)}
                >
                  {isIncoming ? 'Catat Barang Masuk' : 'Catat Barang Keluar'}
                </Button>
              ) : undefined
            }
          />
        ) : (
          <div className={loading ? 'opacity-60 transition-opacity' : 'transition-opacity'}>
            <ul className="divide-y divide-slate-border md:hidden">
              {mutations.map((mutation) => (
                <li key={mutation.id_mutasi} className="px-4 py-4 sm:px-5">
                  <div className="flex items-start justify-between gap-3">
                    <div className="min-w-0">
                      <p className="font-title text-title-sm text-deep-navy">
                        {mutation.item.nama_item}
                      </p>
                      <p className="mt-0.5 font-mono text-mono-sm text-accent-blue">
                        {mutation.item.kode_barcode}
                      </p>
                    </div>
                    <Badge tone={isIncoming ? 'success' : 'danger'}>
                      {isIncoming ? '+' : '-'}
                      {formatNumber(mutation.qty)} {mutation.item.satuan}
                    </Badge>
                  </div>
                  <dl className="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 font-body text-body-sm">
                    <div>
                      <dt className="text-slate-muted">Referensi</dt>
                      <dd className="font-mono text-mono-sm text-deep-navy">
                        {mutation.no_referensi}
                      </dd>
                    </div>
                    <div>
                      <dt className="text-slate-muted">Tanggal</dt>
                      <dd className="text-deep-navy">{formatDateTime(mutation.tanggal_mutasi)}</dd>
                    </div>
                    <div>
                      <dt className="text-slate-muted">Perubahan stok</dt>
                      <dd className="text-deep-navy tabular-nums">
                        {formatNumber(mutation.stok_awal)} &rarr;{' '}
                        {formatNumber(mutation.stok_akhir)}
                      </dd>
                    </div>
                    <div>
                      <dt className="text-slate-muted">Keterangan</dt>
                      <dd className="text-deep-navy">{mutation.keterangan || '-'}</dd>
                    </div>
                  </dl>
                </li>
              ))}
            </ul>

            <TableWrap className="hidden md:block">
              <Table>
                <THead>
                  <tr>
                    <TH>Tanggal</TH>
                    <TH>Referensi</TH>
                    <TH>Produk</TH>
                    <TH>Jumlah</TH>
                    <TH>Perubahan Stok</TH>
                    <TH>Keterangan</TH>
                  </tr>
                </THead>
                <TBody>
                  {mutations.map((mutation) => (
                    <TR key={mutation.id_mutasi}>
                      <TD className="whitespace-nowrap text-slate-muted tabular-nums">
                        {formatDateTime(mutation.tanggal_mutasi)}
                      </TD>
                      <TD>
                        <span className="font-mono text-mono-sm text-accent-blue">
                          {mutation.no_referensi}
                        </span>
                      </TD>
                      <TD>
                        <p className="font-title text-title-sm text-deep-navy">
                          {mutation.item.nama_item}
                        </p>
                        <p className="mt-0.5 font-mono text-mono-sm text-slate-muted">
                          {mutation.item.kode_barcode}
                        </p>
                      </TD>
                      <TD className="whitespace-nowrap">
                        <Badge tone={isIncoming ? 'success' : 'danger'}>
                          {isIncoming ? '+' : '-'}
                          {formatNumber(mutation.qty)} {mutation.item.satuan}
                        </Badge>
                      </TD>
                      <TD className="whitespace-nowrap tabular-nums">
                        <span className="text-slate-muted">{formatNumber(mutation.stok_awal)}</span>{' '}
                        <span aria-hidden="true" className="text-slate-muted">
                          &rarr;
                        </span>{' '}
                        <span className="font-label text-label-md text-deep-navy">
                          {formatNumber(mutation.stok_akhir)}
                        </span>
                      </TD>
                      <TD className="max-w-[220px] text-slate-muted">
                        {mutation.keterangan || '-'}
                      </TD>
                    </TR>
                  ))}
                </TBody>
              </Table>
            </TableWrap>
          </div>
        )}

        {!dateRangeInvalid && <Pagination meta={meta} onPageChange={setPage} disabled={loading} />}
      </Card>

      <StockMutationFormModal
        kind={kind}
        open={modalOpen}
        onClose={() => setModalOpen(false)}
        onSaved={handleSaved}
      />
    </>
  )
}
