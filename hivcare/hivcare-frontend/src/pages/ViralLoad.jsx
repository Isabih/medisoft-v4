import React from 'react';
import { useEffect, useMemo, useState } from 'react';
import {
  Activity,
  AlertTriangle,
  BarChart3,
  Bell,
  CalendarDays,
  CheckCircle2,
  ClipboardList,
  FileBarChart,
  FlaskConical,
  Printer,
  RefreshCcw,
  Save,
  Settings,
  Users,
  TrendingDown,
  TrendingUp,
  Clock,
  AlertCircle,
  CheckCheck,
  Phone,
  MessageSquare,
  Home,
  Zap,
  Eye,
  ArrowRight,
  ChevronRight,
  Download,
  FileText,
  Filter,
  Microscope,
  Plus,
  Search,
  ShieldAlert,
  Target,
  UserCheck,
  X
} from 'lucide-react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';
import ClientSearchInput from '../components/ClientSearchInput.jsx';
import WaitingQueuePanel from '../components/WaitingQueuePanel.jsx';

const today = new Date().toISOString().slice(0, 10);
const DEFAULT_FORM = {
  clientId: '',
  facility: '',
  requestDate: today,
  collectionDate: today,
  sampleStatus: 'Collected',
  sampleId: '',
  labName: 'NRL',
  packedDate: '',
  sentToLabDate: '',
  receivedAtLabDate: '',
  resultReleasedDate: '',
  resultDate: today,
  viralLoadResult: '',
  enhancedAdherenceCounseling: 'Not needed',
  eacSessionsCompleted: '0',
  eac1Date: '',
  eac2Date: '',
  eac3Date: '',
  eacCounselor: '',
  eacOutcome: '',
  nextEacDate: '',
  adherenceAssessment: '',
  caseManager: '',
  reminderMethod: 'Phone call',
  repeatViralLoadDate: '',
  notes: ''
};

const DEFAULT_SETTINGS = {
  suppressionThreshold: 1000,
  criticalHighThreshold: 10000,
  routineIntervalDays: 365,
  repeatIntervalDays: 90,
  labTurnaroundDays: 14,
  suppressionTarget: 95,
  reportingOutputs: 'HMIS, PEPFAR, CDC TA, TX_PVLS',
  defaultLabName: 'NRL',
  defaultReminderMethod: 'Phone call',
  autoScheduleEac: true
};

const VIEWS = [
  ['dashboard', 'Dashboard', Activity],
  ['due', 'Due for VL', CalendarDays],
  ['sample', 'Sample Collection', FlaskConical],
  ['pending', 'Pending Results', ClipboardList],
  ['unsuppressed', 'Unsuppressed Clients', AlertTriangle],
  ['eac', 'EAC Management', CheckCircle2],
  ['repeat', 'Repeat VL', RefreshCcw],
  ['pediatric', 'Pediatric Monitoring', Users],
  ['pmtct', 'PMTCT', Users],
  ['analytics', 'VLAnalytics & Reports', FileBarChart],
  ['turnaround', 'Lab Turnaround Tracking', BarChart3],
  ['settings', 'Settings', Settings]
];

// Tab color map for smart colored tabs
const TAB_COLORS = {
  dashboard: '#0f172a',
  due: '#3b82f6', // blue
  sample: '#8b5cf6', // violet
  pending: '#f59e0b', // amber
  unsuppressed: '#ef4444', // red
  eac: '#fb923c', // orange
  repeat: '#06b6d4', // teal
  pediatric: '#ec4899', // pink
  pmtct: '#06b6d4', // cyan
  analytics: '#10b981', // green
  turnaround: '#6366f1', // indigo
  settings: '#9ca3af' // gray
};

function hexToRgba(hex, alpha = 0.08) {
  const h = hex.replace('#', '');
  const r = parseInt(h.substring(0, 2), 16);
  const g = parseInt(h.substring(2, 4), 16);
  const b = parseInt(h.substring(4, 6), 16);
  return `rgba(${r}, ${g}, ${b}, ${alpha})`;
}

const SAMPLE_STAGES = ['Collected', 'Packed', 'Sent to Lab', 'Received at NRL', 'Result released'];

function numberSetting(value, fallback) {
  const parsed = Number(value);
  return Number.isFinite(parsed) ? parsed : fallback;
}

function normalizeSettings(input = {}) {
  const merged = { ...DEFAULT_SETTINGS, ...(input || {}) };
  return {
    ...merged,
    suppressionThreshold: numberSetting(merged.suppressionThreshold, DEFAULT_SETTINGS.suppressionThreshold),
    criticalHighThreshold: numberSetting(merged.criticalHighThreshold, DEFAULT_SETTINGS.criticalHighThreshold),
    routineIntervalDays: numberSetting(merged.routineIntervalDays, DEFAULT_SETTINGS.routineIntervalDays),
    repeatIntervalDays: numberSetting(merged.repeatIntervalDays, DEFAULT_SETTINGS.repeatIntervalDays),
    labTurnaroundDays: numberSetting(merged.labTurnaroundDays, DEFAULT_SETTINGS.labTurnaroundDays),
    suppressionTarget: numberSetting(merged.suppressionTarget, DEFAULT_SETTINGS.suppressionTarget),
    autoScheduleEac: merged.autoScheduleEac === true || merged.autoScheduleEac === 'true' || merged.autoScheduleEac === '1'
  };
}

function toDate(value) {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(String(value || ''))) return null;
  const [year, month, day] = value.split('-').map(Number);
  return new Date(Date.UTC(year, month - 1, day));
}

function datePlus(value, days) {
  const date = toDate(value) || toDate(today);
  date.setUTCDate(date.getUTCDate() + days);
  return date.toISOString().slice(0, 10);
}

function daysBetween(start, end) {
  const startDate = toDate(start);
  const endDate = toDate(end);
  if (!startDate || !endDate) return null;
  return Math.floor((endDate - startDate) / 86400000);
}

