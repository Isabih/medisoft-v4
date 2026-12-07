import * as XLSX from 'xlsx';

/**
 * Download a real .xlsx workbook with one or more sheets.
 * sheets: [{ name: 'Sheet name' (max 31 chars), headers: [], rows: [[cell, ...]] }]
 */
export function exportWorkbookXlsx(filename, sheets) {
  const wb = XLSX.utils.book_new();
  sheets.forEach(({ name, headers, rows }) => {
    const ws = XLSX.utils.aoa_to_sheet([headers || [], ...(rows || [])]);
    XLSX.utils.book_append_sheet(wb, ws, String(name || 'Sheet1').slice(0, 31));
  });
  const safeName = String(filename || 'export').replace(/\.(csv|xls|xlsx)$/i, '');
  XLSX.writeFile(wb, `${safeName}.xlsx`);
}

/** Single-sheet convenience wrapper. */
export function exportTableXlsx(filename, sheetName, headers, rows) {
  exportWorkbookXlsx(filename, [{ name: sheetName, headers, rows }]);
}
