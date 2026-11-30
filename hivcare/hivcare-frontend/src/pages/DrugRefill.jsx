import { useEffect, useMemo, useState } from 'react';
import {
  AlertTriangle,
  BarChart3,
  ClipboardList,
  Download,
  FileBarChart,
  PackageCheck,
  PackagePlus,
  Pill,
  Printer,
  RefreshCcw,
  Save,
  Send,
  Settings,
  TrendingDown,
  TrendingUp,
  Users
} from 'lucide-react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';
import { ART_REGIMEN_OPTIONS } from '../workflows/medisoftWorkflows.js';
import {
  currentMonth,
  downloadCSV,
  formatDate,
  listText,
  monthRange,
  quantity,
  today,
  usePharmacyData
} from './arvPharmacyShared.js';
import { Histogram, HorizontalBars, MetricGauge, PieChart } from '../components/SmartCharts.jsx';
import WaitingQueuePanel from '../components/WaitingQueuePanel.jsx';
import ArvStoreCard from '../components/ArvStoreCard.jsx';
import ArvRequisitionsPanel from '../components/ArvRequisitionsPanel.jsx';
import SmartDailyDispensing from '../components/SmartDailyDispensing.jsx';

const unitOptions = ['tablets', 'packs', 'bottles', 'ml', 'units'];
const drugOptions = Array.from(new Set([...ART_REGIMEN_OPTIONS, 'Cotrimoxazole', 'NVP prophylaxis']));

const PHARMACY_VIEWS = [
  ['dashboard', 'ARV Dashboard', PackageCheck],
  ['stock', 'Stock Dashboard', BarChart3],
  ['receive', 'Receive Stock', PackagePlus],
  ['request', 'ARVs Request', Send],
  ['dispense', 'Dispense ARVs', Pill],
  ['history', 'Drug History', ClipboardList],
  ['report', 'Dispensing Report', FileBarChart],
  ['alerts', 'Stock Alerts', AlertTriangle],
  ['analytics', 'Analytics', TrendingUp],
  ['settings', 'Settings', Settings]
];

const VIEW_COLORS = {
  dashboard: '#0f172a',
  stock: '#0f766e',
  receive: '#2563eb',
  request: '#0891b2',
  dispense: '#2C7BE5',
  history: '#6366f1',
  report: '#28A745',
  alerts: '#dc2626',
  analytics: '#7c3aed',
  settings: '#6b7280'
};

const DEFAULT_SETTINGS = {
  defaultSupplyDays: 30,
  expiryWarningDays: 90,
  criticalStockPercent: 50,
  defaultUnit: 'tablets',
  defaultSource: 'RBC/MOH central supply',
  defaultReceivedBy: '',
  defaultDispensedBy: ''
};

const initialStockForm = {
  drug: '',
  batchNumber: '',
  expiryDate: '',
  minimumStock: '',
  source: '',
  quantity: '',
  unit: 'tablets',
  receivedDate: today,
  receivedBy: '',
  notes: ''
};

function addDays(date, days) {
  const value = new Date(`${date || today}T00:00:00`);
  value.setDate(value.getDate() + Number(days || 0));
  return value.toISOString().slice(0, 10);
}

function daysBetween(start, end = today) {
  if (!start) return null;
  const left = new Date(`${start}T00:00:00`);
  const right = new Date(`${end}T00:00:00`);
  if (Number.isNaN(left.getTime()) || Number.isNaN(right.getTime())) return null;
  return Math.floor((right - left) / 86400000);
}

function daysInRange(start, end) {
  const days = [];
  const cursor = new Date(`${start}T00:00:00`);
  const stop = new Date(`${end}T00:00:00`);
  while (cursor <= stop && days.length < 62) {
    days.push(cursor.toISOString().slice(0, 10));
    cursor.setDate(cursor.getDate() + 1);
  }
  return days;
}

function hexToRgba(hex, alpha = 0.08) {
  const h = hex.replace('#', '');
  const r = parseInt(h.substring(0, 2), 16);
  const g = parseInt(h.substring(2, 4), 16);
  const b = parseInt(h.substring(4, 6), 16);
  return `rgba(${r}, ${g}, ${b}, ${alpha})`;
}

function normalizeSettings(value = {}) {
  const merged = { ...DEFAULT_SETTINGS, ...(value || {}) };
  return {
    ...merged,
    defaultSupplyDays: Number(merged.defaultSupplyDays) || DEFAULT_SETTINGS.defaultSupplyDays,
    refillDueDays: Number(merged.refillDueDays) || DEFAULT_SETTINGS.refillDueDays,
    expiryWarningDays: Number(merged.expiryWarningDays) || DEFAULT_SETTINGS.expiryWarningDays,
    criticalStockPercent: Number(merged.criticalStockPercent) || DEFAULT_SETTINGS.criticalStockPercent
  };
}

function statusTone(status) {
  if (['Available', 'On time', 'Upcoming', 'Good', 'Completed'].includes(status)) return 'success';
  if (['Due', 'Expiring', 'Low Stock', 'Fair', 'Planned'].includes(status)) return 'warning';
  if (['Reorder', 'Overdue', 'Expired', 'Poor', 'danger'].includes(status)) return 'danger';
  return 'muted';
}

function StatusPill({ value }) {
  return <span className={`vl-pill ${statusTone(value)}`}>{value || '-'}</span>;
}

