import { useEffect, useMemo, useState } from 'react';
import { PackageCheck, Pill, RefreshCcw, TrendingDown } from 'lucide-react';
import ArvStoreCard from '../components/ArvStoreCard.jsx';
import { downloadCSV, formatDate, quantity, usePharmacyData } from './arvPharmacyShared.js';

export default function ArvStockDashboard({ refreshSignal, toast, clearToast, onNavigate }) {
  const [search, setSearch] = useState('');
  const [selectedDrug, setSelectedDrug] = useState('');
  const [storeCardOpen, setStoreCardOpen] = useState(false);
  const { pharmacy, loading, error, reload } = usePharmacyData({}, refreshSignal);
  const stock = pharmacy.stock || [];
  const history = pharmacy.history || [];
  const receipts = pharmacy.receipts || [];
  const summary = pharmacy.summary || {};
  const period = pharmacy.period || {};

  useEffect(() => {
    if (!toast) return undefined;
    const timer = setTimeout(() => clearToast?.(), 4000);
    return () => clearTimeout(timer);
  }, [toast, clearToast]);

  const filtered = useMemo(() => {
    const term = search.trim().toLowerCase();
    if (!term) return stock;
    return stock.filter((row) => [
      row.drug,
      row.unit,
      row.status,
      row.earliestExpiry
    ].some((value) => String(value || '').toLowerCase().includes(term)));
  }, [stock, search]);

  useEffect(() => {
    if (!selectedDrug && stock[0]?.drug) setSelectedDrug(stock[0].drug);
  }, [selectedDrug, stock]);

  const selectedStock = filtered.find((row) => row.drug === selectedDrug) || stock.find((row) => row.drug === selectedDrug) || null;

  function exportCSV() {
    downloadCSV('arv_stock_dashboard.csv', [
      { header: 'Drug', value: 'drug' },
      { header: 'Received In Period', value: 'receivedInPeriod' },
      { header: 'Received All Time', value: 'receivedAllTime' },
      { header: 'Dispensed In Period', value: 'dispensedInPeriod' },
      { header: 'Dispensed All Time', value: 'dispensedAllTime' },
      { header: 'Estimated Balance', value: 'closingStock' },
      { header: 'Minimum Stock', value: 'minimumStock' },
      { header: 'Unit', value: 'unit' },
      { header: 'Earliest Expiry', value: 'earliestExpiry' },
      { header: 'Status', value: 'status' }
    ], filtered);
  }

  return (
    <div className="arv-pharmacy">
      <section className="panel pharmacy-hero">
        <div>
          <span className="eyebrow">ARV Pharmacy</span>
          <h2>ARV Stock Dashboard</h2>
        </div>
        <div className="pharmacy-kpis">
          <article><PackageCheck size={18} /><strong>{quantity(summary.estimatedBalance)}</strong><span>Stock on hand</span></article>
          <article><Pill size={18} /><strong>{quantity(summary.dispensedInPeriod)}</strong><span>Dispensed in period</span></article>
          <article><TrendingDown size={18} /><strong>{quantity(summary.lowStock)}</strong><span>Below minimum</span></article>
        </div>
      </section>

      {toast && <div className="success">{toast}</div>}
      {error && <div className="alert">{error}</div>}

      <section className="panel pharmacy-filters">
        <label>Search<input placeholder="Drug, unit, status, or expiry" value={search} onChange={(event) => setSearch(event.target.value)} /></label>
        <button type="button" className="secondary-btn" onClick={reload}><RefreshCcw size={16} />Refresh</button>
        <button type="button" onClick={exportCSV}>Export CSV</button>
      </section>

      <section className="panel">
        <div className="section-title">
          <div>
            <h2>Received, Dispensed and Estimated Balance</h2>
            <span>{loading ? 'Loading stock...' : `${filtered.length} ARV drugs`}</span>
          </div>
        </div>
        <div className="table-scroll">
          <table>
            <thead>
              <tr>
                <th>Drug</th>
                <th>Received</th>
                <th>Dispensed</th>
                <th>Estimated Balance</th>
                <th>Minimum</th>
                <th>Earliest Expiry</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              {filtered.map((row) => (
                <tr key={row.drug} className={row.drug === selectedDrug ? 'selected-row' : ''}>
                  <td><strong>{row.drug}</strong><small>{row.unit || 'units'}</small></td>
                  <td>{quantity(row.receivedInPeriod)}<small>All time: {quantity(row.receivedAllTime)}</small></td>
                  <td>{quantity(row.dispensedInPeriod)}<small>All time: {quantity(row.dispensedAllTime)}</small></td>
                  <td><strong>{quantity(row.closingStock)}</strong></td>
                  <td>{quantity(row.minimumStock)}</td>
                  <td>{formatDate(row.earliestExpiry)}</td>
                  <td><span className={row.status === 'Reorder' ? 'status-pill danger' : 'status-pill success'}>{row.status || 'Available'}</span></td>
                  <td>
                    <button
                      type="button"
                      className="secondary-btn"
                      onClick={() => {
                        setSelectedDrug(row.drug);
                        setStoreCardOpen(true);
                      }}
                    >
                      View
                    </button>
                  </td>
                </tr>
              ))}
              {!loading && filtered.length === 0 && (
                <tr><td colSpan="8" className="empty-state">No ARV stock records found.</td></tr>
              )}
            </tbody>
          </table>
        </div>
      </section>

      <ArvStoreCard
        open={storeCardOpen}
        onClose={() => setStoreCardOpen(false)}
        drug={selectedStock?.drug || selectedDrug}
        stockRow={selectedStock}
        receipts={receipts}
        history={history}
        period={{ start: period.start, end: period.end }}
        onReceiveStock={() => {
          setStoreCardOpen(false);
          onNavigate?.('arv-receive-stock');
        }}
        onDispense={() => {
          setStoreCardOpen(false);
          onNavigate?.('refills', { toast: 'Open ARV Pharmacy → Dispense ARVs for this drug.' });
        }}
      />
    </div>
  );
}
