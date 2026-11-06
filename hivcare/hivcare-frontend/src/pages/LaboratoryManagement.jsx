import React, { useEffect, useMemo, useState } from 'react';
import {
  Activity,
  AlertCircle,
  AlertTriangle,
  BarChart3,
  Bell,
  Box,
  CheckCircle2,
  ClipboardCheck,
  ClipboardList,
  Clock,
  Cog,
  FlaskConical,
  PackageSearch,
  Printer,
  RefreshCcw,
  Save,
  Send,
  Settings,
  TestTube2,
  Truck,
  Database,
  Microscope,
  Thermometer,
  FileCheck2
} from 'lucide-react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';
import { Histogram, HorizontalBars, MetricGauge, PieChart } from '../components/SmartCharts.jsx';
import ClientSearchInput from '../components/ClientSearchInput.jsx';
import WaitingQueuePanel from '../components/WaitingQueuePanel.jsx';

const today = new Date().toISOString().slice(0, 10);

const DEFAULT_SETTINGS = {
  tatTargetDaysViralLoad: 5,
  tatTargetDaysPcr: 4,
  tatTargetHoursCbc: 2,
  defaultLabName: 'NRL',
  suppressionThreshold: 1000
};

const DEFAULT_REQUEST_FORM = {
  clientId: '',
  requestDate: today,
  tests: [],
  otherTests: '',
  clinicalIndication: '',
  priority: 'Routine',
  pregnancyStatus: '',
  notes: ''
};

const DEFAULT_SAMPLE_FORM = {
  labId: '',
  collectionDate: today,
  sampleId: '',
  sampleType: 'Plasma',
  collector: '',
  packedDate: '',
  dispatchedDate: '',
  receivedAtLabDate: '',
  receptionStatus: 'Pending',
  temperatureOk: 'Yes',
  volumeOk: 'Yes',
  integrityOk: 'Yes',
  rejectionReason: ''
};

const DEFAULT_PROCESSING_FORM = {
  labId: '',
  queuedDate: '',
  analyzedDate: '',
  qcStatus: 'Pending',
  validatedDate: '',
  validator: '',
  resultDate: '',
  resultValue: '',
  resultUnit: '',
  releasedDate: '',
  dispatchStatus: 'Pending',
  dispatchMethod: 'Electronic'
};


const DEFAULT_INVENTORY_FORM = {
  itemName: '',
  lotNumber: '',
  expirationDate: '',
  quantity: '',
  unit: '',
  status: 'Active'
};

const DEFAULT_EQUIPMENT_FORM = {
  name: '',
  model: '',
  serialNumber: '',
  status: 'Online',
  lastCalibration: '',
  nextCalibration: ''
};

const REQUEST_CATEGORIES = [
  ['HIV Monitoring', ['Viral Load', 'CD4']],
  ['EID', ['PCR']],
  ['TB/HIV', ['GeneXpert', 'TB LAM']],
  ['Chemistry', ['ALT', 'AST', 'Creatinine', 'Urea']],
  ['Hematology', ['CBC', 'Hemoglobin', 'WBC', 'Platelets']],
  ['Serology', ['Hepatitis', 'Syphilis']]
];

const SAMPLE_TYPE_BY_TEST = {
  'Viral Load': 'Plasma',
  PCR: 'DBS',
  CBC: 'EDTA',
  Creatinine: 'Serum',
  ALT: 'Serum',
  AST: 'Serum'
};

const LAB_VIEWS = [
  ['dashboard', 'Laboratory Dashboard', Activity],
  ['requests', 'Test Requests', TestTube2],
  ['collection', 'Sample Collection', FlaskConical],
  ['transport', 'Sample Transportation', Truck],
  ['reception', 'Sample Reception', PackageSearch],
  ['processing', 'Laboratory Processing', Box],
  ['validation', 'Result Validation', ClipboardCheck],
  ['dispatch', 'Result Dispatch', Send],
  ['rejected', 'Rejected Samples', AlertTriangle],
  ['tat', 'Turnaround Time Monitoring', Clock],
  ['analytics', 'Laboratory Analytics', BarChart3],
  ['quality', 'Data Quality Center', ClipboardList],
  ['settings', 'Settings', Settings],
  ['inventory', 'Inventory & Reagents', Database],
  ['equipment', 'Equipment Interfacing', Microscope],
];