function formatDate(value) {
  const date = toDate(value);
  if (!date) return '-';
  return new Intl.DateTimeFormat('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }).format(date);
}

function numericResult(value) {
  const text = String(value ?? '').trim();
  if (text === '') return null;
  const parsed = Number(text);
  return Number.isFinite(parsed) ? parsed : null;
}

function vlStatus(value, settings = DEFAULT_SETTINGS) {
  const result = numericResult(value);
  if (result === null) return 'Pending';
  if (result < Number(settings.suppressionThreshold)) return 'Suppressed';
  if (result >= Number(settings.criticalHighThreshold)) return 'Critical High VL';
  return 'Unsuppressed';
}

function dueStatus(value) {
  const dueDate = toDate(value);
  if (!dueDate) return 'Pending';
  const days = daysBetween(today, value);
  if (days < 0) return 'Overdue';
  if (days <= 30) return 'Due Soon';
  return 'Scheduled';
}

function statusTone(status) {
  // Smart Color Coding as per Rwanda MoH/RBC specifications
  if (status === 'Suppressed') return 'success'; // Green
  if (status === 'Due Soon') return 'info'; // Blue
  if (status === 'Overdue') return 'warning'; // Orange
  if (status === 'Unsuppressed') return 'danger'; // Red
  if (status === 'Critical High VL') return 'critical'; // Dark Red
  if (status === 'Pending') return 'muted'; // Gray
  return 'default';
}

function getStatusColor(status) {
  // Hex color mapping for enhanced UI
  const colorMap = {
    'Suppressed': '#22c55e',
    'Due Soon': '#3b82f6', 
    'Overdue': '#f97316',
    'Unsuppressed': '#ef4444',
    'Critical High VL': '#991b1b',
    'Pending': '#9ca3af'
  };
  return colorMap[status] || '#6b7280';
}

function ageGroup(age) {
  const value = Number(age);
  if (!Number.isFinite(value)) return 'Unknown';
  if (value < 15) return '<15';
  if (value <= 19) return '15-19';
  if (value <= 24) return '20-24';
  if (value <= 49) return '25-49';
  return '50+';
}

function isPmtctClient(row = {}) {
  const pregnancy = String(row.pregnancyStatus || '').toLowerCase();
  const dsdm = String(row.dsdmGroup || '').toLowerCase();
  const entry = String(row.entryPoint || '').toLowerCase();
  return (pregnancy.includes('pregnant') && !pregnancy.includes('not pregnant'))
    || pregnancy.includes('breast')
    || dsdm.includes('pmtct')
    || entry.includes('pmtct');
}

function countBy(rows, key, fallback = 'Unknown') {
  return rows.reduce((counts, row) => {
    const label = row[key] || fallback;
    counts[label] = (counts[label] || 0) + 1;
    return counts;
  }, {});
}

function newestDate(row = {}) {
  return row.resultDate || row.sampleCollectionDate || row.requestDate || '';
}

function Field({ label, children, className = '' }) {
  return <label className={className}>{label}{children}</label>;
}

function StatusPill({ value }) {
  return <span className={`vl-pill ${statusTone(value)}`}>{value || '-'}</span>;
}

function polarToCartesian(cx, cy, radius, angleInDegrees) {
  const angleInRadians = ((angleInDegrees - 90) * Math.PI) / 180;
  return {
    x: cx + radius * Math.cos(angleInRadians),
    y: cy + radius * Math.sin(angleInRadians)
  };
}

function describeArc(cx, cy, radius, startAngle, endAngle) {
  const start = polarToCartesian(cx, cy, radius, endAngle);
  const end = polarToCartesian(cx, cy, radius, startAngle);
  const largeArcFlag = endAngle - startAngle <= 180 ? '0' : '1';
  return `M ${cx} ${cy} L ${start.x} ${start.y} A ${radius} ${radius} 0 ${largeArcFlag} 0 ${end.x} ${end.y} Z`;
}

function MiniPieChart({ title, data = {}, hint = '' }) {
  const entries = Object.entries(data)
    .map(([label, val]) => [label, Number(val || 0)])
    .filter(([, val]) => val > 0);
  
  const total = entries.reduce((sum, [, val]) => sum + val, 0);
  
  const CHART_COLORS = ['#3b82f6', '#10b981', '#f59e0b', '#ec4899', '#8b5cf6', '#06b6d4', '#ef4444', '#6B7280'];
  
  function getLabelColor(label, idx) {
    const norm = String(label).toLowerCase();
    if (norm.includes('suppressed') && !norm.includes('unsuppressed')) return '#22c55e';
    if (norm.includes('unsuppressed')) return '#ef4444';
    if (norm.includes('critical')) return '#991b1b';
    if (norm.includes('pending')) return '#9ca3af';
    if (norm.includes('optimal')) return '#10b981';
    if (norm.includes('acceptable')) return '#f97316';
    if (norm.includes('delayed')) return '#ef4444';
    if (norm.includes('first line')) return '#2563eb';
    if (norm.includes('second line')) return '#8b5cf6';
    if (norm.includes('third line')) return '#ec4899';
    return CHART_COLORS[idx % CHART_COLORS.length];
  }

  let cursor = 0;

  return (
    <section className="analytics-panel" style={{ background: 'white', borderRadius: '16px', padding: '20px', border: '1px solid #E4E7EC', boxShadow: '0 4px 6px -1px rgba(0,0,0,0.05)', display: 'flex', flexDirection: 'column', justifyContent: 'space-between', height: '100%' }}>
      <div>
        <div className="panel-header" style={{ marginBottom: '16px' }}>
          <h3 style={{ fontSize: '15px', fontWeight: '700', color: '#0f172a', margin: 0 }}>{title}</h3>
          {hint && <p className="hint-text" style={{ fontSize: '11px', color: '#64748b', margin: '2px 0 0' }}>{hint}</p>}
        </div>
        {entries.length ? (
          <div style={{ display: 'flex', gap: '20px', alignItems: 'center', flexWrap: 'wrap' }}>
            <div style={{ position: 'relative', width: '130px', height: '130px', flexShrink: 0 }}>
              <svg viewBox="0 0 180 180" style={{ transform: 'rotate(-90deg)', width: '130px', height: '130px' }}>
                {entries.map(([label, value], index) => {
                  const start = cursor;
                  const end = cursor + (value / total) * 360;
                  cursor = end;
                  const color = getLabelColor(label, index);
                  return (
                    <path
                      key={label}
                      d={describeArc(90, 90, 76, start, end)}
                      fill={color}
                      style={{ transition: 'all 0.3s ease' }}
                    />
                  );
                })}
                <circle cx="90" cy="90" r="42" fill="white" />
                <text x="90" y="86" textAnchor="middle" style={{ fill: '#0f172a', fontSize: '24px', fontWeight: '700', transform: 'rotate(90deg)', transformOrigin: '90px 90px' }}>{total}</text>
                <text x="90" y="105" textAnchor="middle" style={{ fill: '#64748b', fontSize: '11px', fontWeight: '500', transform: 'rotate(90deg)', transformOrigin: '90px 90px' }}>Total</text>
              </svg>
            </div>
            <div className="chart-legend" style={{ display: 'flex', flexDirection: 'column', gap: '8px', flex: 1, minWidth: '150px' }}>
              {entries.map(([label, value], index) => {
                const percentage = total > 0 ? Math.round((value / total) * 100) : 0;
                const color = getLabelColor(label, index);
                return (
                  <div key={label} style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '12px' }}>
                    <i style={{ display: 'inline-block', width: '10px', height: '10px', borderRadius: '50%', backgroundColor: color, flexShrink: 0 }} />
                    <span style={{ color: '#6B7280', fontWeight: '500', flex: 1, textOverflow: 'ellipsis', overflow: 'hidden', whiteSpace: 'nowrap' }} title={label}>{label}</span>
                    <strong style={{ color: '#0f172a', fontWeight: '600' }}>{value} <span style={{ color: '#64748b', fontSize: '10px', fontWeight: '400', marginLeft: '2px' }}>({percentage}%)</span></strong>
                  </div>
                );
              })}
            </div>
          </div>
        ) : (
          <p className="empty-state" style={{ color: '#94a3b8', fontSize: '13px', textAlign: 'center', padding: '32px' }}>No data available for this metric.</p>
        )}
      </div>
    </section>
  );
}

