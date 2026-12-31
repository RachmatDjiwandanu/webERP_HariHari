import { useState } from 'react'
import { Card } from '../../components/ui/Card'
import { Select } from '../../components/ui/Select'
import { Table, TableWrap, TBody, TD, TH, THead, TR } from '../../components/ui/Table'
import { formatDate, formatNumber, formatRupiah } from '../../lib/formatters'
import { ReportPreviewModal } from './ReportPreviewModal'
import {
  buildReportQuery,
  useReportExport,
  useReportList,
  useReportPreview,
  useReportSort,
  useSearchInput,
  useSupplierOptions,
  type AppliedReportFilter,
} from './report-hooks'
import {
  OrderStatusBadge,
  ReportSummaryStrip,
  ReportTableSection,
  ReportToolbar,
  SortableTH,
} from './ReportShared'
import { orderStatusLabel } from './report-utils'
import type { PurchaseReportRow, PurchaseSummary } from './types'

const PER_PAGE = 10

interface PurchasesTabProps {
  applied: AppliedReportFilter
}

export function PurchasesTab({ applied }: PurchasesTabProps) {
  const suppliers = useSupplierOptions()
  const [page, setPage] = useState(1)
  const [reloadKey, setReloadKey] = useState(0)
  const [supplierId, setSupplierId] = useState('')
  const [status, setStatus] = useState('')
  const preview = useReportPreview()

  const search = useSearchInput(() => setPage(1))
  const { sortBy, sortDir, toggleSort } = useReportSort('tanggal_order', 'desc', {
    no_order: 'asc',
    status: 'asc',
  })

  const filters = { id_supplier: supplierId, status }
  const baseParams = buildReportQuery({ applied, filters, search: search.query, sortBy, sortDir })

  const list = useReportList<PurchaseReportRow, PurchaseSummary>({
    jenis: 'purchases',
    params: { ...baseParams, page, per_page: PER_PAGE },
    requestKey: applied.key,
    reloadKey,
    onClampPage: setPage,
  })

  const { exporting, exportReport } = useReportExport(
    'purchases',
    baseParams,
    'Unduhan CSV laporan pembelian sudah dimulai.',
  )

  const summary = list.meta?.summary ?? null
  const rows = list.rows
  const hasFilter = search.query !== '' || supplierId !== '' || status !== ''

  function resetFilters() {
    search.clear()
    setSupplierId('')
    setStatus('')
    setPage(1)
  }

  const selectedSupplier = suppliers.find((supplier) => String(supplier.id_supplier) === supplierId)
  const activeFilters = [
    ...(search.query ? [{ label: 'Cari', value: search.query }] : []),
    ...(supplierId
      ? [{ label: 'Supplier', value: selectedSupplier?.nama_supplier ?? supplierId }]
      : []),
    ...(status ? [{ label: 'Status', value: orderStatusLabel(status) }] : []),
  ]

  const periodLabel = `${formatDate(applied.start_date)} – ${formatDate(applied.end_date)}`

  return (
    <div className="flex flex-col gap-6">
      {summary && (
        <ReportSummaryStrip
          stats={[
            {
              label: 'Total PO',
              value: formatNumber(summary.total_po),
              hint: 'Seluruh purchase order periode ini',
              tone: 'info',
            },
            {
              label: 'Total Pembelian',
              value: formatRupiah(summary.total_pembelian),
              hint: 'Nilai PO berstatus selesai',
              tone: 'success',
            },
            {
              label: 'PO Aktif',
              value: formatNumber(summary.po_aktif),
              hint: 'Menunggu penerimaan barang',
              tone: 'warning',
            },
            {
              label: 'PO Selesai',
              value: formatNumber(summary.po_selesai),
              hint: 'Barang sudah diterima',
            },
            {
              label: 'Total Produk',
              value: formatNumber(summary.total_produk),
              hint: 'Total qty yang dipesan',
            },
          ]}
        />
      )}

      <Card className="overflow-hidden">
        <ReportToolbar
          searchValue={search.input}
          onSearchChange={(value) => {
            search.setInput(value)
            setPage(1)
          }}
          searchPlaceholder="Cari nomor PO atau supplier..."
          searchAriaLabel="Cari pada laporan pembelian"
          filters={
            <>
              <Select
                aria-label="Filter supplier"
                value={supplierId}
                onChange={(event) => {
                  setSupplierId(event.target.value)
                  setPage(1)
                }}
                containerClassName="w-full sm:w-48"
              >
                <option value="">Semua supplier</option>
                {suppliers.map((supplier) => (
                  <option key={supplier.id_supplier} value={supplier.id_supplier}>
                    {supplier.nama_supplier}
                  </option>
                ))}
              </Select>
              <Select
                aria-label="Filter status pesanan"
                value={status}
                onChange={(event) => {
                  setStatus(event.target.value)
                  setPage(1)
                }}
                containerClassName="w-full sm:w-36"
              >
                <option value="">Semua status</option>
                <option value="pending">Pending</option>
                <option value="selesai">Selesai</option>
                <option value="batal">Batal</option>
              </Select>
            </>
          }
          totalLabel="PO"
          totalValue={list.meta?.total}
          previewDisabled={rows.length === 0}
          onPreview={preview.openPreview}
          exporting={exporting}
          onExport={exportReport}
          activeFilters={activeFilters}
          onResetFilters={hasFilter ? resetFilters : undefined}
        />

        <ReportTableSection
          loading={list.loading}
          hasRows={rows.length > 0}
          error={list.error}
          loadingLabel="Memuat laporan pembelian."
          errorTitle="Gagal memuat laporan pembelian"
          onRetry={() => setReloadKey((key) => key + 1)}
          emptyIcon="local_shipping"
          emptyTitle="Belum ada purchase order"
          emptyDescription="Purchase order pada periode terpilih akan tampil di sini."
          hasFilter={hasFilter}
          onResetFilters={resetFilters}
          meta={list.meta}
          onPageChange={setPage}
        >
          <TableWrap>
            <Table>
              <THead>
                <tr>
                  <SortableTH
                    label="Tanggal Pembelian"
                    column="tanggal_order"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                  />
                  <SortableTH
                    label="Nomor PO"
                    column="no_order"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                  />
                  <TH>Nama Supplier</TH>
                  <TH className="text-right">Jumlah Produk</TH>
                  <SortableTH
                    label="Total Pembelian"
                    column="total_order"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                    align="right"
                  />
                  <SortableTH
                    label="Status Pesanan"
                    column="status"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                  />
                  <TH>Tanggal Penerimaan</TH>
                  <TH>Petugas</TH>
                </tr>
              </THead>
              <TBody>
                {rows.map((row) => (
                  <TR key={row.id_order}>
                    <TD className="whitespace-nowrap tabular-nums">
                      {formatDate(row.tanggal_order)}
                    </TD>
                    <TD>
                      <span className="font-mono text-mono-sm text-accent-blue">
                        {row.no_order}
                      </span>
                    </TD>
                    <TD>
                      <p className="whitespace-nowrap">{row.nama_supplier ?? '-'}</p>
                      {row.kode_supplier && (
                        <p className="font-mono text-mono-sm text-slate-muted">
                          {row.kode_supplier}
                        </p>
                      )}
                    </TD>
                    <TD className="text-right tabular-nums">{formatNumber(row.jumlah_produk)}</TD>
                    <TD className="text-right font-label text-label-md whitespace-nowrap tabular-nums">
                      {formatRupiah(row.total_order)}
                    </TD>
                    <TD>
                      <OrderStatusBadge status={row.status} />
                    </TD>
                    <TD className="whitespace-nowrap tabular-nums">
                      {formatDate(row.tanggal_penerimaan)}
                    </TD>
                    <TD className="whitespace-nowrap">{row.nama_petugas ?? '-'}</TD>
                  </TR>
                ))}
              </TBody>
            </Table>
          </TableWrap>
        </ReportTableSection>
      </Card>

      <ReportPreviewModal
        open={preview.previewOpen}
        onClose={preview.closePreview}
        title="Laporan Pembelian"
        periodLabel={periodLabel}
        printedAt={preview.previewPrintedAt}
        summaryLines={
          summary
            ? [
                { label: 'Total PO', value: formatNumber(summary.total_po) },
                { label: 'Total Pembelian', value: formatRupiah(summary.total_pembelian) },
                { label: 'PO Aktif', value: formatNumber(summary.po_aktif) },
                { label: 'Total Produk', value: formatNumber(summary.total_produk) },
              ]
            : []
        }
        columns={[
          'Tanggal Pembelian',
          'Nomor PO',
          'Nama Supplier',
          'Jumlah Produk',
          'Total Pembelian',
          'Status Pesanan',
          'Tanggal Penerimaan',
          'Petugas',
        ]}
        rows={rows.map((row) => [
          formatDate(row.tanggal_order),
          row.no_order,
          row.nama_supplier ?? '-',
          formatNumber(row.jumlah_produk),
          formatRupiah(row.total_order),
          orderStatusLabel(row.status),
          formatDate(row.tanggal_penerimaan),
          row.nama_petugas ?? '-',
        ])}
        total={list.meta?.total ?? rows.length}
        exporting={exporting}
        onExport={exportReport}
      />
    </div>
  )
}
