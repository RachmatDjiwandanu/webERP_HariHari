import { useState } from 'react'
import { Card } from '../../components/ui/Card'
import { Select } from '../../components/ui/Select'
import { Table, TableWrap, TBody, TD, TH, THead, TR } from '../../components/ui/Table'
import { formatDate, formatDateTime, formatNumber } from '../../lib/formatters'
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
  MutationTypeBadge,
  ReportSummaryStrip,
  ReportTableSection,
  ReportToolbar,
  SortableTH,
} from './ReportShared'
import { mutationTypeLabel } from './report-utils'
import type { StockMutationReportRow, StockMutationSummary } from './types'

const PER_PAGE = 10

interface StockMutationsTabProps {
  applied: AppliedReportFilter
}

export function StockMutationsTab({ applied }: StockMutationsTabProps) {
  const [page, setPage] = useState(1)
  const [reloadKey, setReloadKey] = useState(0)
  const [jenisMutasi, setJenisMutasi] = useState('')
  const preview = useReportPreview()

  const search = useSearchInput(() => setPage(1))
  const { sortBy, sortDir, toggleSort } = useReportSort('tanggal_mutasi', 'desc', {
    no_referensi: 'asc',
  })

  const filters = { jenis_mutasi: jenisMutasi }
  const baseParams = buildReportQuery({ applied, filters, search: search.query, sortBy, sortDir })

  const list = useReportList<StockMutationReportRow, StockMutationSummary>({
    jenis: 'stock-mutations',
    params: { ...baseParams, page, per_page: PER_PAGE },
    requestKey: applied.key,
    reloadKey,
    onClampPage: setPage,
  })

  const { exporting, exportReport } = useReportExport(
    'stock-mutations',
    baseParams,
    'Unduhan CSV laporan mutasi stok sudah dimulai.',
  )

  const summary = list.meta?.summary ?? null
  const rows = list.rows
  const hasFilter = search.query !== '' || jenisMutasi !== ''

  function resetFilters() {
    search.clear()
    setJenisMutasi('')
    setPage(1)
  }

  const activeFilters = [
    ...(search.query ? [{ label: 'Cari', value: search.query }] : []),
    ...(jenisMutasi ? [{ label: 'Jenis', value: mutationTypeLabel(jenisMutasi) }] : []),
  ]

  const periodLabel = `${formatDate(applied.start_date)} – ${formatDate(applied.end_date)}`

  return (
    <div className="flex flex-col gap-6">
      {summary && (
        <ReportSummaryStrip
          stats={[
            {
              label: 'Jumlah Mutasi',
              value: formatNumber(summary.jumlah_mutasi),
              hint: 'Baris mutasi pada periode ini',
              tone: 'info',
            },
            {
              label: 'Barang Masuk',
              value: `+${formatNumber(summary.total_masuk)}`,
              hint: 'Total qty mutasi masuk',
              tone: 'success',
            },
            {
              label: 'Barang Keluar',
              value: `-${formatNumber(summary.total_keluar)}`,
              hint: 'Total qty mutasi keluar',
              tone: 'danger',
            },
            {
              label: 'Selisih',
              value: `${summary.selisih > 0 ? '+' : ''}${formatNumber(summary.selisih)}`,
              hint: 'Mutasi masuk dikurangi keluar',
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
          searchPlaceholder="Cari no. referensi, kode SKU, atau nama produk..."
          searchAriaLabel="Cari pada laporan mutasi stok"
          filters={
            <Select
              aria-label="Filter jenis pergerakan stok"
              value={jenisMutasi}
              onChange={(event) => {
                setJenisMutasi(event.target.value)
                setPage(1)
              }}
              containerClassName="w-full sm:w-44"
            >
              <option value="">Semua pergerakan</option>
              <option value="masuk">Barang Masuk</option>
              <option value="keluar">Barang Keluar</option>
            </Select>
          }
          totalLabel="mutasi"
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
          loadingLabel="Memuat laporan mutasi stok."
          errorTitle="Gagal memuat laporan mutasi stok"
          onRetry={() => setReloadKey((key) => key + 1)}
          emptyIcon="swap_horiz"
          emptyTitle="Belum ada mutasi stok"
          emptyDescription="Pergerakan barang masuk dan keluar pada periode terpilih akan tampil di sini."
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
                    column="tanggal_mutasi"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                  />
                  <SortableTH
                    label="Nomor Transaksi"
                    column="no_referensi"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                  />
                  <TH>Kode SKU</TH>
                  <TH>Nama Produk</TH>
                  <TH>Jenis Pergerakan</TH>
                  <SortableTH
                    label="Jumlah"
                    column="qty"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                    align="right"
                  />
                  <TH className="text-right">Stok Awal</TH>
                  <SortableTH
                    label="Stok Akhir"
                    column="stok_akhir"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                    align="right"
                  />
                  <TH>Sumber / Tujuan</TH>
                  <TH>Petugas</TH>
                </tr>
              </THead>
              <TBody>
                {rows.map((row) => {
                  const incoming = row.jenis_mutasi === 'masuk'
                  return (
                    <TR key={row.id_mutasi}>
                      <TD className="whitespace-nowrap tabular-nums">
                        {formatDateTime(row.tanggal_mutasi)}
                      </TD>
                      <TD>
                        <span className="font-mono text-mono-sm text-accent-blue">
                          {row.no_referensi}
                        </span>
                      </TD>
                      <TD>
                        <span className="font-mono text-mono-sm text-slate-muted">
                          {row.kode_barcode}
                        </span>
                      </TD>
                      <TD>
                        <p className="min-w-[11rem] font-label text-label-md text-deep-navy">
                          {row.nama_item}
                        </p>
                        {row.keterangan && (
                          <p className="font-body text-body-sm text-slate-muted">
                            {row.keterangan}
                          </p>
                        )}
                      </TD>
                      <TD>
                        <MutationTypeBadge type={row.jenis_mutasi} />
                      </TD>
                      <TD
                        className={
                          incoming
                            ? 'text-right font-label text-label-md whitespace-nowrap text-light-success tabular-nums'
                            : 'text-right font-label text-label-md whitespace-nowrap text-light-error tabular-nums'
                        }
                      >
                        {incoming ? '+' : '-'}
                        {formatNumber(row.qty)}
                      </TD>
                      <TD className="text-right tabular-nums">{formatNumber(row.stok_awal)}</TD>
                      <TD className="text-right font-label text-label-md tabular-nums">
                        {formatNumber(row.stok_akhir)}
                      </TD>
                      <TD className="min-w-[10rem]">{row.sumber_tujuan}</TD>
                      <TD className="whitespace-nowrap">{row.petugas ?? '-'}</TD>
                    </TR>
                  )
                })}
              </TBody>
            </Table>
          </TableWrap>
        </ReportTableSection>
      </Card>

      <ReportPreviewModal
        open={preview.previewOpen}
        onClose={preview.closePreview}
        title="Laporan Mutasi Stok"
        periodLabel={periodLabel}
        printedAt={preview.previewPrintedAt}
        summaryLines={
          summary
            ? [
                { label: 'Jumlah Mutasi', value: formatNumber(summary.jumlah_mutasi) },
                { label: 'Barang Masuk', value: `+${formatNumber(summary.total_masuk)}` },
                { label: 'Barang Keluar', value: `-${formatNumber(summary.total_keluar)}` },
                {
                  label: 'Selisih',
                  value: `${summary.selisih > 0 ? '+' : ''}${formatNumber(summary.selisih)}`,
                },
              ]
            : []
        }
        columns={[
          'Tanggal',
          'Nomor Transaksi',
          'Kode SKU',
          'Nama Produk',
          'Jenis',
          'Jumlah',
          'Stok Akhir',
          'Sumber / Tujuan',
          'Petugas',
        ]}
        rows={rows.map((row) => [
          formatDateTime(row.tanggal_mutasi),
          row.no_referensi,
          row.kode_barcode,
          row.nama_item,
          mutationTypeLabel(row.jenis_mutasi),
          `${row.jenis_mutasi === 'masuk' ? '+' : '-'}${formatNumber(row.qty)}`,
          formatNumber(row.stok_akhir),
          row.sumber_tujuan,
          row.petugas ?? '-',
        ])}
        total={list.meta?.total ?? rows.length}
        exporting={exporting}
        onExport={exportReport}
      />
    </div>
  )
}