function TimelineView({ records = [], settings = DEFAULT_SETTINGS }) {
  if (records.length === 0) return <p className="empty-state">No timeline data available.</p>;
  
  return (
    <div className="timeline-container">
      {records.map((record, index) => (
        <div key={record.id || index} className="timeline-item">
          <div className={`timeline-marker status-${vlStatus(record.resultCopiesMl || '', settings)}`}>
            {index === 0 && <Zap size={14} />}
          </div>
          <div className="timeline-content">
            <div className="timeline-date">{formatDate(record.resultDate || record.sampleCollectionDate)}</div>
            <div className="timeline-value">
              {record.resultCopiesMl ? `${record.resultCopiesMl} copies/ml` : record.sampleStatus || 'Pending'}
            </div>
            {record.eacStatus && <small className="timeline-eac">EAC: {record.eacStatus}</small>}
          </div>
        </div>
      ))}
    </div>
  );
}

function SmartAlert({ type = 'info', message, actionLabel, onAction }) {
  const icons = {
    info: <Bell size={16} />,
    warning: <AlertTriangle size={16} />,
    danger: <AlertCircle size={16} />,
    success: <CheckCheck size={16} />
  };
  
  return (
    <div className={`smart-alert alert-${type}`}>
      <div className="alert-icon">{icons[type]}</div>
      <div className="alert-content">
        <p>{message}</p>
      </div>
      {actionLabel && <button className="alert-action" onClick={onAction}>{actionLabel}</button>}
    </div>
  );
}

