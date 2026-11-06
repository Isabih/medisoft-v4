import { useEffect, useMemo, useState } from 'react';
import {
  RefreshCcw,
  Save,
  MessageSquare,
  Zap,
  HeartPulse,
  LogOut,
  ChevronRight,
  TrendingUp,
  AlertTriangle,
  Users,
  Heart,
  Activity,
  UserCheck,
  ShieldAlert,
  History,
  CalendarDays,
  CheckCircle2,
  Clock,
  ClipboardList
} from 'lucide-react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';
import ClientSearchInput from '../components/ClientSearchInput.jsx';
import WaitingQueuePanel from '../components/WaitingQueuePanel.jsx';

const today = new Date().toISOString().slice(0, 10);
const DEFAULT_STAGE = 'intake-counselling';
const CORE_FIELDS = ['fpStage', 'clientId', 'recordDate'];
const SHARED_FIELDS = ['nextAppointmentDate', 'notes'];

const FP_STAGES = {
  'intake-counselling': {
    title: 'FP Intake & Counselling',
    summary: 'Evaluate reproductive intentions, current pregnancy status, counselling needs, and partner involvement.',
    fields: ['fpStatus', 'pregnancyTest', 'counsellingDone', 'partnerInvolved', ...SHARED_FIELDS]
  },
  'method-initiation': {
    title: 'Contraceptive Initiation',
    summary: 'Select contraceptive method, record initiation dates, record starting quantities, and expected adherence.',
    fields: ['method', 'methodStartDate', 'quantityDispensed', 'adherence', ...SHARED_FIELDS]
  },
  'clinical-monitoring': {
    title: 'Clinical Monitoring & Signs',
    summary: 'Monitor physical parameters, weight, blood pressure, side effects, and any severe danger signs.',
    fields: ['weight', 'bloodPressure', 'temperature', 'dangerSigns', 'sideEffects', ...SHARED_FIELDS]
  },
  'followup-resupply': {
    title: 'Follow-up & Resupply',
    summary: 'Record method resupplies, adherence checks, counselling, and track future resupply visits.',
    fields: ['methodRefill', 'resupplyDate', ...SHARED_FIELDS]
  },
  'exit-outcome': {
    title: 'Discontinuation & Exit',
    summary: 'Document method discontinuation reasons, exit outcomes, or transitions to new family planning methods.',
    fields: ['discontinuationDate', 'discontinuationReason', 'newMethodPlanned', 'notes']
  }
};

const FIELD_DEFINITIONS = {
  fpStage: { label: 'Workflow Stage', type: 'select' },
  clientId: { label: 'Client / Patient', type: 'client' },
  recordDate: { label: 'Record Date', type: 'date' },
  fpStatus: { label: 'FP Intention Status', type: 'select', options: ['Wants method', 'Using method', 'Not using', 'Postpartum', 'Post-abortion'] },
  pregnancyTest: { label: 'Pregnancy Test Result', type: 'select', options: ['Negative', 'Positive', 'Not done', 'N/A'] },
  counsellingDone: { label: 'Counselling Provided', type: 'select', options: ['Yes', 'No'] },
  partnerInvolved: { label: 'Partner Involved', type: 'select', options: ['Yes', 'No'] },
  method: { label: 'Contraceptive Method', type: 'select', options: ['Condom', 'Pills', 'Injectable', 'Implant', 'IUD', 'Permanent method', 'LAM', 'None', 'Other'] },
  methodStartDate: { label: 'Method Start Date', type: 'date' },
  quantityDispensed: { label: 'Quantity Dispensed', placeholder: 'e.g. 3 packets, 1 injection' },
  adherence: { label: 'Expected Adherence', type: 'select', options: ['Good', 'Fair', 'Poor'] },
  weight: { label: 'Weight (kg)', type: 'number' },
  bloodPressure: { label: 'Blood Pressure', placeholder: 'e.g. 120/80' },
  temperature: { label: 'Temperature (°C)', type: 'number' },
  dangerSigns: { label: 'Danger Signs / Complications', type: 'select', options: ['None', 'Severe headache', 'Severe abdominal pain', 'Heavy bleeding', 'Fever', 'Other'] },
  sideEffects: { label: 'Reported Side Effects', type: 'select', options: ['None', 'Amenorrhea', 'Irregular bleeding', 'Headache', 'Nausea', 'Weight gain', 'Other'] },
  methodRefill: { label: 'Refill Dispensed?', type: 'select', options: ['Yes', 'No'] },
  resupplyDate: { label: 'Resupply Date', type: 'date' },
  discontinuationDate: { label: 'Discontinuation Date', type: 'date' },
  discontinuationReason: { label: 'Reason for Discontinuation', type: 'select', options: ['Wants pregnancy', 'Side effects', 'Medical complication', 'Switched method', 'Lost to follow-up', 'Other'] },
  newMethodPlanned: { label: 'New Method Planned?', type: 'select', options: ['Yes', 'No'] },
  nextAppointmentDate: { label: 'Next Appointment Date', type: 'date' },
  notes: { label: 'Family Planning Notes', type: 'textarea', placeholder: 'Clinical notes, observations, advice given...' }
};