function Field({ label, children, className = '' }) {
  return <label className={className}>{label}{children}</label>;
}

function topEntries(data = {}, limit = 8) {
  return Object.entries(data)
    .map(([label, value]) => [label, Number(value || 0)])
    .filter(([, value]) => value > 0)
    .sort((a, b) => b[1] - a[1])
    .slice(0, limit);
}

function sumDaily(stock = {}, days = []) {
  return Object.fromEntries(days.map((day) => [
    day.slice(5),
    stock.reduce((sum, row) => sum + Number(row.daily?.[day] || 0), 0)
  ]));
}

function monthlyTrend(history = []) {
  const now = new Date(`${today.slice(0, 7)}-01T00:00:00`);
  const months = Array.from({ length: 6 }, (_, index) => {
    const date = new Date(now);
    date.setMonth(now.getMonth() - (5 - index));
    return date.toISOString().slice(0, 7);
  });
  return months.map((month) => ({
    label: new Intl.DateTimeFormat('en-GB', { month: 'short' }).format(new Date(`${month}-01T00:00:00`)),
    value: history
      .filter((row) => String(row.dispensedDate || row.date || '').startsWith(month))
      .reduce((sum, row) => sum + Number(row.quantity || 0), 0)
  }));
}

function PharmacyLineChart({ title, subtitle, data = [] }) {
  const max = Math.max(1, ...data.map((item) => Number(item.value || 0)));
  const width = 320;
  const height = 160;
  const pad = 24;
  const points = data.map((item, index) => {
    const x = data.length === 1 ? width / 2 : pad + (index * (width - pad * 2)) / (data.length - 1);
    const y = height - pad - (Number(item.value || 0) / max) * (height - pad * 2);
    return { ...item, x, y };
  });

  return (
    <section className="chart-card cbs-line-card pharmacy-line-card">
      <div className="section-title compact">
        <div>
          <h3>{title}</h3>
          {subtitle && <span>{subtitle}</span>}
        </div>
      </div>
      {points.length ? (
        <>
          <svg className="cbs-line-chart" viewBox={`0 0 ${width} ${height}`} role="img" aria-label={title}>
            <line x1={pad} y1={height - pad} x2={width - pad} y2={height - pad} />
            <line x1={pad} y1={pad} x2={pad} y2={height - pad} />
            <polyline points={points.map((point) => `${point.x},${point.y}`).join(' ')} />
            {points.map((point) => (
              <g key={point.label}>
                <circle cx={point.x} cy={point.y} r="4" />
                <text x={point.x} y={point.y - 9} textAnchor="middle">{quantity(point.value)}</text>
              </g>
            ))}
          </svg>
          <div className="cbs-line-labels">
            {points.map((point) => <span key={point.label}>{point.label}</span>)}
          </div>
        </>
      ) : <p className="empty-state">No trend data yet.</p>}
    </section>
  );
}

