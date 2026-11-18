import { useMemo, useState } from 'react';
import { Download, FileSpreadsheet, FileText, TrendingUp } from 'lucide-react';
import { Histogram } from './SmartCharts.jsx';
import {
  downloadExcelTable,
  downloadPdfReport,
  formatDate,
  quantity
} from '../pages/arvPharmacyShared.js';

function dayLabel(date) {
  const parsed = new Date(`${date}T00:00:00`);
  if (Number.isNaN(parsed.getTime())) return date;
  return new Intl.DateTimeFormat('en-GB', { day: '2-digit', month: 'short' }).format(parsed);
}

function heatLevel(value, max) {
  if (!value || max <= 0) return 0;
  return Math.max(0.12, value / max);
}

export default function SmartDailyDispensing({ stockRows = [], days = [], period = {} }) {
  const [onlyActive, setOnlyActive] = useState(false);

  const rows = useMemo(() => {
    const list = stockRows.map((row, index) => {
      const dailyValues = days.map((day) => Number(row.daily?.[day] || 0));
      const total = dailyValues.reduce((sum, value) => sum + value, 0);
      return { index: index + 1, row, dailyValues, total };
    });
    if (!onlyActive) return list;
    return list.filter((item) => item.total > 0);
  }, [days, onlyActive, stockRows]);

  const columnTotals = useMemo(() => days.map((_, dayIndex) => (
    rows.reduce((sum, item) => sum + Number(item.dailyValues[dayIndex] || 0), 0)
  )), [days, rows]);

  const grandTotal = columnTotals.reduce((sum, value) => sum + value, 0);
  const peakDayIndex = columnTotals.reduce((best, value, index) => (value > columnTotals[best] ? index : best), 0);
  const peakDay = days[peakDayIndex] || '';
  const peakValue = columnTotals[peakDayIndex] || 0;
  const activeDrugCount = rows.filter((item) => item.total > 0).length;
  const avgPerDay = days.length ? Math.round((grandTotal / days.length) * 10) / 10 : 0;
  const maxCell = Math.max(1, ...rows.flatMap((item) => item.dailyValues));

  const chartData = useMemo(() => Object.fromEntries(
    days.map((day, index) => [dayLabel(day), columnTotals[index] || 0])
  ), [columnTotals, days]);

  const topDrugs = useMemo(() => Object.fromEntries(
    [...rows]
      .sort((a, b) => b.total - a.total)
      .slice(0, 6)
      .map((item) => [item.row.drug, item.total])
  ), [rows]);

  function buildExportRows() {
    const header = ['No', 'ARV Drug / Regimen', 'Unit', ...days.map((day) => dayLabel(day)), 'Total'];
    const body = rows.map((item) => [
      String(item.index),
      item.row.drug,
      item.row.unit || 'units',
      ...item.dailyValues.map((value) => (value ? String(value) : '0')),
      String(item.total)
    ]);
    body.push([
      '',
      'Daily total',
      '',
      ...columnTotals.map((value) => String(value || 0)),
      String(grandTotal)
    ]);
    return { header, body };
  }

  function exportExcel() {
    const { header, body } = buildExportRows();
    downloadExcelTable(
      `dispensed_drugs_by_day_${period.start || 'period'}.xls`,
      `Dispensed Drugs by Day (${formatDate(period.start)} - ${formatDate(period.end)})`,
      header,
      body
    );
  }

  function exportPdf() {
    const { header, body } = buildExportRows();
    downloadPdfReport({
      title: 'Dispensed Drugs by Day',
      subtitle: `${formatDate(period.start)} to ${formatDate(period.end)} · Total dispensed: ${quantity(grandTotal)} · Peak day: ${dayLabel(peakDay)} (${quantity(peakValue)})`,
      headers: header,
      rows: body,
      filename: 'dispensed_drugs_by_day.pdf'
    });
  }

  function exportCsv() {
    const { header, body } = buildExportRows();
    const lines = [header, ...body].map((row) => row.map((cell) => `"${String(cell).replaceAll('"', '""')}"`).join(','));
    const blob = new Blob([`\uFEFF${lines.join('\n')}`], { type: 'text/csv;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `dispensed_drugs_by_day_${period.start || 'period'}.csv`;
    link.click();
    URL.revokeObjectURL(url);
  }

  return (
    <section className="panel smart-daily-panel">
      <div className="section-title">
        <div>
          <h2>Dispensed Drugs by Day</h2>
          <span>{formatDate(period.start)} to {formatDate(period.end)} · Smart analytics and export</span>
        </div>
        <div className="smart-daily-actions">
          <label className="smart-daily-toggle">
            <input type="checkbox" checked={onlyActive} onChange={(event) => setOnlyActive(event.target.checked)} />
            Only drugs with dispensing
          </label>
          <button type="button" className="secondary-btn" onClick={exportCsv}><Download size={16} />CSV</button>
          <button type="button" className="secondary-btn" onClick={exportExcel}><FileSpreadsheet size={16} />Excel</button>
          <button type="button" onClick={exportPdf}><FileText size={16} />PDF</button>
        </div>
      </div>

      <div className="smart-daily-kpis">
        <article><TrendingUp size={18} /><strong>{quantity(grandTotal)}</strong><span>Total dispensed</span></article>
        <article><strong>{quantity(peakValue)}</strong><span>Peak day ({dayLabel(peakDay)})</span></article>
        <article><strong>{avgPerDay}</strong><span>Average per day</span></article>
        <article><strong>{activeDrugCount}</strong><span>Active ARV drugs</span></article>
      </div>

      <div className="analytics-grid smart-daily-charts">
        <Histogram title="Daily Dispensing Volume" subtitle="Total units dispensed per day" data={chartData} />
        <Histogram title="Top Dispensed Drugs" subtitle="Period totals by regimen" data={topDrugs} />
      </div>

      <div className="table-scroll pharmacy-daily-table smart-daily-table-wrap">
        <table className="smart-daily-table">
          <thead>
            <tr>
              <th>No</th>
              <th>ARV Drug / Regimen</th>
              {days.map((day) => <th key={day} title={formatDate(day)}>{dayLabel(day)}</th>)}
              <th>Total</th>
            </tr>
          </thead>
          <tbody>
            {rows.map((item) => (
              <tr key={item.row.drug}>
                <td>{item.index}</td>
                <td><strong>{item.row.drug}</strong><small>{item.row.unit}</small></td>
                {item.dailyValues.map((value, index) => (
                  <td
                    key={`${item.row.drug}-${days[index]}`}
                    className={value ? 'heat-cell' : ''}
                    style={value ? { backgroundColor: `rgba(200, 30, 67, ${heatLevel(value, maxCell)})`, color: value >= maxCell * 0.65 ? '#fff' : '#111827' } : undefined}
                  >
                    {value ? quantity(value) : ''}
                  </td>
                ))}
                <td><strong>{quantity(item.total)}</strong></td>
              </tr>
            ))}
            <tr className="daily-total-row">
              <td />
              <td><strong>Daily total</strong></td>
              {columnTotals.map((value, index) => (
                <td key={`total-${days[index]}`}><strong>{value ? quantity(value) : ''}</strong></td>
              ))}
              <td><strong>{quantity(grandTotal)}</strong></td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  );
}
