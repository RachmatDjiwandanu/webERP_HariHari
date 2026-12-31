import { useState } from 'react'
import { Card } from '../../components/ui/Card'
import { Select } from '../../components/ui/Select'
import { Table, TableWrap, TBody, TD, TH, THead, TR } from '../../components/ui/Table'
import { formatDate, formatNumber, formatRupiah } from '../../lib/formatters'
import { ReportPreviewModal } from './ReportPreviewModal'
import {
  buildReportQuery,
  useCategoryOptions,
  useReportExport,
  useReportList,
  useReportPreview,
  useReportSort,
  useSearchInput,
  type AppliedReportFilter,
} from './report-hooks'
import { ReportSummaryStrip, ReportTableSection, ReportToolbar, SortableTH } from './ReportShared'
import type { BestSellerRow, BestSellerSummary } from './types'

const PER_PAGE = 10

interface BestSellersTabProps {
  applied: AppliedReportFilter
}

export function BestSellersTab({ applied }: BestSellersTabProps) {
  const categories = useCategoryOptions()
  const [page, setPage] = useState(1)
  const [reloadKey, setReloadKey] = useState(0)
  const [categoryId, setCategoryId] = useState('')
  const preview = useReportPreview()

  const search = useSearchInput(() => setPage(1))
  const { sortBy, sortDir, toggleSort } = useReportSort('qty_terjual', 'desc', {
    nama_item: 'asc',
    kode_barcode: 'asc',
  })

  const filters = { id_kategori: categoryId }
  const baseParams = buildReportQuery({ applied, filters, search: search.query, sortBy, sortDir })

  const list = useReportList<BestSellerRow, BestSellerSummary>({
    jenis: 'best-sellers',
    params: { ...baseParams, page, per_page: PER_PAGE },
    requestKey: applied.key,
    reloadKey,
    onClampPage: setPage,
  })

  const { exporting, exportReport } = useReportExport(
    'best-sellers',
    baseParams,
    'Unduhan CSV laporan produk terlaris sudah dimulai.',
  )

  const summary = list.meta?.summary ?? null
  const rows = list.rows
  const hasFilter = search.query !== '' || categoryId !== ''

  function resetFilters() {
    search.clear()
    setCategoryId('')
    setPage(1)
  }

  const selectedCategory = categories.find(
    (category) => String(category.id_kategori) === categoryId,
  )
  const activeFilters = [
    ...(search.query ? [{ label: 'Cari', value: search.query }] : []),
    ...(categoryId
      ? [{ label: 'Kategori', value: selectedCategory?.nama_kategori ?? categoryId }]
      : []),
  ]

  const periodLabel = `${formatDate(applied.start_date)} – ${formatDate(applied.end_date)}`

  return (
    <div className="flex flex-col gap-6">
      {summary && (
        <ReportSummaryStrip
          stats={[
            {
              label: 'Total Qty Terjual',
              value: formatNumber(summary.total_qty_terjual),
              hint: 'Seluruh produk terjual pada periode',
              tone: 'info',
            },
            {
              label: 'Total Omzet',
              value: formatRupiah(summary.total_omzet),
              hint: 'Nilai penjualan produk terlaris',
              tone: 'success',
            },
            {
              label: 'Jumlah Produk',
              value: formatNumber(summary.jumlah_produk),
              hint: 'SKU dengan penjualan pada periode',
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
          searchPlaceholder="Cari nama produk atau kode SKU..."
          searchAriaLabel="Cari pada laporan produk terlaris"
          filters={
            <Select
              aria-label="Filter kategori produk"
              value={categoryId}
              onChange={(event) => {
                setCategoryId(event.target.value)
                setPage(1)
              }}
              containerClassName="w-full sm:w-44"
            >
              <option value="">Semua kategori</option>
              {categories.map((category) => (
                <option key={category.id_kategori} value={category.id_kategori}>
                  {category.nama_kategori}
                </option>
              ))}
            </Select>
          }
          totalLabel="produk"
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
          loadingLabel="Memuat laporan produk terlaris."
          errorTitle="Gagal memuat laporan produk terlaris"
          onRetry={() => setReloadKey((key) => key + 1)}
          emptyIcon="trending_up"
          emptyTitle="Belum ada produk terjual"
          emptyDescription="Peringkat produk terlaris pada periode terpilih akan tampil di sini."
          hasFilter={hasFilter}
          onResetFilters={resetFilters}
          meta={list.meta}
          onPageChange={setPage}
        >
          <TableWrap>
            <Table>
              <THead>
                <tr>
                  <TH className="w-20 text-center">Peringkat</TH>
                  <SortableTH
                    label="Nama Produk"
                    column="nama_item"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                  />
                  <SortableTH
                    label="Kode SKU"
                    column="kode_barcode"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                  />
                  <TH>Kategori</TH>
                  <SortableTH
                    label="Jumlah Terjual"
                    column="qty_terjual"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                    align="right"
                  />
                  <SortableTH
                    label="Total Omzet"
                    column="total_omzet"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                    align="right"
                  />
                  <TH className="w-40">Kontribusi</TH>
                </tr>
              </THead>
              <TBody>
                {rows.map((row) => (
                  <TR key={row.id_item}>
                    <TD className="text-center">
                      <span className="inline-flex size-7 items-center justify-center rounded-full bg-blue-tint font-label text-label-md text-accent-blue tabular-nums">
                        {row.peringkat}
                      </span>
                    </TD>
                    <TD>
                      <p className="min-w-[11rem] font-label text-label-md text-deep-navy">
                        {row.nama_item}
                      </p>
                      <p className="font-body text-body-sm text-slate-muted">{row.satuan}</p>
                    </TD>
                    <TD>
                      <span className="font-mono text-mono-sm text-accent-blue">
                        {row.kode_barcode}
                      </span>
                    </TD>
                    <TD className="whitespace-nowrap">{row.kategori ?? '-'}</TD>
                    <TD className="text-right font-label text-label-md tabular-nums">
                      {formatNumber(row.qty_terjual)} {row.satuan}
                    </TD>
                    <TD className="text-right whitespace-nowrap tabular-nums">
                      {formatRupiah(row.total_omzet)}
                    </TD>
                    <TD>
                      <div className="flex items-center gap-2">
                        <div
                          aria-hidden="true"
                          className="h-1.5 w-20 overflow-hidden rounded-full bg-light-surface-container"
                        >
                          <div
                            className="h-full rounded-full bg-accent-blue"
                            style={{
                              width: `${Math.min(100, Math.max(0, row.kontribusi))}%`,
                            }}
                          />
                        </div>
                        <span className="font-label text-label-md text-deep-navy tabular-nums">
                          {formatNumber(row.kontribusi, 1)}%
                        </span>
                      </div>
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
        title="Laporan Produk Terlaris"
        periodLabel={periodLabel}
        printedAt={preview.previewPrintedAt}
        summaryLines={
          summary
            ? [
                {
                  label: 'Total Qty Terjual',
                  value: formatNumber(summary.total_qty_terjual),
                },
                { label: 'Total Omzet', value: formatRupiah(summary.total_omzet) },
                { label: 'Jumlah Produk', value: formatNumber(summary.jumlah_produk) },
              ]
            : []
        }
        columns={[
          'Peringkat',
          'Nama Produk',
          'Kode SKU',
          'Kategori',
          'Jumlah Terjual',
          'Total Omzet',
          'Kontribusi',
        ]}
        rows={rows.map((row) => [
          String(row.peringkat),
          row.nama_item,
          row.kode_barcode,
          row.kategori ?? '-',
          `${formatNumber(row.qty_terjual)} ${row.satuan}`,
          formatRupiah(row.total_omzet),
          `${formatNumber(row.kontribusi, 1)}%`,
        ])}
        total={list.meta?.total ?? rows.length}
        exporting={exporting}
        onExport={exportReport}
      />
    </div>
  )
}
