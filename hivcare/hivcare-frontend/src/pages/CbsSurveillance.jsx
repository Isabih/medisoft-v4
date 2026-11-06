import { useEffect, useMemo, useState } from 'react';
import {
  Activity,
  AlertCircle,
  AlertTriangle,
  BarChart3,
  Bell,
  CalendarDays,
  CheckCircle2,
  ClipboardList,
  Eye,
  FileBarChart,
  History,
  Home,
  MessageSquare,
  Phone,
  RefreshCcw,
  Save,
  Settings,
  ShieldAlert,
  TrendingDown,
  TrendingUp,
  Users,
  Zap
} from 'lucide-react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';
import { Histogram, HorizontalBars, MetricGauge, PieChart } from '../components/SmartCharts.jsx';
import WaitingQueuePanel from '../components/WaitingQueuePanel.jsx';

const today = new Date().toISOString().slice(0, 10);

const DEFAULT_SETTINGS = {
  reportingStartDate: `${today.slice(0, 7)}-01`,
  reportingEndDate: today,
  linkageWindowDays: 7,
  iitWarningDays: 7,
  ltfuDays: 30,
  suppressionThreshold: 1000,
  clusterThreshold: 3,
  defaultFacility: 'Kinyinya HC',
  enableClusterAlerts: true
};

const DEFAULT_FORM = {
  clientId: '',
  recordDate: today,
  status: 'Draft',
  caseId: '',
  caseType: 'Newly diagnosed',
  testingPoint: 'OPD',
  testingModality: 'PITC',
  facility: '',
  district: '',
  diagnosisDate: today,
  pregnancyStatus: '',
  initialCd4: '',
  initialViralLoad: '',
  linkageStatus: 'Pending linkage',
  artStartDate: '',
  iitOutcome: '',
  riskClassification: 'Medium',
  investigationStatus: 'Case detected',
  intervention: '',
  nextFollowUpDate: '',
  contactsElicited: '',
  contactsTested: '',
  contactsPositive: '',
  contactsLinked: '',
  transferType: '',
  transferFacility: '',
  transferOutcome: '',
  mortalityDate: '',
  causeOfDeath: '',
  deathSource: '',
  notes: '',
  contacts: []
};

const CONTACT_DRAFT = {
  relationship: '',
  tested: 'No',
  result: 'Pending',
  linked: 'No',
  notes: ''
};

const CBS_VIEWS = [
  ['dashboard', 'CBS Dashboard', Activity],
  ['new', 'New HIV Cases', Zap],
  ['linkage', 'Linkage to Care', CheckCircle2],
  ['art', 'ART Initiation Tracking', CalendarDays],
  ['iit', 'Interrupted Treatment (IIT)', AlertTriangle],
  ['vl', 'Viral Suppression Surveillance', TrendingDown],
  ['mortality', 'Mortality Surveillance', AlertCircle],
  ['transfer', 'Transfer Tracking', RefreshCcw],
  ['motherBaby', 'Mother-Baby Pair Surveillance', Home],
  ['pediatric', 'Pediatric HIV Surveillance', Users],
  ['cluster', 'Cluster Detection', BarChart3],
  ['investigation', 'Case Investigation', Eye],
  ['contact', 'Contact Tracing', Phone],
  ['quality', 'Data Quality Center', ClipboardList],
  ['reporting', 'National Reporting', FileBarChart],
  ['settings', 'Settings', Settings]
];

const VIEW_COLORS = {
  dashboard: '#0f172a',
  new: '#0f766e',
  linkage: '#16a34a',
  art: '#2563eb',
  iit: '#f97316',
  vl: '#2C7BE5',
  mortality: '#991b1b',
  transfer: '#6366f1',
  motherBaby: '#0891b2',
  pediatric: '#be185d',
  cluster: '#D97706',
  investigation: '#7c3aed',
  contact: '#0284c7',
  quality: '#6B7280',
  reporting: '#28A745',
  settings: '#6b7280'
};

function hexToRgba(hex, alpha = 0.08) {
  const h = hex.replace('#', '');
  const r = parseInt(h.substring(0, 2), 16);
  const g = parseInt(h.substring(2, 4), 16);
  const b = parseInt(h.substring(4, 6), 16);
  return `rgba(${r}, ${g}, ${b}, ${alpha})`;
}

function toDate(value) {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(String(value || ''))) return null;
  const [year, month, day] = value.split('-').map(Number);
  return new Date(Date.UTC(year, month - 1, day));
}

