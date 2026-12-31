import { useState } from 'react'
import { Badge } from '../../components/ui/Badge'
import { Card } from '../../components/ui/Card'
import { Select } from '../../components/ui/Select'
import { Table, TableWrap, TBody, TD, TH, THead, TR } from '../../components/ui/Table'
import { formatDate, formatDateTime, formatNumber, formatRupiah } from '../../lib/formatters'
import { ReportPreviewModal } from './ReportPreviewModal'
import {
  buildReportQuery,
  useReportExport,
  useReportList,
  useReportPreview,
  useReportSort,
  useSearchInput,
  type AppliedReportFilter,
} from './report-hooks'
import {
  PaymentMethodBadge,
  ReportSummaryStrip,
  ReportTableSection,
  ReportToolbar,
  SaleStatusBadge,
  SortableTH,
} from './ReportShared'
import { paymentMethodLabel, saleStatusLabel } from './report-utils'
import type { SalesReportRow, SalesSummary } from './types'

const PER_PAGE = 10

interface SalesTabProps {
  applied: AppliedReportFilter
}

export function SalesTab({ applied }: SalesTabProps) {
  const [page, setPage] = useState(1)
  const [reloadKey, setReloadKey] = useState(0)
  const [method, setMethod] = useState('')
  const [status, setStatus] = useState('')
  const preview = useReportPreview()

  const search = useSearchInput(() => setPage(1))
  const { sortBy, sortDir, toggleSort } = useReportSort('tanggal_transaksi', 'desc')

  const filters = { metode_pembayaran: method, status }
  const baseParams = buildReportQuery({
    applied,
    filters,
    search: search.query,
    sortBy,
    sortDir,
  })

  const list = useReportList<SalesReportRow, SalesSummary>({
    jenis: 'sales',
    params: { ...baseParams, page, per_page: PER_PAGE },
    requestKey: applied.key,
    reloadKey,
    onClampPage: setPage,
  })

  const { exporting, exportReport } = useReportExport(
    'sales',
    baseParams,
    'Unduhan CSV laporan penjualan sudah dimulai.',
  )

  const summary = list.meta?.summary ?? null
  const rows = list.rows
  const hasFilter = search.query !== '' || method !== '' || status !== ''

  function resetFilters() {
    search.clear()
    setMethod('')
    setStatus('')
    setPage(1)
  }

  const activeFilters = [
    ...(search.query ? [{ label: 'Cari', value: search.query }] : []),
    ...(method ? [{ label: 'Metode', value: paymentMethodLabel(method) }] : []),
    ...(status ? [{ label: 'Status', value: saleStatusLabel(status) }] : []),
  ]

  const periodLabel = `${formatDate(applied.start_date)} – ${formatDate(applied.end_date)}`

  return (
    <div className="flex flex-col gap-6">
      {summary && (
        <ReportSummaryStrip
          stats={[
            {
              label: 'Total Transaksi',
              value: formatNumber(summary.total_transaksi),
              hint: 'Seluruh status transaksi pada periode',
              tone: 'info',
            },
            {
              label: 'Total Penjualan',
              value: formatRupiah(summary.total_penjualan),
              hint: 'Hanya transaksi berstatus lunas',
              tone: 'success',
            },
            {
              label: 'Total Diskon',
              value: formatRupiah(summary.total_diskon),
              hint: 'Diskon transaksi lunas',
              tone: 'warning',
            },
            {
              label: 'Produk Terjual',
              value: formatNumber(summary.total_produk),
              hint: 'Total qty seluruh transaksi',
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
          searchPlaceholder="Cari no. transaksi, pelanggan, atau kasir..."
          searchAriaLabel="Cari pada laporan penjualan"
          filters={
            <>
              <Select
                aria-label="Filter metode pembayaran"
                value={method}
                onChange={(event) => {
                  setMethod(event.target.value)
                  setPage(1)
                }}
                containerClassName="w-full sm:w-40"
              >
                <option value="">Semua metode</option>
                <option value="tunai">Tunai</option>
                <option value="qris">QRIS</option>
                <option value="transfer">Transfer</option>
                <option value="debit">Debit</option>
              </Select>
              <Select
                aria-label="Filter status penjualan"
                value={status}
                onChange={(event) => {
                  setStatus(event.target.value)
                  setPage(1)
                }}
                containerClassName="w-full sm:w-36"
              >
                <option value="">Semua status</option>
                <option value="lunas">Lunas</option>
                <option value="pending">Pending</option>
                <option value="batal">Batal</option>
              </Select>
            </>
          }
          totalLabel="transaksi"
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
          loadingLabel="Memuat laporan penjualan."
          errorTitle="Gagal memuat laporan penjualan"
          onRetry={() => setReloadKey((key) => key + 1)}
          emptyIcon="receipt_long"
          emptyTitle="Belum ada transaksi penjualan"
          emptyDescription="Transaksi penjualan pada periode terpilih akan tampil di sini."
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
                    label="Tanggal"
                    column="tanggal_transaksi"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                  />
                  <SortableTH
                    label="No. Transaksi"
                    column="no_transaksi"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                  />
                  <TH>Kasir</TH>
                  <TH>Pelanggan</TH>
                  <TH className="text-right">Produk</TH>
                  <SortableTH
                    label="Total Belanja"
                    column="total_belanja"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                    align="right"
                  />
                  <SortableTH
                    label="Diskon"
                    column="diskon"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                    align="right"
                  />
                  <SortableTH
                    label="Total Bayar"
                    column="total_bayar"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                    align="right"
                  />
                  <TH>Metode</TH>
                  <TH>Status</TH>
                </tr>
              </THead>
              <TBody>
                {rows.map((row) => (
                  <TR key={row.id_sale}>
                    <TD className="whitespace-nowrap tabular-nums">
                      {formatDateTime(row.tanggal_transaksi)}
                    </TD>
                    <TD>
                      <span className="font-mono text-mono-sm text-accent-blue">
                        {row.no_transaksi}
                      </span>
                    </TD>
                    <TD className="whitespace-nowrap">{row.nama_kasir ?? '-'}</TD>
                    <TD>
                      <p className="whitespace-nowrap">{row.nama_customer ?? 'Umum'}</p>
                      {row.kode_customer && (
                        <p className="font-mono text-mono-sm text-slate-muted">
                          {row.kode_customer}
                        </p>
                      )}
                    </TD>
                    <TD className="text-right tabular-nums">{formatNumber(row.jumlah_produk)}</TD>
                    <TD className="text-right whitespace-nowrap tabular-nums">
                      {formatRupiah(row.total_belanja)}
                    </TD>
                    <TD className="text-right whitespace-nowrap tabular-nums">
                      {row.diskon > 0 ? formatRupiah(row.diskon) : '-'}
                    </TD>
                    <TD className="text-right font-label text-label-md whitespace-nowrap tabular-nums">
                      {formatRupiah(row.total_bayar)}
                    </TD>
                    <TD>
                      <PaymentMethodBadge method={row.metode_pembayaran} />
                    </TD>
                    <TD>
                      <SaleStatusBadge status={row.status} />
                    </TD>
                  </TR>
                ))}
              </TBody>
            </Table>
          </TableWrap>
        </ReportTableSection>
      </Card>

      {hasFilter && rows.length > 0 && (
        <p className="font-body text-body-sm text-slate-muted">
          <Badge tone="neutral">{formatNumber(list.meta?.total ?? rows.length)} transaksi</Badge>{' '}
          sesuai filter aktif.
        </p>
      )}

      <ReportPreviewModal
        open={preview.previewOpen}
        onClose={preview.closePreview}
        title="Laporan Penjualan"
        periodLabel={periodLabel}
        printedAt={preview.previewPrintedAt}
        summaryLines={
          summary
            ? [
                { label: 'Total Transaksi', value: formatNumber(summary.total_transaksi) },
                { label: 'Total Penjualan', value: formatRupiah(summary.total_penjualan) },
                { label: 'Total Diskon', value: formatRupiah(summary.total_diskon) },
                { label: 'Produk Terjual', value: formatNumber(summary.total_produk) },
              ]
            : []
        }
        columns={[
          'Tanggal',
          'No. Transaksi',
          'Kasir',
          'Pelanggan',
          'Produk',
          'Total Belanja',
          'Diskon',
          'Total Bayar',
          'Metode',
          'Status',
        ]}
        rows={rows.map((row) => [
          formatDateTime(row.tanggal_transaksi),
          row.no_transaksi,
          row.nama_kasir ?? '-',
          row.nama_customer ?? 'Umum',
          formatNumber(row.jumlah_produk),
          formatRupiah(row.total_belanja),
          formatRupiah(row.diskon),
          formatRupiah(row.total_bayar),
          paymentMethodLabel(row.metode_pembayaran),
          saleStatusLabel(row.status),
        ])}
        total={list.meta?.total ?? rows.length}
        exporting={exporting}
        onExport={exportReport}
      />
    </div>
  )
}
