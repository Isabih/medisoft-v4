import { useMemo, useState } from 'react';
import { RefreshCcw } from 'lucide-react';
import { downloadCSV, formatDate, listText, quantity, usePharmacyData } from './arvPharmacyShared.js';

function rowDate(row) {
  return row.date || row.receivedDate || row.dispensedDate || '';
}

function rowDrug(row) {
  return row.drug || listText(row.medications) || '-';
}

function rowSource(row) {
  if (row.type === 'Dispensed') {
    return row.clientName ? `${row.clientName}${row.patientId ? ` (${row.patientId})` : ''}` : 'Client dispensing';
  }
  return row.source || 'Stock receipt';
}

export default function ArvDrugHistory() {
  const [search, setSearch] = useState('');
  const { pharmacy, loading, error, reload } = usePharmacyData();
  const history = pharmacy.combinedHistory || [];

  const filtered = useMemo(() => {
    const term = search.trim().toLowerCase();
    if (!term) return history;
    return history.filter((row) => [
      rowDate(row),
      row.type,
      rowDrug(row),
      row.batchNumber,
      rowSource(row),
      row.programType
    ].some((value) => String(value || '').toLowerCase().includes(term)));
  }, [history, search]);

  function exportCSV() {
    downloadCSV('arv_drug_history.csv', [
      { header: 'Date', value: rowDate },
      { header: 'Type', value: 'type' },
      { header: 'Drug', value: rowDrug },
      { header: 'Batch', value: (row) => row.batchNumber || '-' },
      { header: 'Quantity', value: 'quantity' },
      { header: 'Unit', value: (row) => row.unit || '' },
      { header: 'Source or Destination', value: rowSource },
      { header: 'Program', value: (row) => row.programType || '' }
    ], filtered);
  }

  return (
    <div className="arv-pharmacy">
      {error && <div className="alert">{error}</div>}
      <section className="panel pharmacy-filters">
        <label>Search<input placeholder="Drug, type, batch, client, source" value={search} onChange={(event) => setSearch(event.target.value)} /></label>
        <button type="button" className="secondary-btn" onClick={reload}><RefreshCcw size={16} />Refresh</button>
        <button type="button" onClick={exportCSV}>Export CSV</button>
      </section>

      <section className="panel">
        <div className="section-title">
          <div>
            <h2>ARV Drug History</h2>
            <span>{loading ? 'Loading history...' : `${filtered.length} receipts and dispensing records`}</span>
          </div>
        </div>
        <div className="table-scroll">
          <table>
            <thead>
              <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Drug</th>
                <th>Batch</th>
                <th>Quantity</th>
                <th>Source / Destination</th>
                <th>Program</th>
              </tr>
            </thead>
            <tbody>
              {filtered.map((row, index) => (
                <tr key={row.id || `${row.type}-${rowDate(row)}-${index}`}>
                  <td>{formatDate(rowDate(row))}</td>
                  <td><span className={row.type === 'Received' ? 'status-pill success' : 'status-pill info'}>{row.type}</span></td>
                  <td><strong>{rowDrug(row)}</strong><small>{row.unit || ''}</small></td>
                  <td>{row.batchNumber || '-'}</td>
                  <td>{quantity(row.quantity)}</td>
                  <td>{rowSource(row)}</td>
                  <td>{row.programType || '-'}</td>
                </tr>
              ))}
              {!loading && filtered.length === 0 && (
                <tr><td colSpan="7" className="empty-state">No ARV stock or dispensing history found.</td></tr>
              )}
            </tbody>
          </table>
        </div>
      </section>
    </div>
  );
}
