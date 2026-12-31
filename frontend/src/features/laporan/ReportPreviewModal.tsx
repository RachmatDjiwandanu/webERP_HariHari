import { Button } from '../../components/ui/Button'
import { IconDownload, MaterialSymbol } from '../../components/ui/icons'
import { Modal } from '../../components/ui/Modal'
import { Table, TableWrap, TBody, TD, TH, THead, TR } from '../../components/ui/Table'
import { useToast } from '../../components/ui/toast-context'
import { formatDateTime, formatNumber } from '../../lib/formatters'

export interface PreviewSummaryLine {
  label: string
  value: string
}

interface ReportPreviewModalProps {
  open: boolean
  onClose: () => void
  title: string
  periodLabel: string
  printedAt: string
  summaryLines: PreviewSummaryLine[]
  columns: string[]
  rows: string[][]
  total: number
  exporting: boolean
  onExport: () => void
}

function escapeHtml(value: string): string {
  return value
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;')
}

function buildPrintDocument(
  title: string,
  periodLabel: string,
  summaryLines: PreviewSummaryLine[],
  columns: string[],
  rows: string[][],
  total: number,
): string {
  const summaryHtml =
    summaryLines.length > 0
      ? `<div class="summary">${summaryLines
          .map(
            (line) =>
              `<div class="stat"><span>${escapeHtml(line.label)}</span><strong>${escapeHtml(line.value)}</strong></div>`,
          )
          .join('')}</div>`
      : ''
  const headHtml = columns.map((column) => `<th>${escapeHtml(column)}</th>`).join('')
  const bodyHtml =
    rows.length > 0
      ? rows
          .map((row) => `<tr>${row.map((cell) => `<td>${escapeHtml(cell)}</td>`).join('')}</tr>`)
          .join('')
      : `<tr><td colspan="${columns.length}" class="empty">Tidak ada data pada halaman ini.</td></tr>`

  return `<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>${escapeHtml(title)} — Swalayan Hari Hari</title>
<style>
  * { box-sizing: border-box; }
  body { margin: 32px; color: #0f172a; font-family: 'Segoe UI', Arial, sans-serif; font-size: 12px; }
  .kop { text-align: center; border-bottom: 3px double #0f172a; padding-bottom: 10px; }
  .kop strong { display: block; font-size: 16px; letter-spacing: 0.08em; text-transform: uppercase; }
  .kop span { display: block; font-size: 12px; margin-top: 2px; }
  .meta { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 16px; gap: 16px; }
  .meta h1 { font-size: 15px; margin: 0; }
  .meta p { margin: 3px 0 0; color: #475569; }
  .summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; margin-top: 14px; }
  .stat { border: 1px solid #e2e8f0; border-radius: 6px; padding: 8px 10px; background: #f8fafc; }
  .stat span { display: block; color: #475569; font-size: 10px; text-transform: uppercase; letter-spacing: 0.04em; }
  .stat strong { display: block; margin-top: 3px; font-size: 13px; }
  table { width: 100%; border-collapse: collapse; margin-top: 16px; }
  th, td { border: 1px solid #cbd5e1; padding: 6px 7px; text-align: left; vertical-align: top; }
  th { background: #f1f5f9; font-size: 10px; text-transform: uppercase; letter-spacing: 0.03em; color: #334155; }
  td.empty { text-align: center; color: #475569; padding: 24px; }
  .footer-note { margin-top: 8px; text-align: right; color: #475569; }
  @page { margin: 16mm; }
</style>
</head>
<body>
  <div class="kop">
    <strong>PT Karya Ritel Mandiri</strong>
    <span>Swalayan Hari Hari — Cabang Pusat JKT-01</span>
    <span>Laporan Operasional</span>
  </div>
  <div class="meta">
    <div>
      <h1>${escapeHtml(title)}</h1>
      <p>Periode: ${escapeHtml(periodLabel)}</p>
    </div>
    <p>Dicetak: ${escapeHtml(formatDateTime(new Date()))}</p>
  </div>
  ${summaryHtml}
  <table>
    <thead><tr>${headHtml}</tr></thead>
    <tbody>${bodyHtml}</tbody>
  </table>
  <p class="footer-note">Menampilkan ${escapeHtml(formatNumber(rows.length))} dari ${escapeHtml(formatNumber(total))} baris</p>
</body>
</html>`
}

