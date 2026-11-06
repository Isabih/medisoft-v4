import { useMemo, useState } from 'react';
import { AlertTriangle, Check, RefreshCcw } from 'lucide-react';
import { downloadCSV, formatDate, usePharmacyData } from './arvPharmacyShared.js';

function alertTone(type, severity) {
  if (severity === 'danger' || type === 'Expired' || type === 'Low Stock') return 'danger';
  if (type === 'Expiring') return 'warning';
  return 'info';
}

export default function ArvStockAlerts() {
  const [acknowledged, setAcknowledged] = useState({});
  const [filter, setFilter] = useState('All');
  const [search, setSearch] = useState('');
  const [sortBy, setSortBy] = useState('date');
  const { pharmacy, loading, error, reload } = usePharmacyData();
  const alerts = pharmacy.alerts || [];
  const alertTypes = useMemo(() => Array.from(new Set(alerts.map((alert) => alert.type).filter(Boolean))).sort(), [alerts]);

  const filtered = useMemo(() => {
    const term = search.trim().toLowerCase();
    return alerts
      .filter((alert) => filter === 'All' || alert.type === filter)
      .filter((alert) => !term || [
        alert.drug,
        alert.type,
        alert.detail,
        alert.date,
        alert.severity
      ].some((value) => String(value || '').toLowerCase().includes(term)))
      .sort((a, b) => {
        if (sortBy === 'type') return String(a.type || '').localeCompare(String(b.type || ''));
        if (sortBy === 'drug') return String(a.drug || '').localeCompare(String(b.drug || ''));
        return String(a.date || '').localeCompare(String(b.date || ''));
      });
  }, [alerts, filter, search, sortBy]);

  function exportCSV() {
    downloadCSV('arv_stock_alerts.csv', [
      { header: 'Drug', value: 'drug' },
      { header: 'Type', value: 'type' },
      { header: 'Detail', value: 'detail' },
      { header: 'Date', value: 'date' },
      { header: 'Severity', value: 'severity' },
      { header: 'Acknowledged', value: (alert) => acknowledged[alert.id] ? 'Yes' : 'No' }
    ], filtered);
  }

  return (
    <div className="arv-pharmacy">
      <section className="panel pharmacy-hero">
        <div>
          <span className="eyebrow">ARV Pharmacy</span>
          <h2>ARV Stock Alerts</h2>
        </div>
        <div className="pharmacy-kpis">
          <article><AlertTriangle size={18} /><strong>{alerts.length}</strong><span>Total alerts</span></article>
          <article><AlertTriangle size={18} /><strong>{alerts.filter((alert) => alert.type === 'Low Stock').length}</strong><span>Low stock</span></article>
          <article><AlertTriangle size={18} /><strong>{alerts.filter((alert) => alert.type === 'Expiring' || alert.type === 'Expired').length}</strong><span>Expiry alerts</span></article>
        </div>
      </section>

      {error && <div className="alert">{error}</div>}

      <section className="panel pharmacy-filters">
        <label>Type<select value={filter} onChange={(event) => setFilter(event.target.value)}>
          <option>All</option>
          {alertTypes.map((type) => <option key={type} value={type}>{type}</option>)}
        </select></label>
        <label>Search<input placeholder="Drug, detail, type, date" value={search} onChange={(event) => setSearch(event.target.value)} /></label>
        <label>Sort<select value={sortBy} onChange={(event) => setSortBy(event.target.value)}>
          <option value="date">Date</option>
          <option value="type">Type</option>
          <option value="drug">Drug</option>
        </select></label>
        <button type="button" className="secondary-btn" onClick={reload}><RefreshCcw size={16} />Refresh</button>
        <button type="button" onClick={exportCSV}>Export CSV</button>
      </section>

      <section className="panel">
        <div className="section-title">
          <div>
            <h2>Expiring and Low-stock Alerts</h2>
            <span>{loading ? 'Loading alerts...' : `${filtered.length} active alerts`}</span>
          </div>
        </div>
        <div className="table-scroll">
          <table>
            <thead>
              <tr>
                <th>Drug</th>
                <th>Type</th>
                <th>Detail</th>
                <th>Date</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              {filtered.map((alert) => (
                <tr key={alert.id} className={acknowledged[alert.id] ? 'muted-row' : ''}>
                  <td><strong>{alert.drug || '-'}</strong></td>
                  <td><span className={`status-pill ${alertTone(alert.type, alert.severity)}`}>{alert.type}</span></td>
                  <td>{alert.detail}</td>
                  <td>{formatDate(alert.date)}</td>
                  <td>{acknowledged[alert.id] ? 'Acknowledged' : 'New'}</td>
                  <td>
                    {acknowledged[alert.id] ? '-' : (
                      <button type="button" className="secondary-btn" onClick={() => setAcknowledged((current) => ({ ...current, [alert.id]: true }))}>
                        <Check size={16} />Acknowledge
                      </button>
                    )}
                  </td>
                </tr>
              ))}
              {!loading && filtered.length === 0 && (
                <tr><td colSpan="6" className="empty-state">No ARV stock alerts found.</td></tr>
              )}
            </tbody>
          </table>
        </div>
      </section>
    </div>
  );
}