export default function DrugRefill({ clients = [], onSaved, waitingQueue = [] }) {
  const pharmacyQueue = useMemo(() => {
    return (waitingQueue || []).filter((item) => item.service === 'Pharmacie' || item.service === 'Pharmacy');
  }, [waitingQueue]);
  const [activeView, setActiveView] = useState('dashboard');
  const [period, setPeriod] = useState({ periodType: 'month', month: currentMonth, ...monthRange(currentMonth) });
  const [selectedDrug, setSelectedDrug] = useState('');
  const [storeCardOpen, setStoreCardOpen] = useState(false);
  const [selectedClientId, setSelectedClientId] = useState('');
  const [message, setMessage] = useState('');
  const [stockWarnings, setStockWarnings] = useState([]);
  const [error, setError] = useState('');
  const [saving, setSaving] = useState(false);
  const [settings, setSettings] = useState(() => {
    try {
      return normalizeSettings(JSON.parse(localStorage.getItem('medisoft.arvPharmacy.settings') || '{}'));
    } catch {
      return DEFAULT_SETTINGS;
    }
  });
  const [settingsForm, setSettingsForm] = useState(settings);
  const [dispenseForm, setDispenseForm] = useState(() => ({
    clientId: '',
    medications: 'TDF/3TC/DTG',
    quantity: '',
    unit: settings.defaultUnit,
    dispensedDate: today,
    refillDays: settings.defaultSupplyDays,
    nextRefillDate: addDays(today, settings.defaultSupplyDays),
    batchNumber: '',
    expiryDate: '',
    adherence: 'Good',
    dispensedBy: settings.defaultDispensedBy,
    pharmacyNotes: ''
  }));
  const [stockForm, setStockForm] = useState(() => ({
    ...initialStockForm,
    unit: settings.defaultUnit,
    source: settings.defaultSource,
    receivedBy: settings.defaultReceivedBy
  }));

  const { pharmacy, loading, error: loadError, reload } = usePharmacyData({ start: period.start, end: period.end });
  const stockRows = pharmacy.stock || [];
  const historyRows = pharmacy.history || [];
  const receiptRows = pharmacy.receipts || [];
  const combinedRows = pharmacy.combinedHistory || [];
  const alertRows = pharmacy.alerts || [];
  const summary = pharmacy.summary || {};
  const days = useMemo(() => daysInRange(period.start, period.end), [period.start, period.end]);

  useEffect(() => {
    if (period.periodType === 'month') {
      setPeriod((current) => ({ ...current, ...monthRange(current.month) }));
    }
  }, [period.periodType, period.month]);

  useEffect(() => {
    if (!selectedDrug && stockRows[0]?.drug) setSelectedDrug(stockRows[0].drug);
  }, [selectedDrug, stockRows]);

  const selectedClient = clients.find((client) => client.id === selectedClientId || client.id === dispenseForm.clientId) || null;
  const selectedStock = stockRows.find((row) => row.drug === selectedDrug) || stockRows[0] || null;
  const expiringCount = alertRows.filter((row) => row.type === 'Expiring' || row.type === 'Expired').length;
  const clientsServed = new Set(historyRows.map((row) => row.clientId).filter(Boolean)).size;
  const monthlyDispensing = useMemo(() => monthlyTrend(historyRows), [historyRows]);
  const dailyDispensing = useMemo(() => sumDaily(stockRows, days), [stockRows, days]);
  const stockStatusCounts = useMemo(() => stockRows.reduce((counts, row) => {
    const status = row.status || 'Available';
    counts[status] = (counts[status] || 0) + 1;
    return counts;
  }, {}), [stockRows]);

  function updateDispenseForm(key, value) {
    if (key === 'medications' || key === 'quantity') setStockWarnings([]);
    setMessage('');
    setError('');
    setDispenseForm((current) => {
      const next = { ...current, [key]: value };
      if (key === 'dispensedDate' || key === 'refillDays') {
        next.nextRefillDate = addDays(key === 'dispensedDate' ? value : current.dispensedDate, key === 'refillDays' ? value : current.refillDays);
      }
      if (key === 'clientId') setSelectedClientId(value);
      if (key === 'medications') setSelectedDrug(value);
      return next;
    });
  }

  function updateStockForm(key, value) {
    setMessage('');
    setError('');
    setStockForm((current) => ({ ...current, [key]: value }));
    if (key === 'drug') setSelectedDrug(value);
  }

  async function saveDispense(event) {
    event.preventDefault();
    setSaving(true);
    setMessage('');
    setError('');
    try {
      const response = await axiosClient.post('', dispenseForm, apiRoute('drug-refills'));
      setMessage(response.message || 'ARV dispensing saved.');
      setStockWarnings(Array.isArray(response.stockWarnings) ? response.stockWarnings : []);
      setDispenseForm((current) => ({
        ...current,
        quantity: '',
        batchNumber: '',
        pharmacyNotes: '',
        nextRefillDate: addDays(current.dispensedDate, current.refillDays)
      }));
      await reload();
      await onSaved?.();
    } catch (err) {
      setError(err.message || 'Failed to save ARV dispensing.');
    } finally {
      setSaving(false);
    }
  }

  async function saveStockReceipt(event) {
    event.preventDefault();
    setSaving(true);
    setMessage('');
    setError('');
    try {
      const response = await axiosClient.post('', stockForm, apiRoute('arv-stock-receipts'));
      setMessage(response.message || 'ARV stock received.');
      setStockForm((current) => ({
        ...initialStockForm,
        unit: current.unit,
        source: current.source,
        receivedBy: current.receivedBy
      }));
      await reload();
      await onSaved?.();
    } catch (err) {
      setError(err.message || 'Failed to receive ARV stock.');
    } finally {
      setSaving(false);
    }
  }

  function saveSettings(event) {
    event.preventDefault();
    const next = normalizeSettings(settingsForm);
    localStorage.setItem('medisoft.arvPharmacy.settings', JSON.stringify(next));
    setSettings(next);
    setSettingsForm(next);
    setDispenseForm((current) => ({
      ...current,
      refillDays: next.defaultSupplyDays,
      nextRefillDate: addDays(current.dispensedDate, next.defaultSupplyDays),
      unit: next.defaultUnit,
      dispensedBy: current.dispensedBy || next.defaultDispensedBy
    }));
    setStockForm((current) => ({
      ...current,
      unit: next.defaultUnit,
      source: current.source || next.defaultSource,
      receivedBy: current.receivedBy || next.defaultReceivedBy
    }));
    setMessage('ARV Pharmacy settings saved.');
  }

  function exportStock() {
    downloadCSV('arv_stock_dashboard.csv', [
      { header: 'Drug', value: 'drug' },
      { header: 'Received In Period', value: 'receivedInPeriod' },
      { header: 'Dispensed In Period', value: 'dispensedInPeriod' },
      { header: 'Estimated Balance', value: 'closingStock' },
      { header: 'Minimum Stock', value: 'minimumStock' },
      { header: 'Unit', value: 'unit' },
      { header: 'Earliest Expiry', value: 'earliestExpiry' },
      { header: 'Status', value: 'status' }
    ], stockRows);
  }

  function exportDispensing() {
    downloadCSV('arv_dispensing_report.csv', [
      { header: 'Client', value: 'clientName' },
      { header: 'Patient ID', value: 'patientId' },
      { header: 'Drug', value: (row) => listText(row.medications) },
      { header: 'Quantity', value: 'quantity' },
      { header: 'Unit', value: 'unit' },
      { header: 'Dispensed Date', value: 'dispensedDate' },
      { header: 'Next Refill', value: 'nextRefillDate' },
      { header: 'Adherence', value: 'adherence' }
    ], historyRows);
  }

  const kpis = [
    ['Stock on Hand', summary.estimatedBalance, 'Estimated closing balance', PackageCheck, '#0f766e'],
    ['Received in Period', summary.receivedInPeriod, `${formatDate(period.start)} to ${formatDate(period.end)}`, PackagePlus, '#2563eb'],
    ['Dispensed in Period', summary.dispensedInPeriod, 'All ARV dispensing records', Pill, '#2C7BE5'],
    ['Below Minimum', summary.lowStock, 'Requires reorder review', TrendingDown, '#dc2626'],
    ['Stock Alerts', summary.alerts, 'Low, expiring, and expired batches', AlertTriangle, '#f97316'],
    ['Clients Served', clientsServed, 'Unique clients in period', Users, '#7c3aed'],
    ['Expiring Batches', expiringCount, `Within ${settings.expiryWarningDays} days`, AlertTriangle, '#D97706']
  ];

  function KpiCards() {
    return (
      <div className="kpi-dashboard">
        {kpis.map(([label, value, hint, Icon, color]) => (
          <div className="kpi-card" style={{ borderTopColor: color }} key={label}>
            <div className="kpi-header">
              <div style={{ color }}><Icon size={24} /></div>
              <span className="kpi-label">{label}</span>
            </div>
            <div className="kpi-value" style={{ color }}>{quantity(value)}</div>
            <p className="kpi-hint">{hint}</p>
          </div>
        ))}
      </div>
    );
  }

  function PharmacyAlerts() {
    const urgent = [
      summary.lowStock > 0 && ['danger', `${summary.lowStock} ARV drug(s) are at or below minimum stock.`],
      expiringCount > 0 && ['warning', `${expiringCount} batch alert(s) require expiry review.`]
    ].filter(Boolean);

    return urgent.length ? (
      <div className="alerts-section">
        {urgent.map(([type, text]) => (
          <div className={`smart-alert alert-${type}`} key={text}>
            <div className="alert-icon"><AlertTriangle size={16} /></div>
            <div className="alert-content"><p>{text}</p></div>
          </div>
        ))}
      </div>
    ) : (
      <div className="smart-alert alert-success">
        <div className="alert-icon"><PackageCheck size={16} /></div>
        <div className="alert-content"><p>ARV stock and refill operations have no immediate critical alerts.</p></div>
      </div>
    );
  }

  function PharmacyCharts() {
    return (
      <div className="analytics-grid">
        <PieChart title="Stock Status" subtitle="Available vs reorder" data={stockStatusCounts} />
        <HorizontalBars title="Top Dispensed ARVs" subtitle="Quantity dispensed in period" data={Object.fromEntries(topEntries(pharmacy.dispensingReport?.byDrug || {}, 8))} />
        <Histogram title="Daily Dispensing" subtitle="Total units by day" data={dailyDispensing} />
        <PharmacyLineChart title="Six-Month Dispensing Trend" subtitle="Total ARV units dispensed" data={monthlyDispensing} />
      </div>
    );
  }

  function StockTable({ rows = stockRows, title = 'ARV Stock Dashboard' }) {
    return (
      <section className="panel">
        <div className="section-title">
          <div>
            <h2>{title}</h2>
            <span>{loading ? 'Loading stock...' : `${rows.length} ARV drugs`}</span>
          </div>
          <button type="button" className="secondary-btn" onClick={exportStock}><Download size={16} />Export Excel</button>
        </div>
        <div className="table-scroll">
          <table className="vl-table pharmacy-table">
            <thead>
              <tr>
                <th>ARV Drug / Regimen</th>
                <th>Received</th>
                <th>Dispensed</th>
                <th>Estimated Balance</th>
                <th>Minimum</th>
                <th>Batches</th>
                <th>Earliest Expiry</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((row) => (
                <tr key={row.drug} className={row.drug === selectedDrug ? 'selected-row' : ''}>
                  <td><strong>{row.drug}</strong><small>{row.unit || 'units'}</small></td>
                  <td>{quantity(row.receivedInPeriod)}<small>All time: {quantity(row.receivedAllTime)}</small></td>
                  <td>{quantity(row.dispensedInPeriod)}<small>All time: {quantity(row.dispensedAllTime)}</small></td>
                  <td><strong>{quantity(row.closingStock)}</strong></td>
                  <td>{quantity(row.minimumStock)}</td>
                  <td>{quantity(row.batchCount)}</td>
                  <td>{formatDate(row.earliestExpiry)}</td>
                  <td><StatusPill value={row.status || 'Available'} /></td>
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
              {!loading && rows.length === 0 && <tr><td colSpan="9" className="empty-state">No ARV stock records found.</td></tr>}
            </tbody>
          </table>
        </div>
      </section>
    );
  }

  function DispenseForm() {
    return (
      <form className="panel form-grid pharmacy-module-form" onSubmit={saveDispense}>
        <div className="section-title span-2">
          <div>
            <h2>Dispense ARVs</h2>
            {selectedClient && <span>{selectedClient.patientId || selectedClient.code || selectedClient.id}</span>}
          </div>
          <button type="submit" disabled={saving}><Save size={16} />{saving ? 'Saving...' : 'Save dispensing'}</button>
        </div>
        {(() => {
          const stockRow = stockRows.find((row) => row.drug === dispenseForm.medications);
          if (!stockRow || stockRow.counterStock === undefined || stockRow.counterStock === null) return null;
          const onHand = Number(stockRow.counterStock);
          const threshold = Number(stockRow.minimumStock || 0);
          const requested = Number(dispenseForm.quantity || 0);
          const remaining = onHand - (requested > 0 ? requested : 0);
          let tone = null;
          let text = '';
          if (onHand <= 0) {
            tone = 'out';
            text = `STOCK OUT - no ${stockRow.drug} on the ARV counter (0 on hand). Send a requisition to the store before dispensing.`;
          } else if (requested > 0 && requested > onHand) {
            tone = 'out';
            text = `Only ${onHand} ${stockRow.unit || 'units'} of ${stockRow.drug} on hand - less than the ${requested} requested. Dispensing will empty the counter.`;
          } else if (threshold > 0 && remaining <= threshold) {
            tone = 'risk';
            text = `Risk of stock out - ${remaining} ${stockRow.unit || 'units'} of ${stockRow.drug} will remain (reorder level ${threshold}). Prepare a requisition.`;
          }
          const inStockNote = !tone ? (
            <div className="span-2" style={{ padding: '6px 10px', borderRadius: 6, background: '#f0fdf4', border: '1px solid #bbf7d0', color: '#166534', fontSize: 13 }}>
              {onHand} {stockRow.unit || 'units'} of {stockRow.drug} on hand at the ARV counter.
            </div>
          ) : null;
          return inStockNote || (
            <div className="span-2" style={{
              padding: '8px 10px', borderRadius: 6, fontSize: 13, fontWeight: 600, display: 'flex', alignItems: 'center', gap: 8,
              background: tone === 'out' ? '#fef2f2' : '#fffbeb',
              border: tone === 'out' ? '1px solid #fecaca' : '1px solid #fde68a',
              color: tone === 'out' ? '#991b1b' : '#92400e'
            }}>
              <AlertTriangle size={15} />{text}
            </div>
          );
        })()}
        {stockWarnings.length > 0 && (
          <div className="span-2" style={{ padding: '8px 10px', borderRadius: 6, background: '#fef2f2', border: '1px solid #fecaca' }}>
            {stockWarnings.map((w, i) => (
              <div key={i} style={{ color: w.level === 'out' ? '#991b1b' : '#92400e', fontSize: 13, fontWeight: 600, display: 'flex', alignItems: 'center', gap: 6 }}>
                <AlertTriangle size={14} />{w.message}
              </div>
            ))}
          </div>
        )}
        <Field label="Client"><select required value={dispenseForm.clientId} onChange={(event) => updateDispenseForm('clientId', event.target.value)}><option value="">Select client</option>{clients.map((client) => <option key={client.id} value={client.id}>{client.fullName} - {client.patientId || client.code || client.id}</option>)}</select></Field>
        <Field label="ARV Drug / Regimen"><select required value={dispenseForm.medications} onChange={(event) => updateDispenseForm('medications', event.target.value)}>{drugOptions.map((item) => <option key={item} value={item}>{item}</option>)}</select></Field>
        <Field label="Quantity"><input required type="number" min="1" value={dispenseForm.quantity} onChange={(event) => updateDispenseForm('quantity', event.target.value)} /></Field>
        <Field label="Unit"><select value={dispenseForm.unit} onChange={(event) => updateDispenseForm('unit', event.target.value)}>{unitOptions.map((unit) => <option key={unit}>{unit}</option>)}</select></Field>
        <Field label="Dispensed date"><input type="date" required value={dispenseForm.dispensedDate} onChange={(event) => updateDispenseForm('dispensedDate', event.target.value)} /></Field>
        <Field label="Days supplied"><input type="number" min="1" required value={dispenseForm.refillDays} onChange={(event) => updateDispenseForm('refillDays', event.target.value)} /></Field>
        <Field label="Next refill date"><input type="date" required value={dispenseForm.nextRefillDate} onChange={(event) => updateDispenseForm('nextRefillDate', event.target.value)} /></Field>
        <Field label="Batch number"><input value={dispenseForm.batchNumber} onChange={(event) => updateDispenseForm('batchNumber', event.target.value)} /></Field>
        <Field label="Expiry date"><input type="date" value={dispenseForm.expiryDate} onChange={(event) => updateDispenseForm('expiryDate', event.target.value)} /></Field>
        <Field label="Adherence"><select value={dispenseForm.adherence} onChange={(event) => updateDispenseForm('adherence', event.target.value)}><option>Good</option><option>Fair</option><option>Poor</option></select></Field>
        <Field label="Dispensed by"><input value={dispenseForm.dispensedBy} onChange={(event) => updateDispenseForm('dispensedBy', event.target.value)} /></Field>
        <Field label="Pharmacy notes" className="span-2"><textarea rows="3" value={dispenseForm.pharmacyNotes} onChange={(event) => updateDispenseForm('pharmacyNotes', event.target.value)} /></Field>
      </form>
    );
  }

  function ReceiveStockForm() {
    return (
      <form className="panel form-grid pharmacy-module-form" onSubmit={saveStockReceipt}>
        <div className="section-title span-2">
          <div>
            <h2>Receive ARV Stock</h2>
            <span>Batch, expiry, minimum stock, source, quantity, and receiving staff</span>
          </div>
          <button type="submit" disabled={saving}><Save size={16} />{saving ? 'Saving...' : 'Receive stock'}</button>
        </div>
        <Field label="Drug"><select required value={stockForm.drug} onChange={(event) => updateStockForm('drug', event.target.value)}><option value="">Select drug</option>{drugOptions.map((drug) => <option key={drug} value={drug}>{drug}</option>)}</select></Field>
        <Field label="Batch number"><input required value={stockForm.batchNumber} onChange={(event) => updateStockForm('batchNumber', event.target.value)} /></Field>
        <Field label="Expiry date"><input type="date" required value={stockForm.expiryDate} onChange={(event) => updateStockForm('expiryDate', event.target.value)} /></Field>
        <Field label="Minimum stock"><input type="number" min="1" required value={stockForm.minimumStock} onChange={(event) => updateStockForm('minimumStock', event.target.value)} /></Field>
        <Field label="Quantity"><input type="number" min="1" required value={stockForm.quantity} onChange={(event) => updateStockForm('quantity', event.target.value)} /></Field>
        <Field label="Unit"><select value={stockForm.unit} onChange={(event) => updateStockForm('unit', event.target.value)}>{unitOptions.map((unit) => <option key={unit}>{unit}</option>)}</select></Field>
        <Field label="Source"><input required value={stockForm.source} onChange={(event) => updateStockForm('source', event.target.value)} /></Field>
        <Field label="Received date"><input type="date" value={stockForm.receivedDate} onChange={(event) => updateStockForm('receivedDate', event.target.value)} /></Field>
        <Field label="Received by"><input value={stockForm.receivedBy} onChange={(event) => updateStockForm('receivedBy', event.target.value)} /></Field>
        <Field label="Notes" className="span-2"><textarea rows="3" value={stockForm.notes} onChange={(event) => updateStockForm('notes', event.target.value)} /></Field>
      </form>
    );
  }

  function HistoryTable({ rows = historyRows, title = 'ARV Drug History' }) {
    return (
      <section className="panel">
        <div className="section-title">
          <div>
            <h2>{title}</h2>
            <span>{rows.length} records</span>
          </div>
          <button type="button" className="secondary-btn" onClick={exportDispensing}><Download size={16} />Export Excel</button>
        </div>
        <div className="table-scroll">
          <table className="vl-table pharmacy-table">
            <thead>
              <tr>
                <th>Date</th>
                <th>Client / Source</th>
                <th>Drug</th>
                <th>Quantity</th>
                <th>Days</th>
                <th>Next Refill</th>
                <th>Adherence</th>
                <th>Batch</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((row) => (
                <tr key={row.id || `${row.type}-${row.date}-${row.drug}`}>
                  <td>{formatDate(row.dispensedDate || row.receivedDate || row.date)}</td>
                  <td><strong>{row.clientName || row.source || '-'}</strong><small>{row.patientId || row.clientId || row.type || ''}</small></td>
                  <td>{listText(row.medications) || row.drug || '-'}</td>
                  <td>{quantity(row.quantity)} {row.unit || ''}</td>
                  <td>{row.daysSupplied || '-'}</td>
                  <td>{formatDate(row.nextRefillDate)}</td>
                  <td>{row.adherence || '-'}</td>
                  <td>{row.batchNumber || '-'}</td>
                </tr>
              ))}
              {rows.length === 0 && <tr><td colSpan="8" className="empty-state">No ARV drug history records found.</td></tr>}
            </tbody>
          </table>
        </div>
      </section>
    );
  }

  function ReceiptsTable() {
    return (
      <HistoryTable
        title="Received Batches"
        rows={[...receiptRows].sort((a, b) => String(b.receivedDate || b.createdAt || '').localeCompare(String(a.receivedDate || a.createdAt || '')))}
      />
    );
  }

  function AlertTable() {
    return (
      <section className="panel">
        <div className="section-title">
          <div>
            <h2>ARV Stock Alerts</h2>
            <span>{alertRows.length} alerts</span>
          </div>
        </div>
        <div className="table-scroll">
          <table className="vl-table pharmacy-table">
            <thead><tr><th>Drug</th><th>Alert</th><th>Details</th><th>Date</th><th>Severity</th><th>Action</th></tr></thead>
            <tbody>
              {alertRows.map((row) => (
                <tr key={row.id}>
                  <td><strong>{row.drug}</strong></td>
                  <td>{row.type}</td>
                  <td>{row.detail}</td>
                  <td>{formatDate(row.date)}</td>
                  <td><StatusPill value={row.severity === 'danger' ? 'Expired' : row.type} /></td>
                  <td><button type="button" className="secondary-btn" onClick={() => { setSelectedDrug(row.drug); setActiveView('receive'); }}>Receive Stock</button></td>
                </tr>
              ))}
              {alertRows.length === 0 && <tr><td colSpan="6" className="empty-state">No ARV stock alerts found.</td></tr>}
            </tbody>
          </table>
        </div>
      </section>
    );
  }

  function DispensingReport() {
    return (
      <>
        <div className="analytics-grid">
          <HorizontalBars title="Dispensed by Drug" data={pharmacy.dispensingReport?.byDrug || {}} />
          <PieChart title="Dispensed by Programme" data={pharmacy.dispensingReport?.byProgram || {}} />
          <Histogram title="Daily Dispensing" data={dailyDispensing} />
        </div>
        <HistoryTable rows={pharmacy.dispensingReport?.rows || []} title="Period-Based ARV Dispensing Report" />
      </>
    );
  }

  function DailyMatrix() {
    return (
      <SmartDailyDispensing
        stockRows={stockRows}
        days={days}
        period={{ start: period.start, end: period.end }}
      />
    );
  }

  function SettingsView() {
    return (
      <form className="panel form-grid pharmacy-module-form" onSubmit={saveSettings}>
        <div className="section-title span-2">
          <div>
            <h2>ARV Pharmacy Settings</h2>
            <span>Operational defaults for dispensing, receiving stock, and alert review</span>
          </div>
          <button type="submit"><Save size={16} />Save settings</button>
        </div>
        <Field label="Default supply days"><input type="number" min="1" value={settingsForm.defaultSupplyDays} onChange={(event) => setSettingsForm((current) => ({ ...current, defaultSupplyDays: event.target.value }))} /></Field>
        <Field label="Expiry warning window (days)"><input type="number" min="1" value={settingsForm.expiryWarningDays} onChange={(event) => setSettingsForm((current) => ({ ...current, expiryWarningDays: event.target.value }))} /></Field>
        <Field label="Critical stock percent of minimum"><input type="number" min="1" max="100" value={settingsForm.criticalStockPercent} onChange={(event) => setSettingsForm((current) => ({ ...current, criticalStockPercent: event.target.value }))} /></Field>
        <Field label="Default unit"><select value={settingsForm.defaultUnit} onChange={(event) => setSettingsForm((current) => ({ ...current, defaultUnit: event.target.value }))}>{unitOptions.map((unit) => <option key={unit}>{unit}</option>)}</select></Field>
        <Field label="Default stock source"><input value={settingsForm.defaultSource} onChange={(event) => setSettingsForm((current) => ({ ...current, defaultSource: event.target.value }))} /></Field>
        <Field label="Default received by"><input value={settingsForm.defaultReceivedBy} onChange={(event) => setSettingsForm((current) => ({ ...current, defaultReceivedBy: event.target.value }))} /></Field>
        <Field label="Default dispensed by"><input value={settingsForm.defaultDispensedBy} onChange={(event) => setSettingsForm((current) => ({ ...current, defaultDispensedBy: event.target.value }))} /></Field>
        <div className="span-2 cbs-settings-actions">
          <button type="button" className="secondary-btn" onClick={() => setSettingsForm(DEFAULT_SETTINGS)}>Restore defaults</button>
          <button type="button" className="secondary-btn" onClick={() => setSettingsForm(settings)}>Discard unsaved changes</button>
        </div>
      </form>
    );
  }

  function PharmacyProfile() {
    if (!selectedStock && !selectedClient) return <aside className="patient-profile-panel"><p className="empty-state">Select a drug or client to view pharmacy intelligence.</p></aside>;
    const stockPercent = selectedStock?.minimumStock ? Math.round((Number(selectedStock.closingStock || 0) / Math.max(1, Number(selectedStock.minimumStock || 0))) * 100) : 0;
    return (
      <aside className="patient-profile-panel pharmacy-profile-panel">
        <div className="profile-sticky-header" style={{ borderLeftColor: selectedStock?.status === 'Reorder' ? '#dc2626' : '#0f766e' }}>
          <div className="header-row">
            <div>
              <h3 className="patient-name">{selectedStock?.drug || 'ARV Pharmacy'}</h3>
              <div className="patient-meta">
                <span className="badge">{selectedStock?.unit || 'units'}</span>
                <span className="demographics">{quantity(selectedStock?.closingStock)} on hand</span>
              </div>
            </div>
            <StatusPill value={selectedStock?.status || 'Available'} />
          </div>
        </div>
        <div className={`clinical-alert ${selectedStock?.status === 'Reorder' ? 'alert-danger' : 'alert-success'}`}>
          <div className="alert-decision">
            <strong>{selectedStock?.status === 'Reorder' ? 'Reorder review required' : 'Stock available'}</strong>
            <p>{selectedStock?.status === 'Reorder' ? 'Estimated balance is at or below minimum stock. Receive stock or escalate procurement follow-up.' : 'Continue routine dispensing, expiry review, and stock reconciliation.'}</p>
          </div>
        </div>
        <div className="profile-section">
          <h4>Stock Summary</h4>
          <dl className="profile-details">
            <div><dt>Received</dt><dd>{quantity(selectedStock?.receivedInPeriod)}</dd></div>
            <div><dt>Dispensed</dt><dd>{quantity(selectedStock?.dispensedInPeriod)}</dd></div>
            <div><dt>Balance</dt><dd>{quantity(selectedStock?.closingStock)}</dd></div>
            <div><dt>Minimum</dt><dd>{quantity(selectedStock?.minimumStock)}</dd></div>
            <div><dt>Expiry</dt><dd>{formatDate(selectedStock?.earliestExpiry)}</dd></div>
            <div><dt>Stock Ratio</dt><dd>{stockPercent}% of minimum</dd></div>
          </dl>
        </div>
        <div className="profile-section">
          <h4>Selected Client</h4>
          <dl className="profile-details">
            <div><dt>Name</dt><dd>{selectedClient?.fullName || '-'}</dd></div>
            <div><dt>ART No.</dt><dd>{selectedClient?.patientId || selectedClient?.code || '-'}</dd></div>
            <div><dt>Regimen</dt><dd>{selectedClient?.regimen || '-'}</dd></div>
            <div><dt>Last refill</dt><dd>{formatDate(selectedClient?.lastRefillDate)}</dd></div>
            <div><dt>Next refill</dt><dd>{formatDate(selectedClient?.nextRefillDate || selectedClient?.nextAppointmentDate)}</dd></div>
          </dl>
        </div>
        <div className="profile-actions">
          <button type="button" className="action-btn primary" onClick={() => setActiveView('receive')}><PackagePlus size={16} />Receive Stock</button>
          <button type="button" className="action-btn secondary" onClick={() => setActiveView('dispense')}><Pill size={16} />Dispense ARVs</button>
          <button type="button" className="action-btn secondary" onClick={() => window.print()}><Printer size={16} />Print Report</button>
        </div>
      </aside>
    );
  }

  function DashboardView() {
    return (
      <>
        <PharmacyAlerts />
        <KpiCards />
        <PharmacyCharts />
        <StockTable rows={stockRows.slice(0, 10)} title="Priority Stock Queue" />
      </>
    );
  }

  function ActiveView() {
    if (activeView === 'dashboard') {
      return (
        <>
          <WaitingQueuePanel 
            queue={pharmacyQueue} 
            serviceName="Pharmacy" 
            onServePatient={(id) => {
              setSelectedClientId(id);
              setActiveView('dispense');
            }} 
          />
          <DashboardView />
        </>
      );
    }
    if (activeView === 'stock') return <><PharmacyCharts /><StockTable /></>;
    if (activeView === 'receive') return <><ReceiveStockForm /><ReceiptsTable /></>;
    if (activeView === 'request') return <ArvRequisitionsPanel />;
    if (activeView === 'dispense') return <><DispenseForm /><HistoryTable title="Recent ARV Dispensing" /></>;
    if (activeView === 'history') return <HistoryTable rows={combinedRows} title="Combined Stock Receipt and Dispensing History" />;
    if (activeView === 'report') return <DispensingReport />;
    if (activeView === 'alerts') return <AlertTable />;
    if (activeView === 'analytics') return <><KpiCards /><PharmacyCharts /><DailyMatrix /></>;
    if (activeView === 'settings') return <SettingsView />;
    return <DashboardView />;
  }

  return (
    <div className="vl-page arv-pharmacy pharmacy-cbs-page stack">
      {message && <div className="success">{message}</div>}
      {(error || loadError) && <div className="alert">{error || loadError}</div>}

      <section className="panel pharmacy-period-bar">
        <Field label="Period type"><select value={period.periodType} onChange={(event) => setPeriod((current) => ({ ...current, periodType: event.target.value }))}><option value="month">Month</option><option value="custom">Date range</option></select></Field>
        {period.periodType === 'month' && <Field label="Month"><input type="month" value={period.month} onChange={(event) => setPeriod((current) => ({ ...current, month: event.target.value }))} /></Field>}
        <Field label="From"><input type="date" value={period.start} onChange={(event) => setPeriod((current) => ({ ...current, periodType: 'custom', start: event.target.value }))} /></Field>
        <Field label="To"><input type="date" value={period.end} onChange={(event) => setPeriod((current) => ({ ...current, periodType: 'custom', end: event.target.value }))} /></Field>
        <button type="button" className="secondary-btn" onClick={reload}><RefreshCcw size={16} />{loading ? 'Refreshing...' : 'Refresh'}</button>
      </section>

      <div className="vl-menu pharmacy-menu" role="tablist" aria-label="ARV Pharmacy menu">
        {PHARMACY_VIEWS.map(([key, label, Icon]) => {
          const color = VIEW_COLORS[key] || '#d1d5db';
          const active = activeView === key;
          return (
            <button
              key={key}
              type="button"
              role="tab"
              aria-selected={active}
              className={active ? 'active' : ''}
              onClick={() => setActiveView(key)}
              style={active ? { borderLeft: `4px solid ${color}`, background: hexToRgba(color, 0.08) } : { borderLeft: '4px solid transparent' }}
            >
              <Icon size={16} style={{ color }} />
              {label}
            </button>
          );
        })}
      </div>

      <div className="vl-layout pharmacy-cbs-layout">
        <div className="vl-main">
          <ActiveView />
        </div>
        <PharmacyProfile />
      </div>

      <ArvStoreCard
        open={storeCardOpen}
        onClose={() => setStoreCardOpen(false)}
        drug={selectedStock?.drug || selectedDrug}
        stockRow={selectedStock}
        receipts={receiptRows}
        history={historyRows}
        period={{ start: period.start, end: period.end }}
        onReceiveStock={() => {
          setStoreCardOpen(false);
          if (selectedDrug) setStockForm((current) => ({ ...current, drug: selectedDrug }));
          setActiveView('receive');
        }}
        onDispense={() => {
          setStoreCardOpen(false);
          if (selectedDrug) updateDispenseForm('medications', selectedDrug);
          setActiveView('dispense');
        }}
      />
    </div>
  );
}

