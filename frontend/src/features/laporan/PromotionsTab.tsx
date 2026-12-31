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
  type AppliedReportFilter,
} from './report-hooks'
import {
  ActiveStatusBadge,
  ReportSummaryStrip,
  ReportTableSection,
  ReportToolbar,
  SortableTH,
} from './ReportShared'
import { activeStatusLabel, discountTypeLabel, promotionTargetLabel } from './report-utils'
import type { PromotionReportRow, PromotionSummary } from './types'

const PER_PAGE = 10

interface PromotionsTabProps {
  applied: AppliedReportFilter
}

function formatPromoValue(row: PromotionReportRow): string {
  if (row.tipe_diskon === 'persen') {
    const decimals = Number.isInteger(row.nilai_diskon) ? 0 : 2
    return `${formatNumber(row.nilai_diskon, decimals)}%`
  }

  return formatRupiah(row.nilai_diskon)
}

export function PromotionsTab({ applied }: PromotionsTabProps) {
  const [page, setPage] = useState(1)
  const [reloadKey, setReloadKey] = useState(0)
  const [status, setStatus] = useState('')
  const preview = useReportPreview()

  const search = useSearchInput(() => setPage(1))
  const { sortBy, sortDir, toggleSort } = useReportSort('tanggal_mulai', 'desc', {
    nama_promo: 'asc',
    kode_promo: 'asc',
  })

  const filters = { status }
  const baseParams = buildReportQuery({ applied, filters, search: search.query, sortBy, sortDir })

  const list = useReportList<PromotionReportRow, PromotionSummary>({
    jenis: 'promotions',
    params: { ...baseParams, page, per_page: PER_PAGE },
    requestKey: applied.key,
    reloadKey,
    onClampPage: setPage,
  })

  const { exporting, exportReport } = useReportExport(
    'promotions',
    baseParams,
    'Unduhan CSV laporan promosi sudah dimulai.',
  )

  const summary = list.meta?.summary ?? null
  const rows = list.rows
  const hasFilter = search.query !== '' || status !== ''

  function resetFilters() {
    search.clear()
    setStatus('')
    setPage(1)
  }

  const activeFilters = [
    ...(search.query ? [{ label: 'Cari', value: search.query }] : []),
    ...(status ? [{ label: 'Status', value: activeStatusLabel(status) }] : []),
  ]

  const periodLabel = `${formatDate(applied.start_date)} – ${formatDate(applied.end_date)}`

  return (
    <div className="flex flex-col gap-6">
      {summary && (
        <ReportSummaryStrip
          stats={[
            {
              label: 'Total Promosi',
              value: formatNumber(summary.total_promosi),
              hint: 'Program promosi terdaftar',
              tone: 'info',
            },
            {
              label: 'Promosi Aktif',
              value: formatNumber(summary.promosi_aktif),
              hint: 'Berstatus aktif',
              tone: 'success',
            },
            {
              label: 'Total Transaksi',
              value: formatNumber(summary.total_transaksi),
              hint: 'Transaksi menggunakan promo',
            },
            {
              label: 'Total Diskon',
              value: formatRupiah(summary.total_diskon),
              hint: 'Diskon dari transaksi promo',
              tone: 'warning',
            },
            {
              label: 'Total Penjualan',
              value: formatRupiah(summary.total_penjualan),
              hint: 'Nilai transaksi dengan promo',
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
          searchPlaceholder="Cari nama atau kode promo..."
          searchAriaLabel="Cari pada laporan promosi"
          filters={
            <Select
              aria-label="Filter status promosi"
              value={status}
              onChange={(event) => {
                setStatus(event.target.value)
                setPage(1)
              }}
              containerClassName="w-full sm:w-36"
            >
              <option value="">Semua status</option>
              <option value="aktif">Aktif</option>
              <option value="nonaktif">Nonaktif</option>
            </Select>
          }
          totalLabel="promosi"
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
          loadingLabel="Memuat laporan promosi."
          errorTitle="Gagal memuat laporan promosi"
          onRetry={() => setReloadKey((key) => key + 1)}
          emptyIcon="loyalty"
          emptyTitle="Belum ada program promosi"
          emptyDescription="Program promosi dan performanya akan tampil di sini."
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
                    label="Kode Promo"
                    column="kode_promo"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                  />
                  <SortableTH
                    label="Nama Promo"
                    column="nama_promo"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                  />
                  <TH>Diskon</TH>
                  <TH className="text-right">Min. Belanja</TH>
                  <TH>Target</TH>
                  <SortableTH
                    label="Tanggal Mulai"
                    column="tanggal_mulai"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                  />
                  <SortableTH
                    label="Tanggal Selesai"
                    column="tanggal_selesai"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                  />
                  <TH>Status</TH>
                  <SortableTH
                    label="Transaksi"
                    column="jumlah_transaksi"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                    align="right"
                  />
                  <SortableTH
                    label="Total Diskon"
                    column="total_diskon"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                    align="right"
                  />
                  <SortableTH
                    label="Total Penjualan"
                    column="total_penjualan"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                    align="right"
                  />
                </tr>
              </THead>
              <TBody>
                {rows.map((row) => (
                  <TR key={row.id_promotion}>
                    <TD>
                      <span className="font-mono text-mono-sm text-accent-blue">
                        {row.kode_promo}
                      </span>
                    </TD>
                    <TD>
                      <p className="min-w-[11rem] font-label text-label-md text-deep-navy">
                        {row.nama_promo}
                      </p>
                    </TD>
                    <TD className="whitespace-nowrap">
                      <p className="font-label text-label-md text-deep-navy">
                        {formatPromoValue(row)}
                      </p>
                      <p className="font-body text-body-sm text-slate-muted">
                        {discountTypeLabel(row.tipe_diskon)}
                      </p>
                    </TD>
                    <TD className="text-right whitespace-nowrap tabular-nums">
                      {row.min_belanja > 0 ? formatRupiah(row.min_belanja) : '-'}
                    </TD>
                    <TD className="whitespace-nowrap">
                      {promotionTargetLabel(row.target_pelanggan)}
                    </TD>
                    <TD className="whitespace-nowrap tabular-nums">
                      {formatDate(row.tanggal_mulai)}
                    </TD>
                    <TD className="whitespace-nowrap tabular-nums">
                      {formatDate(row.tanggal_selesai)}
                    </TD>
                    <TD>
                      <ActiveStatusBadge status={row.status} />
                    </TD>
                    <TD className="text-right tabular-nums">
                      {formatNumber(row.jumlah_transaksi)}
                    </TD>
                    <TD className="text-right whitespace-nowrap tabular-nums">
                      {formatRupiah(row.total_diskon)}
                    </TD>
                    <TD className="text-right font-label text-label-md whitespace-nowrap tabular-nums">
                      {formatRupiah(row.total_penjualan)}
                    </TD>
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
        title="Laporan Promosi"
        periodLabel={periodLabel}
        printedAt={preview.previewPrintedAt}
        summaryLines={
          summary
            ? [
                { label: 'Total Promosi', value: formatNumber(summary.total_promosi) },
                { label: 'Promosi Aktif', value: formatNumber(summary.promosi_aktif) },
                { label: 'Total Transaksi', value: formatNumber(summary.total_transaksi) },
                { label: 'Total Diskon', value: formatRupiah(summary.total_diskon) },
                { label: 'Total Penjualan', value: formatRupiah(summary.total_penjualan) },
              ]
            : []
        }
        columns={[
          'Kode Promo',
          'Nama Promo',
          'Diskon',
          'Target',
          'Periode',
          'Status',
          'Transaksi',
          'Total Diskon',
          'Total Penjualan',
        ]}
        rows={rows.map((row) => [
          row.kode_promo,
          row.nama_promo,
          `${formatPromoValue(row)} (${discountTypeLabel(row.tipe_diskon)})`,
          promotionTargetLabel(row.target_pelanggan),
          `${formatDate(row.tanggal_mulai)} – ${formatDate(row.tanggal_selesai)}`,
          activeStatusLabel(row.status),
          formatNumber(row.jumlah_transaksi),
          formatRupiah(row.total_diskon),
          formatRupiah(row.total_penjualan),
        ])}
        total={list.meta?.total ?? rows.length}
        exporting={exporting}
        onExport={exportReport}
      />
    </div>
  )
}
