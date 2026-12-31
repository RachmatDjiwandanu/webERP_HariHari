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
import {
  ReportSummaryStrip,
  ReportTableSection,
  ReportToolbar,
  SortableTH,
  StockStatusReportBadge,
} from './ReportShared'
import { stockStatusLabel } from './report-utils'
import type { InventoryReportRow, InventorySummary } from './types'

const PER_PAGE = 10

interface InventoryTabProps {
  applied: AppliedReportFilter
}

export function InventoryTab({ applied }: InventoryTabProps) {
  const categories = useCategoryOptions()
  const [page, setPage] = useState(1)
  const [reloadKey, setReloadKey] = useState(0)
  const [categoryId, setCategoryId] = useState('')
  const [statusStok, setStatusStok] = useState('')
  const preview = useReportPreview()

  const search = useSearchInput(() => setPage(1))
  const { sortBy, sortDir, toggleSort } = useReportSort('nama_item', 'asc')

  const filters = { id_kategori: categoryId, status_stok: statusStok }
  const baseParams = buildReportQuery({ applied, filters, search: search.query, sortBy, sortDir })

  const list = useReportList<InventoryReportRow, InventorySummary>({
    jenis: 'inventory',
    params: { ...baseParams, page, per_page: PER_PAGE },
    requestKey: applied.key,
    reloadKey,
    onClampPage: setPage,
  })

  const { exporting, exportReport } = useReportExport(
    'inventory',
    baseParams,
    'Unduhan CSV laporan stok barang sudah dimulai.',
  )

  const summary = list.meta?.summary ?? null
  const rows = list.rows
  const hasFilter = search.query !== '' || categoryId !== '' || statusStok !== ''

  function resetFilters() {
    search.clear()
    setCategoryId('')
    setStatusStok('')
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
    ...(statusStok ? [{ label: 'Status stok', value: stockStatusLabel(statusStok) }] : []),
  ]

  const periodLabel = `${formatDate(applied.start_date)} – ${formatDate(applied.end_date)}`

  return (
    <div className="flex flex-col gap-6">
      {summary && (
        <ReportSummaryStrip
          stats={[
            {
              label: 'Total Produk',
              value: formatNumber(summary.total_produk),
              hint: `${formatNumber(summary.aman)} produk stok aman`,
              tone: 'info',
            },
            {
              label: 'Total Stok',
              value: formatNumber(summary.total_stok),
              hint: 'Total unit tersedia saat ini',
            },
            {
              label: 'Nilai Persediaan',
              value: formatRupiah(summary.nilai_persediaan),
              hint: 'Estimasi nilai stok saat ini',
              tone: 'success',
            },
            {
              label: 'Perlu Restok',
              value: formatNumber(summary.stok_minimum),
              hint: `${formatNumber(summary.kritis)} kritis · ${formatNumber(summary.menipis)} menipis · ${formatNumber(summary.habis)} habis`,
              tone: 'warning',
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
          searchPlaceholder="Cari nama barang atau barcode..."
          searchAriaLabel="Cari pada laporan stok barang"
          filters={
            <>
              <Select
                aria-label="Filter kategori"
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
              <Select
                aria-label="Filter status stok"
                value={statusStok}
                onChange={(event) => {
                  setStatusStok(event.target.value)
                  setPage(1)
                }}
                containerClassName="w-full sm:w-36"
              >
                <option value="">Semua status</option>
                <option value="aman">Aman</option>
                <option value="menipis">Menipis</option>
                <option value="kritis">Kritis</option>
                <option value="habis">Habis</option>
              </Select>
            </>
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
          loadingLabel="Memuat laporan stok barang."
          errorTitle="Gagal memuat laporan stok barang"
          onRetry={() => setReloadKey((key) => key + 1)}
          emptyIcon="inventory_2"
          emptyTitle="Belum ada produk untuk dilaporkan"
          emptyDescription="Data persediaan produk akan tampil di sini setelah produk ditambahkan."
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
                    label="Kode SKU"
                    column="kode_barcode"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                  />
                  <SortableTH
                    label="Nama Produk"
                    column="nama_item"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                  />
                  <TH>Kategori</TH>
                  <TH className="text-right">Harga Beli</TH>
                  <TH className="text-right">Harga Jual</TH>
                  <SortableTH
                    label="Stok Saat Ini"
                    column="stok_sekarang"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                    align="right"
                  />
                  <SortableTH
                    label="Stok Minimum"
                    column="stok_minimum"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                    align="right"
                  />
                  <SortableTH
                    label="Nilai Persediaan"
                    column="nilai_persediaan"
                    sortBy={sortBy}
                    sortDir={sortDir}
                    onSort={toggleSort}
                    align="right"
                  />
                  <TH>Status Stok</TH>
                </tr>
              </THead>
              <TBody>
                {rows.map((row) => (
                  <TR key={row.id_item}>
                    <TD>
                      <span className="font-mono text-mono-sm text-accent-blue">
                        {row.kode_barcode}
                      </span>
                    </TD>
                    <TD>
                      <p className="min-w-[12rem] font-label text-label-md text-deep-navy">
                        {row.nama_item}
                      </p>
                      <p className="font-body text-body-sm text-slate-muted">{row.satuan}</p>
                    </TD>
                    <TD className="whitespace-nowrap">{row.kategori ?? '-'}</TD>
                    <TD className="text-right whitespace-nowrap tabular-nums">
                      {formatRupiah(row.harga_beli)}
                    </TD>
                    <TD className="text-right whitespace-nowrap tabular-nums">
                      {formatRupiah(row.harga_jual)}
                    </TD>
                    <TD className="text-right font-label text-label-md tabular-nums">
                      {formatNumber(row.stok_sekarang)}
                    </TD>
                    <TD className="text-right tabular-nums">{formatNumber(row.stok_minimum)}</TD>
                    <TD className="text-right whitespace-nowrap tabular-nums">
                      {formatRupiah(row.nilai_persediaan)}
                    </TD>
                    <TD>
                      <StockStatusReportBadge status={row.status_stok} />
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
        title="Laporan Stok Barang"
        periodLabel={periodLabel}
        printedAt={preview.previewPrintedAt}
        summaryLines={
          summary
            ? [
                { label: 'Total Produk', value: formatNumber(summary.total_produk) },
                { label: 'Total Stok', value: formatNumber(summary.total_stok) },
                { label: 'Nilai Persediaan', value: formatRupiah(summary.nilai_persediaan) },
                { label: 'Perlu Restok', value: formatNumber(summary.stok_minimum) },
              ]
            : []
        }
        columns={[
          'Kode SKU',
          'Nama Produk',
          'Kategori',
          'Stok Saat Ini',
          'Stok Minimum',
          'Nilai Persediaan',
          'Status Stok',
        ]}
        rows={rows.map((row) => [
          row.kode_barcode,
          row.nama_item,
          row.kategori ?? '-',
          `${formatNumber(row.stok_sekarang)} ${row.satuan}`,
          formatNumber(row.stok_minimum),
          formatRupiah(row.nilai_persediaan),
          stockStatusLabel(row.status_stok),
        ])}
        total={list.meta?.total ?? rows.length}
        exporting={exporting}
        onExport={exportReport}
      />
    </div>
  )
}