const TAB_COLORS = {
  dashboard: '#0f172a',
  requests: '#2563eb',
  collection: '#0f766e',
  transport: '#6366f1',
  reception: '#f59e0b',
  processing: '#8b5cf6',
  validation: '#16a34a',
  dispatch: '#28A745',
  rejected: '#dc2626',
  tat: '#D97706',
  analytics: '#06b6d4',
  quality: '#6B7280',
  settings: '#9ca3af',

  inventory: '#0284c7',
  equipment: '#8b5cf6',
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

function daysBetween(start, end) {
  const startDate = toDate(start);
  const endDate = toDate(end);
  if (!startDate || !endDate) return null;
  return Math.floor((endDate - startDate) / 86400000);
}

function numberValue(value) {
  const parsed = Number(String(value ?? '').trim());
  return Number.isFinite(parsed) ? parsed : null;
}

function resultCategory(testName, value, settings = DEFAULT_SETTINGS) {
  if (String(testName || '').toLowerCase().includes('viral')) {
    const result = numberValue(value);
    if (result === null) return 'Pending';
    return result >= Number(settings.suppressionThreshold || 1000) ? 'Unsuppressed' : 'Suppressed';
  }
  if (String(value || '').trim() === '') return 'Pending';
  return 'Available';
}

function statusTone(status) {
  if (['Released', 'Validated', 'Pass', 'Available', 'Suppressed'].includes(status)) return 'success';
  if (['Pending', 'Queued', 'Packed', 'In Transit', 'Received', 'Processing'].includes(status)) return 'warning';
  if (['Rejected', 'Failed', 'Unsuppressed', 'Delayed'].includes(status)) return 'danger';
  return 'muted';
}

function StatusPill({ value }) {
  return <span className={`vl-pill ${statusTone(value)}`}>{value || '-'}</span>;
}

function Field({ label, children, className = '' }) {
  return <label className={className}>{label}{children}</label>;
}

function clientLabel(client) {
  if (!client) return '';
  return `${client.fullName || 'Unnamed client'} - ${client.patientId || client.code || client.id}`;
}

function guessSampleType(request = {}) {
  const tests = request.tests || request.labTests || [];
  const first = Array.isArray(tests) ? tests[0] : '';
  return SAMPLE_TYPE_BY_TEST[first] || 'Plasma';
}

export default function LaboratoryManagement({ clients = [], onSaved, waitingQueue = [] }) {
  const [activeView, setActiveView] = useState('dashboard');
  
  const labQueue = useMemo(() => {
    return (waitingQueue || []).filter((item) => item.service === 'Laboratory Management');
  }, [waitingQueue]);
  const [records, setRecords] = useState([]);
  const [inventory, setInventory] = useState([]);
  const [equipment, setEquipment] = useState([]);
  const [inventoryForm, setInventoryForm] = useState(DEFAULT_INVENTORY_FORM);
  const [equipmentForm, setEquipmentForm] = useState(DEFAULT_EQUIPMENT_FORM);

  const [settings, setSettings] = useState(() => {
    try {
      return { ...DEFAULT_SETTINGS, ...(JSON.parse(localStorage.getItem('medisoft.lab.settings') || '{}')) };
    } catch {
      return DEFAULT_SETTINGS;
    }
  });

  const dynamicLabTests = useMemo(() => {
    try {
      const localSettings = JSON.parse(localStorage.getItem('medisoft.hiv.systemSettings') || '{}');
      if (localSettings.labTests) {
        return localSettings.labTests.filter(m => m.enabled !== false).map(m => m.name);
      }
    } catch (e) {}
    // Fallback to default
    return ['Viral Load', 'CD4', 'PCR', 'GeneXpert', 'TB LAM', 'ALT', 'AST', 'Creatinine', 'Urea', 'CBC', 'Hemoglobin', 'WBC', 'Platelets', 'Hepatitis', 'Syphilis'];
  }, []);
  const [settingsForm, setSettingsForm] = useState(settings);
  const [selectedClientId, setSelectedClientId] = useState('');
  const [requestForm, setRequestForm] = useState(DEFAULT_REQUEST_FORM);
  const [sampleForm, setSampleForm] = useState(DEFAULT_SAMPLE_FORM);
  const [processingForm, setProcessingForm] = useState(DEFAULT_PROCESSING_FORM);
  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');

  async function loadRecords() {
    setLoading(true);
    setError('');
    try {
      const data = await axiosClient.get('', apiRoute('labs'));
      setRecords(data.records || data.labs || []);
      try {
        const invData = await axiosClient.get('', apiRoute('lab-inventory'));
        setInventory(invData.inventory || []);
      } catch {}
      try {
        const eqData = await axiosClient.get('', apiRoute('lab-equipment'));
        setEquipment(eqData.equipment || []);
      } catch {}

    } catch {
      setRecords([]);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    loadRecords();
  }, []);

  useEffect(() => {
    if (!selectedClientId && clients[0]?.id) {
      setSelectedClientId(clients[0].id);
      setRequestForm((current) => ({ ...current, clientId: clients[0].id }));
    }
  }, [clients, selectedClientId]);

  const rows = useMemo(() => {
    const clientMap = new Map(clients.map((c) => [c.id, c]));
    return (records || []).map((record) => {
      const client = clientMap.get(record.clientId) || {};
      const tests = record.tests || record.labTests || [];
      const testLabel = Array.isArray(tests) ? tests.join(', ') : String(tests || '');
      const tatDays = daysBetween(record.collectionDate || record.sampleCollectionDate, record.releasedDate || record.resultReleasedDate || record.resultDate);
      const tatStatus = tatDays === null ? 'Pending' : tatDays > Number(settings.tatTargetDaysViralLoad || 5) ? 'Delayed' : 'On time';
      const category = recordCategory(record, testLabel);
      const resultStatus = resultCategory(testLabel, record.resultValue || record.viralLoadResult || record.resultCopiesMl, settings);
      const qcStatus = record.qcStatus || (record.receptionStatus === 'Rejected' ? 'Failed' : 'Pending');
      const dispatchStatus = record.dispatchStatus || (record.releasedDate ? 'Released' : 'Pending');
      const stage = record.stage || inferStage(record);

      return {
        ...record,
        client,
        clientName: client.fullName || record.patientName || '-',
        testLabel,
        category,
        stage,
        resultStatus,
        qcStatus,
        dispatchStatus,
        tatDays,
        tatStatus
      };
    });
  }, [clients, records, settings]);

  const summary = useMemo(() => {
    const requested = rows.filter((r) => r.stage === 'Requested').length;
    const collected = rows.filter((r) => r.stage === 'Collected').length;
    const pending = rows.filter((r) => ['Requested', 'Collected', 'In Transit', 'Received', 'Processing', 'Validated'].includes(r.stage)).length;
    const released = rows.filter((r) => r.stage === 'Released').length;
    const rejected = rows.filter((r) => r.stage === 'Rejected').length;
    const delayed = rows.filter((r) => r.tatStatus === 'Delayed').length;
    const viralLoadPending = rows.filter((r) => String(r.testLabel).toLowerCase().includes('viral') && r.stage !== 'Released' && r.stage !== 'Rejected').length;
    const pcrPending = rows.filter((r) => String(r.testLabel).toLowerCase().includes('pcr') && r.stage !== 'Released' && r.stage !== 'Rejected').length;
    return { requested, collected, pending, released, rejected, delayed, viralLoadPending, pcrPending };
  }, [rows]);

  function recordCategory(record, testLabel) {
    const text = String(testLabel || '').toLowerCase();
    if (text.includes('viral')) return 'Viral Load Testing';
    if (text.includes('pcr')) return 'EID / PCR Testing';
    if (text.includes('cd4')) return 'CD4 Monitoring';
    if (text.includes('genexpert') || text.includes('tb')) return 'TB/HIV Laboratory';
    if (text.includes('alt') || text.includes('ast') || text.includes('creatinine') || text.includes('urea')) return 'Chemistry';
    if (text.includes('cbc') || text.includes('hemoglobin') || text.includes('plate')) return 'Hematology';
    return record.requestCategory || 'Other';
  }

  function inferStage(record = {}) {
    const status = String(record.status || record.labStatus || '').toLowerCase();
    if (status.includes('reject')) return 'Rejected';
    if (record.releasedDate || record.resultReleasedDate) return 'Released';
    if (record.validatedDate) return 'Validated';
    if (record.analyzedDate) return 'Processing';
    if (record.receivedAtLabDate) return 'Received';
    if (record.dispatchedDate) return 'In Transit';
    if (record.collectionDate || record.sampleCollectionDate) return 'Collected';
    return 'Requested';
  }

  function chooseClient(value) {
    setSelectedClientId(value);
    setRequestForm((current) => ({ ...current, clientId: value }));
  }

  function resetForms() {
    setRequestForm((current) => ({ ...DEFAULT_REQUEST_FORM, clientId: current.clientId || selectedClientId || '' }));
    setSampleForm(DEFAULT_SAMPLE_FORM);
    setProcessingForm(DEFAULT_PROCESSING_FORM);
    setInventoryForm(DEFAULT_INVENTORY_FORM);
    setEquipmentForm(DEFAULT_EQUIPMENT_FORM);

  }

  async function saveRequest(event) {
    event.preventDefault();
    if (!requestForm.clientId) {
      setError('Client is required.');
      return;
    }
    if (!requestForm.tests.length && !String(requestForm.otherTests || '').trim()) {
      setError('Select at least one test.');
      return;
    }
    setSaving(true);
    setMessage('');
    setError('');
    try {
      const payload = {
        clientId: requestForm.clientId,
        date: requestForm.requestDate,
        labTests: requestForm.tests,
        otherTests: requestForm.otherTests,
        priority: requestForm.priority,
        labStatus: 'Requested',
        clinicalIndication: requestForm.clinicalIndication,
        pregnancyStatus: requestForm.pregnancyStatus,
        notes: requestForm.notes
      };
      await axiosClient.post('', payload, apiRoute('labs'));
      setMessage('Lab request saved.');
      resetForms();
      await loadRecords();
      await onSaved?.();
    } catch (err) {
      setError(err.message || 'Failed to save lab request.');
    } finally {
      setSaving(false);
    }
  }

  async function saveSample(event) {
    event.preventDefault();
    if (!sampleForm.labId) {
      setError('Select a lab request.');
      return;
    }
    setSaving(true);
    setMessage('');
    setError('');
    try {
      const payload = {
        id: sampleForm.labId,
        stage: 'Collected',
        collectionDate: sampleForm.collectionDate,
        sampleId: sampleForm.sampleId,
        sampleType: sampleForm.sampleType,
        collector: sampleForm.collector,
        packedDate: sampleForm.packedDate,
        dispatchedDate: sampleForm.dispatchedDate,
        receivedAtLabDate: sampleForm.receivedAtLabDate,
        receptionStatus: sampleForm.receptionStatus,
        temperatureOk: sampleForm.temperatureOk,
        volumeOk: sampleForm.volumeOk,
        integrityOk: sampleForm.integrityOk,
        rejectionReason: sampleForm.rejectionReason
      };
      await axiosClient.post('', payload, apiRoute('labs/update'));
      setMessage('Sample tracking saved.');
      setSampleForm(DEFAULT_SAMPLE_FORM);
      await loadRecords();
    } catch (err) {
      setError(err.message || 'Failed to save sample tracking.');
    } finally {
      setSaving(false);
    }
  }

  async function saveProcessing(event) {
    event.preventDefault();
    if (!processingForm.labId) {
      setError('Select a lab request.');
      return;
    }
    setSaving(true);
    setMessage('');
    setError('');
    try {
      const payload = {
        id: processingForm.labId,
        stage: processingStage(processingForm),
        queuedDate: processingForm.queuedDate,
        analyzedDate: processingForm.analyzedDate,
        qcStatus: processingForm.qcStatus,
        validatedDate: processingForm.validatedDate,
        validator: processingForm.validator,
        resultDate: processingForm.resultDate,
        resultValue: processingForm.resultValue,
        resultUnit: processingForm.resultUnit,
        releasedDate: processingForm.releasedDate,
        dispatchStatus: processingForm.dispatchStatus,
        dispatchMethod: processingForm.dispatchMethod
      };
      await axiosClient.post('', payload, apiRoute('labs/update'));
      setMessage('Processing / results saved.');
      setProcessingForm(DEFAULT_PROCESSING_FORM);
    setInventoryForm(DEFAULT_INVENTORY_FORM);
    setEquipmentForm(DEFAULT_EQUIPMENT_FORM);

      await loadRecords();
    } catch (err) {
      setError(err.message || 'Failed to save processing result.');
    } finally {
      setSaving(false);
    }
  }

  
  async function saveInventory(event) {
    event.preventDefault();
    setSaving(true);
    setMessage('');
    setError('');
    try {
      const payload = {
        inventory: [...inventory, { ...inventoryForm, id: Date.now().toString() }]
      };
      await axiosClient.post('', payload, apiRoute('lab-inventory'));
      setMessage('Inventory item saved.');
      setInventory(payload.inventory);
      setInventoryForm(DEFAULT_INVENTORY_FORM);
    } catch (err) {
      setError(err.message || 'Failed to save inventory.');
    } finally {
      setSaving(false);
    }
  }

  async function saveEquipment(event) {
    event.preventDefault();
    setSaving(true);
    setMessage('');
    setError('');
    try {
      const payload = {
        equipment: [...equipment, { ...equipmentForm, id: Date.now().toString() }]
      };
      await axiosClient.post('', payload, apiRoute('lab-equipment'));
      setMessage('Equipment saved.');
      setEquipment(payload.equipment);
      setEquipmentForm(DEFAULT_EQUIPMENT_FORM);
    } catch (err) {
      setError(err.message || 'Failed to save equipment.');
    } finally {
      setSaving(false);
    }
  }

  function getReferenceRange(testLabel) {
    const text = String(testLabel || '').toLowerCase();
    if (text.includes('alt')) return { min: 7, max: 55, unit: 'U/L' };
    if (text.includes('ast')) return { min: 8, max: 48, unit: 'U/L' };
    if (text.includes('creatinine')) return { min: 0.7, max: 1.3, unit: 'mg/dL' };
    if (text.includes('wbc')) return { min: 4.5, max: 11.0, unit: 'x10^9/L' };
    if (text.includes('hemoglobin')) return { min: 12.0, max: 17.5, unit: 'g/dL' };
    if (text.includes('platelet')) return { min: 150, max: 450, unit: 'x10^9/L' };
    return null;
  }
  
  function getResultFlag(testLabel, value) {
    const range = getReferenceRange(testLabel);
    if (!range) return '';
    const num = Number(value);
    if (isNaN(num) || String(value).trim() === '') return '';
    if (num < range.min) return 'Low';
    if (num > range.max) return 'High';
    return 'Normal';
  }

  function processingStage(form) {
    if (form.dispatchStatus === 'Released' || form.releasedDate) return 'Released';
    if (form.validatedDate) return 'Validated';
    if (form.analyzedDate || form.resultValue) return 'Processing';
    if (form.queuedDate) return 'Queued';
    return 'Received';
  }

  function saveSettings(event) {
    event.preventDefault();
    const next = {
      ...DEFAULT_SETTINGS,
      ...settingsForm,
      tatTargetDaysViralLoad: Number(settingsForm.tatTargetDaysViralLoad) || DEFAULT_SETTINGS.tatTargetDaysViralLoad,
      tatTargetDaysPcr: Number(settingsForm.tatTargetDaysPcr) || DEFAULT_SETTINGS.tatTargetDaysPcr,
      tatTargetHoursCbc: Number(settingsForm.tatTargetHoursCbc) || DEFAULT_SETTINGS.tatTargetHoursCbc,
      suppressionThreshold: Number(settingsForm.suppressionThreshold) || DEFAULT_SETTINGS.suppressionThreshold
    };
    localStorage.setItem('medisoft.lab.settings', JSON.stringify(next));
    setSettings(next);
    setSettingsForm(next);
    setMessage('Laboratory settings saved.');
  }

  function DashboardView() {
    const alerts = [
      summary.delayed > 0 && ['warning', `${summary.delayed} sample(s) exceed the turnaround-time target.`],
      summary.rejected > 0 && ['danger', `${summary.rejected} rejected sample(s) need corrective action.`],
      summary.viralLoadPending > 0 && ['warning', `${summary.viralLoadPending} viral load sample(s) pending processing.`]
    ].filter(Boolean);

    const kpis = [
      ['Tests Requested', summary.requested, 'Current period', TestTube2, TAB_COLORS.requests],
      ['Samples Collected', summary.collected, 'Total samples', FlaskConical, TAB_COLORS.collection],
      ['Samples Pending', summary.pending, 'Awaiting processing', ClipboardList, TAB_COLORS.processing],
      ['Results Released', summary.released, 'Completed', Send, TAB_COLORS.dispatch],
      ['Rejected Samples', summary.rejected, 'Quality monitoring', AlertTriangle, TAB_COLORS.rejected],
      ['VL Tests Pending', summary.viralLoadPending, 'Viral load queue', Activity, '#2C7BE5'],
      ['PCR Tests Pending', summary.pcrPending, 'EID monitoring', AlertCircle, '#2563eb'],
      ['Delayed Results', summary.delayed, 'TAT monitoring', Clock, TAB_COLORS.tat]
    ];

    return (
      <>
        {alerts.length ? (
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
            <div className="alert-content"><p>No immediate laboratory workflow alerts.</p></div>
          </div>
        )}

        <WaitingQueuePanel 
          queue={labQueue} 
          serviceName="Laboratory Management" 
          onServePatient={(id) => {
            chooseClient(id);
            setActiveView('requests');
          }} 
        />

        <div className="kpi-dashboard">
          {kpis.map(([label, value, hint, Icon, color]) => (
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

        {rows.length > 0 ? (
          <>
            <div className="analytics-grid">
              <PieChart title="Workflow Stage" subtitle="End-to-end sample tracking" data={countBy(rows, 'stage')} />
              <HorizontalBars title="Test Categories" subtitle="HIV, TB/HIV, chemistry, hematology" data={countBy(rows, 'category')} />
              <Histogram title="Rejection Reasons" subtitle="Top sample quality issues" data={countBy(rows.filter((r) => r.stage === 'Rejected'), 'rejectionReason', 'Unknown')} />
              <MetricGauge title="On-time Results" value={rows.filter((r) => r.tatStatus === 'On time').length} total={Math.max(1, rows.filter((r) => r.tatStatus !== 'Pending').length)} helper="Turnaround time performance" />
            </div>
            <LabTable title="Priority Laboratory Queue" rows={rows.slice(0, 12)} />
          </>
        ) : (
          <div className="empty-state" style={{ marginTop: '30px', padding: '40px', background: '#f8fafc', borderRadius: '12px', border: '1px dashed #cbd5e1' }}>
            <Activity size={48} style={{ color: '#94a3b8', margin: '0 auto 16px', display: 'block' }} />
            <h3 style={{ textAlign: 'center', margin: '0 0 8px' }}>No Laboratory Requests Yet</h3>
            <p style={{ textAlign: 'center', color: '#64748b', margin: 0 }}>Create a new test request to start seeing workflow metrics and analytics.</p>
          </div>
        )}
      </>
    );
  }

  function countBy(inputRows, key, fallback = 'Unknown') {
    return (inputRows || []).reduce((counts, row) => {
      const value = row[key] || fallback;
      counts[value] = (counts[value] || 0) + 1;
      return counts;
    }, {});
  }

  function LabTable({ title, rows: tableRows = [] }) {
    return (
      <section className="panel">
        <div className="section-title">
          <div>
            <h2>{title}</h2>
            <span>{tableRows.length} records</span>
          </div>
        </div>
        <div className="table-scroll">
          <table className="vl-table">
            <thead>
              <tr>
                <th>Request</th>
                <th>Patient</th>
                <th>Tests</th>
                <th>Priority</th>
                <th>Stage</th>
                <th>Result</th>
                <th>TAT</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              {tableRows.map((row) => (
                <tr key={row.id}>
                  <td>
                    <strong>{row.id}</strong>
                    <small>{formatDate(row.requestDate)}</small>
                  </td>
                  <td>
                    <strong>{row.clientName}</strong>
                    <small>{row.client?.patientId || row.client?.code || row.clientId}</small>
                  </td>
                  <td>{row.testLabel || '-'}</td>
                  <td><StatusPill value={row.priority || 'Routine'} /></td>
                  <td><StatusPill value={row.stage} /></td>
                  <td><StatusPill value={row.resultStatus} /></td>
                  <td>
                    {row.tatDays === null ? '-' : `${row.tatDays} days`}
                    <small>{row.tatStatus}</small>
                  </td>
                                    <td>
                    <div style={{ display: 'flex', gap: '4px' }}>
                      <button
                        type="button"
                        className="secondary-btn compact-action"
                        onClick={() => {
                          chooseClient(row.clientId);
                          setSampleForm((current) => ({
                            ...DEFAULT_SAMPLE_FORM,
                            ...current,
                            labId: row.id,
                            sampleType: row.sampleType || guessSampleType(row),
                            sampleId: row.sampleId || ''
                          }));
                          setProcessingForm((current) => ({ ...DEFAULT_PROCESSING_FORM, ...current, labId: row.id }));
                          setActiveView('collection');
                        }}
                      >
                        Open
                      </button>
                      {row.stage === 'Released' && (
                        <button
                          type="button"
                          className="primary-btn compact-action"
                          onClick={() => {
                            const printWindow = window.open('', '_blank');
                            printWindow.document.write(`
                              <html>
                                <head>
                                  <title>Laboratory Report - ${row.id}</title>
                                  <style>
                                    body { font-family: system-ui, sans-serif; padding: 40px; color: #1e293b; }
                                    .header { text-align: center; border-bottom: 2px solid #e2e8f0; padding-bottom: 20px; margin-bottom: 20px; }
                                    .patient-info { display: flex; justify-content: space-between; margin-bottom: 30px; background: #f8fafc; padding: 20px; border-radius: 8px; }
                                    table { width: 100%; border-collapse: collapse; margin-bottom: 40px; }
                                    th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e2e8f0; }
                                    th { background: #f1f5f9; font-weight: 600; }
                                    .footer { display: flex; justify-content: space-between; margin-top: 50px; padding-top: 20px; border-top: 1px solid #e2e8f0; }
                                    .flag-high, .flag-low { color: #dc2626; font-weight: bold; }
                                  </style>
                                </head>
                                <body>
                                  <div class="header">
                                    <h1>Health Facility Laboratory Report</h1>
                                    <p>Official Diagnostic Results</p>
                                  </div>
                                  <div class="patient-info">
                                    <div>
                                      <strong>Patient:</strong> ${row.clientName}<br/>
                                      <strong>ID:</strong> ${row.client?.patientId || row.clientId}<br/>
                                      <strong>Age/Sex:</strong> ${row.client?.age || 'N/A'} / ${row.client?.sex || 'N/A'}
                                    </div>
                                    <div>
                                      <strong>Request ID:</strong> ${row.id}<br/>
                                      <strong>Request Date:</strong> ${row.requestDate}<br/>
                                      <strong>Released Date:</strong> ${row.releasedDate || '-'}
                                    </div>
                                  </div>
                                  <table>
                                    <thead>
                                      <tr>
                                        <th>Test Name</th>
                                        <th>Result</th>
                                        <th>Units</th>
                                        <th>Reference Range</th>
                                        <th>Flag</th>
                                      </tr>
                                    </thead>
                                    <tbody>
                                      <tr>
                                        <td>${row.testLabel}</td>
                                        <td><strong>${row.resultValue || '-'}</strong></td>
                                        <td>${row.resultUnit || '-'}</td>
                                        <td>
                                          ${getResultFlag(row.testLabel, row.resultValue) !== '' ? 
                                            `${getReferenceRange(row.testLabel).min} - ${getReferenceRange(row.testLabel).max}` : 'N/A'
                                          }
                                        </td>
                                        <td class="flag-${String(getResultFlag(row.testLabel, row.resultValue)).toLowerCase()}">
                                          ${getResultFlag(row.testLabel, row.resultValue)}
                                        </td>
                                      </tr>
                                    </tbody>
                                  </table>
                                  <div class="footer">
                                    <div><strong>Validated by:</strong> ${row.validator || 'System'}<br/>${row.validatedDate || '-'}</div>
                                    <div><strong>Printed on:</strong> ${new Date().toLocaleDateString()}</div>
                                  </div>
                                </body>
                              </html>
                            `);
                            printWindow.document.close();
                            printWindow.print();
                          }}
                        >
                          Print
                        </button>
                      )}
                    </div>
                  </td>
                </tr>
              ))}
              {tableRows.length === 0 && <tr><td colSpan="8" className="empty-state">No laboratory records yet.</td></tr>}
            </tbody>
          </table>
        </div>
      </section>
    );
  }

  function TestRequestsView() {
    const tests = dynamicLabTests;
    const selectedTests = new Set(requestForm.tests);

    return (
      <form className="panel form-grid" onSubmit={saveRequest}>
        <div className="section-title span-2">
          <div>
            <h2>Test Requests</h2>
            <span>Smart request form: auto-fill patient, suggest tests, avoid duplicates</span>
          </div>
          <button type="submit" disabled={saving}><Save size={16} />{saving ? 'Saving...' : 'Save request'}</button>
        </div>

        {labQueue.length > 0 && (
          <div className="span-2" style={{
            background: 'linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%)',
            border: '1px solid #cbd5e1',
            borderRadius: '12px',
            padding: '16px',
            marginBottom: '12px',
            boxShadow: '0 4px 6px -1px rgba(0,0,0,0.05)'
          }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px' }}>
              <div>
                <h4 style={{ margin: 0, color: '#1e293b', fontSize: '15px', fontWeight: '600' }}>Active Lab Waiting Queue</h4>
                <p style={{ margin: '2px 0 0', color: '#64748b', fontSize: '12px' }}>There are {labQueue.length} patient(s) waiting for lab exams today</p>
              </div>
              <span className="vl-pill warning" style={{ fontSize: '11px', padding: '3px 8px' }}>Today's Workload</span>
            </div>
            <div className="table-scroll" style={{ maxHeight: '180px', border: '1px solid #e2e8f0', borderRadius: '8px', background: 'white' }}>
              <table style={{ margin: 0, width: '100%' }}>
                <thead>
                  <tr style={{ background: '#f8fafc' }}>
                    <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Patient Name</th>
                    <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Patient ID / Code</th>
                    <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Gender</th>
                    <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Age</th>
                    <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>DOB</th>
                    <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Medication</th>
                    <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>DSDM</th>
                    <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Line</th>
                    <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Enrollment Date</th>
                    <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Recent Visit</th>
                    <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Next Appt</th>
                    <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Recent VL Date</th>
                    <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Recent VL</th>
                    <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Source / Queue Type</th>
                    <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280' }} aria-label="Actions" />
                  </tr>
                </thead>
                <tbody>
                  {labQueue.map((item) => (
                    <tr key={item.id} style={{ borderBottom: '1px solid #f1f5f9' }}>
                      <td style={{ padding: '8px 12px', fontSize: '13px' }}><strong>{item.clientName}</strong></td>
                      <td style={{ padding: '8px 12px', fontSize: '12px', color: '#64748b' }}>{item.patientId}</td>
                      <td style={{ padding: '8px 12px', fontSize: '12px', color: '#6B7280' }}>{item.sex}</td>
                      <td style={{ padding: '8px 12px', fontSize: '12px', color: '#6B7280' }}>{item.age}</td>
                      <td style={{ padding: '8px 12px', fontSize: '12px', color: '#6B7280' }}>{item.dob || '-'}</td>
                      <td style={{ padding: '8px 12px', fontSize: '12px', color: '#6B7280' }}>{item.medicationText || item.currentMedications?.join(', ') || item.regimen || '-'}</td>
                      <td style={{ padding: '8px 12px', fontSize: '12px', color: '#6B7280' }}>{item.dsdmGroup || '-'}</td>
                      <td style={{ padding: '8px 12px', fontSize: '12px', color: '#6B7280' }}>{item.regimenLine || '-'}</td>
                      <td style={{ padding: '8px 12px', fontSize: '12px', color: '#6B7280' }}>{item.enrollmentDate || item.artStartDate || '-'}</td>
                      <td style={{ padding: '8px 12px', fontSize: '12px', color: '#6B7280' }}>{item.lastVisitDate || '-'}</td>
                      <td style={{ padding: '8px 12px', fontSize: '12px', color: '#6B7280' }}>{item.nextAppointmentDate || '-'}</td>
                      <td style={{ padding: '8px 12px', fontSize: '12px', color: '#6B7280' }}>{item.lastViralLoadDate || '-'}</td>
                      <td style={{ padding: '8px 12px', fontSize: '12px', color: '#6B7280' }}>{item.lastViralLoad || '-'}</td>
                      <td style={{ padding: '8px 12px', fontSize: '12px', color: '#64748b' }}><span className="vl-pill info" style={{ fontSize: '10px', padding: '1px 5px' }}>{item.source}</span></td>
                      <td style={{ padding: '8px 12px', textAlign: 'right' }}>
                        <button
                          type="button"
                          className="primary-btn compact-action"
                          onClick={() => chooseClient(item.clientId)}
                          style={{ minHeight: '28px', padding: '0 8px', fontSize: '11px', background: '#2563eb', color: 'white', borderRadius: '4px' }}
                        >
                          Serve Patient
                        </button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </div>
        )}

        <Field label="Client">
          <ClientSearchInput 
            clients={clients} 
            value={requestForm.clientId} 
            onChange={(id) => { chooseClient(id); setRequestForm((c) => ({ ...c, clientId: id })); }} 
            placeholder="Search client..." 
          />
        </Field>
        <Field label="Request date"><input type="date" value={requestForm.requestDate} onChange={(event) => setRequestForm((c) => ({ ...c, requestDate: event.target.value }))} /></Field>
        <Field label="Priority">
          <select value={requestForm.priority} onChange={(event) => setRequestForm((c) => ({ ...c, priority: event.target.value }))}>
            <option>Routine</option>
            <option>PMTCT</option>
            <option>Pediatric</option>
            <option>Repeat VL</option>
            <option>Critical</option>
          </select>
        </Field>
        <Field label="Clinical indication" className="span-2">
          <input value={requestForm.clinicalIndication} onChange={(event) => setRequestForm((c) => ({ ...c, clinicalIndication: event.target.value }))} placeholder="Due for VL, baseline labs, ART toxicity monitoring, TB symptoms..." />
        </Field>

        <div className="span-2">
          <Field label="Available tests (Multiple selection)">
            <select
              multiple
              size={10}
              value={requestForm.tests}
              onChange={(e) => {
                const selected = Array.from(e.target.selectedOptions).map((o) => o.value);
                setRequestForm((c) => ({ ...c, tests: selected }));
              }}
              style={{ width: '100%', padding: '8px', border: '1px solid #cbd5e1', borderRadius: '6px' }}
            >
              {tests.map((test) => (
                <option key={test} value={test} style={{ padding: '6px', cursor: 'pointer' }}>
                  {test}
                </option>
              ))}
            </select>
          </Field>
          <div style={{ marginTop: '10px' }}>
            <strong>Selected: </strong> 
            {requestForm.tests.length > 0 ? (
              <div style={{ display: 'flex', gap: '6px', flexWrap: 'wrap', marginTop: '6px' }}>
                {requestForm.tests.map(t => <span key={t} className="vl-pill info">{t}</span>)}
              </div>
            ) : (
              <span style={{ color: '#64748b' }}>None selected</span>
            )}
          </div>
        </div>

        <Field label="Other tests" className="span-2"><input value={requestForm.otherTests} onChange={(event) => setRequestForm((c) => ({ ...c, otherTests: event.target.value }))} /></Field>
        <Field label="Pregnancy status"><input value={requestForm.pregnancyStatus} onChange={(event) => setRequestForm((c) => ({ ...c, pregnancyStatus: event.target.value }))} placeholder="Pregnant / breastfeeding / not pregnant" /></Field>
        <Field label="Notes" className="span-2"><textarea rows="3" value={requestForm.notes} onChange={(event) => setRequestForm((c) => ({ ...c, notes: event.target.value }))} /></Field>
      </form>
    );
  }

  function SampleCollectionView() {
    const openRequests = rows.filter((r) => ['Requested', 'Collected', 'In Transit', 'Received'].includes(r.stage));
    return (
      <>
        <form className="panel form-grid" onSubmit={saveSample}>
          <div className="section-title span-2">
            <div>
              <h2>Sample Collection & Tracking</h2>
              <span>Barcode/sample ID, sample type, packing, dispatch, reception, and rejection logic</span>
            </div>
            <button type="submit" disabled={saving}><Save size={16} />{saving ? 'Saving...' : 'Save tracking'}</button>
          </div>
          <Field label="Lab request">
            <select value={sampleForm.labId} onChange={(event) => {
              const id = event.target.value;
              const record = rows.find((r) => r.id === id) || {};
              setSampleForm((c) => ({ ...c, labId: id, sampleType: record.sampleType || guessSampleType(record), sampleId: record.sampleId || '' }));
              chooseClient(record.clientId || selectedClientId);
            }}>
              <option value="">Select request</option>
              {openRequests.map((r) => <option key={r.id} value={r.id}>{r.id} - {r.clientName} ({r.testLabel})</option>)}
            </select>
          </Field>
          <Field label="Collection date"><input type="date" value={sampleForm.collectionDate} onChange={(event) => setSampleForm((c) => ({ ...c, collectionDate: event.target.value }))} /></Field>
          <Field label="Sample ID (barcode)"><input value={sampleForm.sampleId} onChange={(event) => setSampleForm((c) => ({ ...c, sampleId: event.target.value }))} placeholder="VL-2026-0001" /></Field>
          <Field label="Sample type">
            <select value={sampleForm.sampleType} onChange={(event) => setSampleForm((c) => ({ ...c, sampleType: event.target.value }))}>
              <option>Plasma</option>
              <option>DBS</option>
              <option>EDTA</option>
              <option>Serum</option>
              <option>Sputum</option>
            </select>
          </Field>
          <Field label="Collector"><input value={sampleForm.collector} onChange={(event) => setSampleForm((c) => ({ ...c, collector: event.target.value }))} placeholder="Nurse / Lab technician" /></Field>
          <Field label="Packed date"><input type="date" value={sampleForm.packedDate} onChange={(event) => setSampleForm((c) => ({ ...c, packedDate: event.target.value }))} /></Field>
          <Field label="Dispatched date"><input type="date" value={sampleForm.dispatchedDate} onChange={(event) => setSampleForm((c) => ({ ...c, dispatchedDate: event.target.value }))} /></Field>
          <Field label="Received at reference lab"><input type="date" value={sampleForm.receivedAtLabDate} onChange={(event) => setSampleForm((c) => ({ ...c, receivedAtLabDate: event.target.value }))} /></Field>
          <Field label="Reception status">
            <select value={sampleForm.receptionStatus} onChange={(event) => setSampleForm((c) => ({ ...c, receptionStatus: event.target.value }))}>
              <option>Pending</option>
              <option>Received</option>
              <option>Rejected</option>
            </select>
          </Field>
          <Field label="Temperature OK"><select value={sampleForm.temperatureOk} onChange={(event) => setSampleForm((c) => ({ ...c, temperatureOk: event.target.value }))}><option>Yes</option><option>No</option></select></Field>
          <Field label="Volume OK"><select value={sampleForm.volumeOk} onChange={(event) => setSampleForm((c) => ({ ...c, volumeOk: event.target.value }))}><option>Yes</option><option>No</option></select></Field>
          <Field label="Integrity OK"><select value={sampleForm.integrityOk} onChange={(event) => setSampleForm((c) => ({ ...c, integrityOk: event.target.value }))}><option>Yes</option><option>No</option></select></Field>
          <Field label="Rejection reason" className="span-2">
            <input value={sampleForm.rejectionReason} onChange={(event) => setSampleForm((c) => ({ ...c, rejectionReason: event.target.value }))} placeholder="Hemolyzed, insufficient volume, wrong container, delayed transport, missing form..." />
          </Field>
        </form>
        <LabTable title="Open Collection / Reception Queue" rows={openRequests} />
      </>
    );
  }

  function ProcessingView() {
    const processQueue = rows.filter((r) => ['Received', 'Queued', 'Processing', 'Validated'].includes(r.stage));
    const selectedRecord = processQueue.find(r => r.id === processingForm.labId) || {};
    const testLabel = selectedRecord.testLabel || '';

    return (
      <>
        <form className="panel form-grid" onSubmit={saveProcessing}>
          <div className="section-title span-2">
            <div>
              <h2>Laboratory Processing & Result Validation</h2>
              <span>Queue, analysis, QC, validation, and release workflow</span>
            </div>
            <button type="submit" disabled={saving}><Save size={16} />{saving ? 'Saving...' : 'Save result'}</button>
          </div>
          <Field label="Lab request">
            <select value={processingForm.labId} onChange={(event) => setProcessingForm((c) => ({ ...c, labId: event.target.value }))}>
              <option value="">Select request</option>
              {processQueue.map((r) => <option key={r.id} value={r.id}>{r.id} - {r.clientName} ({r.testLabel})</option>)}
            </select>
          </Field>
          <Field label="Queued date"><input type="date" value={processingForm.queuedDate} onChange={(event) => setProcessingForm((c) => ({ ...c, queuedDate: event.target.value }))} /></Field>
          <Field label="Analyzed date"><input type="date" value={processingForm.analyzedDate} onChange={(event) => setProcessingForm((c) => ({ ...c, analyzedDate: event.target.value }))} /></Field>
          <Field label="QC status"><select value={processingForm.qcStatus} onChange={(event) => setProcessingForm((c) => ({ ...c, qcStatus: event.target.value }))}><option>Pending</option><option>Pass</option><option>Failed</option></select></Field>
          <Field label="Validated date"><input type="date" value={processingForm.validatedDate} onChange={(event) => setProcessingForm((c) => ({ ...c, validatedDate: event.target.value }))} /></Field>
          <Field label="Validator"><input value={processingForm.validator} onChange={(event) => setProcessingForm((c) => ({ ...c, validator: event.target.value }))} placeholder="Lab manager" /></Field>
          <Field label="Result date"><input type="date" value={processingForm.resultDate} onChange={(event) => setProcessingForm((c) => ({ ...c, resultDate: event.target.value }))} /></Field>
          <Field label="Result value">
            <div style={{ display: 'flex', gap: '8px', alignItems: 'center' }}>
              <input value={processingForm.resultValue} onChange={(event) => setProcessingForm((c) => ({ ...c, resultValue: event.target.value }))} placeholder="250" style={{ flex: 1 }} />
              {processingForm.resultValue && getReferenceRange(testLabel) && (
                <span className={`vl-pill ${getResultFlag(testLabel, processingForm.resultValue) === 'Normal' ? 'success' : 'danger'}`}>
                  {getResultFlag(testLabel, processingForm.resultValue)}
                </span>
              )}
            </div>
          </Field>
          <Field label="Unit"><input value={processingForm.resultUnit} onChange={(event) => setProcessingForm((c) => ({ ...c, resultUnit: event.target.value }))} placeholder="copies/ml" /></Field>
          <Field label="Released date"><input type="date" value={processingForm.releasedDate} onChange={(event) => setProcessingForm((c) => ({ ...c, releasedDate: event.target.value, dispatchStatus: event.target.value ? 'Released' : c.dispatchStatus }))} /></Field>
          <Field label="Dispatch status"><select value={processingForm.dispatchStatus} onChange={(event) => setProcessingForm((c) => ({ ...c, dispatchStatus: event.target.value }))}><option>Pending</option><option>Released</option></select></Field>
          <Field label="Dispatch method"><select value={processingForm.dispatchMethod} onChange={(event) => setProcessingForm((c) => ({ ...c, dispatchMethod: event.target.value }))}><option>Electronic</option><option>SMS</option><option>Printed</option></select></Field>
        </form>
        <LabTable title="Processing & Validation Queue" rows={processQueue} />
      </>
    );
  }


  function TransportView() {
    const transitQueue = rows.filter((r) => ['Collected', 'Packed', 'In Transit'].includes(r.stage));
    return (
      <>
        <form className="panel form-grid" onSubmit={saveSample}>
          <div className="section-title span-2">
            <div>
              <h2>Sample Transportation</h2>
              <span>Courier tracking, dispatch records, and cold chain monitoring</span>
            </div>
            <button type="submit" disabled={saving}><Save size={16} />{saving ? 'Saving...' : 'Save transport'}</button>
          </div>
          <Field label="Lab request">
            <select value={sampleForm.labId} onChange={(event) => {
              const id = event.target.value;
              const record = rows.find((r) => r.id === id) || {};
              setSampleForm((c) => ({ ...c, labId: id }));
            }}>
              <option value="">Select request</option>
              {transitQueue.map((r) => <option key={r.id} value={r.id}>{r.id} - {r.clientName}</option>)}
            </select>
          </Field>
          <Field label="Packed date"><input type="date" value={sampleForm.packedDate} onChange={(event) => setSampleForm((c) => ({ ...c, packedDate: event.target.value }))} /></Field>
          <Field label="Dispatched date"><input type="date" value={sampleForm.dispatchedDate} onChange={(event) => setSampleForm((c) => ({ ...c, dispatchedDate: event.target.value }))} /></Field>
          <Field label="Courier Info"><input placeholder="Courier Name / Driver ID" /></Field>
          <Field label="Temperature at Dispatch"><input placeholder="e.g., 4°C" /></Field>
        </form>
        <LabTable title="Samples In Transit" rows={transitQueue} />
      </>
    );
  }

  function ReceptionView() {
    const receptionQueue = rows.filter((r) => ['In Transit', 'Received', 'Pending'].includes(r.stage));
    return (
      <>
        <form className="panel form-grid" onSubmit={saveSample}>
          <div className="section-title span-2">
            <div>
              <h2>Sample Reception Hub</h2>
              <span>Barcode scan, integrity verification, and acceptance/rejection</span>
            </div>
            <button type="submit" disabled={saving}><Save size={16} />{saving ? 'Saving...' : 'Save reception'}</button>
          </div>
          <Field label="Barcode / Request ID" className="span-2">
            <input type="search" placeholder="Scan Barcode..." autoFocus onKeyPress={(e) => {
              if (e.key === 'Enter') {
                e.preventDefault();
                const record = rows.find(r => r.sampleId === e.target.value || r.id === e.target.value);
                if (record) {
                  setSampleForm((c) => ({ ...c, labId: record.id, receptionStatus: 'Received', receivedAtLabDate: today }));
                }
              }
            }} />
          </Field>
          <Field label="Lab request">
            <select value={sampleForm.labId} onChange={(event) => {
              const id = event.target.value;
              setSampleForm((c) => ({ ...c, labId: id }));
            }}>
              <option value="">Select request</option>
              {receptionQueue.map((r) => <option key={r.id} value={r.id}>{r.id} - {r.clientName}</option>)}
            </select>
          </Field>
          <Field label="Received Date"><input type="date" value={sampleForm.receivedAtLabDate} onChange={(event) => setSampleForm((c) => ({ ...c, receivedAtLabDate: event.target.value }))} /></Field>
          <Field label="Reception Status">
            <select value={sampleForm.receptionStatus} onChange={(event) => setSampleForm((c) => ({ ...c, receptionStatus: event.target.value }))}>
              <option>Pending</option>
              <option>Received</option>
              <option>Rejected</option>
            </select>
          </Field>
          <Field label="Temperature OK"><select value={sampleForm.temperatureOk} onChange={(event) => setSampleForm((c) => ({ ...c, temperatureOk: event.target.value }))}><option>Yes</option><option>No</option></select></Field>
          <Field label="Volume OK"><select value={sampleForm.volumeOk} onChange={(event) => setSampleForm((c) => ({ ...c, volumeOk: event.target.value }))}><option>Yes</option><option>No</option></select></Field>
          <Field label="Integrity OK"><select value={sampleForm.integrityOk} onChange={(event) => setSampleForm((c) => ({ ...c, integrityOk: event.target.value }))}><option>Yes</option><option>No</option></select></Field>
          <Field label="Rejection reason" className="span-2">
            <input value={sampleForm.rejectionReason} onChange={(event) => setSampleForm((c) => ({ ...c, rejectionReason: event.target.value }))} placeholder="Hemolyzed, insufficient volume, wrong container..." />
          </Field>
        </form>
        <LabTable title="Pending Reception Queue" rows={receptionQueue} />
      </>
    );
  }

  function InventoryView() {
    return (
      <>
        <form className="panel form-grid" onSubmit={saveInventory}>
          <div className="section-title span-2">
            <div>
              <h2>Laboratory Inventory & Reagents</h2>
              <span>Track reagent stock levels, lot numbers, and expiration dates</span>
            </div>
            <button type="submit" disabled={saving}><Save size={16} />{saving ? 'Saving...' : 'Save item'}</button>
          </div>
          <Field label="Item / Reagent Name"><input required value={inventoryForm.itemName} onChange={(event) => setInventoryForm((c) => ({ ...c, itemName: event.target.value }))} placeholder="e.g. HIV 1+2 Rapid Test Kit" /></Field>
          <Field label="Lot Number"><input required value={inventoryForm.lotNumber} onChange={(event) => setInventoryForm((c) => ({ ...c, lotNumber: event.target.value }))} placeholder="LOT12345" /></Field>
          <Field label="Expiration Date"><input type="date" required value={inventoryForm.expirationDate} onChange={(event) => setInventoryForm((c) => ({ ...c, expirationDate: event.target.value }))} /></Field>
          <Field label="Quantity"><input type="number" required value={inventoryForm.quantity} onChange={(event) => setInventoryForm((c) => ({ ...c, quantity: event.target.value }))} /></Field>
          <Field label="Unit"><input value={inventoryForm.unit} onChange={(event) => setInventoryForm((c) => ({ ...c, unit: event.target.value }))} placeholder="Kits, Bottles, Vials" /></Field>
          <Field label="Status">
            <select value={inventoryForm.status} onChange={(event) => setInventoryForm((c) => ({ ...c, status: event.target.value }))}>
              <option>Active</option>
              <option>Quarantined</option>
              <option>Expired</option>
              <option>Depleted</option>
            </select>
          </Field>
        </form>
        <section className="panel">
          <div className="section-title">
            <h2>Current Inventory</h2>
          </div>
          <div className="table-scroll">
            <table className="vl-table">
              <thead><tr><th>Item</th><th>Lot Number</th><th>Expires</th><th>Stock Level</th><th>Status</th></tr></thead>
              <tbody>
                {inventory.map(item => (
                  <tr key={item.id}>
                    <td><strong>{item.itemName}</strong></td>
                    <td>{item.lotNumber}</td>
                    <td>{formatDate(item.expirationDate)}</td>
                    <td>{item.quantity} {item.unit}</td>
                    <td><StatusPill value={item.status} /></td>
                  </tr>
                ))}
                {inventory.length === 0 && <tr><td colSpan="5" className="empty-state">No inventory records.</td></tr>}
              </tbody>
            </table>
          </div>
        </section>
      </>
    );
  }

  function EquipmentView() {
    return (
      <>
        <form className="panel form-grid" onSubmit={saveEquipment}>
          <div className="section-title span-2">
            <div>
              <h2>Equipment Interfacing Hub</h2>
              <span>Register analyzers and track maintenance/calibration</span>
            </div>
            <button type="submit" disabled={saving}><Save size={16} />{saving ? 'Saving...' : 'Save equipment'}</button>
          </div>
          <Field label="Equipment Name"><input required value={equipmentForm.name} onChange={(event) => setEquipmentForm((c) => ({ ...c, name: event.target.value }))} placeholder="e.g. GeneXpert IV" /></Field>
          <Field label="Model / Brand"><input required value={equipmentForm.model} onChange={(event) => setEquipmentForm((c) => ({ ...c, model: event.target.value }))} /></Field>
          <Field label="Serial Number"><input value={equipmentForm.serialNumber} onChange={(event) => setEquipmentForm((c) => ({ ...c, serialNumber: event.target.value }))} /></Field>
          <Field label="Status">
            <select value={equipmentForm.status} onChange={(event) => setEquipmentForm((c) => ({ ...c, status: event.target.value }))}>
              <option>Online</option>
              <option>Offline</option>
              <option>Maintenance</option>
              <option>Broken</option>
            </select>
          </Field>
          <Field label="Last Calibration Date"><input type="date" value={equipmentForm.lastCalibration} onChange={(event) => setEquipmentForm((c) => ({ ...c, lastCalibration: event.target.value }))} /></Field>
          <Field label="Next Calibration Date"><input type="date" value={equipmentForm.nextCalibration} onChange={(event) => setEquipmentForm((c) => ({ ...c, nextCalibration: event.target.value }))} /></Field>
        </form>
        <div className="kpi-dashboard" style={{ gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))' }}>
          {equipment.map(eq => (
            <div className="kpi-card" key={eq.id} style={{ borderTopColor: eq.status === 'Online' ? '#16a34a' : '#dc2626' }}>
              <div className="kpi-header">
                <div><Microscope size={24} color={eq.status === 'Online' ? '#16a34a' : '#dc2626'} /></div>
                <span className="kpi-label">{eq.name}</span>
              </div>
              <p style={{ margin: '8px 0 0', fontWeight: 'bold' }}>{eq.model}</p>
              <p className="kpi-hint">Status: {eq.status}</p>
              <p className="kpi-hint">S/N: {eq.serialNumber || 'N/A'}</p>
            </div>
          ))}
        </div>
      </>
    );
  }

  function RejectedView() {
    const rejectedRows = rows.filter((r) => r.stage === 'Rejected');
    return (
      <>
        <div className="analytics-grid">
          <HorizontalBars title="Rejection Reasons" data={countBy(rejectedRows, 'rejectionReason', 'Unknown')} />
          <PieChart title="Rejected by Category" data={countBy(rejectedRows, 'category')} />
        </div>
        <LabTable title="Rejected Samples" rows={rejectedRows} />
      </>
    );
  }

  function TatView() {
    const ready = rows.filter((r) => r.tatDays !== null);
    const avg = Math.round((ready.reduce((sum, r) => sum + Number(r.tatDays || 0), 0) / Math.max(1, ready.length)) * 10) / 10;
    return (
      <>
        <div className="analytics-grid">
          <MetricGauge title="On-time (VL target)" value={rows.filter((r) => r.tatStatus === 'On time').length} total={Math.max(1, ready.length)} helper={`Average TAT: ${avg} days`} />
          <HorizontalBars title="TAT Status" data={countBy(rows.filter((r) => r.tatStatus !== 'Pending'), 'tatStatus')} />
          <Histogram title="TAT (days)" subtitle="Distribution of turnaround time" data={bucketTat(ready)} />
        </div>
        <LabTable title="Turnaround Time Tracking" rows={rows.filter((r) => r.collectionDate || r.sampleCollectionDate || r.resultDate || r.releasedDate)} />
      </>
    );
  }

  function bucketTat(readyRows) {
    const buckets = { '0-2': 0, '3-5': 0, '6-7': 0, '8-14': 0, '15+': 0 };
    readyRows.forEach((row) => {
      const value = Number(row.tatDays);
      if (!Number.isFinite(value)) return;
      if (value <= 2) buckets['0-2']++;
      else if (value <= 5) buckets['3-5']++;
      else if (value <= 7) buckets['6-7']++;
      else if (value <= 14) buckets['8-14']++;
      else buckets['15+']++;
    });
    return buckets;
  }

  function AnalyticsView() {
    return (
      <>
        <div className="analytics-grid">
          <PieChart title="Results Status" data={countBy(rows, 'resultStatus')} />
          <HorizontalBars title="Priority Mix" data={countBy(rows, 'priority', 'Routine')} />
          <Histogram title="Monthly Requests" data={countBy(rows, 'requestMonth', today.slice(0, 7))} emptyLabel="Requests are not timestamped yet." />
        </div>
        <LabTable title="Laboratory Records" rows={rows} />
      </>
    );
  }

  function QualityView() {
    const missingSampleId = rows.filter((r) => ['Collected', 'In Transit', 'Received', 'Processing', 'Validated', 'Released'].includes(r.stage) && !r.sampleId).length;
    const missingReception = rows.filter((r) => r.stage === 'Received' && !r.receptionStatus).length;
    const missingResult = rows.filter((r) => r.stage === 'Released' && (String(r.resultValue || '').trim() === '')).length;
    const issueCount = missingSampleId + missingReception + missingResult;
    const score = Math.max(0, 100 - issueCount * 8);
    return (
      <>
        <div className="analytics-grid">
          <MetricGauge title="Laboratory Data Quality Score" value={score} total={100} helper="Missing IDs, reception checks, and results completeness" />
          <HorizontalBars title="Quality Issues" data={{
            'Missing sample ID': missingSampleId,
            'Missing reception status': missingReception,
            'Missing result value': missingResult
          }} />
          <PieChart title="QC Status" data={countBy(rows.filter((r) => r.qcStatus), 'qcStatus')} />
        </div>
        <section className="panel">
          <div className="section-title"><h2>Data Quality Center</h2><span>Duplicate/missing/invalid checks for laboratory workflow completeness</span></div>
          <div className="cbs-quality-list">
            <article><strong>{missingSampleId}</strong><span>Records missing sample ID after collection</span></article>
            <article><strong>{missingReception}</strong><span>Records missing reception verification</span></article>
            <article><strong>{missingResult}</strong><span>Released results missing result value</span></article>
          </div>
        </section>
      </>
    );
  }

  function SettingsView() {
    return (
      <form className="panel form-grid" onSubmit={saveSettings}>
        <div className="section-title span-2">
          <div>
            <h2>Laboratory Settings</h2>
            <span>TAT targets, default lab, and clinical thresholds</span>
          </div>
          <button type="submit"><Save size={16} />Save settings</button>
        </div>
        <Field label="VL TAT target (days)"><input type="number" min="1" value={settingsForm.tatTargetDaysViralLoad} onChange={(event) => setSettingsForm((c) => ({ ...c, tatTargetDaysViralLoad: event.target.value }))} /></Field>
        <Field label="PCR TAT target (days)"><input type="number" min="1" value={settingsForm.tatTargetDaysPcr} onChange={(event) => setSettingsForm((c) => ({ ...c, tatTargetDaysPcr: event.target.value }))} /></Field>
        <Field label="CBC TAT target (hours)"><input type="number" min="1" value={settingsForm.tatTargetHoursCbc} onChange={(event) => setSettingsForm((c) => ({ ...c, tatTargetHoursCbc: event.target.value }))} /></Field>
        <Field label="Default lab"><input value={settingsForm.defaultLabName} onChange={(event) => setSettingsForm((c) => ({ ...c, defaultLabName: event.target.value }))} /></Field>
        <Field label="VL suppression threshold (copies/ml)"><input type="number" min="1" value={settingsForm.suppressionThreshold} onChange={(event) => setSettingsForm((c) => ({ ...c, suppressionThreshold: event.target.value }))} /></Field>
        <div className="span-2 vl-settings-actions">
          <button type="button" className="secondary-btn" onClick={() => setSettingsForm(DEFAULT_SETTINGS)}>Restore defaults</button>
          <button type="button" className="secondary-btn" onClick={() => setSettingsForm(settings)}>Discard unsaved changes</button>
        </div>
      </form>
    );
  }

  function Placeholder({ title, description }) {
    return (
      <section className="panel">
        <div className="section-title">
          <div>
            <h2>{title}</h2>
            <span>{description}</span>
          </div>
        </div>
        <p className="empty-state">
          This sub-module is defined in the Laboratory Management specification and is ready for implementation when the backend endpoints and data model are finalized.
        </p>
      </section>
    );
  }

  function ActiveView() {
    if (activeView === 'dashboard') return <DashboardView />;
    if (activeView === 'requests') return <TestRequestsView />;
    if (activeView === 'collection') return <SampleCollectionView />;
    if (activeView === 'processing' || activeView === 'validation' || activeView === 'dispatch') return <ProcessingView />;
    if (activeView === 'rejected') return <RejectedView />;
    if (activeView === 'tat') return <TatView />;
    if (activeView === 'analytics') return <AnalyticsView />;
    if (activeView === 'quality') return <QualityView />;
    if (activeView === 'settings') return <SettingsView />;

    if (activeView === 'transport') return <TransportView />;
    if (activeView === 'reception') return <ReceptionView />;
    if (activeView === 'inventory') return <InventoryView />;
    if (activeView === 'equipment') return <EquipmentView />;


    return <Placeholder title="Laboratory Module" description="Workflows and reporting outputs as per RBC/MoH laboratory workflows." />;
  }

  return (
    <div className="vl-page stack lab-page">
      {message && <div className="success">{message}</div>}
      {error && <div className="alert">{error}</div>}
      <div className="vl-toolbar">
        <button type="button" className="secondary-btn" onClick={loadRecords}><RefreshCcw size={16} />{loading ? 'Refreshing...' : 'Refresh'}</button>
        <button type="button" className="secondary-btn" onClick={() => { resetForms(); setMessage(''); setError(''); }}><Cog size={16} />New</button>
        <button type="button" className="secondary-btn" onClick={() => window.print()}><Printer size={16} />Print</button>
      </div>
      <div className="vl-menu" role="tablist" aria-label="Laboratory Management menu">
        {LAB_VIEWS.map(([key, label, Icon]) => {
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
        <aside className="patient-profile-panel">
          <div className="profile-sticky-header" style={{ borderLeftColor: TAB_COLORS[activeView] || '#2563eb' }}>
            <div className="header-row">
              <div>
                <h3 className="patient-name">Laboratory Header</h3>
                <div className="patient-meta">
                  <span className="badge">Smart lab workflow</span>
                  <span className="demographics">RBC/MoH aligned</span>
                </div>
              </div>
              <StatusPill value={activeView} />
            </div>
            <div className="header-row">
              <small className="regimen-info">
                <strong>{clients.find((c) => c.id === selectedClientId)?.fullName || 'Select a client'}</strong>
              </small>
            </div>
          </div>
          <div className="profile-section">
            <h4>Quick actions</h4>
            <div className="profile-actions">
              <button type="button" className="action-btn primary" onClick={() => setActiveView('requests')}><TestTube2 size={16} />New request</button>
              <button type="button" className="action-btn secondary" onClick={() => setActiveView('collection')}><FlaskConical size={16} />Collect sample</button>
              <button type="button" className="action-btn secondary" onClick={() => setActiveView('processing')}><ClipboardCheck size={16} />Validate result</button>
              <button type="button" className="action-btn secondary" onClick={() => setActiveView('tat')}><Clock size={16} />TAT monitor</button>
            </div>
          </div>
          <div className="profile-section">
            <h4>Smart alerts</h4>
            <dl className="profile-details">
              <div><dt>Pending</dt><dd>{summary.pending}</dd></div>
              <div><dt>Delayed</dt><dd>{summary.delayed}</dd></div>
              <div><dt>Rejected</dt><dd>{summary.rejected}</dd></div>
              <div><dt>Released</dt><dd>{summary.released}</dd></div>
            </dl>
          </div>
          <div className="profile-section">
            <h4>Client selector</h4>
            <ClientSearchInput 
              clients={clients} 
              value={selectedClientId} 
              onChange={(id) => chooseClient(id)} 
              placeholder="Search client..." 
            />
          </div>
        </aside>
      </div>
    </div>
  );
}