function hexToRgba(hex, alpha = 0.08) {
  const h = hex.replace('#', '');
  const r = parseInt(h.substring(0, 2), 16);
  const g = parseInt(h.substring(2, 4), 16);
  const b = parseInt(h.substring(4, 6), 16);
  return `rgba(${r}, ${g}, ${b}, ${alpha})`;
}

const FP_STAGE_CONFIGS = {
  'intake-counselling': { icon: MessageSquare, color: '#0f766e' },
  'method-initiation': { icon: Zap, color: '#16a34a' },
  'clinical-monitoring': { icon: HeartPulse, color: '#0891b2' },
  'followup-resupply': { icon: RefreshCcw, color: '#2563eb' },
  'exit-outcome': { icon: LogOut, color: '#6B7280' }
};

function newForm(stage = DEFAULT_STAGE, clientId = '') {
  return { fpStage: stage, clientId, recordDate: today };
}

function formatDate(date) {
  if (!date) return '-';
  const parsed = new Date(date);
  if (isNaN(parsed)) return date;
  return new Intl.DateTimeFormat('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }).format(parsed);
}

function ClientSummary({ client }) {
  if (!client) return '-';
  return (
    <>
      <strong>{client.fullName || 'Unnamed client'}</strong>
      <small>{client.patientId || client.code || client.id} {client.phone ? `/ ${client.phone}` : ''}</small>
    </>
  );
}

export default function FamilyPlanning({ clients = [], onSaved, waitingQueue = [] }) {
  const [activeStage, setActiveStage] = useState(DEFAULT_STAGE);
  const [records, setRecords] = useState([]);
  const [form, setForm] = useState(() => newForm(DEFAULT_STAGE, clients[0]?.id || ''));
  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [message, setMessage] = useState('');

  const fpQueue = useMemo(() => {
    return (waitingQueue || []).filter((item) => item.service === 'Family Planning');
  }, [waitingQueue]);

  const activeConfig = FP_STAGES[activeStage] || FP_STAGES[DEFAULT_STAGE];
  const visibleFields = useMemo(() => [...CORE_FIELDS, ...activeConfig.fields], [activeConfig]);

  const fpClients = useMemo(() => {
    // Extract unique active clients having FP records
    const map = new Map();
    records.forEach(rec => {
      const c = clients.find(item => item.id === rec.clientId);
      if (!c) return;
      
      const previous = map.get(rec.clientId);
      const currentDate = String(rec.recordDate || rec.createdAt || '');
      const previousDate = String(previous?.recordDate || previous?.createdAt || '');
      
      if (!previous || currentDate.localeCompare(previousDate) > 0) {
        map.set(rec.clientId, {
          ...c,
          latestRecord: rec,
          latestData: rec.data || {}
        });
      }
    });
    return Array.from(map.values());
  }, [records, clients]);

  async function loadRecords() {
    setLoading(true);
    setError('');
    try {
      const data = await axiosClient.get('', apiRoute('workflows', { type: 'family-planning' }));
      setRecords(data.records || []);
    } catch (err) {
      setError(err.message || 'Unable to load Family Planning records.');
      setRecords([]);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    loadRecords();
  }, []);

  useEffect(() => {
    if (!form.clientId && clients[0]?.id) {
      setForm((current) => ({ ...current, clientId: clients[0].id }));
    }
  }, [clients, form.clientId]);

  function chooseStage(stage) {
    const nextStage = FP_STAGES[stage] ? stage : DEFAULT_STAGE;
    setActiveStage(nextStage);
    setForm((current) => ({ ...current, fpStage: nextStage }));
  }

  function updateForm(key, value) {
    setMessage('');
    setError('');
    setForm((current) => ({ ...current, [key]: value }));
    if (key === 'fpStage') chooseStage(value);
  }

  function editRecord(record) {
    const data = record.data || {};
    setActiveStage(data.fpStage || DEFAULT_STAGE);
    setForm({
      ...newForm(data.fpStage || DEFAULT_STAGE, record.clientId),
      ...data,
      clientId: record.clientId || '',
      recordDate: record.recordDate || today
    });
    setMessage('');
    setError('');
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
        type: 'family-planning',
        clientId: form.clientId,
        recordDate: form.recordDate || today,
        status: 'Completed',
        summary: [
          activeConfig.title,
          form.method,
          form.fpStatus,
          form.nextAppointmentDate ? `RDV ${formatDate(form.nextAppointmentDate)}` : ''
        ].filter(Boolean).join(' | '),
        data: {
          ...form,
          fpStage: activeStage
        }
      };
      
      const result = await axiosClient.post('', payload, apiRoute('workflows'));
      setMessage(result.message || 'Family Planning record saved.');
      setForm(newForm(activeStage, form.clientId));
      await loadRecords();
      await onSaved?.();
    } catch (err) {
      setError(err.message || 'Failed to save Family Planning record.');
    } finally {
      setSaving(false);
    }
  }

  function renderField(key) {
    const field = FIELD_DEFINITIONS[key] || { label: key };
    const value = form[key] ?? '';
    const labelClass = field.type === 'textarea' ? 'span-2' : '';

    if (field.type === 'client') {
      return (
        <label key={key}>Client / Patient
          <ClientSearchInput clients={clients} value={value} onChange={(id) => updateForm(key, id)} />
        </label>
      );
    }

    if (key === 'fpStage') {
      return (
        <label key={key}>Workflow Stage
          <select value={activeStage} onChange={(event) => updateForm(key, event.target.value)}>
            {Object.entries(FP_STAGES).map(([val, config]) => (
              <option key={val} value={val}>{config.title}</option>
            ))}
          </select>
        </label>
      );
    }

    if (field.type === 'textarea') {
      return (
        <label key={key} className={labelClass}>{field.label}
          <textarea rows="3" value={value} placeholder={field.placeholder || ''} onChange={(event) => updateForm(key, event.target.value)} />
        </label>
      );
    }

    if (field.type === 'select') {
      return (
        <label key={key}>{field.label}
          <select value={value} onChange={(event) => updateForm(key, event.target.value)}>
            <option value="">Select</option>
            {(field.options || []).map((option) => <option key={option} value={option}>{option}</option>)}
          </select>
        </label>
      );
    }

    return (
      <label key={key}>{field.label}
        <input
          type={field.type || 'text'}
          value={value}
          readOnly={field.readOnly}
          placeholder={field.placeholder || ''}
          onChange={(event) => updateForm(key, event.target.value)}
        />
      </label>
    );
  }

  // Right-side Profile View Memoizations
  const selectedClient = useMemo(() => {
    return clients.find(c => c.id === form.clientId);
  }, [clients, form.clientId]);

  const patientRecords = useMemo(() => {
    if (!selectedClient) return [];
    return records.filter(r => r.clientId === selectedClient.id)
      .sort((a, b) => new Date(b.recordDate || b.createdAt) - new Date(a.recordDate || a.createdAt));
  }, [records, selectedClient]);

  const latestMonitoring = useMemo(() => {
    return patientRecords.find(r => r.data?.fpStage === 'clinical-monitoring');
  }, [patientRecords]);

  const latestInitiation = useMemo(() => {
    return patientRecords.find(r => r.data?.fpStage === 'method-initiation');
  }, [patientRecords]);

  const latestIntake = useMemo(() => {
    return patientRecords.find(r => r.data?.fpStage === 'intake-counselling');
  }, [patientRecords]);

  const latestResupply = useMemo(() => {
    return patientRecords.find(r => r.data?.fpStage === 'followup-resupply');
  }, [patientRecords]);

  const latestExit = useMemo(() => {
    return patientRecords.find(r => r.data?.fpStage === 'exit-outcome');
  }, [patientRecords]);

  const stageTimeline = useMemo(() => {
    return Object.entries(FP_STAGES).map(([key, config]) => {
      const rec = patientRecords.find(r => r.data?.fpStage === key);
      return {
        key,
        title: config.title,
        completed: !!rec,
        date: rec ? rec.recordDate : null
      };
    });
  }, [patientRecords]);

  const dangerSign = latestMonitoring?.data?.dangerSigns;
  const sideEffect = latestMonitoring?.data?.sideEffects;
  const hasDanger = dangerSign && dangerSign !== 'None';
  const hasSideEffect = sideEffect && sideEffect !== 'None';

  return (
    <div className="vl-page stack" style={{ gap: '20px' }}>
      {message && <div className="success" style={{ padding: '12px 16px', borderRadius: '8px', borderLeft: '5px solid #16a34a', margin: 0 }}>{message}</div>}
      {error && <div className="alert" style={{ padding: '12px 16px', borderRadius: '8px', borderLeft: '5px solid #ef4444', margin: 0 }}>{error}</div>}

      {/* KPI Dashboard */}
      <div className="kpi-dashboard" style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))', gap: '14px', marginBottom: '4px' }}>
        <div className="kpi-card" style={{ borderTop: '4px solid #0f766e', background: 'white', padding: '16px', borderRadius: '10px', boxShadow: '0 2px 8px rgba(16, 24, 40, 0.06)' }}>
          <div className="kpi-header" style={{ display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '8px' }}>
            <div style={{ background: 'rgba(15, 118, 110, 0.1)', width: '36px', height: '36px', borderRadius: '8px', display: 'grid', placeItems: 'center' }}>
              <Users size={18} style={{ color: '#0f766e' }} />
            </div>
            <span className="kpi-label" style={{ color: '#6B7280', fontSize: '11px', fontWeight: '700', textTransform: 'uppercase' }}>Waiting Queue</span>
          </div>
          <span className="kpi-value" style={{ fontSize: '24px', fontWeight: '800', color: '#1e293b' }}>{fpQueue.length}</span>
          <span className="kpi-desc" style={{ fontSize: '11px', color: '#64748b', display: 'block', marginTop: '2px' }}>Waiting today</span>
        </div>

        <div className="kpi-card" style={{ borderTop: '4px solid #16a34a', background: 'white', padding: '16px', borderRadius: '10px', boxShadow: '0 2px 8px rgba(16, 24, 40, 0.06)' }}>
          <div className="kpi-header" style={{ display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '8px' }}>
            <div style={{ background: 'rgba(22, 163, 74, 0.1)', width: '36px', height: '36px', borderRadius: '8px', display: 'grid', placeItems: 'center' }}>
              <Heart size={18} style={{ color: '#16a34a' }} />
            </div>
            <span className="kpi-label" style={{ color: '#6B7280', fontSize: '11px', fontWeight: '700', textTransform: 'uppercase' }}>Active Cohort</span>
          </div>
          <span className="kpi-value" style={{ fontSize: '24px', fontWeight: '800', color: '#1e293b' }}>{fpClients.length}</span>
          <span className="kpi-desc" style={{ fontSize: '11px', color: '#64748b', display: 'block', marginTop: '2px' }}>Monitored clients</span>
        </div>

        <div className="kpi-card" style={{ borderTop: '4px solid #2563eb', background: 'white', padding: '16px', borderRadius: '10px', boxShadow: '0 2px 8px rgba(16, 24, 40, 0.06)' }}>
          <div className="kpi-header" style={{ display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '8px' }}>
            <div style={{ background: 'rgba(37, 99, 235, 0.1)', width: '36px', height: '36px', borderRadius: '8px', display: 'grid', placeItems: 'center' }}>
              <CalendarDays size={18} style={{ color: '#2563eb' }} />
            </div>
            <span className="kpi-label" style={{ color: '#6B7280', fontSize: '11px', fontWeight: '700', textTransform: 'uppercase' }}>Follow-ups Due</span>
          </div>
          <span className="kpi-value" style={{ fontSize: '24px', fontWeight: '800', color: '#1e293b' }}>
            {records.filter(r => r.data?.nextAppointmentDate && new Date(r.data.nextAppointmentDate) >= new Date()).length}
          </span>
          <span className="kpi-desc" style={{ fontSize: '11px', color: '#64748b', display: 'block', marginTop: '2px' }}>Active appointments</span>
        </div>

        <div className="kpi-card" style={{ borderTop: '4px solid #0891b2', background: 'white', padding: '16px', borderRadius: '10px', boxShadow: '0 2px 8px rgba(16, 24, 40, 0.06)' }}>
          <div className="kpi-header" style={{ display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '8px' }}>
            <div style={{ background: 'rgba(8, 145, 178, 0.1)', width: '36px', height: '36px', borderRadius: '8px', display: 'grid', placeItems: 'center' }}>
              <Zap size={18} style={{ color: '#0891b2' }} />
            </div>
            <span className="kpi-label" style={{ color: '#6B7280', fontSize: '11px', fontWeight: '700', textTransform: 'uppercase' }}>Top Method</span>
          </div>
          <span className="kpi-value" style={{ fontSize: '20px', fontWeight: '800', color: '#1e293b', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }}>
            {(() => {
              const counts = {};
              records.forEach(r => {
                const method = r.data?.method;
                if (method && method !== 'None') {
                  counts[method] = (counts[method] || 0) + 1;
                }
              });
              const sorted = Object.entries(counts).sort((a, b) => b[1] - a[1]);
              return sorted[0]?.[0] || 'None';
            })()}
          </span>
          <span className="kpi-desc" style={{ fontSize: '11px', color: '#64748b', display: 'block', marginTop: '2px' }}>Most dispensed</span>
        </div>
      </div>

      {/* Main Side-by-Side Content Layout */}
      <div className="vl-layout cbs-layout" style={{ display: 'grid', gridTemplateColumns: '1fr 380px', gap: '16px' }}>
        
        {/* Left Column (Main Clinical Workspace) */}
        <div className="vl-main stack" style={{ display: 'flex', flexDirection: 'column', gap: '20px' }}>
          
          {/* Refresh Toolbar */}
          <div className="vl-toolbar" style={{ margin: 0, paddingBottom: '4px', display: 'flex', justifyContent: 'flex-end' }}>
            <button type="button" className="secondary-btn" onClick={loadRecords} style={{ display: 'inline-flex', alignItems: 'center', gap: '8px' }}>
              <RefreshCcw size={14} className={loading ? 'spin' : ''} />
              {loading ? 'Refreshing FP...' : 'Refresh FP'}
            </button>
          </div>

          {/* CBS Styled Stage Tabs */}
          <div className="vl-menu cbs-menu" role="tablist" aria-label="Family Planning stages" style={{ background: '#f8fafc', padding: '6px', borderRadius: '10px', border: '1px solid #e2e8f0' }}>
            {Object.entries(FP_STAGES).map(([val, stage]) => {
              const config = FP_STAGE_CONFIGS[val] || { icon: MessageSquare, color: '#6B7280' };
              const Icon = config.icon;
              const color = config.color;
              const active = activeStage === val;
              return (
                <button
                  key={val}
                  type="button"
                  role="tab"
                  aria-selected={active}
                  className={active ? 'active' : ''}
                  onClick={() => chooseStage(val)}
                  style={active ? { 
                    borderLeft: `4px solid ${color}`, 
                    background: hexToRgba(color, 0.08),
                    color: '#0f172a',
                    fontWeight: '700',
                    boxShadow: '0 1px 3px rgba(0,0,0,0.05)'
                  } : { 
                    borderLeft: '4px solid transparent',
                    color: '#64748b'
                  }}
                >
                  <Icon size={14} style={{ color }} />
                  <span style={{ fontSize: '12px' }}>{stage.title}</span>
                </button>
              );
            })}
          </div>

          {/* FP Stage Form */}
          <WaitingQueuePanel 
          queue={fpQueue} 
          serviceName="Family Planning" 
          onServePatient={(id) => updateForm('clientId', id)} 
        />
        <form className="panel form-grid pmtct-form" onSubmit={submit} style={{ display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: '16px', background: 'white', border: '1px solid #e2e8f0', borderRadius: '12px', padding: '20px' }}>
            <div className="section-title span-2" style={{ gridColumn: '1 / -1', display: 'flex', justifyContent: 'space-between', alignItems: 'center', borderBottom: '1px solid #f1f5f9', paddingBottom: '12px', marginBottom: '8px' }}>
              <div>
                <h3 style={{ margin: 0, fontSize: '16px', fontWeight: '700', color: '#1e293b' }}>{activeConfig.title}</h3>
                <span style={{ fontSize: '11px', color: '#64748b', display: 'block', marginTop: '2px' }}>{activeConfig.summary}</span>
              </div>
              <button type="submit" disabled={saving} className="primary-btn" style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', minHeight: '34px', padding: '0 14px', background: '#2563eb', color: 'white', border: 0, borderRadius: '6px', cursor: 'pointer' }}>
                <Save size={14} />
                {saving ? 'Saving...' : 'Save FP Record'}
              </button>
            </div>
            {visibleFields.map(renderField)}
          </form>

          {/* Active FP Cohort Table */}
          <section className="panel" style={{ background: 'white', border: '1px solid #e2e8f0', borderRadius: '12px', padding: '16px' }}>
            <div className="section-title" style={{ borderBottom: '1px solid #f1f5f9', paddingBottom: '12px', marginBottom: '12px' }}>
              <h3 style={{ margin: 0, fontSize: '15px', fontWeight: '700', color: '#1e293b' }}>Family Planning Active Cohort</h3>
              <span style={{ fontSize: '11px', color: '#64748b' }}>{fpClients.length} active family planning clients monitored</span>
            </div>
            <div className="table-scroll" style={{ maxHeight: '300px' }}>
              <table style={{ width: '100%', borderCollapse: 'collapse' }}>
                <thead>
                  <tr style={{ background: '#f8fafc' }}>
                    <th style={{ fontSize: '11px', padding: '10px 12px', color: '#6B7280' }}>Patient</th>
                    <th style={{ fontSize: '11px', padding: '10px 12px', color: '#6B7280' }}>Intention Status</th>
                    <th style={{ fontSize: '11px', padding: '10px 12px', color: '#6B7280' }}>Method</th>
                    <th style={{ fontSize: '11px', padding: '10px 12px', color: '#6B7280' }}>Initiated Date</th>
                    <th style={{ fontSize: '11px', padding: '10px 12px', color: '#6B7280' }}>Latest Stage</th>
                    <th style={{ fontSize: '11px', padding: '10px 12px', color: '#6B7280' }}>Next Appointment</th>
                  </tr>
                </thead>
                <tbody>
                  {fpClients.map((client) => {
                    const latest = client.latestRecord || {};
                    const data = latest.data || {};
                    const isSelected = form.clientId === client.id;
                    return (
                      <tr 
                        key={client.id} 
                        onClick={() => updateForm('clientId', client.id)}
                        style={{ cursor: 'pointer', background: isSelected ? '#f8fafc' : 'transparent', borderBottom: '1px solid #f1f5f9' }}
                      >
                        <td style={{ padding: '10px 12px', fontSize: '12px' }}><ClientSummary client={client} /></td>
                        <td style={{ padding: '10px 12px', fontSize: '12px' }}><span className="vl-pill info" style={{ fontSize: '10px', padding: '1px 6px' }}>{data.fpStatus || client.fpStatus || 'Not recorded'}</span></td>
                        <td style={{ padding: '10px 12px', fontSize: '12px' }}><strong>{data.method || client.method || '-'}</strong></td>
                        <td style={{ padding: '10px 12px', fontSize: '12px', color: '#6B7280' }}>{formatDate(data.methodStartDate || latest.recordDate)}</td>
                        <td style={{ padding: '10px 12px', fontSize: '12px' }}><span className="status-pill info" style={{ fontSize: '10px', textTransform: 'capitalize', background: '#e0f2fe', color: '#0369a1', padding: '2px 6px', borderRadius: '4px' }}>{(data.fpStage || '').replace('-', ' ') || 'Intake'}</span></td>
                        <td style={{ padding: '10px 12px', fontSize: '12px', color: '#6B7280' }}>{formatDate(data.nextAppointmentDate || client.nextAppointmentDate)}</td>
                      </tr>
                    );
                  })}
                  {fpClients.length === 0 && (
                    <tr><td colSpan="6" className="empty-state" style={{ color: '#94a3b8', textAlign: 'center', padding: '24px' }}>No family planning clients monitored in this cohort yet.</td></tr>
                  )}
                </tbody>
              </table>
            </div>
          </section>

          {/* Historical Worksheets Log */}
          <section className="panel" style={{ background: 'white', border: '1px solid #e2e8f0', borderRadius: '12px', padding: '16px' }}>
            <div className="section-title" style={{ borderBottom: '1px solid #f1f5f9', paddingBottom: '12px', marginBottom: '12px' }}>
              <h3 style={{ margin: 0, fontSize: '15px', fontWeight: '700', color: '#1e293b' }}>Family Planning Worksheets Log</h3>
              <span style={{ fontSize: '11px', color: '#64748b' }}>All historical workflow sheets captured for current cohort</span>
            </div>
            <div className="table-scroll" style={{ maxHeight: '300px' }}>
              <table style={{ width: '100%', borderCollapse: 'collapse' }}>
                <thead>
                  <tr style={{ background: '#f8fafc' }}>
                    <th style={{ fontSize: '11px', padding: '10px 12px', color: '#6B7280' }}>Date</th>
                    <th style={{ fontSize: '11px', padding: '10px 12px', color: '#6B7280' }}>Patient</th>
                    <th style={{ fontSize: '11px', padding: '10px 12px', color: '#6B7280' }}>Workflow Stage</th>
                    <th style={{ fontSize: '11px', padding: '10px 12px', color: '#6B7280' }}>Key Summary</th>
                    <th style={{ fontSize: '11px', padding: '10px 12px', color: '#6B7280' }} aria-label="Actions" />
                  </tr>
                </thead>
                <tbody>
                  {records.map((record) => {
                    const data = record.data || {};
                    return (
                      <tr key={record.id} style={{ borderBottom: '1px solid #f1f5f9' }}>
                        <td style={{ padding: '10px 12px', fontSize: '12px', color: '#6B7280' }}>{formatDate(record.recordDate)}</td>
                        <td style={{ padding: '10px 12px', fontSize: '12px' }}><strong>{record.clientName || 'Unknown client'}</strong><small style={{ color: '#64748b', fontSize: '10px' }}>{record.clientCode || record.clientId || '-'}</small></td>
                        <td style={{ padding: '10px 12px', fontSize: '12px' }}><span className="status-pill success" style={{ fontSize: '10px', textTransform: 'capitalize', background: '#E6F5EB', color: '#15803d', padding: '2px 6px', borderRadius: '4px' }}>{(data.fpStage || '').replace('-', ' ') || 'Intake'}</span></td>
                        <td style={{ padding: '10px 12px', fontSize: '12px', color: '#6B7280' }}>{record.summary || '-'}</td>
                        <td style={{ padding: '10px 12px', textAlign: 'right' }}><button type="button" className="secondary-btn" onClick={() => editRecord(record)} style={{ fontSize: '11px', padding: '4px 8px', minHeight: '26px' }}>Load Sheet</button></td>
                      </tr>
                    );
                  })}
                  {records.length === 0 && (
                    <tr><td colSpan="5" className="empty-state" style={{ color: '#94a3b8', textAlign: 'center', padding: '24px' }}>No family planning worksheets logged yet.</td></tr>
                  )}
                </tbody>
              </table>
            </div>
          </section>

        </div>

        {/* Right Column (Dynamic CBS-style Patient Profile Sidebar) */}
        <aside className="patient-profile-panel" style={{
          background: '#white',
          border: '1px solid #e2e8f0',
          borderRadius: '12px',
          padding: '18px',
          boxShadow: '0 4px 12px rgba(15, 23, 42, 0.05)',
          alignSelf: 'start',
          position: 'sticky',
          top: '20px'
        }}>
          {!selectedClient ? (
            <div style={{ textAlign: 'center', padding: '40px 12px', color: '#94a3b8' }}>
              <ClipboardList size={36} style={{ color: '#cbd5e1', marginBottom: '12px' }} />
              <h4 style={{ margin: '0 0 6px 0', fontSize: '14px', fontWeight: '700', color: '#64748b' }}>No Client Selected</h4>
              <p style={{ margin: 0, fontSize: '11px', lineHeight: '1.4' }}>Select a client from today's waiting queue or the Active Cohort table to view their family planning monitoring timeline.</p>
            </div>
          ) : (
            <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
              
              {/* Profile Header */}
              <div className="profile-sticky-header" style={{
                borderLeft: `4px solid ${FP_STAGE_CONFIGS[activeStage]?.color || '#2563eb'}`,
                paddingLeft: '12px',
                paddingBottom: '12px',
                borderBottom: '1px solid #f1f5f9'
              }}>
                <h3 className="patient-name" style={{ margin: 0, fontSize: '16px', fontWeight: '800', color: '#0f172a' }}>{selectedClient.fullName}</h3>
                <div className="patient-meta" style={{ display: 'flex', gap: '8px', alignItems: 'center', marginTop: '6px', flexWrap: 'wrap' }}>
                  <span className="badge" style={{ fontSize: '10px', background: '#f1f5f9', color: '#6B7280', padding: '2px 6px', borderRadius: '4px', fontWeight: '600' }}>{selectedClient.patientId || selectedClient.id.slice(0, 8)}</span>
                  <span className="demographics" style={{ fontSize: '11px', color: '#64748b' }}>{selectedClient.age} yrs • {selectedClient.sex}</span>
                </div>
                {selectedClient.phone && <small style={{ color: '#94a3b8', display: 'block', marginTop: '4px' }}>Tel: {selectedClient.phone}</small>}
              </div>

              {/* Clinical Assessment Alert */}
              {hasDanger ? (
                <div className="clinical-alert alert-danger" style={{ background: '#fef2f2', border: '1px solid #FDECEC', borderRadius: '8px', padding: '12px' }}>
                  <div className="alert-decision" style={{ display: 'flex', gap: '8px', alignItems: 'flex-start' }}>
                    <AlertTriangle size={18} style={{ color: '#ef4444', flexShrink: 0, marginTop: '2px' }} />
                    <div>
                      <strong style={{ color: '#991b1b', fontSize: '12px' }}>Danger Sign / Complication!</strong>
                      <p style={{ color: '#7f1d1d', fontSize: '11px', margin: '4px 0 0', lineHeight: '1.4' }}>Patient reported: <strong>{dangerSign}</strong>. Immediate clinical review and possible secondary referral recommended.</p>
                    </div>
                  </div>
                </div>
              ) : hasSideEffect ? (
                <div className="clinical-alert alert-warning" style={{ background: '#fffbeb', border: '1px solid #FEF3E2', borderRadius: '8px', padding: '12px' }}>
                  <div className="alert-decision" style={{ display: 'flex', gap: '8px', alignItems: 'flex-start' }}>
                    <AlertTriangle size={18} style={{ color: '#d97706', flexShrink: 0, marginTop: '2px' }} />
                    <div>
                      <strong style={{ color: '#92400e', fontSize: '12px' }}>Side Effect Warning</strong>
                      <p style={{ color: '#78350f', fontSize: '11px', margin: '4px 0 0', lineHeight: '1.4' }}>Patient reported: <strong>{sideEffect}</strong>. Provide reassurance, counselling, or consider method switching if persistent.</p>
                    </div>
                  </div>
                </div>
              ) : (
                <div className="clinical-alert alert-success" style={{ background: '#f0fdf4', border: '1px solid #E6F5EB', borderRadius: '8px', padding: '12px' }}>
                  <div className="alert-decision" style={{ display: 'flex', gap: '8px', alignItems: 'flex-start' }}>
                    <CheckCircle2 size={18} style={{ color: '#16a34a', flexShrink: 0, marginTop: '2px' }} />
                    <div>
                      <strong style={{ color: '#28A745', fontSize: '12px' }}>Active and Tolerated</strong>
                      <p style={{ color: '#14532d', fontSize: '11px', margin: '4px 0 0', lineHeight: '1.4' }}>Family Planning method in use. No active danger signs or side effects reported.</p>
                    </div>
                  </div>
                </div>
              )}

              {/* Contraceptive Status Section */}
              <div className="profile-section" style={{ borderBottom: '1px solid #f1f5f9', paddingBottom: '12px' }}>
                <h4 style={{ margin: '0 0 10px 0', fontSize: '11px', fontWeight: '700', color: '#6B7280', textTransform: 'uppercase', letterSpacing: '0.5px' }}>Contraceptive Status</h4>
                <dl className="profile-details" style={{ display: 'grid', gap: '6px', margin: 0 }}>
                  <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '12px' }}>
                    <dt style={{ color: '#64748b' }}>Active Method</dt>
                    <dd style={{ fontWeight: '700', color: '#1e293b' }}>{latestInitiation?.data?.method || 'Not Initiated'}</dd>
                  </div>
                  <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '12px' }}>
                    <dt style={{ color: '#64748b' }}>Initiation Date</dt>
                    <dd style={{ fontWeight: '600', color: '#1e293b' }}>{formatDate(latestInitiation?.data?.methodStartDate)}</dd>
                  </div>
                  <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '12px' }}>
                    <dt style={{ color: '#64748b' }}>Adherence / Tolerance</dt>
                    <dd style={{ fontWeight: '600', color: '#1e293b' }}>{latestInitiation?.data?.adherence || '-'}</dd>
                  </div>
                  <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '12px' }}>
                    <dt style={{ color: '#64748b' }}>Dispensed Qty</dt>
                    <dd style={{ fontWeight: '600', color: '#1e293b' }}>{latestInitiation?.data?.quantityDispensed || '-'}</dd>
                  </div>
                </dl>
              </div>

              {/* Clinical Snapshot Section */}
              <div className="profile-section" style={{ borderBottom: '1px solid #f1f5f9', paddingBottom: '12px' }}>
                <h4 style={{ margin: '0 0 10px 0', fontSize: '11px', fontWeight: '700', color: '#6B7280', textTransform: 'uppercase', letterSpacing: '0.5px' }}>Clinical Snapshot</h4>
                <dl className="profile-details" style={{ display: 'grid', gap: '6px', margin: 0 }}>
                  <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '12px' }}>
                    <dt style={{ color: '#64748b' }}>Latest Weight</dt>
                    <dd style={{ fontWeight: '600', color: '#1e293b' }}>{latestMonitoring?.data?.weight ? `${latestMonitoring.data.weight} kg` : '-'}</dd>
                  </div>
                  <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '12px' }}>
                    <dt style={{ color: '#64748b' }}>Blood Pressure</dt>
                    <dd style={{ fontWeight: '600', color: '#1e293b' }}>{latestMonitoring?.data?.bloodPressure || '-'}</dd>
                  </div>
                  <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '12px' }}>
                    <dt style={{ color: '#64748b' }}>Temperature</dt>
                    <dd style={{ fontWeight: '600', color: '#1e293b' }}>{latestMonitoring?.data?.temperature ? `${latestMonitoring.data.temperature} °C` : '-'}</dd>
                  </div>
                </dl>
              </div>

              {/* Workflow Care Journey Timeline */}
              <div className="profile-section" style={{ borderBottom: '1px solid #f1f5f9', paddingBottom: '12px' }}>
                <h4 style={{ margin: '0 0 12px 0', fontSize: '11px', fontWeight: '700', color: '#6B7280', textTransform: 'uppercase', letterSpacing: '0.5px' }}>Care Stage Journey</h4>
                <div className="timeline-container" style={{ display: 'grid', gap: '12px', position: 'relative', paddingLeft: '4px' }}>
                  
                  {/* Vertical Timeline Connector Line */}
                  <div style={{
                    position: 'absolute',
                    left: '15px',
                    top: '12px',
                    bottom: '12px',
                    width: '2px',
                    background: '#e2e8f0',
                    zIndex: 1
                  }} />

                  {stageTimeline.map(({ key, title, completed, date }) => {
                    const config = FP_STAGE_CONFIGS[key] || { color: '#64748b' };
                    const isCurrentFormStage = activeStage === key;
                    return (
                      <div 
                        key={key} 
                        style={{ display: 'flex', gap: '12px', position: 'relative', cursor: 'pointer' }} 
                        onClick={() => chooseStage(key)}
                      >
                        <div style={{
                          width: '24px',
                          height: '24px',
                          borderRadius: '50%',
                          background: completed ? config.color : isCurrentFormStage ? 'white' : '#f1f5f9',
                          border: `2px solid ${completed ? config.color : isCurrentFormStage ? config.color : '#cbd5e1'}`,
                          display: 'grid',
                          placeItems: 'center',
                          color: completed ? 'white' : config.color,
                          zIndex: 2,
                          boxShadow: '0 1px 3px rgba(0,0,0,0.05)'
                        }}>
                          {completed ? (
                            <CheckCircle2 size={12} strokeWidth={3} />
                          ) : (
                            <div style={{ width: '6px', height: '6px', borderRadius: '50%', background: isCurrentFormStage ? config.color : '#94a3b8' }} />
                          )}
                        </div>
                        <div style={{ flex: 1, paddingLeft: '2px' }}>
                          <div style={{ 
                            fontSize: '12px', 
                            fontWeight: completed || isCurrentFormStage ? '700' : '500', 
                            color: isCurrentFormStage ? '#0f172a' : completed ? '#334155' : '#64748b' 
                          }}>
                            {title}
                          </div>
                          <small style={{ fontSize: '10px', color: '#94a3b8' }}>
                            {completed ? `Completed ${formatDate(date)}` : isCurrentFormStage ? 'Active Step' : 'Pending'}
                          </small>
                        </div>
                      </div>
                    );
                  })}
                </div>
              </div>

              {/* Sidebar Action Buttons */}
              <div className="profile-actions" style={{ display: 'grid', gap: '8px', paddingTop: '4px' }}>
                <button 
                  type="button" 
                  className="action-btn primary" 
                  onClick={() => chooseStage('method-initiation')} 
                  style={{
                    display: 'inline-flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    gap: '8px',
                    minHeight: '34px',
                    background: '#16a34a',
                    color: 'white',
                    border: 0,
                    borderRadius: '6px',
                    fontSize: '12px',
                    fontWeight: '600',
                    cursor: 'pointer'
                  }}
                >
                  <Zap size={14} />
                  Initiate Method
                </button>
                <button 
                  type="button" 
                  className="action-btn secondary" 
                  onClick={() => chooseStage('clinical-monitoring')} 
                  style={{
                    display: 'inline-flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    gap: '8px',
                    minHeight: '34px',
                    background: '#f8fafc',
                    color: '#6B7280',
                    border: '1px solid #cbd5e1',
                    borderRadius: '6px',
                    fontSize: '12px',
                    fontWeight: '600',
                    cursor: 'pointer'
                  }}
                >
                  <HeartPulse size={14} />
                  Record Check-up
                </button>
                <button 
                  type="button" 
                  className="action-btn secondary" 
                  onClick={() => chooseStage('followup-resupply')} 
                  style={{
                    display: 'inline-flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    gap: '8px',
                    minHeight: '34px',
                    background: '#f8fafc',
                    color: '#6B7280',
                    border: '1px solid #cbd5e1',
                    borderRadius: '6px',
                    fontSize: '12px',
                    fontWeight: '600',
                    cursor: 'pointer'
                  }}
                >
                  <RefreshCcw size={14} />
                  Dispense Resupply
                </button>
              </div>

            </div>
          )}
        </aside>

      </div>
    </div>
  );
}

