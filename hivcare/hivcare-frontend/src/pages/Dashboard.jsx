import React, { useState, useMemo } from 'react';
import StatCard from '../components/StatCard.jsx';
import { Histogram, HorizontalBars, MetricGauge, PieChart } from '../components/SmartCharts.jsx';

/* ─── mini bar chart used for medications / workflow / data-quality ──────── */
function Bars({ title, subtitle, data = {}, accentColor = '#2C7BE5', onMetricClick }) {
  const entries = Object.entries(data).map(([k, v]) => [k, Array.isArray(v) ? v.length : Number(v || 0), v]).filter(([, count]) => count > 0);
  const max = Math.max(1, ...entries.map(([, count]) => count));
  return (
    <section className="chart-card" style={{ display: 'flex', flexDirection: 'column', height: '100%' }}>
      <div className="section-title compact">
        <div>
          <h3>{title}</h3>
          {subtitle && <span>{subtitle}</span>}
        </div>
      </div>
      {entries.length ? (
        <div className="smart-bars" style={{ marginTop: '8px' }}>
          {entries.map(([label, count, rawData]) => {
            const isClickable = onMetricClick && Array.isArray(rawData);
            return (
              <div className="smart-bar-row" key={label}>
                <span style={{ fontSize: '12px' }}>{label}</span>
                <div>
                  <i style={{ width: `${Math.max(6, (count / max) * 100)}%`, backgroundColor: accentColor }} />
                </div>
                <strong 
                  style={{ 
                    fontSize: '12px', 
                    ...(isClickable ? { color: accentColor, textDecoration: 'underline', cursor: 'pointer', fontWeight: 'bold' } : {})
                  }}
                  onClick={() => isClickable && onMetricClick(`${title} - ${label}`, rawData)}
                  title={isClickable ? `View and download ${label} data` : undefined}
                >
                  {count}
                </strong>
              </div>
            );
          })}
        </div>
      ) : (
        <p className="empty-state">No data</p>
      )}
    </section>
  );
}

/* ─── helper to count by group ─────────────────────────────────────────── */
function countBy(items, resolver, fallback = 'Unassigned') {
  return items.reduce((counts, item) => {
    const label = resolver(item) || fallback;
    counts[label] = (counts[label] || 0) + 1;
    return counts;
  }, {});
}

function ageBand(client) {
  const age = Number(client.age ?? 0);
  if (!age) return 'Unknown';
  if (age < 15) return '<15';
  if (age <= 24) return '15-24';
  if (age <= 49) return '25-49';
  return '50+';
}

/* ─── Tab navigation bar ──────────────────────────────────────────────── */
const TABS = [
  { id: 'overview',   icon: '🏥', label: 'Overview Portal' },
  { id: 'analytics',  icon: '📊', label: 'Clinical Analytics' },
  { id: 'operations', icon: '⚙️', label: 'Operations & Reports' },
];

/* ─── Trend badge ──────────────────────────────────────────────────────── */
function TrendBadge({ value, inverse = false }) {
  if (!value && value !== 0) return null;
  const good = inverse ? value === 0 : value > 0;
  return (
    <span style={{
      display: 'inline-flex', alignItems: 'center', gap: '3px',
      fontSize: '11px', fontWeight: '700', padding: '2px 8px',
      borderRadius: '20px',
      background: good ? 'rgba(22,163,74,0.12)' : 'rgba(200,30,67,0.12)',
      color: good ? '#16a34a' : '#2C7BE5'
    }}>
      {good ? '▲' : '▼'} {value}
    </span>
  );
}

