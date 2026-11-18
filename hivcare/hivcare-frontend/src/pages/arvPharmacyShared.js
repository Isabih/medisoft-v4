import { useCallback, useEffect, useState } from 'react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';

export const today = new Date().toISOString().slice(0, 10);
export const currentMonth = today.slice(0, 7);

const emptyPharmacy = {
  stock: [],
  history: [],
  receipts: [],
  combinedHistory: [],
  refillSchedule: [],
  alerts: [],
  dispensingReport: { rows: [], byDrug: {}, byProgram: {} },
  summary: {
    receivedInPeriod: 0,
    dispensedInPeriod: 0,
    estimatedBalance: 0,
    lowStock: 0,
    alerts: 0
  },
  period: { start: '', end: '' }
};

export function monthRange(month = currentMonth) {
  const safeMonth = /^\d{4}-\d{2}$/.test(month) ? month : currentMonth;
  const [year, rawMonth] = safeMonth.split('-').map(Number);
  return {
    start: `${safeMonth}-01`,
    end: new Date(Date.UTC(year, rawMonth, 0)).toISOString().slice(0, 10)
  };
}

export function formatDate(date) {
  if (!date) return '-';
  const parsed = new Date(`${date}T00:00:00`);
  if (Number.isNaN(parsed.getTime())) return date;
  return new Intl.DateTimeFormat('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }).format(parsed);
}

export function quantity(value) {
  const number = Number(value || 0);
  return Number.isFinite(number) ? number.toLocaleString() : '0';
}

export function listText(value) {
  if (Array.isArray(value)) return value.filter(Boolean).join(', ');
  return value ?? '';
}

function csvValue(value) {
  const text = listText(value).toString();
  const escaped = text.replaceAll('"', '""');
  return /[",\n\r]/.test(escaped) ? `"${escaped}"` : escaped;
}

export function downloadCSV(filename, columns, rows) {
  const header = columns.map((column) => csvValue(column.header)).join(',');
  const body = rows.map((row) => columns
    .map((column) => csvValue(typeof column.value === 'function' ? column.value(row) : row[column.value]))
    .join(','));
  const blob = new Blob([`\uFEFF${[header, ...body].join('\n')}`], { type: 'text/csv;charset=utf-8' });
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = filename;
  link.click();
  URL.revokeObjectURL(url);
}

export function drugMatchesRow(row = {}, drug = '') {
  if (!drug) return false;
  const target = drug.trim().toLowerCase();
  const medications = row.medications;
  if (Array.isArray(medications)) {
    return medications.some((item) => String(item || '').trim().toLowerCase() === target);
  }
  const text = String(row.drug || row.medication || medications || '').toLowerCase();
  return text.split(',').map((part) => part.trim()).includes(target) || text === target;
}

export function buildDrugStoreLedger({
  drug,
  stockRow = {},
  receipts = [],
  history = [],
  period = {}
}) {
  const unit = stockRow.unit || 'units';
  const transactions = [];

  receipts
    .filter((row) => String(row.drug || row.medication || '').trim() === drug)
    .forEach((row) => {
      transactions.push({
        date: row.receivedDate || row.date || '',
        type: 'Stock In',
        quantity: Number(row.quantity || 0),
        unit: row.unit || unit,
        reference: row.batchNumber || '-',
        detail: row.source || 'Stock receipt',
        party: row.receivedBy || ''
      });
    });

  history
    .filter((row) => drugMatchesRow(row, drug))
    .forEach((row) => {
      transactions.push({
        date: row.dispensedDate || row.date || '',
        type: 'Stock Out',
        quantity: Number(row.quantity || 0),
        unit: row.unit || unit,
        reference: row.batchNumber || '-',
        detail: listText(row.medications) || drug,
        party: row.clientName || row.patientId || row.clientId || ''
      });
    });

  transactions.sort((a, b) => String(a.date).localeCompare(String(b.date)) || a.type.localeCompare(b.type));

  const closing = Number(stockRow.closingStock || 0);
  const receivedInPeriod = Number(stockRow.receivedInPeriod || 0);
  const dispensedInPeriod = Number(stockRow.dispensedInPeriod || 0);
  let runningBalance = closing + dispensedInPeriod - receivedInPeriod;

  const start = period.start || today;
  const end = period.end || today;
  const days = [];
  const cursor = new Date(`${start}T00:00:00`);
  const stop = new Date(`${end}T00:00:00`);
  while (cursor <= stop && days.length < 62) {
    days.push(cursor.toISOString().slice(0, 10));
    cursor.setDate(cursor.getDate() + 1);
  }

  const dailyLedger = days.map((date) => {
    const dayTransactions = transactions.filter((row) => row.date === date);
    const stockIn = dayTransactions
      .filter((row) => row.type === 'Stock In')
      .reduce((sum, row) => sum + Number(row.quantity || 0), 0);
    const stockOut = dayTransactions
      .filter((row) => row.type === 'Stock Out')
      .reduce((sum, row) => sum + Number(row.quantity || 0), 0);
    runningBalance += stockIn - stockOut;
    return {
      date,
      stockIn,
      stockOut,
      balance: runningBalance,
      transactions: dayTransactions
    };
  });

  return {
    drug,
    unit,
    stockRow,
    openingBalance: closing + dispensedInPeriod - receivedInPeriod,
    closingBalance: closing,
    transactions,
    dailyLedger,
    batches: stockRow.batches || []
  };
}

function escapeHtml(value) {
  return String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;');
}

export function downloadExcelTable(filename, title, headers, rows) {
  const tableHead = headers.map((header) => `<th>${escapeHtml(header)}</th>`).join('');
  const tableBody = rows.map((row) => `<tr>${row.map((cell) => `<td>${escapeHtml(cell)}</td>`).join('')}</tr>`).join('');
  const html = `
    <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">
      <head><meta charset="utf-8"><title>${escapeHtml(title)}</title></head>
      <body>
        <h2>${escapeHtml(title)}</h2>
        <table border="1">
          <thead><tr>${tableHead}</tr></thead>
          <tbody>${tableBody}</tbody>
        </table>
      </body>
    </html>`;
  const blob = new Blob([html], { type: 'application/vnd.ms-excel;charset=utf-8' });
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = filename.endsWith('.xls') ? filename : `${filename}.xls`;
  link.click();
  URL.revokeObjectURL(url);
}

export function downloadPdfReport({ title, subtitle, headers, rows, filename = 'report.pdf' }) {
  const tableHead = headers.map((header) => `<th>${escapeHtml(header)}</th>`).join('');
  const tableBody = rows.map((row) => `<tr>${row.map((cell) => `<td>${escapeHtml(cell)}</td>`).join('')}</tr>`).join('');
  const html = `<!DOCTYPE html>
    <html>
      <head>
        <meta charset="utf-8" />
        <title>${escapeHtml(title)}</title>
        <style>
          body { font-family: Arial, sans-serif; margin: 24px; color: #111827; }
          h1 { margin: 0 0 6px; font-size: 20px; }
          p { margin: 0 0 18px; color: #4b5563; }
          table { width: 100%; border-collapse: collapse; font-size: 12px; }
          th, td { border: 1px solid #d1d5db; padding: 8px; text-align: left; }
          th { background: #f3f4f6; }
          tr:nth-child(even) td { background: #fafafa; }
          @media print { body { margin: 12px; } }
        </style>
      </head>
      <body>
        <h1>${escapeHtml(title)}</h1>
        <p>${escapeHtml(subtitle)}</p>
        <table>
          <thead><tr>${tableHead}</tr></thead>
          <tbody>${tableBody}</tbody>
        </table>
        <script>window.onload = () => { window.print(); };</script>
      </body>
    </html>`;
  const printWindow = window.open('', '_blank', 'noopener,noreferrer,width=1100,height=800');
  if (!printWindow) return;
  printWindow.document.open();
  printWindow.document.write(html);
  printWindow.document.close();
  printWindow.document.title = filename.replace(/\.pdf$/i, '');
}

function mergePharmacy(data) {
  return {
    ...emptyPharmacy,
    ...data,
    dispensingReport: {
      ...emptyPharmacy.dispensingReport,
      ...(data?.dispensingReport || {})
    },
    summary: {
      ...emptyPharmacy.summary,
      ...(data?.summary || {})
    },
    period: {
      ...emptyPharmacy.period,
      ...(data?.period || {})
    }
  };
}

export function usePharmacyData(query = {}, refreshSignal = 0) {
  const [pharmacy, setPharmacy] = useState(emptyPharmacy);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const start = query.start || '';
  const end = query.end || '';
  const month = query.month || '';

  const reload = useCallback(async () => {
    const params = {};
    if (start) params.start = start;
    if (end) params.end = end;
    if (month) params.month = month;

    setLoading(true);
    setError('');
    try {
      const data = await axiosClient.get('', apiRoute('drug-refills', params));
      setPharmacy(mergePharmacy(data || {}));
    } catch (err) {
      setError(err.message || 'Unable to load ARV pharmacy data.');
    } finally {
      setLoading(false);
    }
  }, [start, end, month]);

  useEffect(() => {
    reload();
  }, [reload, refreshSignal]);

  return { pharmacy, loading, error, setError, reload };
}