export function ReportPreviewModal({
  open,
  onClose,
  title,
  periodLabel,
  printedAt,
  summaryLines,
  columns,
  rows,
  total,
  exporting,
  onExport,
}: ReportPreviewModalProps) {
  const toast = useToast()

  function handlePrint() {
    const printWindow = window.open('', '_blank', 'width=980,height=720')
    if (!printWindow) {
      toast.info('Jendela cetak diblokir', 'Izinkan popup pada browser untuk mencetak laporan.')
      return
    }

    printWindow.document.open()
    printWindow.document.write(
      buildPrintDocument(title, periodLabel, summaryLines, columns, rows, total),
    )
    printWindow.document.close()
    printWindow.onafterprint = () => printWindow.close()
    printWindow.focus()
    window.setTimeout(() => printWindow.print(), 100)
  }

  return (
    <Modal
      open={open}
      onClose={onClose}
      title="Preview Laporan Operasional"
      description={`${title} · Periode ${periodLabel}`}
      size="lg"
      footer={
        <>
          <Button variant="ghost" onClick={onClose} disabled={exporting}>
            Tutup
          </Button>
          <Button
            variant="secondary"
            leftIcon={<MaterialSymbol name="print" className="text-title-md" />}
            onClick={handlePrint}
          >
            Cetak Laporan
          </Button>
          <Button
            leftIcon={<IconDownload className="text-title-md" />}
            loading={exporting}
            onClick={onExport}
          >
            Export CSV
          </Button>
        </>
      }
    >
      <div className="rounded border border-slate-border bg-light-surface-container-low p-5 text-deep-navy">
        <div className="border-b-2 border-deep-navy pb-3 text-center">
          <p className="font-headline text-title-md tracking-wide uppercase">
            PT Karya Ritel Mandiri
          </p>
          <p className="mt-0.5 font-title text-title-sm">
            Swalayan Hari Hari — Cabang Pusat JKT-01
          </p>
          <p className="mt-0.5 font-body text-body-sm text-slate-muted">Laporan Operasional</p>
        </div>

        <div className="mt-4 flex flex-wrap items-start justify-between gap-2">
          <div>
            <p className="font-title text-title-md text-deep-navy">{title}</p>
            <p className="mt-0.5 font-body text-body-sm text-slate-muted">Periode: {periodLabel}</p>
          </div>
          <p className="font-body text-body-sm text-slate-muted">Dicetak: {printedAt || '-'}</p>
        </div>

        {summaryLines.length > 0 && (
          <dl className="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
            {summaryLines.map((line) => (
              <div
                key={line.label}
                className="rounded border border-slate-border bg-light-surface px-3 py-2"
              >
                <dt className="font-label text-label-sm text-slate-muted">{line.label}</dt>
                <dd className="mt-0.5 font-label text-label-lg text-deep-navy tabular-nums">
                  {line.value}
                </dd>
              </div>
            ))}
          </dl>
        )}

        <div className="mt-4 overflow-hidden rounded border border-slate-border bg-light-surface">
          <TableWrap className="max-h-72 overflow-y-auto">
            <Table>
              <THead>
                <tr>
                  {columns.map((column) => (
                    <TH key={column}>{column}</TH>
                  ))}
                </tr>
              </THead>
              <TBody>
                {rows.length > 0 ? (
                  rows.map((row, rowIndex) => (
                    <TR key={rowIndex}>
                      {row.map((cell, cellIndex) => (
                        <TD key={cellIndex} className="whitespace-nowrap">
                          {cell}
                        </TD>
                      ))}
                    </TR>
                  ))
                ) : (
                  <TR>
                    <TD colSpan={columns.length} className="py-8 text-center text-slate-muted">
                      Tidak ada data pada halaman ini.
                    </TD>
                  </TR>
                )}
              </TBody>
            </Table>
          </TableWrap>
        </div>

        <p className="mt-2 text-right font-body text-body-sm text-slate-muted">
          Menampilkan {formatNumber(rows.length)} dari {formatNumber(total)} baris
        </p>
      </div>
    </Modal>
  )
}
