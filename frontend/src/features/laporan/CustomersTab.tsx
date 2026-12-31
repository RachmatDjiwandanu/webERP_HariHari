import { useState } from 'react'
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
  CustomerTypeBadge,
  PaymentMethodBadge,
  ReportSummaryStrip,
  ReportTableSection,
  ReportToolbar,
  SaleStatusBadge,
  SortableTH,
} from './ReportShared'
import { customerTypeLabel, paymentMethodLabel, saleStatusLabel } from './report-utils'
import type { CustomerReportRow, CustomerSummary } from './types'

const PER_PAGE = 10

interface CustomersTabProps {
  applied: AppliedReportFilter
}

export function CustomersTab({ applied }: CustomersTabProps) {
  const [page, setPage] = useState(1)
  const [reloadKey, setReloadKey] = useState(0)
  const [customerType, setCustomerType] = useState('')
  const [status, setStatus] = useState('')
  const preview = useReportPreview()

  const search = useSearchInput(() => setPage(1))
  const { sortBy, sortDir, toggleSort } = useReportSort('tanggal_transaksi', 'desc', {
    no_transaksi: 'asc',
  })

  const filters = { tipe_pelanggan: customerType, status }
  const baseParams = buildReportQuery({ applied, filters, search: search.query, sortBy, sortDir })

  const list = useReportList<CustomerReportRow, CustomerSummary>({
    jenis: 'customers',
    params: { ...baseParams, page, per_page: PER_PAGE },
    requestKey: applied.key,
    reloadKey,
    onClampPage: setPage,
  })

  const { exporting, exportReport } = useReportExport(
    'customers',
    baseParams,
    'Unduhan CSV laporan pelanggan sudah dimulai.',
  )

  const summary = list.meta?.summary ?? null
  const rows = list.rows
  const hasFilter = search.query !== '' || customerType !== '' || status !== ''

  function resetFilters() {
    search.clear()
    setCustomerType('')
    setStatus('')
    setPage(1)
  }

  const activeFilters = [
    ...(search.query ? [{ label: 'Cari', value: search.query }] : []),
    ...(customerType ? [{ label: 'Tipe', value: customerTypeLabel(customerType) }] : []),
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
              hint: `${formatNumber(summary.jumlah_pelanggan)} pelanggan unik`,
              tone: 'info',
            },
            {
              label: 'Total Belanja',
              value: formatRupiah(summary.total_belanja),
              hint: 'Akumulasi nilai belanja pelanggan',
              tone: 'success',
            },
            {
              label: 'Total Diskon',
              value: formatRupiah(summary.total_diskon),
              hint: 'Diskon yang diberikan',
              tone: 'warning',
            },
            {
              label: 'Produk Terjual',
              value: formatNumber(summary.total_produk),
              hint: 'Total qty produk terjual',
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
          searchPlaceholder="Cari nama pelanggan, kode member, atau no. transaksi..."
          searchAriaLabel="Cari pada laporan pelanggan"
          filters={
            <>
              <Select
                aria-label="Filter tipe pelanggan"
                value={customerType}
                onChange={(event) => {
                  setCustomerType(event.target.value)
                  setPage(1)
                }}
                containerClassName="w-full sm:w-36"
              >
                <option value="">Semua tipe</option>
                <option value="umum">Umum</option>
                <option value="member">Member</option>
              </Select>
              <Select
                aria-label="Filter status transaksi pelanggan"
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
          loadingLabel="Memuat laporan pelanggan."
          errorTitle="Gagal memuat laporan pelanggan"
          onRetry={() => setReloadKey((key) => key + 1)}
          emptyIcon="groups"
          emptyTitle="Belum ada transaksi pelanggan"
          emptyDescription="Riwayat belanja pelanggan pada periode terpilih akan tampil di sini."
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
                    label="Tanggal Transaksi"
                    column="tanggal_transaksi"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                  />
                  <SortableTH
                    label="Nomor Transaksi"
                    column="no_transaksi"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                  />
                  <TH>Nama Pelanggan</TH>
                  <TH>Tipe</TH>
                  <TH className="text-right">Poin</TH>
                  <TH className="text-right">Jumlah Produk</TH>
                  <SortableTH
                    label="Total Belanja"
                    column="total_belanja"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                    align="right"
                  />
                  <TH className="text-right">Diskon</TH>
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
                  <TH>Kasir</TH>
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
                    <TD>
                      <p className="whitespace-nowrap font-label text-label-md text-deep-navy">
                        {row.nama_pelanggan}
                      </p>
                      {row.kode_customer && (
                        <p className="font-mono text-mono-sm text-slate-muted">
                          {row.kode_customer}
                        </p>
                      )}
                    </TD>
                    <TD>
                      <CustomerTypeBadge type={row.tipe_pelanggan} />
                    </TD>
                    <TD className="text-right tabular-nums">
                      {row.tipe_pelanggan === 'member' ? formatNumber(row.poin_member) : '-'}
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
                    <TD className="whitespace-nowrap">{row.nama_kasir ?? '-'}</TD>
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
        title="Laporan Pelanggan"
        periodLabel={periodLabel}
        printedAt={preview.previewPrintedAt}
        summaryLines={
          summary
            ? [
                { label: 'Total Transaksi', value: formatNumber(summary.total_transaksi) },
                { label: 'Total Belanja', value: formatRupiah(summary.total_belanja) },
                { label: 'Total Diskon', value: formatRupiah(summary.total_diskon) },
                { label: 'Pelanggan Unik', value: formatNumber(summary.jumlah_pelanggan) },
              ]
            : []
        }
        columns={[
          'Tanggal Transaksi',
          'Nomor Transaksi',
          'Nama Pelanggan',
          'Tipe',
          'Jumlah Produk',
          'Total Belanja',
          'Metode',
          'Status',
          'Kasir',
        ]}
        rows={rows.map((row) => [
          formatDateTime(row.tanggal_transaksi),
          row.no_transaksi,
          row.kode_customer ? `${row.nama_pelanggan} (${row.kode_customer})` : row.nama_pelanggan,
          customerTypeLabel(row.tipe_pelanggan),
          formatNumber(row.jumlah_produk),
          formatRupiah(row.total_bayar),
          paymentMethodLabel(row.metode_pembayaran),
          saleStatusLabel(row.status),
          row.nama_kasir ?? '-',
        ])}
        total={list.meta?.total ?? rows.length}
        exporting={exporting}
        onExport={exportReport}
      />
    </div>
  )
}
