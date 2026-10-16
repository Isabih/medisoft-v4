import { useMemo, useState } from 'react';
import { FileBarChart, Pill, RefreshCcw } from 'lucide-react';
import { currentMonth, downloadCSV, formatDate, listText, monthRange, quantity, usePharmacyData } from './arvPharmacyShared.js';

function rowDate(row) {
  return row.dispensedDate || row.date || '';
}

function rowDrug(row) {
  return row.drug || listText(row.medications) || '-';
}

export default function ArvDispensingReport() {
  const [periodType, setPeriodType] = useState('month');
  const [month, setMonth] = useState(currentMonth);
  const [range, setRange] = useState(monthRange(currentMonth));
  const [search, setSearch] = useState('');
  const [programFilter, setProgramFilter] = useState('All');
  const query = periodType === 'month' ? { month } : range;
  const { pharmacy, loading, error, reload } = usePharmacyData(query);
  const report = pharmacy.dispensingReport || { rows: [], byDrug: {}, byProgram: {} };
  const rows = report.rows || [];
  const programOptions = useMemo(() => Object.keys(report.byProgram || {}).sort(), [report.byProgram]);

  const filtered = useMemo(() => {
    const term = search.trim().toLowerCase();
    return rows.filter((row) => {
      const matchesProgram = programFilter === 'All' || row.programType === programFilter;
      const matchesSearch = !term || [
        row.clientName,
        row.patientId,
        rowDrug(row),
        row.programType,
        row.batchNumber,
        row.dispensedBy
      ].some((value) => String(value || '').toLowerCase().includes(term));
      return matchesProgram && matchesSearch;
    });
  }, [rows, search, programFilter]);

  const totalDispensed = filtered.reduce((sum, row) => sum + Number(row.quantity || 0), 0);

  function changeMonth(nextMonth) {
    setMonth(nextMonth);
    setRange(monthRange(nextMonth));
  }

  function exportCSV() {
    downloadCSV('arv_dispensing_report.csv', [
      { header: 'Date', value: rowDate },
      { header: 'Client', value: 'clientName' },
      { header: 'Patient ID', value: 'patientId' },
      { header: 'Program', value: 'programType' },
      { header: 'Regimen or Drug', value: rowDrug },
      { header: 'Quantity', value: 'quantity' },
      { header: 'Unit', value: 'unit' },
      { header: 'Days Supplied', value: 'daysSupplied' },
      { header: 'Next Refill', value: 'nextRefillDate' },
      { header: 'Batch', value: 'batchNumber' },
      { header: 'Dispensed By', value: 'dispensedBy' }
    ], filtered);
  }

  return (
    <div className="arv-pharmacy">
      <section className="panel pharmacy-hero">
        <div>
          <span className="eyebrow">ARV Pharmacy</span>
          <h2>ARV Dispensing Report</h2>
        </div>
        <div className="pharmacy-kpis">
          <article><FileBarChart size={18} /><strong>{filtered.length}</strong><span>Dispensing records</span></article>
          <article><Pill size={18} /><strong>{quantity(totalDispensed)}</strong><span>Total dispensed</span></article>
          <article><FileBarChart size={18} /><strong>{programOptions.length}</strong><span>Program types</span></article>
        </div>
      </section>

      {error && <div className="alert">{error}</div>}

      <section className="panel pharmacy-filters">
        <label>Period Type<select value={periodType} onChange={(event) => setPeriodType(event.target.value)}>
          <option value="month">Month</option>
          <option value="custom">Date range</option>
        </select></label>
        {periodType === 'month' && (
          <label>Month<input type="month" value={month} onChange={(event) => changeMonth(event.target.value)} /></label>
        )}
        <label>From<input type="date" value={range.start} onChange={(event) => { setPeriodType('custom'); setRange((current) => ({ ...current, start: event.target.value })); }} /></label>
        <label>To<input type="date" value={range.end} onChange={(event) => { setPeriodType('custom'); setRange((current) => ({ ...current, end: event.target.value })); }} /></label>
        <label>Program<select value={programFilter} onChange={(event) => setProgramFilter(event.target.value)}>
          <option>All</option>
          {programOptions.map((program) => <option key={program} value={program}>{program}</option>)}
        </select></label>
        <label>Search<input placeholder="Client, regimen, batch, staff" value={search} onChange={(event) => setSearch(event.target.value)} /></label>
        <button type="button" className="secondary-btn" onClick={reload}><RefreshCcw size={16} />Refresh</button>
        <button type="button" onClick={exportCSV}>Export CSV</button>
      </section>

      <section className="panel">
        <div className="section-title">
          <div>
            <h2>Period Dispensing</h2>
            <span>{loading ? 'Loading report...' : `${formatDate(pharmacy.period?.start)} to ${formatDate(pharmacy.period?.end)}`}</span>
          </div>
        </div>
        <div className="table-scroll">
          <table>
            <thead>
              <tr>
                <th>Date</th>
                <th>Client</th>
                <th>Program</th>
                <th>Regimen / Drug</th>
                <th>Quantity</th>
                <th>Days</th>
                <th>Next Refill</th>
                <th>Batch</th>
                <th>Dispensed By</th>
              </tr>
            </thead>
            <tbody>
              {filtered.map((row) => (
                <tr key={row.id}>
                  <td>{formatDate(rowDate(row))}</td>
                  <td><strong>{row.clientName || 'Unknown client'}</strong><small>{row.patientId || row.clientId || '-'}</small></td>
                  <td>{row.programType || 'HIV'}</td>
                  <td>{rowDrug(row)}</td>
                  <td>{quantity(row.quantity)} {row.unit || ''}</td>
                  <td>{row.daysSupplied || '-'}</td>
                  <td>{formatDate(row.nextRefillDate)}</td>
                  <td>{row.batchNumber || '-'}</td>
                  <td>{row.dispensedBy || '-'}</td>
                </tr>
              ))}
              {!loading && filtered.length === 0 && (
                <tr><td colSpan="9" className="empty-state">No ARV dispensing records for this period.</td></tr>
              )}
            </tbody>
          </table>
        </div>
      </section>
    </div>
  );
}