/* ─── Dashboard Modal ─────────────────────────────────────────────────── */
function DashboardModal({ title, data, onClose }) {
  const exportToCsv = () => {
    if (!data || !data.length) return;
    const headers = ['#', 'Patient Name', 'Patient ID', 'National ID', 'Gender', 'Age', 'DOB', 'Medication', 'DSDM', 'Line', 'Enrollment Date', 'Recent Visit', 'Next Appt', 'Recent VL Date', 'Recent VL', 'Phone'];
    const rows = data.map((item, i) => [
      i + 1,
      item.name || item.fullName || item.clientName || '',
      item.patientId || '',
      item.nationalId || '',
      item.gender || item.sex || '',
      item.age || '',
      item.dob || '',
      item.medicationText || item.currentMedications?.join(', ') || item.regimen || '',
      item.dsdmGroup || '',
      item.regimenLine || '',
      item.enrollmentDate || item.artStartDate || '',
      item.lastVisitDate || '',
      item.nextAppointmentDate || '',
      item.lastViralLoadDate || '',
      item.lastViralLoad || '',
      item.phone || ''
    ]);
    const csvContent = [headers, ...rows].map(e => e.map(f => `"${String(f).replace(/"/g, '""')}"`).join(",")).join("\n");
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");
    link.setAttribute("href", url);
    link.setAttribute("download", `${title.replace(/[^a-z0-9]/gi, '_').toLowerCase()}_report.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  };

  return (
    <div style={{ position: 'fixed', top: 0, left: 0, right: 0, bottom: 0, background: 'rgba(15,23,42,0.7)', zIndex: 9999, display: 'flex', alignItems: 'center', justifyContent: 'center', padding: '20px' }}>
      <div style={{ background: '#fff', borderRadius: '16px', width: '100%', maxWidth: '1200px', maxHeight: '90vh', display: 'flex', flexDirection: 'column', boxShadow: '0 20px 25px -5px rgba(0,0,0,0.1)' }}>
        <div style={{ padding: '20px 24px', borderBottom: '1px solid #e2e8f0', display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
          <div>
            <h3 style={{ margin: 0, fontSize: '18px', fontWeight: '800', color: '#0f172a' }}>{title}</h3>
            <p style={{ margin: 0, fontSize: '13px', color: '#64748b', marginTop: '4px' }}>{data.length} patients</p>
          </div>
          <div style={{ display: 'flex', gap: '10px' }}>
            <button onClick={exportToCsv} style={{ background: '#16a34a', color: '#fff', border: 'none', padding: '8px 16px', borderRadius: '8px', fontSize: '13px', fontWeight: '700', cursor: 'pointer', display: 'flex', alignItems: 'center', gap: '6px' }}>
              <span>dY"S</span> Export to Excel
            </button>
            <button onClick={onClose} style={{ background: '#f1f5f9', color: '#6B7280', border: 'none', width: '36px', height: '36px', borderRadius: '8px', fontSize: '16px', fontWeight: '700', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
              o
            </button>
          </div>
        </div>
        <div style={{ padding: '0', overflowY: 'auto', flex: 1 }}>
          <table className="vl-table" style={{ margin: 0, width: '100%' }}>
            <thead style={{ position: 'sticky', top: 0, background: '#f8fafc', zIndex: 1 }}>
              <tr>
                <th style={{ padding: '12px 24px', fontSize: '12px', color: '#64748b', textAlign: 'left', fontWeight: '700', borderBottom: '1px solid #e2e8f0' }}>#</th>
                <th style={{ padding: '12px 24px', fontSize: '12px', color: '#64748b', textAlign: 'left', fontWeight: '700', borderBottom: '1px solid #e2e8f0' }}>Patient Name</th>
                <th style={{ padding: '12px 24px', fontSize: '12px', color: '#64748b', textAlign: 'left', fontWeight: '700', borderBottom: '1px solid #e2e8f0' }}>Patient ID</th>
                <th style={{ padding: '12px 24px', fontSize: '12px', color: '#64748b', textAlign: 'left', fontWeight: '700', borderBottom: '1px solid #e2e8f0' }}>Gender</th>
                <th style={{ padding: '12px 24px', fontSize: '12px', color: '#64748b', textAlign: 'left', fontWeight: '700', borderBottom: '1px solid #e2e8f0' }}>Age</th>
                <th style={{ padding: '12px 24px', fontSize: '12px', color: '#64748b', textAlign: 'left', fontWeight: '700', borderBottom: '1px solid #e2e8f0' }}>DOB</th>
                <th style={{ padding: '12px 24px', fontSize: '12px', color: '#64748b', textAlign: 'left', fontWeight: '700', borderBottom: '1px solid #e2e8f0' }}>Medication</th>
                <th style={{ padding: '12px 24px', fontSize: '12px', color: '#64748b', textAlign: 'left', fontWeight: '700', borderBottom: '1px solid #e2e8f0' }}>DSDM</th>
                <th style={{ padding: '12px 24px', fontSize: '12px', color: '#64748b', textAlign: 'left', fontWeight: '700', borderBottom: '1px solid #e2e8f0' }}>Line</th>
                <th style={{ padding: '12px 24px', fontSize: '12px', color: '#64748b', textAlign: 'left', fontWeight: '700', borderBottom: '1px solid #e2e8f0' }}>Enrollment Date</th>
                <th style={{ padding: '12px 24px', fontSize: '12px', color: '#64748b', textAlign: 'left', fontWeight: '700', borderBottom: '1px solid #e2e8f0' }}>Recent Visit</th>
                <th style={{ padding: '12px 24px', fontSize: '12px', color: '#64748b', textAlign: 'left', fontWeight: '700', borderBottom: '1px solid #e2e8f0' }}>Next Appt</th>
                <th style={{ padding: '12px 24px', fontSize: '12px', color: '#64748b', textAlign: 'left', fontWeight: '700', borderBottom: '1px solid #e2e8f0' }}>Recent VL Date</th>
                <th style={{ padding: '12px 24px', fontSize: '12px', color: '#64748b', textAlign: 'left', fontWeight: '700', borderBottom: '1px solid #e2e8f0' }}>Recent VL</th>
                <th style={{ padding: '12px 24px', fontSize: '12px', color: '#64748b', textAlign: 'left', fontWeight: '700', borderBottom: '1px solid #e2e8f0' }}>Phone</th>
              </tr>
            </thead>
            <tbody>
              {data.map((item, idx) => (
                <tr key={idx} style={{ borderBottom: '1px solid #f1f5f9' }}>
                  <td style={{ padding: '12px 24px', fontSize: '13px', color: '#64748b' }}>{idx + 1}</td>
                  <td style={{ padding: '12px 24px', fontSize: '14px', fontWeight: '600', color: '#0f172a' }}>{item.name || item.fullName || item.clientName || '-'}</td>
                  <td style={{ padding: '12px 24px', fontSize: '13px', color: '#6B7280', fontFamily: 'monospace' }}>{item.patientId || '-'}</td>
                  <td style={{ padding: '12px 24px', fontSize: '13px', color: '#6B7280' }}>{item.gender || item.sex || '-'}</td>
                  <td style={{ padding: '12px 24px', fontSize: '13px', color: '#6B7280' }}>{item.age || '-'}</td>
                  <td style={{ padding: '12px 24px', fontSize: '13px', color: '#6B7280' }}>{item.dob || '-'}</td>
                  <td style={{ padding: '12px 24px', fontSize: '13px', color: '#6B7280' }}>{item.medicationText || item.currentMedications?.join(', ') || item.regimen || '-'}</td>
                  <td style={{ padding: '12px 24px', fontSize: '13px', color: '#6B7280' }}>{item.dsdmGroup || '-'}</td>
                  <td style={{ padding: '12px 24px', fontSize: '13px', color: '#6B7280' }}>{item.regimenLine || '-'}</td>
                  <td style={{ padding: '12px 24px', fontSize: '13px', color: '#6B7280' }}>{item.enrollmentDate || item.artStartDate || '-'}</td>
                  <td style={{ padding: '12px 24px', fontSize: '13px', color: '#6B7280' }}>{item.lastVisitDate || '-'}</td>
                  <td style={{ padding: '12px 24px', fontSize: '13px', color: '#6B7280' }}>{item.nextAppointmentDate || '-'}</td>
                  <td style={{ padding: '12px 24px', fontSize: '13px', color: '#6B7280' }}>{item.lastViralLoadDate || '-'}</td>
                  <td style={{ padding: '12px 24px', fontSize: '13px', color: '#6B7280' }}>{item.lastViralLoad || '-'}</td>
                  <td style={{ padding: '12px 24px', fontSize: '13px', color: '#6B7280' }}>{item.phone || '-'}</td>
                </tr>
              ))}
              {data.length === 0 && (
                <tr>
                  <td colSpan="15" style={{ padding: '30px', textAlign: 'center', color: '#94a3b8' }}>No patients found.</td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}

/* ═══════════════════════════════════════════════════════════════════════ */
export default function Dashboard({ summary, clients = [] }) {
  const [activeTab, setActiveTab] = useState('overview');
  const [searchQuery, setSearchQuery] = useState('');
  
  // Modal State
  const [modalOpen, setModalOpen] = useState(false);
  const [modalTitle, setModalTitle] = useState('');
  const [modalData, setModalData] = useState([]);

  const getFullClients = (summaryList) => {
    if (!summaryList || !Array.isArray(summaryList)) return [];
    return summaryList.map(s => clients.find(c => String(c.id) === String(s.id) || String(c.patientId) === String(s.patientId)) || s);
  };

  const handleMetricClick = (title, dataList) => {
    if (!Array.isArray(dataList)) return;
    setModalTitle(title);
    setModalData(dataList);
    setModalOpen(true);
  };

  /* derived data */
  const dataQuality   = summary.dataQuality || {};
  
  const clientsWithVlArray = useMemo(() => clients.filter(c => c.viralLoadStatus && c.viralLoadStatus !== 'Pending' && String(c.status || 'active').toLowerCase() === 'active'), [clients]);
  const suppressedClientsArray = useMemo(() => clients.filter(c => c.viralLoadStatus === 'Suppressed' && String(c.status || 'active').toLowerCase() === 'active'), [clients]);
  
  const clientsWithVl = clientsWithVlArray.length;
  const suppressedClients = suppressedClientsArray.length;

  /* active clients split */
  const activeClientsArray = useMemo(() => clients.filter(c => String(c.status || 'active').toLowerCase() === 'active'), [clients]);

  const viralLoadStatus  = useMemo(() => countBy(activeClientsArray, c => c.viralLoadStatus || 'Pending'), [activeClientsArray]);
  const ageHistogram     = useMemo(() => countBy(activeClientsArray, ageBand, 'Unknown'), [activeClientsArray]);
  const sexDistribution  = useMemo(() => countBy(activeClientsArray, c => c.sex, 'Unknown'), [activeClientsArray]);
  const regimenLines     = useMemo(() => countBy(activeClientsArray, c => c.regimenLine || 'Unassigned', 'Unassigned'), [activeClientsArray]);
  
  const pediatricMale = useMemo(() => activeClientsArray.filter(c => Number(c.age ?? 0) < 15 && c.sex === 'Male'), [activeClientsArray]);
  const pediatricFemale = useMemo(() => activeClientsArray.filter(c => Number(c.age ?? 0) < 15 && c.sex === 'Female'), [activeClientsArray]);
  const adultMale = useMemo(() => activeClientsArray.filter(c => Number(c.age ?? 0) >= 15 && c.sex === 'Male'), [activeClientsArray]);
  const adultFemale = useMemo(() => activeClientsArray.filter(c => Number(c.age ?? 0) >= 15 && c.sex === 'Female'), [activeClientsArray]);

  /* served report with live search */
  const filteredReport = useMemo(() => {
    const report = summary.servedReport || [];
    if (!searchQuery.trim()) return report;
    const q = searchQuery.toLowerCase();
    return report.filter(item =>
      [item.clientName, item.patientId, item.phone, item.service, item.source]
        .some(v => (v || '').toLowerCase().includes(q))
    );
  }, [summary.servedReport, searchQuery]);

  /* data quality total */
  const dqTotal = Object.values(dataQuality).reduce((s, v) => s + (Array.isArray(v) ? v.length : Number(v || 0)), 0);

  const medicationsWithClients = useMemo(() => {
    const medMap = {};
    activeClientsArray.forEach(c => {
      const meds = c.currentMedications || [];
      const medsToUse = meds.length > 0 ? meds : (c.medicationText ? [c.medicationText] : []);
      medsToUse.forEach(med => {
        if (!medMap[med]) medMap[med] = [];
        medMap[med].push(c);
      });
    });
    return Object.fromEntries(
      Object.entries(medMap).sort((a, b) => b[1].length - a[1].length)
    );
  }, [activeClientsArray]);

  const filteredWorkflowCounts = Object.fromEntries(
    Object.entries(summary.workflowCounts || {}).filter(([k]) => k !== 'patient-registration' && k !== 'hiv-appointment')
  );

  return (
    <div style={{ display: 'flex', flexDirection: 'column', gap: '0' }}>
      {modalOpen && <DashboardModal title={modalTitle} data={modalData} onClose={() => setModalOpen(false)} />}

      {/* ── Hero Banner ──────────────────────────────────────────────────── */}
      <div style={{
        background: 'linear-gradient(135deg, #0f172a 0%, #1e1b4b 50%, #18181b 100%)',
        borderRadius: '20px',
        padding: '28px 32px 20px',
        marginBottom: '24px',
        position: 'relative',
        overflow: 'hidden'
      }}>
        {/* decorative circles */}
        <div style={{ position: 'absolute', top: '-40px', right: '-40px', width: '180px', height: '180px', borderRadius: '50%', background: 'rgba(200,30,67,0.15)', pointerEvents: 'none' }} />
        <div style={{ position: 'absolute', bottom: '-30px', right: '120px', width: '120px', height: '120px', borderRadius: '50%', background: 'rgba(99,102,241,0.12)', pointerEvents: 'none' }} />

        <div style={{ position: 'relative', zIndex: 1 }}>
          <div style={{ display: 'flex', alignItems: 'flex-start', justifyContent: 'space-between', flexWrap: 'wrap', gap: '12px' }}>
            <div>
              <p style={{ color: '#94a3b8', fontSize: '12px', fontWeight: '600', letterSpacing: '1.5px', textTransform: 'uppercase', marginBottom: '6px' }}>
                HIV Care Management System
              </p>
              {summary.user?.name && (
                <div style={{
                  color: '#38bdf8',
                  fontSize: '13px',
                  fontWeight: '700',
                  marginBottom: '10px',
                  background: 'rgba(56, 189, 248, 0.08)',
                  padding: '5px 14px',
                  borderRadius: '20px',
                  display: 'inline-flex',
                  alignItems: 'center',
                  gap: '6px',
                  border: '1px solid rgba(56, 189, 248, 0.18)',
                  boxShadow: '0 4px 10px rgba(56, 189, 248, 0.05)'
                }}>
                  <span style={{ fontSize: '14px' }}>👋</span>
                  Welcome {summary.user.name} to Medisoft HIV Care & Treatment module ({summary.user.loginTime || 'Active Session'})
                </div>
              )}
              <h1 style={{ color: '#f8fafc', fontSize: '26px', fontWeight: '800', margin: '0 0 6px', lineHeight: '1.2' }}>
                Medisoft HIV — Clinical Dashboard
              </h1>
              <p style={{ color: '#64748b', fontSize: '13px', margin: 0 }}>
                {new Date().toLocaleDateString('en-GB', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })}
              </p>
            </div>
            <div style={{ display: 'flex', gap: '12px', flexWrap: 'wrap' }}>
              <div style={{ background: 'rgba(255,255,255,0.07)', border: '1px solid rgba(255,255,255,0.1)', borderRadius: '12px', padding: '10px 18px', textAlign: 'center' }}>
                <div style={{ color: '#f8fafc', fontSize: '22px', fontWeight: '800' }}>{(summary.active || []).length}</div>
                <div style={{ color: '#94a3b8', fontSize: '11px', fontWeight: '600' }}>Active Clients</div>
              </div>
              <div style={{ background: 'rgba(22,163,74,0.15)', border: '1px solid rgba(22,163,74,0.3)', borderRadius: '12px', padding: '10px 18px', textAlign: 'center' }}>
                <div style={{ color: '#4ade80', fontSize: '22px', fontWeight: '800' }}>{suppressedClients}</div>
                <div style={{ color: '#86efac', fontSize: '11px', fontWeight: '600' }}>Suppressed</div>
              </div>
              <div style={{ background: 'rgba(200,30,67,0.15)', border: '1px solid rgba(200,30,67,0.3)', borderRadius: '12px', padding: '10px 18px', textAlign: 'center' }}>
                <div style={{ color: '#fb7185', fontSize: '22px', fontWeight: '800' }}>{dqTotal}</div>
                <div style={{ color: '#fca5a5', fontSize: '11px', fontWeight: '600' }}>Quality Alerts</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      {/* ── Tab Navigation ───────────────────────────────────────────────── */}
      <div style={{
        display: 'flex', gap: '4px', background: 'rgba(15,23,42,0.06)',
        borderRadius: '14px', padding: '5px', marginBottom: '24px',
        border: '1px solid rgba(15,23,42,0.08)'
      }}>
        {TABS.map(tab => (
          <button
            key={tab.id}
            id={`dashboard-tab-${tab.id}`}
            onClick={() => setActiveTab(tab.id)}
            style={{
              flex: 1, display: 'flex', alignItems: 'center', justifyContent: 'center',
              gap: '8px', padding: '10px 20px', borderRadius: '10px',
              fontSize: '13px', fontWeight: '700', cursor: 'pointer', border: 'none',
              transition: 'all 0.25s ease',
              background: activeTab === tab.id
                ? 'linear-gradient(135deg, #2C7BE5, #1B5DB8)'
                : 'transparent',
              color: activeTab === tab.id ? '#fff' : '#6B7280',
              boxShadow: activeTab === tab.id ? '0 4px 14px rgba(200,30,67,0.4)' : 'none',
              transform: activeTab === tab.id ? 'translateY(-1px)' : 'none'
            }}
          >
            <span style={{ fontSize: '15px' }}>{tab.icon}</span>
            {tab.label}
          </button>
        ))}
      </div>

      {/* ══════════════════════════════════════════════════════════════════ */}
      {/* TAB 1 — Overview Portal                                          */}
      {/* ══════════════════════════════════════════════════════════════════ */}
      {activeTab === 'overview' && (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '24px' }}>

          {/* HIV Clinic Active Clients Summary */}
          <section style={{
            background: '#fff', border: '1px solid #e2e8f0', borderRadius: '16px',
            padding: '24px', boxShadow: '0 4px 14px rgba(0,0,0,0.04)'
          }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '18px' }}>
              <div style={{ width: '36px', height: '36px', borderRadius: '10px', background: 'rgba(37,99,235,0.1)', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '18px' }}>👥</div>
              <div>
                <h2 style={{ margin: 0, fontSize: '16px', fontWeight: '800', color: '#0f172a' }}>HIV Clinic Active Clients Summary</h2>
                <p style={{ margin: 0, fontSize: '12px', color: '#64748b' }}>Demographic breakdown of active clients by age and gender</p>
              </div>
            </div>
            
            <div className="table-scroll">
              <table className="vl-table" style={{ margin: 0, width: '100%', borderCollapse: 'collapse', textAlign: 'center' }}>
                <thead>
                  <tr style={{ background: '#f8fafc' }}>
                    <th colSpan="2" style={{ padding: '12px', border: '1px solid #e2e8f0', fontSize: '13px', color: '#0f172a', fontWeight: '700' }}>Pediatric (Under 15)</th>
                    <th colSpan="2" style={{ padding: '12px', border: '1px solid #e2e8f0', fontSize: '13px', color: '#0f172a', fontWeight: '700' }}>Adults (15 and older)</th>
                  </tr>
                  <tr style={{ background: '#f1f5f9' }}>
                    <th style={{ padding: '10px', border: '1px solid #e2e8f0', fontSize: '12px', color: '#6B7280', fontWeight: '600', width: '25%' }}>Male</th>
                    <th style={{ padding: '10px', border: '1px solid #e2e8f0', fontSize: '12px', color: '#6B7280', fontWeight: '600', width: '25%' }}>Female</th>
                    <th style={{ padding: '10px', border: '1px solid #e2e8f0', fontSize: '12px', color: '#6B7280', fontWeight: '600', width: '25%' }}>Male</th>
                    <th style={{ padding: '10px', border: '1px solid #e2e8f0', fontSize: '12px', color: '#6B7280', fontWeight: '600', width: '25%' }}>Female</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td style={{ padding: '16px', border: '1px solid #e2e8f0', fontSize: '16px', fontWeight: '700' }}>
                      <span style={{ color: '#2563eb', cursor: 'pointer', textDecoration: 'underline' }} onClick={() => handleMetricClick('Pediatric Male', pediatricMale)}>{pediatricMale.length}</span>
                    </td>
                    <td style={{ padding: '16px', border: '1px solid #e2e8f0', fontSize: '16px', fontWeight: '700' }}>
                      <span style={{ color: '#2563eb', cursor: 'pointer', textDecoration: 'underline' }} onClick={() => handleMetricClick('Pediatric Female', pediatricFemale)}>{pediatricFemale.length}</span>
                    </td>
                    <td style={{ padding: '16px', border: '1px solid #e2e8f0', fontSize: '16px', fontWeight: '700' }}>
                      <span style={{ color: '#2563eb', cursor: 'pointer', textDecoration: 'underline' }} onClick={() => handleMetricClick('Adult Male', adultMale)}>{adultMale.length}</span>
                    </td>
                    <td style={{ padding: '16px', border: '1px solid #e2e8f0', fontSize: '16px', fontWeight: '700' }}>
                      <span style={{ color: '#2563eb', cursor: 'pointer', textDecoration: 'underline' }} onClick={() => handleMetricClick('Adult Female', adultFemale)}>{adultFemale.length}</span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </section>

          {/* KPI Stat Cards */}
          <div>
            <p style={{ fontSize: '11px', fontWeight: '700', color: '#94a3b8', letterSpacing: '1.2px', textTransform: 'uppercase', marginBottom: '12px' }}>
              📋 Key Performance Indicators
            </p>
            <div className="summary-grid" style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: '16px', marginTop: '20px' }}>
              <StatCard label="Active HIV clients"    value={(summary.active || []).length}         onClick={() => handleMetricClick('Active HIV clients', getFullClients(summary.active))} />
              <StatCard label="New enrollments"       value={(summary.newThisMonth || []).length}   tone="green"  onClick={() => handleMetricClick('New enrollments', getFullClients(summary.newThisMonth))} />
              <StatCard label="Due viral load"        value={(summary.viralLoadDue || []).length}   tone="violet" onClick={() => handleMetricClick('Due viral load', getFullClients(summary.viralLoadDue))} />
              <StatCard label="Missed appointments"   value={(summary.missedVisits || []).length}   tone="amber"  onClick={() => handleMetricClick('Missed appointments', getFullClients(summary.missedVisits))} />
              <StatCard label="Lost to follow-up"     value={(summary.lostToFollowUp || []).length} tone="red"    onClick={() => handleMetricClick('Lost to follow-up', getFullClients(summary.lostToFollowUp))} />
              <StatCard label="Transfer out"          value={(summary.transferOut || []).length}                  onClick={() => handleMetricClick('Transfer out', getFullClients(summary.transferOut))} />
              <StatCard label="Died"                  value={(summary.died || []).length}           tone="red"    onClick={() => handleMetricClick('Died', getFullClients(summary.died))} />
            </div>
          </div>

          {/* Suppression KPI Strip */}
          <div style={{
            display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))',
            gap: '14px'
          }}>
            {[
              { label: 'Clients Tested (VL)', value: clientsWithVl, data: clientsWithVlArray, color: '#2563eb', icon: '🧪' },
              { label: 'Virally Suppressed', value: suppressedClients, data: suppressedClientsArray, color: '#16a34a', icon: '✅' },
              { label: 'Suppression Rate', value: clientsWithVl > 0 ? `${Math.round((suppressedClients / clientsWithVl) * 100)}%` : '—', data: suppressedClientsArray, color: '#0f766e', icon: '📈' },
              { label: 'Served Today', value: (summary.servedReport || []).length, data: summary.servedReport || [], color: '#2C7BE5', icon: '⚡' },
            ].map(kpi => (
              <div key={kpi.label} 
                onClick={() => handleMetricClick(kpi.label, kpi.data)}
                style={{
                  background: '#fff', border: `1px solid ${kpi.color}22`, borderRadius: '14px',
                  padding: '18px 20px', display: 'flex', alignItems: 'center', gap: '16px',
                  boxShadow: `0 4px 14px ${kpi.color}10`, cursor: 'pointer', transition: 'transform 0.1s'
                }}
                onMouseEnter={e => e.currentTarget.style.transform = 'translateY(-2px)'}
                onMouseLeave={e => e.currentTarget.style.transform = 'none'}
              >
                <div style={{
                  width: '46px', height: '46px', borderRadius: '12px', fontSize: '22px',
                  display: 'flex', alignItems: 'center', justifyContent: 'center',
                  background: `${kpi.color}15`, flexShrink: 0
                }}>{kpi.icon}</div>
                <div>
                  <div style={{ fontSize: '24px', fontWeight: '800', color: kpi.color }}>{kpi.value}</div>
                  <div style={{ fontSize: '12px', color: '#64748b', fontWeight: '600' }}>{kpi.label}</div>
                </div>
              </div>
            ))}
          </div>

          {/* Data Quality Watchlist */}
          <section style={{
            background: '#fff', border: '1px solid #e2e8f0', borderRadius: '16px',
            padding: '24px', boxShadow: '0 4px 14px rgba(0,0,0,0.04)'
          }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '18px' }}>
              <div style={{ width: '36px', height: '36px', borderRadius: '10px', background: 'rgba(200,30,67,0.1)', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '18px' }}>🔍</div>
              <div>
                <h2 style={{ margin: 0, fontSize: '16px', fontWeight: '800', color: '#0f172a' }}>Data Quality Watchlist</h2>
                <p style={{ margin: 0, fontSize: '12px', color: '#64748b' }}>Records flagged for clinical follow-up or data completion</p>
              </div>
              {dqTotal > 0 && (
                <span style={{
                  marginLeft: 'auto', background: '#fef2f2', color: '#2C7BE5', border: '1px solid #fecaca',
                  borderRadius: '20px', padding: '4px 14px', fontSize: '12px', fontWeight: '700'
                }}>{dqTotal} Alerts</span>
              )}
            </div>
            <div className="summary-grid" style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: '16px', marginTop: '20px' }}>
              <StatCard label="HIV+ not enrolled"        value={(dataQuality.positiveNotEnrolled || []).length} tone="amber" onClick={() => handleMetricClick('HIV+ not enrolled', getFullClients(dataQuality.positiveNotEnrolled))} />
              <StatCard label="Missing final HIV result" value={(dataQuality.missingFinalHivResult || []).length} tone="red"   onClick={() => handleMetricClick('Missing final HIV result', getFullClients(dataQuality.missingFinalHivResult))} />
              <StatCard label="Missing TRACnet"          value={(dataQuality.missingTracnet || []).length}                   onClick={() => handleMetricClick('Missing TRACnet', getFullClients(dataQuality.missingTracnet))} />
              <StatCard label="Missing UPID"             value={(dataQuality.missingUpid || []).length}                      onClick={() => handleMetricClick('Missing UPID', getFullClients(dataQuality.missingUpid))} />
              <StatCard label="Enrollment without ART"   value={(dataQuality.enrollmentWithoutArt || []).length} tone="amber" onClick={() => handleMetricClick('Enrollment without ART', getFullClients(dataQuality.enrollmentWithoutArt))} />
              <StatCard label="Infant tests due"         value={(dataQuality.infantTestsDue || []).length} tone="violet" onClick={() => handleMetricClick('Infant tests due', getFullClients(dataQuality.infantTestsDue))} />
              <StatCard label="Missing Phone (Active)"   value={(dataQuality.missingPhone || []).length} tone="amber" onClick={() => handleMetricClick('Missing Phone (Active)', getFullClients(dataQuality.missingPhone))} />
              <StatCard label="Missing Address (Active)" value={(dataQuality.missingAddress || []).length} tone="amber" onClick={() => handleMetricClick('Missing Address (Active)', getFullClients(dataQuality.missingAddress))} />
              <StatCard label="Overdue Viral Load (>1y)" value={(dataQuality.missingViralLoad || []).length} tone="red"   onClick={() => handleMetricClick('Overdue Viral Load (>1y)', getFullClients(dataQuality.missingViralLoad))} />
            </div>
          </section>
        </div>
      )}

      {/* ══════════════════════════════════════════════════════════════════ */}
      {/* TAB 2 — Clinical Analytics                                       */}
      {/* ══════════════════════════════════════════════════════════════════ */}
      {activeTab === 'analytics' && (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '24px' }}>

          <div style={{ display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '4px' }}>
            <div style={{ width: '36px', height: '36px', borderRadius: '10px', background: 'rgba(200,30,67,0.1)', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '18px' }}>📊</div>
            <div>
              <h2 style={{ margin: 0, fontSize: '16px', fontWeight: '800', color: '#0f172a' }}>Clinical Cohort Intelligence</h2>
              <p style={{ margin: 0, fontSize: '12px', color: '#64748b' }}>Real-time clinical metrics across your active patient cohort</p>
            </div>
          </div>

          {/* 6 Charts grid */}
          <div className="dashboard-insights">
            <PieChart
              title="Regimen & Treatment"
              subtitle="MoH/RBC ART cohort mix"
              data={regimenLines}
              explanation="Cohort Protocol Distribution: Displays the clinical distribution across first, second, and third-line antiretroviral treatment protocols to highlight stability and drug resistance trends."
              explanationColor="#2C7BE5"
            />
            <Histogram
              title="Age Cohort Histogram"
              subtitle="HMIS age band scan"
              data={ageHistogram}
              explanation="Demographic Age Bands: Breaks down the active patient cohort by HMIS standard age bands to assist clinical resource allocation and pediatric-to-adult care transition planning."
              explanationColor="#0f766e"
            />
            <MetricGauge
              title="Viral Suppression"
              value={suppressedClients}
              total={clientsWithVl}
              helper="Suppressed among clients with a VL result"
              explanation="Clinical Suppression Efficacy: The primary clinical marker of ART cohort success, tracking the proportion of virally suppressed patients (<200 copies/ml) among those tested."
              explanationColor="#16a34a"
            />
            <HorizontalBars
              title="Viral Load Status"
              subtitle="Suppressed, pending, unsuppressed, failed"
              data={viralLoadStatus}
              explanation="Viral Suppression Cohorts: Monitors viral suppression breakdowns, showing active suppressed, unsuppressed, failed, and pending tests to guide clinical re-engagement."
              explanationColor="#2C7BE5"
            />
            <PieChart
              title="Sex Distribution"
              subtitle="Client register"
              data={sexDistribution}
              explanation="Gender Cohort Mix: Evaluates distribution by biological sex, essential for designing and executing targeted family planning, PMTCT, and gender-specific support programs."
              explanationColor="#D97706"
            />
          </div>


        </div>
      )}

      {/* ══════════════════════════════════════════════════════════════════ */}
      {/* TAB 3 — Operations & Reports                                     */}
      {/* ══════════════════════════════════════════════════════════════════ */}
      {activeTab === 'operations' && (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '24px' }}>

          {/* Header + Search */}
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', gap: '12px' }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
              <div style={{ width: '36px', height: '36px', borderRadius: '10px', background: 'rgba(200,30,67,0.1)', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '18px' }}>⚙️</div>
              <div>
                <h2 style={{ margin: 0, fontSize: '16px', fontWeight: '800', color: '#0f172a' }}>Daily Served Patients Report</h2>
                <p style={{ margin: 0, fontSize: '12px', color: '#64748b' }}>
                  Real-time registry — <strong>{filteredReport.length}</strong> of{' '}
                  <strong>{(summary.servedReport || []).length}</strong> patients served today
                </p>
              </div>
            </div>
            <div style={{ position: 'relative' }}>
              <span style={{ position: 'absolute', left: '12px', top: '50%', transform: 'translateY(-50%)', fontSize: '14px', color: '#94a3b8', pointerEvents: 'none' }}>🔍</span>
              <input
                id="ops-search"
                type="text"
                placeholder="Search patient, ID, service…"
                value={searchQuery}
                onChange={e => setSearchQuery(e.target.value)}
                style={{
                  paddingLeft: '36px', paddingRight: '14px', paddingTop: '9px', paddingBottom: '9px',
                  border: '1px solid #e2e8f0', borderRadius: '10px', fontSize: '13px',
                  background: '#fff', outline: 'none', width: '240px',
                  boxShadow: '0 1px 4px rgba(0,0,0,0.06)', color: '#0f172a'
                }}
              />
              {searchQuery && (
                <button
                  onClick={() => setSearchQuery('')}
                  style={{ position: 'absolute', right: '10px', top: '50%', transform: 'translateY(-50%)', background: 'none', border: 'none', cursor: 'pointer', fontSize: '14px', color: '#94a3b8' }}
                >✕</button>
              )}
            </div>
          </div>

          {/* Service Summary Pills */}
          {(summary.servedReport || []).length > 0 && (() => {
            const byService = {};
            (summary.servedReport || []).forEach(item => {
              byService[item.service] = (byService[item.service] || 0) + 1;
            });
            const SERVICE_COLORS = ['#2C7BE5','#2563eb','#0f766e','#D97706','#6d28d9','#28A745','#be123c','#6B7280'];
            return (
              <div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px' }}>
                {Object.entries(byService).map(([svc, count], i) => (
                  <span key={svc} style={{
                    background: `${SERVICE_COLORS[i % SERVICE_COLORS.length]}15`,
                    color: SERVICE_COLORS[i % SERVICE_COLORS.length],
                    border: `1px solid ${SERVICE_COLORS[i % SERVICE_COLORS.length]}30`,
                    borderRadius: '20px', padding: '5px 12px', fontSize: '12px', fontWeight: '700'
                  }}>
                    {svc} <span style={{ background: SERVICE_COLORS[i % SERVICE_COLORS.length], color: '#fff', borderRadius: '10px', padding: '1px 7px', fontSize: '11px', marginLeft: '4px' }}>{count}</span>
                  </span>
                ))}
              </div>
            );
          })()}

          {/* Served Report Table */}
          <section style={{ background: '#fff', border: '1px solid #e2e8f0', borderRadius: '16px', overflow: 'hidden', boxShadow: '0 4px 14px rgba(0,0,0,0.04)' }}>
            <div className="table-scroll">
              <table className="vl-table" style={{ margin: 0, width: '100%' }}>
                <thead>
                  <tr style={{ background: 'linear-gradient(135deg, #0f172a, #1e1b4b)' }}>
                    <th style={{ padding: '14px 16px', fontSize: '11px', color: '#94a3b8', textAlign: 'left', fontWeight: '700', letterSpacing: '0.5px', textTransform: 'uppercase' }}>#</th>
                    <th style={{ padding: '14px 16px', fontSize: '11px', color: '#94a3b8', textAlign: 'left', fontWeight: '700', letterSpacing: '0.5px', textTransform: 'uppercase' }}>Patient Name</th>
                    <th style={{ padding: '14px 16px', fontSize: '11px', color: '#94a3b8', textAlign: 'left', fontWeight: '700', letterSpacing: '0.5px', textTransform: 'uppercase' }}>Patient ID</th>
                    <th style={{ padding: '14px 16px', fontSize: '11px', color: '#94a3b8', textAlign: 'left', fontWeight: '700', letterSpacing: '0.5px', textTransform: 'uppercase' }}>Gender</th>
                    <th style={{ padding: '14px 16px', fontSize: '11px', color: '#94a3b8', textAlign: 'left', fontWeight: '700', letterSpacing: '0.5px', textTransform: 'uppercase' }}>Age</th>
                    <th style={{ padding: '14px 16px', fontSize: '11px', color: '#94a3b8', textAlign: 'left', fontWeight: '700', letterSpacing: '0.5px', textTransform: 'uppercase' }}>DOB</th>
                    <th style={{ padding: '14px 16px', fontSize: '11px', color: '#94a3b8', textAlign: 'left', fontWeight: '700', letterSpacing: '0.5px', textTransform: 'uppercase' }}>Medication</th>
                    <th style={{ padding: '14px 16px', fontSize: '11px', color: '#94a3b8', textAlign: 'left', fontWeight: '700', letterSpacing: '0.5px', textTransform: 'uppercase' }}>DSDM</th>
                    <th style={{ padding: '14px 16px', fontSize: '11px', color: '#94a3b8', textAlign: 'left', fontWeight: '700', letterSpacing: '0.5px', textTransform: 'uppercase' }}>Line</th>
                    <th style={{ padding: '14px 16px', fontSize: '11px', color: '#94a3b8', textAlign: 'left', fontWeight: '700', letterSpacing: '0.5px', textTransform: 'uppercase' }}>Enrollment Date</th>
                    <th style={{ padding: '14px 16px', fontSize: '11px', color: '#94a3b8', textAlign: 'left', fontWeight: '700', letterSpacing: '0.5px', textTransform: 'uppercase' }}>Recent Visit</th>
                    <th style={{ padding: '14px 16px', fontSize: '11px', color: '#94a3b8', textAlign: 'left', fontWeight: '700', letterSpacing: '0.5px', textTransform: 'uppercase' }}>Next Appt</th>
                    <th style={{ padding: '14px 16px', fontSize: '11px', color: '#94a3b8', textAlign: 'left', fontWeight: '700', letterSpacing: '0.5px', textTransform: 'uppercase' }}>Recent VL Date</th>
                    <th style={{ padding: '14px 16px', fontSize: '11px', color: '#94a3b8', textAlign: 'left', fontWeight: '700', letterSpacing: '0.5px', textTransform: 'uppercase' }}>Recent VL</th>
                    <th style={{ padding: '14px 16px', fontSize: '11px', color: '#94a3b8', textAlign: 'left', fontWeight: '700', letterSpacing: '0.5px', textTransform: 'uppercase' }}>Service Point</th>
                    <th style={{ padding: '14px 16px', fontSize: '11px', color: '#94a3b8', textAlign: 'left', fontWeight: '700', letterSpacing: '0.5px', textTransform: 'uppercase' }}>Source</th>
                    <th style={{ padding: '14px 16px', fontSize: '11px', color: '#94a3b8', textAlign: 'left', fontWeight: '700', letterSpacing: '0.5px', textTransform: 'uppercase' }}>Time Served</th>
                    <th style={{ padding: '14px 16px', fontSize: '11px', color: '#94a3b8', textAlign: 'left', fontWeight: '700', letterSpacing: '0.5px', textTransform: 'uppercase' }}>Status</th>
                  </tr>
                </thead>
                <tbody>
                  {filteredReport.map((item, idx) => (
                    <tr key={item.id} style={{ borderBottom: '1px solid #f1f5f9', transition: 'background 0.15s' }}
                      onMouseEnter={e => e.currentTarget.style.background = '#f8fafc'}
                      onMouseLeave={e => e.currentTarget.style.background = 'transparent'}
                    >
                      <td style={{ padding: '13px 16px', fontSize: '12px', color: '#94a3b8', fontWeight: '600' }}>{idx + 1}</td>
                      <td style={{ padding: '13px 16px' }}>
                        <div style={{ fontWeight: '700', fontSize: '14px', color: '#0f172a' }}>{item.clientName}</div>
                        {item.phone && <div style={{ fontSize: '11px', color: '#64748b', marginTop: '2px' }}>{item.phone}</div>}
                      </td>
                      <td style={{ padding: '13px 16px', fontSize: '12px', color: '#64748b', fontFamily: 'monospace' }}>{item.patientId}</td>
                      <td style={{ padding: '13px 16px', fontSize: '13px', color: '#6B7280' }}>{item.sex}</td>
                      <td style={{ padding: '13px 16px', fontSize: '13px', color: '#6B7280' }}>{item.age}</td>
                      <td style={{ padding: '13px 16px', fontSize: '13px', color: '#6B7280' }}>{item.dob || '-'}</td>
                      <td style={{ padding: '13px 16px', fontSize: '13px', color: '#6B7280' }}>{item.medicationText || item.currentMedications?.join(', ') || item.regimen || '-'}</td>
                      <td style={{ padding: '13px 16px', fontSize: '13px', color: '#6B7280' }}>{item.dsdmGroup || '-'}</td>
                      <td style={{ padding: '13px 16px', fontSize: '13px', color: '#6B7280' }}>{item.regimenLine || '-'}</td>
                      <td style={{ padding: '13px 16px', fontSize: '13px', color: '#6B7280' }}>{item.enrollmentDate || item.artStartDate || '-'}</td>
                      <td style={{ padding: '13px 16px', fontSize: '13px', color: '#6B7280' }}>{item.lastVisitDate || '-'}</td>
                      <td style={{ padding: '13px 16px', fontSize: '13px', color: '#6B7280' }}>{item.nextAppointmentDate || '-'}</td>
                      <td style={{ padding: '13px 16px', fontSize: '13px', color: '#6B7280' }}>{item.lastViralLoadDate || '-'}</td>
                      <td style={{ padding: '13px 16px', fontSize: '13px', color: '#6B7280' }}>{item.lastViralLoad || '-'}</td>
                      <td style={{ padding: '13px 16px' }}>
                        <span className="vl-pill success" style={{ fontSize: '11px', padding: '3px 10px' }}>{item.service}</span>
                      </td>
                      <td style={{ padding: '13px 16px', fontSize: '12px', color: '#6B7280', fontWeight: '600' }}>{item.source}</td>
                      <td style={{ padding: '13px 16px', fontSize: '12px', color: '#64748b' }}>{item.resolvedDate}</td>
                      <td style={{ padding: '13px 16px' }}>
                        <span style={{
                          display: 'inline-flex', alignItems: 'center', gap: '4px',
                          background: 'rgba(22,163,74,0.1)', color: '#16a34a',
                          border: '1px solid rgba(22,163,74,0.3)', borderRadius: '20px',
                          fontSize: '11px', fontWeight: '700', padding: '3px 10px'
                        }}>✓ Served</span>
                      </td>
                    </tr>
                  ))}
                  {filteredReport.length === 0 && (
                    <tr>
                      <td colSpan="9" style={{ padding: '40px', textAlign: 'center', color: '#94a3b8' }}>
                        <div style={{ fontSize: '32px', marginBottom: '8px' }}>{searchQuery ? '🔍' : '📋'}</div>
                        <div style={{ fontWeight: '600', fontSize: '14px' }}>
                          {searchQuery ? `No results for "${searchQuery}"` : 'No patients have been served today yet.'}
                        </div>
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          </section>

          {/* Workflow Volume bars */}
          <div className="grid-3">
            <Bars
              title="Workflow volume by service"
              subtitle="Today's service activity count"
              data={filteredWorkflowCounts}
              accentColor="#0f766e"
            />
            <Bars
              title="Clients by medication"
              subtitle="ARV regimen distribution"
              data={medicationsWithClients}
              accentColor="#2563eb"
              onMetricClick={handleMetricClick}
            />
            <Bars
              title="Data completeness alerts"
              subtitle="Fields requiring attention"
              data={dataQuality}
              accentColor="#2C7BE5"
              onMetricClick={handleMetricClick}
            />
          </div>
        </div>
      )}
    </div>
  );
}