export default function ViralLoad({ clients = [], onSaved, waitingQueue = [] }) {
  const viralLoadQueue = React.useMemo(() => {
    return (waitingQueue || []).filter((item) => item.service === 'Laboratoire HIV / HIV Lab' || item.service === 'Viral Load');
  }, [waitingQueue]);
  const [records, setRecords] = useState([]);
  const [apiSummary, setApiSummary] = useState({});
  const [activeView, setActiveView] = useState('dashboard');
  const [selectedClientId, setSelectedClientId] = useState('');
  const [settings, setSettings] = useState(DEFAULT_SETTINGS);
  const [settingsForm, setSettingsForm] = useState(DEFAULT_SETTINGS);
  const [form, setForm] = useState(DEFAULT_FORM);
  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [settingsSaving, setSettingsSaving] = useState(false);
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');

  const isAdmin = (() => {
    try {
      const u = JSON.parse(localStorage.getItem('medisoft.user') || '{}');
      return u && (u.role === 'admin' || u.isAdmin === true || u.isAdmin === 'true');
    } catch {
      return false;
    }
  })();

  async function loadViralLoads() {
    setLoading(true);
    setError('');
    try {
      const data = await axiosClient.get('', apiRoute('viral-loads'));
      const loadedSettings = normalizeSettings(data.settings);
      setRecords(data.records || []);
      setApiSummary(data.summary || {});
      setSettings(loadedSettings);
      setSettingsForm(loadedSettings);
      setForm((current) => ({
        ...current,
        labName: current.labName || loadedSettings.defaultLabName,
        reminderMethod: current.reminderMethod || loadedSettings.defaultReminderMethod
      }));
    } catch (err) {
      setError(err.message || 'Unable to load viral load records.');
      setRecords([]);
      setApiSummary({});
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    loadViralLoads();
  }, []);

  useEffect(() => {
    if (!selectedClientId && clients[0]?.id) {
      setSelectedClientId(clients[0].id);
      setForm((current) => ({ ...current, clientId: clients[0].id, facility: clients[0].facility || '' }));
    }
  }, [clients, selectedClientId]);

  const latestByClient = useMemo(() => {
    const map = new Map();
    [...records]
      .sort((a, b) => String(newestDate(b)).localeCompare(String(newestDate(a))))
      .forEach((record) => {
        const clientId = record.clientId || '';
        if (clientId && !map.has(clientId)) map.set(clientId, record);
      });
    return map;
  }, [records]);

  const rows = useMemo(() => clients.map((client) => {
    const latest = latestByClient.get(client.id) || {};
    const result = latest.resultCopiesMl ?? client.lastViralLoad ?? '';
    const resultDate = latest.resultDate || client.lastViralLoadDate || '';
    const sampleDate = latest.sampleCollectionDate || resultDate || '';
    const nextDue = client.nextViralLoadDate || latest.repeatViralLoadDate || '';
    const status = vlStatus(result, settings);
    const due = dueStatus(nextDue);
    const sampleStatus = latest.sampleStatus || (result !== '' ? 'Result released' : (sampleDate ? 'Collected' : 'Not collected'));
    return {
      ...client,
      latestRecord: latest,
      artNumber: client.patientId || client.code || client.id,
      ageSex: `${client.age ?? 'N/A'}/${client.sex || '-'}`,
      result,
      resultDate,
      sampleDate,
      nextDue,
      status,
      dueStatus: due,
      smartStatus: due === 'Overdue' ? 'Overdue' : (due === 'Due Soon' ? 'Due Soon' : status),
      sampleStatus,
      eacStatus: latest.enhancedAdherenceCounseling || (status === 'Suppressed' ? 'Not needed' : 'Required'),
      eacSessions: Number(latest.eacSessionsCompleted || 0),
      repeatDate: latest.repeatViralLoadDate || nextDue,
      turnaroundDays: daysBetween(sampleDate, resultDate),
      ageBand: ageGroup(client.age),
      isPediatric: Number(client.age) < 15,
      isAdolescent: Number(client.age) >= 10 && Number(client.age) <= 19,
      isPmtct: isPmtctClient(client),
      programStatus: client.status
    };
  }), [clients, latestByClient, settings]);

  const selectedRow = rows.find((row) => row.id === selectedClientId) || rows[0] || null;
  const selectedRecords = useMemo(() => records
    .filter((record) => record.clientId === selectedRow?.id)
    .sort((a, b) => String(newestDate(b)).localeCompare(String(newestDate(a)))),
    [records, selectedRow?.id]);

  const summary = useMemo(() => {
    const activeRows = rows.filter((row) => {
      const s = String(row.programStatus || row.statusLabel || '').toLowerCase();
      return s !== 'exited' && s !== 'dead' && s !== 'lost';
    });
    
    const activeArt = activeRows.filter((row) => row.artStartDate);
    const currentMonth = today.slice(0, 7);
    
    return {
      activeArtClients: activeArt.length,
      dueForVl: activeArt.filter((row) => row.dueStatus === 'Due Soon' || row.dueStatus === 'Overdue').length,
      samplesCollected: records.filter((record) => String(record.sampleCollectionDate || '').startsWith(currentMonth)).length,
      suppressed: activeArt.filter((row) => row.status === 'Suppressed').length,
      unsuppressed: activeArt.filter((row) => row.status === 'Unsuppressed' || row.status === 'Critical High VL').length,
      repeatPending: activeRows.filter((row) => (row.status === 'Unsuppressed' || row.status === 'Critical High VL') && row.repeatDate).length,
      resultsPending: activeRows.filter((row) => row.status === 'Pending').length,
      missedVlAppointment: activeRows.filter((row) => row.dueStatus === 'Overdue').length
    };
  }, [records, rows]);

  const viewRows = useMemo(() => {
    const activeRows = rows.filter((row) => {
      const s = String(row.programStatus || row.statusLabel || '').toLowerCase();
      return s !== 'exited' && s !== 'dead' && s !== 'lost';
    });

    switch (activeView) {
      case 'due':
        return activeRows.filter((row) => row.dueStatus === 'Due Soon' || row.dueStatus === 'Overdue');
      case 'pending':
        return activeRows.filter((row) => row.status === 'Pending' || row.sampleStatus !== 'Result released');
      case 'unsuppressed':
        return activeRows.filter((row) => row.status === 'Unsuppressed' || row.status === 'Critical High VL');
      case 'eac':
        return activeRows.filter((row) => row.eacStatus !== 'Not needed');
      case 'repeat':
        return activeRows.filter((row) => row.repeatDate && (row.status === 'Unsuppressed' || row.status === 'Critical High VL'));
      case 'pediatric':
        return activeRows.filter((row) => row.isPediatric || row.isAdolescent);
      case 'pmtct':
        return activeRows.filter((row) => row.isPmtct);
      case 'turnaround':
        return activeRows.filter((row) => row.sampleDate || row.resultDate);
      default:
        return activeRows;
    }
  }, [activeView, rows]);

  function chooseClient(clientId) {
    const client = clients.find((item) => item.id === clientId);
    setSelectedClientId(clientId);
    setForm((current) => ({
      ...current,
      clientId,
      facility: client?.facility || current.facility
    }));
    window.scrollTo({ top: 0, behavior: 'smooth' });
    if (activeView === 'dashboard') {
      setActiveView('sample');
    }
  }

  function updateForm(key, value) {
    setMessage('');
    setError('');
    setForm((current) => {
      const next = { ...current, [key]: value };
      if (key === 'viralLoadResult' || key === 'resultDate') {
        const status = vlStatus(key === 'viralLoadResult' ? value : next.viralLoadResult, settings);
        const baseDate = key === 'resultDate' ? value : next.resultDate;
        next.repeatViralLoadDate = datePlus(baseDate || today, status === 'Suppressed' ? settings.routineIntervalDays : settings.repeatIntervalDays);
        next.enhancedAdherenceCounseling = status === 'Suppressed' ? 'Not needed' : (settings.autoScheduleEac ? 'Started' : next.enhancedAdherenceCounseling);
        next.sampleStatus = status === 'Pending' ? next.sampleStatus : 'Result released';
      }
      if (key === 'clientId') {
        const client = clients.find((item) => item.id === value);
        next.facility = client?.facility || next.facility;
        setSelectedClientId(value);
      }
      return next;
    });
  }

  async function submit(event) {
    event.preventDefault();
    if (!form.clientId) {
      setError('Client is required.');
      return;
    }
    setSaving(true);
    setError('');
    setMessage('');
    try {
      const payload = {
        ...form,
        turnaroundDays: daysBetween(form.collectionDate, form.resultDate) ?? ''
      };
      const data = await axiosClient.post('', payload, apiRoute('viral-loads'));
      setMessage(data.message || 'Viral load saved.');
      await loadViralLoads();
      await onSaved?.();
    } catch (err) {
      setError(err.message || 'Failed to save viral load.');
    } finally {
      setSaving(false);
    }
  }

  function updateSetting(key, value) {
    setMessage('');
    setError('');
    setSettingsForm((current) => ({
      ...current,
      [key]: value
    }));
  }

  async function saveSettings(event) {
    event.preventDefault();
    setSettingsSaving(true);
    setMessage('');
    setError('');
    try {
      const payload = normalizeSettings(settingsForm);
      // Try server save first
      try {
        const data = await axiosClient.post('', payload, apiRoute('viral-load-settings'));
        const saved = normalizeSettings(data.settings || payload);
        setSettings(saved);
        setSettingsForm(saved);
        setForm((current) => ({
          ...current,
          labName: current.labName || saved.defaultLabName,
          reminderMethod: current.reminderMethod || saved.defaultReminderMethod
        }));
        setMessage(data.message || 'Viral Load Monitoring settings saved.');
        await loadViralLoads();
      } catch (err) {
        // Fallback to localStorage when server unavailable
        try {
          localStorage.setItem('medisoft.vl.settings', JSON.stringify(payload));
          const saved = normalizeSettings(payload);
          setSettings(saved);
          setSettingsForm(saved);
          setForm((current) => ({
            ...current,
            labName: current.labName || saved.defaultLabName,
            reminderMethod: current.reminderMethod || saved.defaultReminderMethod
          }));
          setMessage('Settings saved locally (server unavailable).');
        } catch (ex) {
          throw err;
        }
      }
    } catch (err) {
      setError(err.message || 'Failed to save Viral Load Monitoring settings.');
    } finally {
      setSettingsSaving(false);
    }
  }

  function sendReminder() {
    setMessage('Reminder action queued for the selected client.');
  }

  function scheduleEac() {
    setActiveView('eac');
    setForm((current) => ({
      ...current,
      enhancedAdherenceCounseling: current.enhancedAdherenceCounseling === 'Not needed' ? 'Started' : current.enhancedAdherenceCounseling,
      nextEacDate: current.nextEacDate || datePlus(today, 7)
    }));
  }

  function PatientTable({ rows: tableRows, title = 'Smart Patient Viral Load List' }) {
    return (
      <section className="panel">
        <div className="section-title">
          <div>
            <h2>{title}</h2>
            <span>{tableRows.length} clients</span>
          </div>
        </div>
        <div className="table-scroll">
          <table className="vl-table">
            <thead>
              <tr>
                <th>ART Number</th>
                <th>Patient Name</th>
                <th>Age/Sex</th>
                <th>DOB</th>
                <th>Medication</th>
                <th>DSDM</th>
                <th>Line</th>
                <th>Enrollment Date</th>
                <th>Recent Visit</th>
                <th>Next Appt</th>
                <th>Last Sample Date</th>
                <th>Last VL Result</th>
                <th>VL Status</th>
                <th>Next VL Due</th>
                <th>EAC Sessions</th>
                <th>Repeat VL Due</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              {tableRows.map((row) => (
                <tr key={row.id} className={row.id === selectedClientId ? 'selected-row' : ''}>
                  <td>{row.artNumber}</td>
                  <td><strong>{row.fullName}</strong><small>{row.phone || row.facility || '-'}</small></td>
                  <td>{row.ageSex}</td>
                  <td>{row.dob || '-'}</td>
                  <td>{row.medicationText || row.currentMedications?.join(', ') || row.regimen || '-'}</td>
                  <td>{row.dsdmGroup || '-'}</td>
                  <td>{row.regimenLine || '-'}</td>
                  <td>{row.enrollmentDate || row.artStartDate || '-'}</td>
                  <td>{row.lastVisitDate || '-'}</td>
                  <td>{row.nextAppointmentDate || '-'}</td>
                  <td>{formatDate(row.sampleDate)}</td>
                  <td>{row.result !== '' ? `${row.result} copies/ml` : '-'}</td>
                  <td><StatusPill value={row.smartStatus} /></td>
                  <td>{formatDate(row.nextDue)}<small>{row.dueStatus}</small></td>
                  <td>{row.eacSessions}/3</td>
                  <td>{formatDate(row.repeatDate) || '-'}</td>
                  <td><button type="button" className="secondary-btn" onClick={() => chooseClient(row.id)}>View</button></td>
                </tr>
              ))}
              {tableRows.length === 0 && (
                <tr><td colSpan="17" className="empty-state">No clients match this view.</td></tr>
              )}
            </tbody>
          </table>
        </div>
      </section>
    );
  }

  function ViralLoadForm() {
    return (
      <form className="panel form-grid vl-form" onSubmit={submit}>
        <div className="section-title span-2">
          <div>
            <h2>Add VL Result / Sample</h2>
            <span>Request, collection, lab tracking, result, EAC, repeat VL, and reminders</span>
          </div>
          <button type="submit" disabled={saving}><Save size={16} />{saving ? 'Saving...' : 'Save viral load'}</button>
        </div>
        <Field label="Client"><select value={form.clientId} onChange={(event) => updateForm('clientId', event.target.value)}><option value="">Select client</option>{clients.map((client) => <option key={client.id} value={client.id}>{client.fullName} - {client.patientId || client.code || client.id}</option>)}</select></Field>
        <Field label="Facility / Health Center"><input value={form.facility} onChange={(event) => updateForm('facility', event.target.value)} /></Field>
        <Field label="VL request date"><input type="date" value={form.requestDate} onChange={(event) => updateForm('requestDate', event.target.value)} /></Field>
        <Field label="Sample collection date"><input type="date" value={form.collectionDate} onChange={(event) => updateForm('collectionDate', event.target.value)} /></Field>
        <Field label="Sample status"><select value={form.sampleStatus} onChange={(event) => updateForm('sampleStatus', event.target.value)}>{SAMPLE_STAGES.map((stage) => <option key={stage}>{stage}</option>)}</select></Field>
        <Field label="Sample ID"><input value={form.sampleId} onChange={(event) => updateForm('sampleId', event.target.value)} placeholder="VL-2026-0001" /></Field>
        <Field label="Lab"><input value={form.labName} onChange={(event) => updateForm('labName', event.target.value)} /></Field>
        <Field label="Packed date"><input type="date" value={form.packedDate} onChange={(event) => updateForm('packedDate', event.target.value)} /></Field>
        <Field label="Sent to lab"><input type="date" value={form.sentToLabDate} onChange={(event) => updateForm('sentToLabDate', event.target.value)} /></Field>
        <Field label="Received at NRL"><input type="date" value={form.receivedAtLabDate} onChange={(event) => updateForm('receivedAtLabDate', event.target.value)} /></Field>
        <Field label="Result released"><input type="date" value={form.resultReleasedDate} onChange={(event) => updateForm('resultReleasedDate', event.target.value)} /></Field>
        <Field label="Result date"><input type="date" value={form.resultDate} onChange={(event) => updateForm('resultDate', event.target.value)} /></Field>
        <Field label="Result copies/ml"><input type="number" value={form.viralLoadResult} onChange={(event) => updateForm('viralLoadResult', event.target.value)} /></Field>
        <Field label="VL status"><input value={vlStatus(form.viralLoadResult, settings)} readOnly /></Field>
        <Field label="EAC status"><select value={form.enhancedAdherenceCounseling} onChange={(event) => updateForm('enhancedAdherenceCounseling', event.target.value)}><option>Not needed</option><option>Started</option><option>Completed</option><option>Missed</option><option>Escalated</option></select></Field>
        <Field label="EAC sessions completed"><select value={form.eacSessionsCompleted} onChange={(event) => updateForm('eacSessionsCompleted', event.target.value)}><option>0</option><option>1</option><option>2</option><option>3</option></select></Field>
        <Field label="Next EAC appointment"><input type="date" value={form.nextEacDate} onChange={(event) => updateForm('nextEacDate', event.target.value)} /></Field>
        <Field label="Repeat VL date"><input type="date" value={form.repeatViralLoadDate} onChange={(event) => updateForm('repeatViralLoadDate', event.target.value)} /></Field>
        <Field label="Counselor"><input value={form.eacCounselor} onChange={(event) => updateForm('eacCounselor', event.target.value)} /></Field>
        <Field label="Case manager"><input value={form.caseManager} onChange={(event) => updateForm('caseManager', event.target.value)} /></Field>
        <Field label="Reminder method"><select value={form.reminderMethod} onChange={(event) => updateForm('reminderMethod', event.target.value)}><option>Phone call</option><option>SMS</option><option>CHW home visit</option><option>Clinic reminder</option></select></Field>
        <Field label="Adherence assessment" className="span-2"><textarea rows="3" value={form.adherenceAssessment} onChange={(event) => updateForm('adherenceAssessment', event.target.value)} placeholder="Barriers, refill history, side effects, disclosure, counselling plan" /></Field>
        <Field label="Notes" className="span-2"><textarea rows="3" value={form.notes} onChange={(event) => updateForm('notes', event.target.value)} /></Field>
      </form>
    );
  }

  function PatientProfile() {
    if (!selectedRow) return <aside className="patient-profile-panel"><p className="empty-state">Select a client to view the VL profile.</p></aside>;
    
    const decision = selectedRow.status === 'Suppressed'
      ? 'Patient virologically suppressed. Schedule routine VL in 12 months. Continue current regimen and counseling.'
      : selectedRow.status === 'Pending'
        ? 'Lab result pending. Monitor sample turnaround and follow-up with laboratory for results status.'
        : 'High viral load detected. Open Enhanced Adherence Counseling (EAC) workflow immediately. Schedule repeat VL. Review adherence barriers.';
    
    const isAlert = selectedRow.status !== 'Suppressed' && selectedRow.status !== 'Pending';
    
    return (
      <aside className="patient-profile-panel">
        {/* Sticky Patient Header */}
        <div className="profile-sticky-header" style={{ borderLeftColor: getStatusColor(selectedRow.status) }}>
          <div className="header-row">
            <div>
              <h3 className="patient-name">{selectedRow.fullName}</h3>
              <div className="patient-meta">
                <span className="badge">{selectedRow.artNumber}</span>
                <span className="demographics">{selectedRow.ageSex}</span>
              </div>
            </div>
            <StatusPill value={selectedRow.status} />
          </div>
          <div className="header-row">
            <small className="regimen-info">
              <strong>{selectedRow.regimen}</strong> • {selectedRow.regimenLine}
            </small>
          </div>
        </div>
        
        {/* Clinical Alert Banner */}
        <div className={`clinical-alert ${isAlert ? 'alert-danger' : 'alert-success'}`}>
          <div className="alert-decision">
            <strong>{selectedRow.status}</strong>
            <p>{decision}</p>
          </div>
        </div>
        
        {/* HIV Summary */}
        <div className="profile-section">
          <h4>HIV Summary</h4>
          <dl className="profile-details">
            <div>
              <dt>ART Start Date</dt>
              <dd>{formatDate(selectedRow.artStartDate)}</dd>
            </div>
            <div>
              <dt>Current Regimen</dt>
              <dd>{selectedRow.regimen || '-'}</dd>
            </div>
            <div>
              <dt>WHO Stage</dt>
              <dd>{selectedRow.whoStage || '-'}</dd>
            </div>
            <div>
              <dt>DSDM Group</dt>
              <dd>{selectedRow.dsdmGroup || '-'}</dd>
            </div>
            <div>
              <dt>Adherence Level</dt>
              <dd>{selectedRow.adherence || '-'}</dd>
            </div>
          </dl>
        </div>
        
        {/* Viral Load Timeline */}
        <div className="profile-section">
          <h4>Viral Load Timeline</h4>
          {selectedRecords.length > 0 ? (
            <TimelineView records={selectedRecords.slice(0, 5)} settings={settings} />
          ) : (
            <div className="empty-state">No previous VL results</div>
          )}
        </div>
        
        {/* Quick Actions */}
        <div className="profile-actions">
          <button 
            type="button" 
            className="action-btn primary"
            onClick={() => setActiveView('sample')}
          >
            <FlaskConical size={16} />
            Add VL Result
          </button>
          <button 
            type="button" 
            className="action-btn secondary"
            onClick={scheduleEac}
          >
            <CheckCircle2 size={16} />
            Schedule EAC
          </button>
          <button 
            type="button" 
            className="action-btn secondary"
            onClick={sendReminder}
          >
            <Bell size={16} />
            Send Reminder
          </button>
          <button 
            type="button" 
            className="action-btn secondary"
            onClick={() => window.print()}
          >
            <Printer size={16} />
            Print Request
          </button>
        </div>
      </aside>
    );
  }

  function DashboardView() {
    // Only look at active clients for dashboard metrics
    const activeRows = rows.filter((row) => {
      const s = String(row.programStatus || row.statusLabel || '').toLowerCase();
      return s !== 'exited' && s !== 'dead' && s !== 'lost';
    });

    const clientsWithResults = activeRows.filter(r => r.status !== 'Pending');
    // Calculate Rwanda MoH/RBC Key Indicators
    const suppressionRate = clientsWithResults.length > 0 
      ? Math.round((summary.suppressed / clientsWithResults.length) * 100) 
      : 0;
    
    const activePediatrics = activeRows.filter(r => r.isPediatric);
    const pediatricSuppression = activePediatrics.length > 0
      ? Math.round((activePediatrics.filter(r => r.status === 'Suppressed').length / activePediatrics.length) * 100)
      : 0;
    
    const pmtctLinkage = activeRows.filter(r => r.isPmtct).length;
    
    const metrics = [
      { 
        label: 'Total Active ART Clients',
        value: summary.activeArtClients,
        hint: 'All active ART patients',
        icon: Users,
        color: '#3b82f6'
      },
      { 
        label: 'Due for VL This Month',
        value: summary.dueForVl,
        hint: 'Requires immediate action',
        icon: AlertTriangle,
        color: '#f97316'
      },
      { 
        label: 'VL Suppression Rate',
        value: `${suppressionRate}%`,
        hint: `Programme target: >${settings.suppressionTarget}%`,
        icon: TrendingDown,
        color: '#22c55e'
      },
      { 
        label: 'Unsuppressed Clients',
        value: summary.unsuppressed,
        hint: 'Needs EAC intervention',
        icon: TrendingUp,
        color: '#ef4444'
      },
      { 
        label: 'Results Pending',
        value: summary.resultsPending,
        hint: 'Lab samples awaiting results',
        icon: Clock,
        color: '#8b5cf6'
      },
      { 
        label: 'Repeat VL Pending',
        value: summary.repeatPending,
        hint: 'Post-EAC repeat testing',
        icon: RefreshCcw,
        color: '#f59e0b'
      },
      {
        label: 'Pediatric/Adolescent (Suppressed)',
        value: `${pediatricSuppression}%`,
        hint: 'Vulnerable population priority',
        icon: Users,
        color: '#ec4899'
      },
      {
        label: 'PMTCT Clients',
        value: pmtctLinkage,
        hint: 'Pregnant/breastfeeding women',
        icon: Home,
        color: '#06b6d4'
      }
    ];
    
    // Smart clinical alerts
    const alerts = [];
    if (summary.missedVlAppointment > 10) {
      alerts.push({ type: 'danger', message: `${summary.missedVlAppointment} clients overdue for VL testing. Immediate follow-up required.` });
    }
    if (summary.resultsPending > 20) {
      alerts.push({ type: 'warning', message: `${summary.resultsPending} samples pending lab results. Check turnaround time.` });
    }
    if (suppressionRate < settings.suppressionTarget) {
      alerts.push({ type: 'warning', message: `Suppression rate (${suppressionRate}%) below the programme target. Enhanced counseling recommended.` });
    }
    
    return (
      <>
        {/* Smart Clinical Alerts */}
        {alerts.length > 0 && (
          <div className="alerts-section">
            {alerts.map((alert, idx) => (
              <SmartAlert 
                key={idx}
                type={alert.type}
                message={alert.message}
              />
            ))}
          </div>
        )}
        
        {/* Enhanced KPI Dashboard */}
        <div className="kpi-dashboard">
          {metrics.map(({ label, value, hint, icon: Icon, color }) => (
            <div key={label} className="kpi-card" style={{ borderTopColor: color }}>
              <div className="kpi-header">
                <div style={{ color }}>
                  <Icon size={24} />
                </div>
                <span className="kpi-label">{label}</span>
              </div>
              <div className="kpi-value" style={{ color }}>{value}</div>
              <p className="kpi-hint">{hint}</p>
            </div>
          ))}
        </div>
        
        {/* Analytics Grid */}
        <div className="analytics-grid" style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(320px, 1fr))', gap: '20px' }}>
          <MiniPieChart 
            title="VL Status Distribution" 
            data={countBy(activeRows, 'status')}
            hint="Rwanda HIV suppression indicators"
          />
          <MiniPieChart 
            title="Unsuppressed by Regimen Line" 
            data={countBy(activeRows.filter((row) => row.status !== 'Suppressed' && row.status !== 'Pending'), 'regimenLine')}
            hint="Treatment outcome analysis"
          />
          <MiniPieChart 
            title="Pediatric/Adolescent Outcomes" 
            data={countBy(activeRows.filter((row) => row.isPediatric || row.isAdolescent), 'status')}
            hint="Vulnerable population focus"
          />
          <MiniPieChart 
            title="Lab Turnaround Time" 
            data={{
              '0-7 days (Optimal)': activeRows.filter((row) => row.turnaroundDays !== null && row.turnaroundDays <= 7).length,
              [`8-${settings.labTurnaroundDays} days (Acceptable)`]: activeRows.filter((row) => row.turnaroundDays !== null && row.turnaroundDays > 7 && row.turnaroundDays <= settings.labTurnaroundDays).length,
              [`>${settings.labTurnaroundDays} days (Delayed)`]: activeRows.filter((row) => row.turnaroundDays !== null && row.turnaroundDays > settings.labTurnaroundDays).length
            }}
            hint="Lab efficiency monitoring"
          />
        </div>
        
        <PatientTable rows={viewRows.slice(0, 10)} title="Priority Patient Queue - Action Required" />
      </>
    );
  }

  function EacView() {
    const rowsNeedingEac = viewRows.filter((row) => row.eacStatus !== 'Not needed');
    return (
      <>
        <section className="panel">
          <div className="section-title">
            <div>
              <h2>Enhanced Adherence Counseling Tracker</h2>
              <span>Three-session EAC workflow, repeat VL scheduling, and escalation alerts</span>
            </div>
          </div>
          <div className="table-scroll">
            <table>
              <thead><tr><th>Client</th><th>EAC 1</th><th>EAC 2</th><th>EAC 3</th><th>Counselor</th><th>Outcome</th><th>Repeat VL</th></tr></thead>
              <tbody>
                {rowsNeedingEac.map((row) => {
                  const record = row.latestRecord || {};
                  return (
                    <tr key={row.id}>
                      <td><strong>{row.fullName}</strong><small>{row.artNumber}</small></td>
                      <td>{formatDate(record.eac1Date)} {row.eacSessions >= 1 && <StatusPill value="Suppressed" />}</td>
                      <td>{formatDate(record.eac2Date)} {row.eacSessions >= 2 && <StatusPill value="Suppressed" />}</td>
                      <td>{formatDate(record.eac3Date)} {row.eacSessions >= 3 && <StatusPill value="Suppressed" />}</td>
                      <td>{record.eacCounselor || '-'}</td>
                      <td>{record.eacOutcome || row.eacStatus}</td>
                      <td>{formatDate(row.repeatDate)}</td>
                    </tr>
                  );
                })}
                {rowsNeedingEac.length === 0 && <tr><td colSpan="7" className="empty-state">No EAC clients in the current view.</td></tr>}
              </tbody>
            </table>
          </div>
        </section>
        <ViralLoadForm />
      </>
    );
  }

  function LabTurnaroundView() {
    return (
      <>
        <section className="panel">
          <div className="section-title">
            <div>
              <h2>Sample Tracking Workflow</h2>
              <span>Collected, packed, sent, received, result released, and delayed samples</span>
            </div>
          </div>
          <div className="vl-pipeline">
            {SAMPLE_STAGES.map((stage) => (
              <div key={stage}>
                <strong>{stage}</strong>
                <span>{viewRows.filter((row) => row.sampleStatus === stage || (stage === 'Result released' && row.result !== '')).length}</span>
              </div>
            ))}
          </div>
        </section>
        <PatientTable rows={viewRows} title="Lab Turnaround Tracking" />
      </>
    );
  }

  function SettingsView() {
    return (
      <form className="panel form-grid vl-settings-form" onSubmit={saveSettings}>
        <div className="section-title span-2">
          <div>
            <h2>Viral Load Settings</h2>
            <span>Admin configurable thresholds, workflow intervals, lab turnaround, and reporting defaults</span>
          </div>
          {isAdmin ? (
            <button type="submit" disabled={settingsSaving}><Save size={16} />{settingsSaving ? 'Saving...' : 'Save settings'}</button>
          ) : (
            <div className="muted">Settings are read-only for non-admin users.</div>
          )}
        </div>
        <Field label="Suppression threshold (< copies/ml)">
          <input type="number" min="1" value={settingsForm.suppressionThreshold} onChange={(event) => updateSetting('suppressionThreshold', event.target.value)} disabled={!isAdmin} />
        </Field>
        <Field label="Critical high VL (>= copies/ml)">
          <input type="number" min="1" value={settingsForm.criticalHighThreshold} onChange={(event) => updateSetting('criticalHighThreshold', event.target.value)} disabled={!isAdmin} />
        </Field>
        <Field label="Routine VL interval (days)">
          <input type="number" min="1" value={settingsForm.routineIntervalDays} onChange={(event) => updateSetting('routineIntervalDays', event.target.value)} disabled={!isAdmin} />
        </Field>
        <Field label="Repeat VL interval after high result (days)">
          <input type="number" min="1" value={settingsForm.repeatIntervalDays} onChange={(event) => updateSetting('repeatIntervalDays', event.target.value)} disabled={!isAdmin} />
        </Field>
        <Field label="Delayed lab turnaround after (days)">
          <input type="number" min="1" value={settingsForm.labTurnaroundDays} onChange={(event) => updateSetting('labTurnaroundDays', event.target.value)} disabled={!isAdmin} />
        </Field>
        <Field label="VL suppression target (%)">
          <input type="number" min="1" max="100" value={settingsForm.suppressionTarget} onChange={(event) => updateSetting('suppressionTarget', event.target.value)} disabled={!isAdmin} />
        </Field>
        <Field label="Default lab">
          <input value={settingsForm.defaultLabName} onChange={(event) => updateSetting('defaultLabName', event.target.value)} disabled={!isAdmin} />
        </Field>
        <Field label="Default reminder method">
          <select value={settingsForm.defaultReminderMethod} onChange={(event) => updateSetting('defaultReminderMethod', event.target.value)} disabled={!isAdmin}>
            <option>Phone call</option>
            <option>SMS</option>
            <option>CHW home visit</option>
            <option>Clinic reminder</option>
          </select>
        </Field>
        <Field label="Auto-start EAC for high VL">
          <select value={settingsForm.autoScheduleEac ? 'true' : 'false'} onChange={(event) => updateSetting('autoScheduleEac', event.target.value === 'true')} disabled={!isAdmin}>
            <option value="true">Enabled</option>
            <option value="false">Disabled</option>
          </select>
        </Field>
        <Field label="Reporting outputs" className="span-2">
          <textarea rows="3" value={settingsForm.reportingOutputs} onChange={(event) => updateSetting('reportingOutputs', event.target.value)} disabled={!isAdmin} />
        </Field>
        <div className="span-2 vl-settings-actions">
          <button type="button" className="secondary-btn" onClick={() => setSettingsForm(DEFAULT_SETTINGS)} disabled={!isAdmin}>Restore Rwanda defaults</button>
          <button type="button" className="secondary-btn" onClick={() => setSettingsForm(settings)} disabled={!isAdmin}>Discard unsaved changes</button>
        </div>
      </form>
    );
  }

  function ActiveView() {
    if (activeView === 'dashboard') {
      return (
        <>
          <WaitingQueuePanel 
            queue={viralLoadQueue} 
            serviceName="Viral Load / Lab" 
            onServePatient={(id) => {
              chooseClient(id);
              setActiveView('sample');
            }} 
          />
          <DashboardView />
        </>
      );
    }
    if (activeView === 'sample') return <><ViralLoadForm /><PatientTable rows={viewRows} title="Sample Collection Queue" /></>;
    if (activeView === 'eac') return <EacView />;
    if (activeView === 'analytics') return <DashboardView />;
    if (activeView === 'turnaround') return <LabTurnaroundView />;
    if (activeView === 'settings') return <SettingsView />;
    const titles = {
      due: 'Clients Due for Viral Load',
      pending: 'Pending Viral Load Results',
      unsuppressed: 'Unsuppressed Clients',
      repeat: 'Repeat Viral Load Queue',
      pediatric: 'Pediatric and Adolescent VL Monitoring',
      pmtct: 'PMTCT Viral Load Follow-up'
    };
    return <PatientTable rows={viewRows} title={titles[activeView] || 'Smart Patient Viral Load List'} />;
  }

  return (
    <div className="vl-page stack">
      {message && <div className="success">{message}</div>}
      {error && <div className="alert">{error}</div>}
      <div className="vl-toolbar">
        <button type="button" className="secondary-btn" onClick={loadViralLoads}><RefreshCcw size={16} />{loading ? 'Refreshing...' : 'Refresh'}</button>
      </div>
      <div className="vl-menu" role="tablist" aria-label="Viral Load Monitoring menu">
        {VIEWS.map(([key, label, Icon]) => {
          const color = TAB_COLORS[key] || '#d1d5db';
          const active = activeView === key;
          const style = active ? { borderLeft: `4px solid ${color}`, background: hexToRgba(color, 0.08) } : { borderLeft: '4px solid transparent' };
          return (
            <button
              key={key}
              type="button"
              role="tab"
              aria-selected={active}
              className={active ? 'active' : ''}
              onClick={() => setActiveView(key)}
              style={style}
            >
              <Icon size={16} style={{ color }} />
              {label}
            </button>
          );
        })}
      </div>
      <div className="vl-layout">
        <main className="vl-main">
          <ActiveView />
        </main>
        <PatientProfile />
      </div>
    </div>
  );
}