function formatDate(value) {
  const date = toDate(value);
  if (!date) return '-';
  return new Intl.DateTimeFormat('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }).format(date);
}

function daysBetween(start, end = today) {
  const startDate = toDate(start);
  const endDate = toDate(end);
  if (!startDate || !endDate) return null;
  return Math.floor((endDate - startDate) / 86400000);
}

function inPeriod(value, start, end) {
  if (!value) return false;
  return (!start || value >= start) && (!end || value <= end);
}

function monthKey(value) {
  return String(value || '').slice(0, 7);
}

function monthLabel(key) {
  const date = toDate(`${key}-01`);
  if (!date) return key || '-';
  return new Intl.DateTimeFormat('en-GB', { month: 'short' }).format(date);
}

function recentMonthKeys(count = 6) {
  const date = toDate(`${today.slice(0, 7)}-01`);
  return Array.from({ length: count }, (_, index) => {
    const next = new Date(date);
    next.setUTCMonth(date.getUTCMonth() - (count - index - 1));
    return next.toISOString().slice(0, 7);
  });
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

function numberValue(value) {
  const parsed = Number(String(value ?? '').trim());
  return Number.isFinite(parsed) ? parsed : null;
}

function viralCategory(value, settings = DEFAULT_SETTINGS) {
  const result = numberValue(value);
  if (result === null) return 'Pending';
  if (result < 50) return 'Fully suppressed';
  if (result < Number(settings.suppressionThreshold || 1000)) return 'Suppressed';
  return 'Unsuppressed';
}

function statusTone(status) {
  if (['Linked within 7 days', 'Good', 'Suppressed', 'Fully suppressed', 'Low', 'Complete'].includes(status)) return 'success';
  if (['Delayed linkage', 'Medium', 'IIT risk', 'Pending'].includes(status)) return 'warning';
  if (['Not linked', 'Critical', 'Unsuppressed', 'High', 'LTFU risk', 'Death reported'].includes(status)) return 'danger';
  return 'muted';
}

function StatusPill({ value }) {
  return <span className={`vl-pill ${statusTone(value)}`}>{value || '-'}</span>;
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

function countBy(rows, getter, fallback = 'Unknown') {
  return rows.reduce((counts, row) => {
    const label = typeof getter === 'function' ? getter(row) : row[getter];
    const key = label || fallback;
    counts[key] = (counts[key] || 0) + 1;
    return counts;
  }, {});
}

function percent(value, total) {
  return total > 0 ? Math.round((value / total) * 100) : 0;
}

function clientLabel(client) {
  if (!client) return '';
  return `${client.fullName || 'Unnamed client'} - ${client.patientId || client.code || client.id}`;
}

function generatedCaseId(client = {}, rows = []) {
  const district = String(client.district || 'KGL').slice(0, 3).toUpperCase();
  const facility = String(client.facility || 'KNY').replace(/[^a-z0-9]/gi, '').slice(0, 3).toUpperCase() || 'KNY';
  const sequence = String(rows.length + 145).padStart(6, '0');
  return `RWA-${district}-${facility}-${today.slice(0, 4)}-${sequence}`;
}

function Field({ label, children, className = '' }) {
  return <label className={className}>{label}{children}</label>;
}

function TrendLinePanel({ title, subtitle, data = [], emptyLabel = 'No trend data yet' }) {
  const max = Math.max(1, ...data.map((item) => Number(item.value || 0)));
  const width = 320;
  const height = 160;
  const pad = 24;
  const points = data.map((item, index) => {
    const x = data.length === 1 ? width / 2 : pad + (index * (width - pad * 2)) / (data.length - 1);
    const y = height - pad - (Number(item.value || 0) / max) * (height - pad * 2);
    return { ...item, x, y };
  });
  const polyline = points.map((point) => `${point.x},${point.y}`).join(' ');

  return (
    <section className="chart-card cbs-line-card">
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
            <polyline points={polyline} />
            {points.map((point) => (
              <g key={point.label}>
                <circle cx={point.x} cy={point.y} r="4" />
                <text x={point.x} y={point.y - 9} textAnchor="middle">{point.value}</text>
              </g>
            ))}
          </svg>
          <div className="cbs-line-labels">
            {points.map((point) => <span key={point.label}>{point.label}</span>)}
          </div>
        </>
      ) : <p className="empty-state">{emptyLabel}</p>}
    </section>
  );
}

function normalizeSettings(value = {}) {
  const merged = { ...DEFAULT_SETTINGS, ...(value || {}) };
  return {
    ...merged,
    linkageWindowDays: Number(merged.linkageWindowDays) || DEFAULT_SETTINGS.linkageWindowDays,
    iitWarningDays: Number(merged.iitWarningDays) || DEFAULT_SETTINGS.iitWarningDays,
    ltfuDays: Number(merged.ltfuDays) || DEFAULT_SETTINGS.ltfuDays,
    suppressionThreshold: Number(merged.suppressionThreshold) || DEFAULT_SETTINGS.suppressionThreshold,
    clusterThreshold: Number(merged.clusterThreshold) || DEFAULT_SETTINGS.clusterThreshold,
    enableClusterAlerts: merged.enableClusterAlerts === true || merged.enableClusterAlerts === 'true'
  };
}

export default function CbsSurveillance({ clients = [], onSaved, waitingQueue = [] }) {
  const [activeView, setActiveView] = useState('dashboard');
  
  const cbsQueue = useMemo(() => {
    return (waitingQueue || []).filter((item) =>
      item.service === 'Case-Based Surveillance' || item.service === 'Case-based Surveillance'
    );
  }, [waitingQueue]);
  const [records, setRecords] = useState([]);
  const [selectedClientId, setSelectedClientId] = useState('');
  const [editingId, setEditingId] = useState('');
  const [form, setForm] = useState(DEFAULT_FORM);
  const [contactDraft, setContactDraft] = useState(CONTACT_DRAFT);
  const [settings, setSettings] = useState(() => {
    try {
      return normalizeSettings(JSON.parse(localStorage.getItem('medisoft.cbs.settings') || '{}'));
    } catch {
      return DEFAULT_SETTINGS;
    }
  });
  const [settingsForm, setSettingsForm] = useState(settings);
  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');

  async function loadRecords() {
    setLoading(true);
    setError('');
    try {
      const data = await axiosClient.get('', apiRoute('workflows', { type: 'hiv-cbs' }));
      setRecords(data.records || []);
    } catch (err) {
      setError(err.message || 'Unable to load CBS records.');
      setRecords([]);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    loadRecords();
  }, []);

  const latestByClient = useMemo(() => {
    const map = new Map();
    [...records]
      .sort((a, b) => String(b.updatedAt || b.recordDate || '').localeCompare(String(a.updatedAt || a.recordDate || '')))
      .forEach((record) => {
        if (record.clientId && !map.has(record.clientId)) map.set(record.clientId, record);
      });
    return map;
  }, [records]);

  const rows = useMemo(() => clients.filter(c => String(c.status || 'active').toLowerCase() === 'active').map((client) => {
    const record = latestByClient.get(client.id) || {};
    const data = record.data || {};
    const diagnosisDate = data.diagnosisDate || client.diagnosisDate || '';
    const artStartDate = data.artStartDate || client.artStartDate || '';
    const linkageDelay = artStartDate ? daysBetween(diagnosisDate, artStartDate) : daysBetween(diagnosisDate, today);
    let linkageStatus = data.linkageStatus || 'Pending';
    if (diagnosisDate) {
      if (artStartDate && linkageDelay <= settings.linkageWindowDays) linkageStatus = 'Linked within 7 days';
      else if (artStartDate) linkageStatus = 'Delayed linkage';
      else if (linkageDelay !== null && linkageDelay > settings.linkageWindowDays) linkageStatus = 'Not linked';
      else linkageStatus = 'Pending';
    }

    const appointmentDelay = daysBetween(client.nextAppointmentDate, today);
    let iitStatus = data.iitOutcome || 'Retained';
    if (appointmentDelay !== null && appointmentDelay > settings.ltfuDays) iitStatus = 'LTFU risk';
    else if (appointmentDelay !== null && appointmentDelay > settings.iitWarningDays) iitStatus = 'IIT risk';

    const vlStatus = viralCategory(client.lastViralLoad, settings);
    const isAdolescent = Number(client.age) >= 10 && Number(client.age) <= 19;
    const riskScore = [
      String(client.adherence || '').toLowerCase().includes('poor') || String(client.adherence || '').toLowerCase().includes('fair'),
      vlStatus === 'Unsuppressed',
      isAdolescent,
      iitStatus !== 'Retained',
      linkageStatus === 'Not linked' || linkageStatus === 'Delayed linkage'
    ].filter(Boolean).length;
    const riskClassification = data.riskClassification || (riskScore >= 3 ? 'High' : riskScore >= 1 ? 'Medium' : 'Low');

    return {
      ...client,
      record,
      data,
      artNumber: client.patientId || client.code || client.id,
      ageSex: `${client.age ?? 'N/A'}/${client.sex || '-'}`,
      caseId: data.caseId || '',
      caseType: data.caseType || (diagnosisDate ? 'Known positive' : 'Not recorded'),
      testingPoint: data.testingPoint || client.entryPoint || 'Not recorded',
      testingModality: data.testingModality || 'Not recorded',
      diagnosisDate,
      artStartDate,
      linkageDelay,
      linkageStatus,
      iitStatus,
      vlStatus,
      riskClassification,
      riskScore,
      isPmtct: isPmtctClient({ ...client, pregnancyStatus: data.pregnancyStatus || client.pregnancyStatus }),
      isPediatric: Number(client.age) < 15,
      ageBand: ageGroup(client.age),
      contactsElicited: Number(data.contactsElicited || (data.contacts || []).length || 0),
      contactsTested: Number(data.contactsTested || (data.contacts || []).filter((contact) => contact.tested === 'Yes').length || 0),
      contactsPositive: Number(data.contactsPositive || (data.contacts || []).filter((contact) => contact.result === 'Positive').length || 0),
      contactsLinked: Number(data.contactsLinked || (data.contacts || []).filter((contact) => contact.linked === 'Yes').length || 0),
      mortalityDate: data.mortalityDate || client.deathDate || '',
      transferType: data.transferType || '',
      transferOutcome: data.transferOutcome || client.exitReason || ''
    };
  }), [clients, latestByClient, settings]);

  useEffect(() => {
    if (!selectedClientId && rows[0]?.id) {
      chooseClient(rows[0].id);
    }
  }, [rows, selectedClientId]);

  const selectedRow = rows.find((row) => row.id === selectedClientId) || rows[0] || null;

  const periodRows = useMemo(() => rows.filter((row) => inPeriod(row.diagnosisDate, settings.reportingStartDate, settings.reportingEndDate)), [rows, settings]);
  const activeArtRows = rows.filter((row) => row.artStartDate && row.status !== 'exited');
  const linkedRows = periodRows.filter((row) => row.artStartDate);
  const delayedRows = periodRows.filter((row) => row.linkageStatus === 'Delayed linkage' || row.linkageStatus === 'Not linked');
  const iitRows = rows.filter((row) => row.iitStatus !== 'Retained');
  const unsuppressedRows = rows.filter((row) => row.vlStatus === 'Unsuppressed');
  const motherBabyRows = rows.filter((row) => row.isPmtct);
  const deathRows = rows.filter((row) => row.mortalityDate || String(row.transferOutcome || '').toLowerCase().includes('died') || row.status === 'exited' && String(row.exitReason || '').toLowerCase().includes('died'));

  const quality = useMemo(() => {
    const seen = new Map();
    let duplicates = 0;
    rows.forEach((row) => {
      const key = row.nationalId || row.artNumber;
      if (!key) return;
      duplicates += seen.has(key) ? 1 : 0;
      seen.set(key, true);
    });
    const missingArtDates = rows.filter((row) => row.diagnosisDate && !row.artStartDate).length;
    const missingVl = activeArtRows.filter((row) => !row.lastViralLoad && row.lastViralLoad !== 0).length;
    const missingOutcomes = rows.filter((row) => row.transferType && !row.transferOutcome).length;
    const missingAge = rows.filter((row) => row.age === null || row.age === undefined || row.age === '').length;
    const issueCount = duplicates + missingArtDates + missingVl + missingOutcomes + missingAge;
    const score = Math.max(0, 100 - issueCount * 8);
    return { duplicates, missingArtDates, missingVl, missingOutcomes, missingAge, score };
  }, [activeArtRows, rows]);

  const trends = useMemo(() => {
    const months = recentMonthKeys(6);
    return {
      newCases: Object.fromEntries(months.map((key) => [monthLabel(key), rows.filter((row) => monthKey(row.diagnosisDate) === key).length])),
      suppression: months.map((key) => {
        const monthRows = rows.filter((row) => row.lastViralLoadDate && monthKey(row.lastViralLoadDate) <= key && row.lastViralLoad !== '' && row.lastViralLoad !== null && row.lastViralLoad !== undefined);
        const suppressed = monthRows.filter((row) => row.vlStatus === 'Suppressed' || row.vlStatus === 'Fully suppressed').length;
        return { label: monthLabel(key), value: percent(suppressed, monthRows.length) };
      }),
      iit: Object.fromEntries(months.map((key) => [monthLabel(key), rows.filter((row) => monthKey(row.nextAppointmentDate) === key && row.iitStatus !== 'Retained').length]))
    };
  }, [rows]);

  function chooseClient(clientId) {
    const client = clients.find((item) => item.id === clientId);
    setSelectedClientId(clientId);
    setForm((current) => ({
      ...current,
      clientId,
      caseId: current.caseId || generatedCaseId(client, rows),
      facility: client?.facility || current.facility || settings.defaultFacility,
      district: client?.district || current.district,
      diagnosisDate: client?.diagnosisDate || current.diagnosisDate,
      pregnancyStatus: client?.pregnancyStatus || current.pregnancyStatus,
      artStartDate: client?.artStartDate || current.artStartDate,
      initialViralLoad: client?.lastViralLoad || current.initialViralLoad
    }));
  }

  function editRecord(record) {
    const recordClient = clients.find((client) => client.id === record.clientId);
    const data = record.data || {};
    setEditingId(record.id);
    setSelectedClientId(record.clientId || '');
    setForm({
      ...DEFAULT_FORM,
      ...data,
      clientId: record.clientId || data.clientId || '',
      recordDate: record.recordDate || data.recordDate || today,
      status: record.status || data.status || 'Draft'
    });
    if (recordClient && !data.caseId) {
      setForm((current) => ({ ...current, caseId: generatedCaseId(recordClient, rows) }));
    }
    setMessage('');
    setError('');
  }

  function newRecord() {
    const client = selectedRow || rows[0];
    setEditingId('');
    setForm({
      ...DEFAULT_FORM,
      clientId: client?.id || '',
      caseId: client ? generatedCaseId(client, rows) : '',
      facility: client?.facility || settings.defaultFacility,
      district: client?.district || '',
      diagnosisDate: client?.diagnosisDate || today,
      pregnancyStatus: client?.pregnancyStatus || '',
      artStartDate: client?.artStartDate || '',
      initialViralLoad: client?.lastViralLoad || ''
    });
    setContactDraft(CONTACT_DRAFT);
    setMessage('');
    setError('');
  }

  function updateForm(key, value) {
    setMessage('');
    setError('');
    if (key === 'clientId') {
      const client = clients.find((item) => item.id === value);
      setSelectedClientId(value);
      setForm((current) => ({
        ...current,
        clientId: value,
        caseId: current.caseId || generatedCaseId(client, rows),
        facility: client?.facility || current.facility || settings.defaultFacility,
        district: client?.district || current.district,
        diagnosisDate: client?.diagnosisDate || current.diagnosisDate,
        pregnancyStatus: client?.pregnancyStatus || current.pregnancyStatus,
        artStartDate: client?.artStartDate || current.artStartDate,
        initialViralLoad: client?.lastViralLoad || current.initialViralLoad
      }));
      return;
    }
    setForm((current) => {
      const next = { ...current, [key]: value };
      if (key === 'diagnosisDate' || key === 'artStartDate') {
        const delay = daysBetween(key === 'diagnosisDate' ? value : next.diagnosisDate, key === 'artStartDate' ? value : next.artStartDate);
        if (next.artStartDate && delay !== null && delay <= settings.linkageWindowDays) next.linkageStatus = 'Linked within 7 days';
        else if (next.artStartDate) next.linkageStatus = 'Delayed linkage';
      }
      return next;
    });
  }

  function addContact() {
    const hasValue = Object.values(contactDraft).some((value) => String(value || '').trim() !== '');
    if (!hasValue) return;
    setForm((current) => {
      const contacts = [...(current.contacts || []), contactDraft];
      return {
        ...current,
        contacts,
        contactsElicited: String(contacts.length),
        contactsTested: String(contacts.filter((contact) => contact.tested === 'Yes').length),
        contactsPositive: String(contacts.filter((contact) => contact.result === 'Positive').length),
        contactsLinked: String(contacts.filter((contact) => contact.linked === 'Yes').length)
      };
    });
    setContactDraft(CONTACT_DRAFT);
  }

  function removeContact(index) {
    setForm((current) => {
      const contacts = (current.contacts || []).filter((_, rowIndex) => rowIndex !== index);
      return { ...current, contacts, contactsElicited: String(contacts.length) };
    });
  }

  async function saveRecord(event) {
    event.preventDefault();
    if (!form.clientId) {
      setError('Client is required.');
      return;
    }
    setSaving(true);
    setMessage('');
    setError('');
    try {
      const selectedClient = clients.find((client) => client.id === form.clientId);
      const payload = {
        id: editingId,
        type: 'hiv-cbs',
        clientId: form.clientId,
        recordDate: form.recordDate || today,
        status: form.status || 'Draft',
        patientName: selectedClient?.fullName || '',
        summary: [form.caseType, form.linkageStatus, form.riskClassification].filter(Boolean).join(' | '),
        data: {
          ...form,
          caseId: form.caseId || generatedCaseId(selectedClient, rows)
        }
      };
      const data = await axiosClient.post('', payload, apiRoute('workflows'));
      setEditingId(data.record?.id || '');
      setMessage(data.message || 'CBS record saved.');
      await loadRecords();
      await onSaved?.();
    } catch (err) {
      setError(err.message || 'Failed to save CBS record.');
    } finally {
      setSaving(false);
    }
  }

  function saveSettings(event) {
    event.preventDefault();
    const next = normalizeSettings(settingsForm);
    localStorage.setItem('medisoft.cbs.settings', JSON.stringify(next));
    setSettings(next);
    setSettingsForm(next);
    setMessage('CBS settings saved.');
  }

  const summary = {
    newlyDiagnosed: periodRows.length,
    linkedToArt: linkedRows.length,
    delayedLinkage: delayedRows.length,
    iitClients: iitRows.length,
    reengaged: records.filter((record) => ['Re-engaged', 'Returned to care'].includes(record.data?.iitOutcome)).length,
    unsuppressed: unsuppressedRows.length,
    motherBabyPairs: motherBabyRows.length,
    deaths: deathRows.length
  };

  const viewRows = useMemo(() => {
    switch (activeView) {
      case 'new':
        return periodRows;
      case 'linkage':
      case 'art':
        return rows.filter((row) => row.diagnosisDate);
      case 'iit':
        return iitRows;
      case 'vl':
        return rows.filter((row) => row.lastViralLoad !== '' && row.lastViralLoad !== null && row.lastViralLoad !== undefined);
      case 'mortality':
        return deathRows;
      case 'transfer':
        return rows.filter((row) => row.transferType || String(row.transferOutcome || '').toLowerCase().includes('transfer'));
      case 'motherBaby':
        return motherBabyRows;
      case 'pediatric':
        return rows.filter((row) => row.isPediatric || Number(row.age) <= 19);
      default:
        return rows;
    }
  }, [activeView, deathRows, iitRows, motherBabyRows, periodRows, rows]);

  function CbsKpis() {
    const cards = [
      ['Newly Diagnosed HIV+', summary.newlyDiagnosed, 'Current reporting period', Zap, '#0f766e'],
      ['Linked to ART', summary.linkedToArt, 'Successfully enrolled', CheckCircle2, '#16a34a'],
      ['Delayed Linkage', summary.delayedLinkage, 'Not started within target window', AlertTriangle, '#f97316'],
      ['IIT Clients', summary.iitClients, 'Interrupted treatment risk', AlertCircle, '#dc2626'],
      ['Re-engaged Clients', summary.reengaged, 'Returned to care', RefreshCcw, '#2563eb'],
      ['Unsuppressed VL', summary.unsuppressed, 'High-risk cases', TrendingUp, '#2C7BE5'],
      ['Mother-Baby Pairs', summary.motherBabyPairs, 'PMTCT surveillance', Home, '#0891b2'],
      ['Deaths Reported', summary.deaths, 'Mortality surveillance', Activity, '#991b1b']
    ];
    return (
      <div className="kpi-dashboard">
        {cards.map(([label, value, hint, Icon, color]) => (
          <div className="kpi-card" style={{ borderTopColor: color }} key={label}>
            <div className="kpi-header">
              <div style={{ color }}><Icon size={24} /></div>
              <span className="kpi-label">{label}</span>
            </div>
            <div className="kpi-value" style={{ color }}>{value}</div>
            <p className="kpi-hint">{hint}</p>
          </div>
        ))}
      </div>
    );
  }

  function Alerts() {
    const alerts = [
      summary.delayedLinkage > 0 && ['warning', `${summary.delayedLinkage} newly diagnosed clients need linkage follow-up.`],
      summary.iitClients > 0 && ['danger', `${summary.iitClients} clients have IIT or LTFU risk signals.`],
      summary.unsuppressed > 0 && ['danger', `${summary.unsuppressed} clients are unsuppressed and need intensified monitoring.`],
      quality.score < 90 && ['warning', `CBS data quality score is ${quality.score}%. Review missing or duplicate fields.`]
    ].filter(Boolean);

    return alerts.length ? (
      <div className="alerts-section">
        {alerts.map(([type, text]) => (
          <div className={`smart-alert alert-${type}`} key={text}>
            <div className="alert-icon">{type === 'danger' ? <AlertTriangle size={16} /> : <Bell size={16} />}</div>
            <div className="alert-content"><p>{text}</p></div>
          </div>
        ))}
      </div>
    ) : (
      <div className="smart-alert alert-success">
        <div className="alert-icon"><CheckCircle2 size={16} /></div>
        <div className="alert-content"><p>No immediate CBS surveillance alerts in the current dataset.</p></div>
      </div>
    );
  }

  function DashboardView() {
    return (
      <>
        <Alerts />
        <CbsKpis />
        <div className="analytics-grid">
          <PieChart title="Linkage Status" subtitle="HIV positive to ART enrollment" data={countBy(rows.filter((row) => row.diagnosisDate), 'linkageStatus')} />
          <Histogram title="New HIV Trends" subtitle="Current six-month case detection" data={trends.newCases} />
          <TrendLinePanel title="Viral Suppression Trend" subtitle="Percent suppressed among clients with VL result" data={trends.suppression} />
          <HorizontalBars title="IIT Risk Detection" subtitle="Predictive risk scoring" data={countBy(rows, 'riskClassification')} />
        </div>
        <CaseTable rows={viewRows.slice(0, 12)} title="Priority Surveillance Queue" />
      </>
    );
  }

  function ContactEditor() {
    return (
      <section className="child-table span-2">
        <div className="section-title"><h3>Contact Tracing</h3><span>{(form.contacts || []).length} contacts</span></div>
        <div className="table-scroll">
          <table>
            <thead><tr><th>Relationship</th><th>Tested</th><th>HIV Result</th><th>Linked</th><th>Notes</th><th aria-label="Actions" /></tr></thead>
            <tbody>
              {(form.contacts || []).map((contact, index) => (
                <tr key={`${contact.relationship}-${index}`}>
                  <td>{contact.relationship || '-'}</td>
                  <td>{contact.tested || '-'}</td>
                  <td>{contact.result || '-'}</td>
                  <td>{contact.linked || '-'}</td>
                  <td>{contact.notes || '-'}</td>
                  <td><button type="button" className="secondary-btn" onClick={() => removeContact(index)}>Remove</button></td>
                </tr>
              ))}
              <tr>
                <td><input value={contactDraft.relationship} onChange={(event) => setContactDraft((current) => ({ ...current, relationship: event.target.value }))} placeholder="Partner, child, household" /></td>
                <td><select value={contactDraft.tested} onChange={(event) => setContactDraft((current) => ({ ...current, tested: event.target.value }))}><option>No</option><option>Yes</option></select></td>
                <td><select value={contactDraft.result} onChange={(event) => setContactDraft((current) => ({ ...current, result: event.target.value }))}><option>Pending</option><option>Negative</option><option>Positive</option><option>Indeterminate</option></select></td>
                <td><select value={contactDraft.linked} onChange={(event) => setContactDraft((current) => ({ ...current, linked: event.target.value }))}><option>No</option><option>Yes</option><option>Not applicable</option></select></td>
                <td><input value={contactDraft.notes} onChange={(event) => setContactDraft((current) => ({ ...current, notes: event.target.value }))} /></td>
                <td><button type="button" className="secondary-btn" onClick={addContact}>Add</button></td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    );
  }

  function CbsCaseForm({ title = 'CBS Case Record' }) {
    return (
      <form className="panel form-grid cbs-case-form" onSubmit={saveRecord}>
        <div className="section-title span-2">
          <div>
            <h2>{title}</h2>
            <span>Case detection, linkage, investigation, contact tracing, transfer, mortality, and follow-up</span>
          </div>
          <div className="cbs-form-actions">
            <button type="button" className="secondary-btn" onClick={newRecord}>New</button>
            <button type="submit" disabled={saving}><Save size={16} />{saving ? 'Saving...' : 'Save CBS record'}</button>
          </div>
        </div>

        {cbsQueue.length > 0 && (
          <WaitingQueuePanel 
            queue={cbsQueue} 
            serviceName="CBS / Index Testing" 
            onServePatient={(id) => updateForm('clientId', id)} 
          />
        )}

        <Field label="Client"><select value={form.clientId} onChange={(event) => updateForm('clientId', event.target.value)}><option value="">Select client</option>{clients.map((client) => <option key={client.id} value={client.id}>{clientLabel(client)}</option>)}</select></Field>
        <Field label="Case ID"><input value={form.caseId} onChange={(event) => updateForm('caseId', event.target.value)} /></Field>
        <Field label="Record date"><input type="date" value={form.recordDate} onChange={(event) => updateForm('recordDate', event.target.value)} /></Field>
        <Field label="Status"><select value={form.status} onChange={(event) => updateForm('status', event.target.value)}><option>Draft</option><option>Submitted</option><option>Completed</option><option>Cancelled</option></select></Field>
        <Field label="Case type"><select value={form.caseType} onChange={(event) => updateForm('caseType', event.target.value)}><option>Newly diagnosed</option><option>Known positive</option><option>Partner notification</option><option>Pediatric HIV case</option><option>PMTCT case</option></select></Field>
        <Field label="Diagnosis / HIV test date"><input type="date" value={form.diagnosisDate} onChange={(event) => updateForm('diagnosisDate', event.target.value)} /></Field>
        <Field label="Testing point"><select value={form.testingPoint} onChange={(event) => updateForm('testingPoint', event.target.value)}><option>OPD</option><option>ANC</option><option>TB</option><option>VCT</option><option>Index testing</option><option>Community</option></select></Field>
        <Field label="Testing modality"><select value={form.testingModality} onChange={(event) => updateForm('testingModality', event.target.value)}><option>PITC</option><option>VCT</option><option>Index</option><option>ANC/PMTCT</option><option>TB clinic</option><option>Community outreach</option></select></Field>
        <Field label="Facility / Health center"><input value={form.facility} onChange={(event) => updateForm('facility', event.target.value)} /></Field>
        <Field label="District"><input value={form.district} onChange={(event) => updateForm('district', event.target.value)} /></Field>
        <Field label="Pregnancy status"><input value={form.pregnancyStatus} onChange={(event) => updateForm('pregnancyStatus', event.target.value)} /></Field>
        <Field label="Initial CD4"><input type="number" value={form.initialCd4} onChange={(event) => updateForm('initialCd4', event.target.value)} /></Field>
        <Field label="Initial VL"><input type="number" value={form.initialViralLoad} onChange={(event) => updateForm('initialViralLoad', event.target.value)} /></Field>
        <Field label="Linkage status"><select value={form.linkageStatus} onChange={(event) => updateForm('linkageStatus', event.target.value)}><option>Pending linkage</option><option>Linked within 7 days</option><option>Delayed linkage</option><option>Not linked</option></select></Field>
        <Field label="ART start date"><input type="date" value={form.artStartDate} onChange={(event) => updateForm('artStartDate', event.target.value)} /></Field>
        <Field label="IIT / Re-engagement outcome"><select value={form.iitOutcome} onChange={(event) => updateForm('iitOutcome', event.target.value)}><option value="">Select</option><option>Retained</option><option>IIT risk</option><option>LTFU risk</option><option>Re-engaged</option><option>Returned to care</option></select></Field>
        <Field label="Risk classification"><select value={form.riskClassification} onChange={(event) => updateForm('riskClassification', event.target.value)}><option>Low</option><option>Medium</option><option>High</option><option>Critical</option></select></Field>
        <Field label="Investigation status"><select value={form.investigationStatus} onChange={(event) => updateForm('investigationStatus', event.target.value)}><option>Case detected</option><option>Case review</option><option>Risk classification</option><option>Contact investigation</option><option>Intervention</option><option>Complete</option></select></Field>
        <Field label="Intervention"><input value={form.intervention} onChange={(event) => updateForm('intervention', event.target.value)} placeholder="EAC, home visit, partner notification, referral" /></Field>
        <Field label="Next follow-up"><input type="date" value={form.nextFollowUpDate} onChange={(event) => updateForm('nextFollowUpDate', event.target.value)} /></Field>
        <Field label="Contacts elicited"><input type="number" value={form.contactsElicited} onChange={(event) => updateForm('contactsElicited', event.target.value)} /></Field>
        <Field label="Contacts tested"><input type="number" value={form.contactsTested} onChange={(event) => updateForm('contactsTested', event.target.value)} /></Field>
        <Field label="Contacts HIV positive"><input type="number" value={form.contactsPositive} onChange={(event) => updateForm('contactsPositive', event.target.value)} /></Field>
        <Field label="Contacts linked to ART"><input type="number" value={form.contactsLinked} onChange={(event) => updateForm('contactsLinked', event.target.value)} /></Field>
        <Field label="Transfer type"><select value={form.transferType} onChange={(event) => updateForm('transferType', event.target.value)}><option value="">None</option><option>Transfer in</option><option>Transfer out</option><option>Suspected silent transfer</option></select></Field>
        <Field label="Transfer facility"><input value={form.transferFacility} onChange={(event) => updateForm('transferFacility', event.target.value)} /></Field>
        <Field label="Transfer outcome"><input value={form.transferOutcome} onChange={(event) => updateForm('transferOutcome', event.target.value)} /></Field>
        <Field label="Date of death"><input type="date" value={form.mortalityDate} onChange={(event) => updateForm('mortalityDate', event.target.value)} /></Field>
        <Field label="Cause of death"><input value={form.causeOfDeath} onChange={(event) => updateForm('causeOfDeath', event.target.value)} /></Field>
        <Field label="Death source"><select value={form.deathSource} onChange={(event) => updateForm('deathSource', event.target.value)}><option value="">Select</option><option>Community death</option><option>Hospital death</option><option>Facility record</option><option>CHW report</option></select></Field>
        <Field label="Notes" className="span-2"><textarea rows="3" value={form.notes} onChange={(event) => updateForm('notes', event.target.value)} /></Field>
        <ContactEditor />
      </form>
    );
  }

  function CaseTable({ rows: tableRows, title = 'CBS Case List' }) {
    return (
      <section className="panel">
        <div className="section-title">
          <div>
            <h2>{title}</h2>
            <span>{tableRows.length} clients</span>
          </div>
        </div>
        <div className="table-scroll">
          <table className="vl-table cbs-table">
            <thead>
              <tr>
                <th>Case ID</th>
                <th>Patient</th>
                <th>Age/Sex</th>
                <th>DOB</th>
                <th>Medication</th>
                <th>DSDM</th>
                <th>Line</th>
                <th>Enrollment Date</th>
                <th>Recent Visit</th>
                <th>Next Appt</th>
                <th>Recent VL Date</th>
                <th>Recent VL</th>
                <th>Diagnosis Date</th>
                <th>Linkage</th>
                <th>ART Start</th>
                <th>IIT Risk</th>
                <th>VL Status</th>
                <th>Risk</th>
                <th>Contacts</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              {tableRows.map((row) => (
                <tr key={row.id} className={row.id === selectedClientId ? 'selected-row' : ''}>
                  <td>{row.caseId || '-'}</td>
                  <td><strong>{row.fullName}</strong><small>{row.artNumber}</small></td>
                  <td>{row.ageSex}</td>
                  <td>{row.dob || '-'}</td>
                  <td>{row.medicationText || row.currentMedications?.join(', ') || row.regimen || '-'}</td>
                  <td>{row.dsdmGroup || '-'}</td>
                  <td>{row.regimenLine || '-'}</td>
                  <td>{row.enrollmentDate || row.artStartDate || '-'}</td>
                  <td>{row.lastVisitDate || '-'}</td>
                  <td>{row.nextAppointmentDate || '-'}</td>
                  <td>{row.lastViralLoadDate || '-'}</td>
                  <td>{row.lastViralLoad || '-'}</td>
                  <td>{formatDate(row.diagnosisDate)}</td>
                  <td><StatusPill value={row.linkageStatus} /></td>
                  <td>{formatDate(row.artStartDate)}<small>{row.linkageDelay !== null ? `${row.linkageDelay} days` : ''}</small></td>
                  <td><StatusPill value={row.iitStatus} /></td>
                  <td><StatusPill value={row.vlStatus} /></td>
                  <td><StatusPill value={row.riskClassification} /></td>
                  <td>{row.contactsTested}/{row.contactsElicited}<small>{row.contactsPositive} positive</small></td>
                  <td><button type="button" className="secondary-btn" onClick={() => row.record?.id ? editRecord(row.record) : chooseClient(row.id)}>View</button></td>
                </tr>
              ))}
              {tableRows.length === 0 && <tr><td colSpan="11" className="empty-state">No CBS clients match this view.</td></tr>}
            </tbody>
          </table>
        </div>
      </section>
    );
  }

  function WorkflowTimeline() {
    const steps = ['HIV Positive Test', 'Linked to Care', 'ART Initiation', 'First VL', 'Retention Monitoring'];
    return (
      <section className="panel">
        <div className="section-title"><h2>Smart Timeline Workflow</h2><span>From diagnosis to retention monitoring</span></div>
        <div className="cbs-flow">
          {steps.map((step, index) => (
            <div key={step}>
              <strong>{step}</strong>
              <span>{index < steps.length - 1 ? 'Next' : 'Active surveillance'}</span>
            </div>
          ))}
        </div>
      </section>
    );
  }

  function IitView() {
    const missed7 = rows.filter((row) => row.nextAppointmentDate && daysBetween(row.nextAppointmentDate, today) > settings.iitWarningDays).length;
    const missed30 = rows.filter((row) => row.nextAppointmentDate && daysBetween(row.nextAppointmentDate, today) > settings.ltfuDays).length;
    return (
      <>
        <div className="kpi-dashboard">
          {[
            ['Missed Appointment 7+ Days', missed7, 'Early IIT warning', AlertTriangle, '#f97316'],
            ['Missed 30+ Days', missed30, 'High LTFU risk', AlertCircle, '#dc2626'],
            ['Lost to Follow-Up', rows.filter((row) => row.iitStatus === 'LTFU risk').length, 'Requires tracing', Phone, '#991b1b'],
            ['Returned to Care', summary.reengaged, 'Re-engaged clients', RefreshCcw, '#16a34a']
          ].map(([label, value, hint, Icon, color]) => (
            <div className="kpi-card" style={{ borderTopColor: color }} key={label}>
              <div className="kpi-header"><div style={{ color }}><Icon size={24} /></div><span className="kpi-label">{label}</span></div>
              <div className="kpi-value" style={{ color }}>{value}</div>
              <p className="kpi-hint">{hint}</p>
            </div>
          ))}
        </div>
        <div className="analytics-grid">
          <Histogram title="IIT Trend" subtitle="Missed appointments by month" data={trends.iit} />
          <HorizontalBars title="IIT Risk Drivers" data={{
            'Poor/Fair adherence': rows.filter((row) => String(row.adherence || '').match(/poor|fair/i)).length,
            'Unsuppressed VL': summary.unsuppressed,
            'Adolescent': rows.filter((row) => Number(row.age) >= 10 && Number(row.age) <= 19).length,
            'Delayed linkage': summary.delayedLinkage
          }} />
        </div>
        <CaseTable rows={viewRows} title="Interrupted Treatment Monitoring" />
      </>
    );
  }

  function ClusterView() {
    const facilityCounts = countBy(rows.filter((row) => inPeriod(row.diagnosisDate, settings.reportingStartDate, settings.reportingEndDate)), 'facility');
    const hotSpots = Object.entries(facilityCounts).filter(([, value]) => value >= settings.clusterThreshold);
    return (
      <>
        {hotSpots.length > 0 && (
          <div className="smart-alert alert-warning">
            <div className="alert-icon"><AlertTriangle size={16} /></div>
            <div className="alert-content"><p>{hotSpots.length} facility cluster signal(s) exceed the configured threshold.</p></div>
          </div>
        )}
        <div className="analytics-grid">
          <HorizontalBars title="Geographic Hotspots" subtitle="New cases by facility" data={facilityCounts} />
          <PieChart title="Age-Specific Distribution" data={countBy(periodRows, 'ageBand')} />
          <Histogram title="Testing Points" data={countBy(periodRows, 'testingPoint')} />
        </div>
        <CaseTable rows={periodRows} title="Cluster Detection Case Line List" />
      </>
    );
  }

  function QualityView() {
    const issues = [
      ['Duplicate patients', quality.duplicates],
      ['Missing ART dates', quality.missingArtDates],
      ['Missing VL results', quality.missingVl],
      ['Missing transfer outcomes', quality.missingOutcomes],
      ['Missing age category', quality.missingAge]
    ];
    return (
      <>
        <div className="analytics-grid">
          <MetricGauge title="Facility Data Quality Score" value={quality.score} total={100} helper="Completeness, duplicates, and CBS validation" />
          <HorizontalBars title="Detected Data Quality Issues" data={Object.fromEntries(issues)} />
          <PieChart title="Record Status" data={countBy(records, 'status', 'Draft')} />
        </div>
        <section className="panel">
          <div className="section-title"><h2>Automatic Data Quality Center</h2><span>Duplicate, missing, invalid, and surveillance export readiness checks</span></div>
          <div className="cbs-quality-list">
            {issues.map(([label, value]) => (
              <article key={label}>
                <strong>{value}</strong>
                <span>{label}</span>
              </article>
            ))}
          </div>
        </section>
      </>
    );
  }

  function ReportingView() {
    return (
      <>
        <div className="analytics-grid">
          <MetricGauge title="Linkage Performance" value={summary.linkedToArt} total={Math.max(1, summary.newlyDiagnosed)} helper="Linked to ART in period" />
          <MetricGauge title="VL Suppression" value={activeArtRows.filter((row) => row.vlStatus === 'Suppressed' || row.vlStatus === 'Fully suppressed').length} total={Math.max(1, activeArtRows.filter((row) => row.lastViralLoad !== '' && row.lastViralLoad !== null && row.lastViralLoad !== undefined).length)} helper="TX_PVLS style surveillance" />
          <TrendLinePanel title="Suppression Trend" data={trends.suppression} />
          <Histogram title="New HIV Trends" data={trends.newCases} />
        </div>
        <section className="panel">
          <div className="section-title"><h2>National Reporting Outputs</h2><span>TRACNet, HMIS, PEPFAR MER, CDC TA, and surveillance exports</span></div>
          <div className="cbs-report-grid">
            {[
              ['TRACNet', 'Case detection, linkage, ART initiation, VL, IIT'],
              ['HMIS HIV indicators', 'New positives, ART current, deaths, transfers'],
              ['PEPFAR MER', 'TX_NEW, TX_CURR, TX_PVLS, IIT tracing'],
              ['CDC TA', 'Facility performance and suppression analysis'],
              ['Surveillance export', 'Cleaned CBS line list for public health review']
            ].map(([title, description]) => (
              <article key={title}><strong>{title}</strong><span>{description}</span></article>
            ))}
          </div>
        </section>
      </>
    );
  }

  function SettingsView() {
    return (
      <form className="panel form-grid cbs-settings-form" onSubmit={saveSettings}>
        <div className="section-title span-2">
          <div>
            <h2>CBS Settings</h2>
            <span>Reporting period, surveillance thresholds, cluster alerts, and national indicator defaults</span>
          </div>
          <button type="submit"><Save size={16} />Save settings</button>
        </div>
        <Field label="Reporting start date"><input type="date" value={settingsForm.reportingStartDate} onChange={(event) => setSettingsForm((current) => ({ ...current, reportingStartDate: event.target.value }))} /></Field>
        <Field label="Reporting end date"><input type="date" value={settingsForm.reportingEndDate} onChange={(event) => setSettingsForm((current) => ({ ...current, reportingEndDate: event.target.value }))} /></Field>
        <Field label="Linkage window (days)"><input type="number" min="1" value={settingsForm.linkageWindowDays} onChange={(event) => setSettingsForm((current) => ({ ...current, linkageWindowDays: event.target.value }))} /></Field>
        <Field label="IIT warning after missed days"><input type="number" min="1" value={settingsForm.iitWarningDays} onChange={(event) => setSettingsForm((current) => ({ ...current, iitWarningDays: event.target.value }))} /></Field>
        <Field label="LTFU risk after missed days"><input type="number" min="1" value={settingsForm.ltfuDays} onChange={(event) => setSettingsForm((current) => ({ ...current, ltfuDays: event.target.value }))} /></Field>
        <Field label="VL suppression threshold"><input type="number" min="1" value={settingsForm.suppressionThreshold} onChange={(event) => setSettingsForm((current) => ({ ...current, suppressionThreshold: event.target.value }))} /></Field>
        <Field label="Cluster alert threshold"><input type="number" min="1" value={settingsForm.clusterThreshold} onChange={(event) => setSettingsForm((current) => ({ ...current, clusterThreshold: event.target.value }))} /></Field>
        <Field label="Default facility"><input value={settingsForm.defaultFacility} onChange={(event) => setSettingsForm((current) => ({ ...current, defaultFacility: event.target.value }))} /></Field>
        <Field label="Cluster alerts"><select value={settingsForm.enableClusterAlerts ? 'true' : 'false'} onChange={(event) => setSettingsForm((current) => ({ ...current, enableClusterAlerts: event.target.value === 'true' }))}><option value="true">Enabled</option><option value="false">Disabled</option></select></Field>
        <div className="span-2 cbs-settings-actions">
          <button type="button" className="secondary-btn" onClick={() => setSettingsForm(DEFAULT_SETTINGS)}>Restore defaults</button>
          <button type="button" className="secondary-btn" onClick={() => setSettingsForm(settings)}>Discard unsaved changes</button>
        </div>
      </form>
    );
  }

  function CbsProfile() {
    if (!selectedRow) return <aside className="patient-profile-panel"><p className="empty-state">Select a client to view the surveillance header.</p></aside>;
    return (
      <aside className="patient-profile-panel">
        <div className="profile-sticky-header" style={{ borderLeftColor: VIEW_COLORS[activeView] || '#2563eb' }}>
          <div className="header-row">
            <div>
              <h3 className="patient-name">{selectedRow.fullName}</h3>
              <div className="patient-meta">
                <span className="badge">{selectedRow.artNumber}</span>
                <span className="demographics">{selectedRow.ageSex}</span>
              </div>
            </div>
            <StatusPill value={selectedRow.riskClassification} />
          </div>
          <div className="header-row"><small className="regimen-info"><strong>{selectedRow.caseId || 'CBS case pending'}</strong></small></div>
        </div>
        <div className={`clinical-alert ${selectedRow.riskClassification === 'High' || selectedRow.riskClassification === 'Critical' ? 'alert-danger' : 'alert-success'}`}>
          <div className="alert-decision">
            <strong>{selectedRow.linkageStatus}</strong>
            <p>{selectedRow.iitStatus !== 'Retained' ? 'IIT tracing and re-engagement follow-up required.' : 'Continue routine CBS retention and viral suppression monitoring.'}</p>
          </div>
        </div>
        <div className="profile-section">
          <h4>Surveillance Header</h4>
          <dl className="profile-details">
            <div><dt>HIV Status</dt><dd>Positive</dd></div>
            <div><dt>ART Status</dt><dd>{selectedRow.artStartDate ? 'On ART' : 'Not initiated'}</dd></div>
            <div><dt>VL Status</dt><dd>{selectedRow.vlStatus}</dd></div>
            <div><dt>IIT Risk</dt><dd>{selectedRow.iitStatus}</dd></div>
            <div><dt>Linkage</dt><dd>{selectedRow.linkageStatus}</dd></div>
          </dl>
        </div>
        <div className="profile-section">
          <h4>Investigation Workflow</h4>
          <div className="timeline-container">
            {['Case Detected', 'Case Review', 'Risk Classification', 'Contact Investigation', 'Intervention'].map((step, index) => (
              <div className="timeline-item" key={step}>
                <div className="timeline-marker status-Suppressed">{index === 0 && <Zap size={14} />}</div>
                <div className="timeline-content">
                  <div className="timeline-value">{step}</div>
                  <small className="timeline-eac">{index === 0 ? formatDate(selectedRow.diagnosisDate) : selectedRow.data?.investigationStatus === step ? 'Current step' : 'Pending'}</small>
                </div>
              </div>
            ))}
          </div>
        </div>
        <div className="profile-actions">
          <button type="button" className="action-btn primary" onClick={() => { chooseClient(selectedRow.id); setActiveView('investigation'); }}><Eye size={16} />Open Investigation</button>
          <button type="button" className="action-btn secondary" onClick={() => { chooseClient(selectedRow.id); setActiveView('contact'); }}><Phone size={16} />Contact Tracing</button>
          <button type="button" className="action-btn secondary" onClick={() => setMessage('Reminder action queued for selected CBS case.')}><Bell size={16} />Send Reminder</button>
          <button type="button" className="action-btn secondary" onClick={() => window.print()}><FileBarChart size={16} />Print Form</button>
        </div>
      </aside>
    );
  }

  function ActiveView() {
    if (activeView === 'dashboard') return <DashboardView />;
    if (activeView === 'iit') return <IitView />;
    if (activeView === 'cluster') return <ClusterView />;
    if (activeView === 'quality') return <QualityView />;
    if (activeView === 'reporting') return <ReportingView />;
    if (activeView === 'settings') return <SettingsView />;

    const formViews = ['new', 'investigation', 'contact', 'mortality', 'transfer'];
    const titles = {
      new: 'New HIV Case Registration',
      linkage: 'Linkage to Care Tracking',
      art: 'ART Initiation Surveillance',
      vl: 'Viral Suppression Surveillance',
      mortality: 'Mortality Surveillance',
      transfer: 'Transfer Tracking',
      motherBaby: 'Mother-Baby Pair Surveillance',
      pediatric: 'Pediatric HIV Surveillance',
      investigation: 'Case Investigation',
      contact: 'Contact Tracing'
    };

    return (
      <>
        {activeView === 'linkage' && <WorkflowTimeline />}
        {formViews.includes(activeView) && <CbsCaseForm title={titles[activeView]} />}
        {activeView === 'vl' && (
          <div className="analytics-grid">
            <PieChart title="Suppression Categories" data={countBy(viewRows, 'vlStatus')} />
            <TrendLinePanel title="Viral Suppression Trend" data={trends.suppression} />
            <HorizontalBars title="Suppression by Regimen Line" data={countBy(viewRows, 'regimenLine')} />
          </div>
        )}
        {(activeView === 'motherBaby' || activeView === 'pediatric') && (
          <div className="analytics-grid">
            <PieChart title="VL Status" data={countBy(viewRows, 'vlStatus')} />
            <HorizontalBars title="Linkage Status" data={countBy(viewRows, 'linkageStatus')} />
            <Histogram title="Age Groups" data={countBy(viewRows, 'ageBand')} />
          </div>
        )}
        <CaseTable rows={viewRows} title={titles[activeView] || 'CBS Surveillance List'} />
      </>
    );
  }

  return (
    <div className="vl-page cbs-page stack">
      {message && <div className="success">{message}</div>}
      {error && <div className="alert">{error}</div>}
      <div className="vl-toolbar">
        <button type="button" className="secondary-btn" onClick={loadRecords}><RefreshCcw size={16} />{loading ? 'Refreshing...' : 'Refresh'}</button>
      </div>
      <div className="vl-menu cbs-menu" role="tablist" aria-label="HIV Case-Based Surveillance menu">
        {CBS_VIEWS.map(([key, label, Icon]) => {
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
      <div className="vl-layout cbs-layout">
        <div className="vl-main">
          <ActiveView />
        </div>
        <CbsProfile />
      </div>
      {records.length > 0 && (
        <section className="panel cbs-record-strip">
          <div className="section-title"><h2>Saved CBS Records</h2><span>{records.length}</span></div>
          <div className="record-list compact-record-list">
            {records.slice(0, 8).map((record) => (
              <button type="button" key={record.id} className={editingId === record.id ? 'active' : ''} onClick={() => editRecord(record)}>
                <strong>{record.id}</strong>
                <span>{record.clientName || record.patientName || 'No client selected'}</span>
                <small>{record.recordDate} / {record.status}</small>
                <em>{record.summary}</em>
              </button>
            ))}
          </div>
        </section>
      )}
    </div>
  );
}

