import { useEffect, useMemo, useState } from 'react';
import {
  RefreshCcw,
  Save,
  UserPlus,
  ClipboardCheck,
  Activity,
  Compass,
  TrendingDown,
  Eye,
  ShieldAlert,
  Users,
  CalendarDays,
  Baby,
  HeartPulse,
  Smile,
  FileSpreadsheet,
  PhoneCall,
  LogOut
} from 'lucide-react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';
import { ART_REGIMEN_OPTIONS, workflowDefinitions } from '../workflows/medisoftWorkflows.js';
import WorkflowPage from './WorkflowPage.jsx';
import ClientSearchInput from '../components/ClientSearchInput.jsx';
import WaitingQueuePanel from '../components/WaitingQueuePanel.jsx';

function hexToRgba(hex, alpha = 0.08) {
  const h = hex.replace('#', '');
  const r = parseInt(h.substring(0, 2), 16);
  const g = parseInt(h.substring(2, 4), 16);
  const b = parseInt(h.substring(4, 6), 16);
  return `rgba(${r}, ${g}, ${b}, ${alpha})`;
}

const PMTCT_VIEW_CONFIGS = {
  'register-mother': { icon: UserPlus, color: '#0f766e' },
  'anc-assessment': { icon: ClipboardCheck, color: '#0891b2' },
  'hiv-testing': { icon: Activity, color: '#16a34a' },
  'art-treatment': { icon: Compass, color: '#2563eb' },
  'viral-load': { icon: TrendingDown, color: '#2C7BE5' },
  'tb-tpt': { icon: Eye, color: '#D97706' },
  'triple-elimination': { icon: ShieldAlert, color: '#e11d48' },
  'partner-testing': { icon: Users, color: '#6366f1' },
  'pregnancy-followup': { icon: CalendarDays, color: '#4f46e5' },
  delivery: { icon: Baby, color: '#ec4899' },
  postnatal: { icon: HeartPulse, color: '#db2777' },
  'infant-registration': { icon: Smile, color: '#84cc16' },
  'family-planning': { icon: FileSpreadsheet, color: '#7c3aed' },
  'missed-tracking': { icon: PhoneCall, color: '#ea580c' },
  'exit-outcome': { icon: LogOut, color: '#6B7280' }
};

const today = new Date().toISOString().slice(0, 10);
const DEFAULT_WORKFLOW = 'register-mother';
const CORE_FIELDS = ['pmtctType', 'clientId', 'recordDate'];
const SHARED_FOLLOWUP_FIELDS = ['nextAppointment', 'notes'];
const HIDDEN_PMTCT_WORKFLOWS = new Set([
  'infant-arv',
  'infant-cotrimoxazole',
  'infant-testing',
  'infant-feeding',
  'mother-baby-followup',
  'exit-outcome'
]);

const PMTCT_WORKFLOWS = {
  'register-mother': {
    title: 'Register Pregnant HIV+ Client',
    summary: 'Capture ANC identity, pregnancy dating, entry point, HIV confirmation, and first PMTCT follow-up plan.',
    fields: ['ancNumber', 'gravida', 'lmp', 'edd', 'gestationalAge', 'pregnancyStatus', 'entryPoint', 'hivPositiveDate', ...SHARED_FOLLOWUP_FIELDS]
  },
  'anc-assessment': {
    title: 'ANC PMTCT Assessment',
    summary: 'Record ANC assessment findings, WHO stage, danger signs, adherence, counselling, and the next ANC/PMTCT appointment.',
    fields: ['ancNumber', 'gestationalAge', 'pregnancyStatus', 'weight', 'bloodPressure', 'whoStage', 'dangerSigns', 'adherence', 'counsellingProvided', ...SHARED_FOLLOWUP_FIELDS]
  },
  'hiv-testing': {
    title: 'HIV Testing & Retesting',
    summary: 'Track HIV testing, retesting, confirmation date, counselling, and linkage to PMTCT care.',
    fields: ['hivTestDate', 'hivTestResult', 'retestingDate', 'hivPositiveDate', 'entryPoint', 'counsellingProvided', ...SHARED_FOLLOWUP_FIELDS]
  },
  'art-treatment': {
    title: 'ART Status & Treatment',
    summary: 'Record ART start or continuation, regimen, treatment line, refill plan, adherence, and counselling.',
    fields: ['artStartDate', 'regimen', 'regimenLine', 'artRefillDate', 'adherence', 'counsellingProvided', ...SHARED_FOLLOWUP_FIELDS]
  },
  'viral-load': {
    title: 'Viral Load Monitoring',
    summary: 'Capture viral load result, category, repeat viral load date, adherence counselling, and follow-up action.',
    fields: ['vlResult', 'vlCategory', 'repeatVlDate', 'adherence', 'counsellingProvided', ...SHARED_FOLLOWUP_FIELDS]
  },
  'tb-tpt': {
    title: 'TB Screening & TPT',
    summary: 'Record TB screening outcome, TPT status, and follow-up plan for the mother-baby pair.',
    fields: ['tbScreeningResult', 'tptStarted', ...SHARED_FOLLOWUP_FIELDS]
  },
  'triple-elimination': {
    title: 'Syphilis / Hepatitis B Screening',
    summary: 'Capture triple elimination screening results and next action for syphilis and hepatitis B.',
    fields: ['syphilisResult', 'hbvResult', ...SHARED_FOLLOWUP_FIELDS]
  },
  'partner-testing': {
    title: 'Partner Testing & Index Testing',
    summary: 'Record partner testing, discordant couple status, counselling, and index testing follow-up.',
    fields: ['partnerTested', 'discordantCouple', 'counsellingProvided', ...SHARED_FOLLOWUP_FIELDS]
  },
  'pregnancy-followup': {
    title: 'Pregnancy Follow-up',
    summary: 'Update pregnancy status, gestational age, ANC findings, adherence, counselling, and next visit.',
    fields: ['ancNumber', 'lmp', 'edd', 'gestationalAge', 'pregnancyStatus', 'weight', 'bloodPressure', 'dangerSigns', 'adherence', 'counsellingProvided', ...SHARED_FOLLOWUP_FIELDS]
  },
  delivery: {
    title: 'Delivery / Maternity Outcome',
    summary: 'Capture delivery date, infant outcome, initial infant details, and mother outcome after maternity care.',
    fields: ['deliveryDate', 'babyStatus', 'infantId', 'infantDob', 'motherOutcome', ...SHARED_FOLLOWUP_FIELDS]
  },
  postnatal: {
    title: 'Postnatal Mother Follow-up',
    summary: 'Track postnatal mother status, ART adherence, infant feeding, infant outcome, and next postnatal appointment.',
    fields: ['pregnancyStatus', 'adherence', 'feedingOption', 'infantOutcome', 'finalInfantOutcome', ...SHARED_FOLLOWUP_FIELDS]
  },
  'infant-registration': {
    title: 'Exposed Infant Follow-up',
    summary: 'Follow the exposed infant and link the infant record to the mother-baby pair.',
    fields: ['deliveryDate', 'babyStatus', 'infantId', 'infantDob', 'finalInfantOutcome', ...SHARED_FOLLOWUP_FIELDS]
  },
  'infant-arv': {
    title: 'Infant ARV Prophylaxis',
    summary: 'Record infant ARV prophylaxis initiation and follow-up appointment.',
    fields: ['infantId', 'infantDob', 'infantArvProphylaxis', ...SHARED_FOLLOWUP_FIELDS]
  },
  'infant-cotrimoxazole': {
    title: 'Cotrimoxazole Prophylaxis',
    summary: 'Record cotrimoxazole prophylaxis start date and follow-up plan for the exposed infant.',
    fields: ['infantId', 'cotrimoxazoleStartDate', ...SHARED_FOLLOWUP_FIELDS]
  },
  'infant-testing': {
    title: 'Infant HIV Testing / EID',
    summary: 'Track early infant diagnosis, PCR at 6 weeks, final HIV outcome, and follow-up appointment.',
    fields: ['infantId', 'pcrSixWeeks', 'finalInfantOutcome', ...SHARED_FOLLOWUP_FIELDS]
  },
  'infant-feeding': {
    title: 'Infant Feeding Follow-up',
    summary: 'Capture infant feeding option, counselling, and next follow-up visit.',
    fields: ['infantId', 'feedingOption', 'counsellingProvided', ...SHARED_FOLLOWUP_FIELDS]
  },
  'mother-baby-followup': {
    title: 'Mother-Baby Pair Follow-up',
    summary: 'Review mother and infant status, viral load, EID, feeding, outcomes, and the next appointment.',
    fields: ['pregnancyStatus', 'adherence', 'vlResult', 'vlCategory', 'infantId', 'pcrSixWeeks', 'feedingOption', 'motherOutcome', 'infantOutcome', 'finalInfantOutcome', ...SHARED_FOLLOWUP_FIELDS]
  },
  'family-planning': {
    title: 'Family Planning',
    summary: 'Record family planning counselling, chosen method, and follow-up plan.',
    fields: ['familyPlanningMethod', 'counsellingProvided', ...SHARED_FOLLOWUP_FIELDS]
  },
  'missed-tracking': {
    title: 'Missed Appointment Tracking',
    summary: 'Record tracing action, mother-baby pair outcome, and the next appointment after missed PMTCT care.',
    fields: ['motherOutcome', 'infantOutcome', 'nextAppointment', 'notes']
  },
  'exit-outcome': {
    title: 'PMTCT Exit / Final Outcome',
    summary: 'Capture final mother and infant outcomes, including transfer out, loss to follow-up, death, or HIV-negative exit.',
    fields: ['motherOutcome', 'infantOutcome', 'finalInfantOutcome', 'notes']
  }
};

const FIELD_DEFINITIONS = {
  pmtctType: { label: 'Workflow area', type: 'select' },
  clientId: { label: 'Mother / client', type: 'client' },
  recordDate: { label: 'Record date', type: 'date' },
  ancNumber: { label: 'ANC number', placeholder: 'ANC-2026-001' },
  gravida: { label: 'Gravida / Para', placeholder: 'G2 P1' },
  lmp: { label: 'LMP', type: 'date' },
  edd: { label: 'EDD', type: 'date', readOnly: true },
  gestationalAge: { label: 'Gestational age', readOnly: true, placeholder: '24 weeks' },
  pregnancyStatus: { label: 'Pregnancy status', type: 'select', options: ['Pregnant', 'Breastfeeding', 'Postnatal', 'Not pregnant'] },
  entryPoint: { label: 'Entry point', type: 'select', options: ['ANC', 'Maternity', 'PNC', 'Transfer-in', 'PMTCT'] },
  hivPositiveDate: { label: 'Date HIV+ confirmed', type: 'date' },
  weight: { label: 'Weight / MUAC', placeholder: '62 kg / 24 cm' },
  bloodPressure: { label: 'Blood pressure', placeholder: '120/80' },
  whoStage: { label: 'WHO stage', type: 'select', options: ['Stage I', 'Stage II', 'Stage III', 'Stage IV'] },
  dangerSigns: { label: 'Danger signs', placeholder: 'None' },
  adherence: { label: 'Adherence', type: 'select', options: ['Good', 'Fair', 'Poor'] },
  counsellingProvided: { label: 'Counselling provided', placeholder: 'ART, infant feeding, partner testing' },
  hivTestDate: { label: 'HIV test date', type: 'date' },
  hivTestResult: { label: 'HIV test result', type: 'select', options: ['Known positive', 'Positive', 'Negative', 'Indeterminate'] },
  retestingDate: { label: 'Retesting date', type: 'date' },
  partnerTested: { label: 'Partner tested', type: 'select', options: ['No', 'Yes'] },
  discordantCouple: { label: 'Discordant couple', type: 'select', options: ['No', 'Yes'] },
  artStartDate: { label: 'ART start date', type: 'date' },
  regimen: { label: 'Current regimen', type: 'select', options: ART_REGIMEN_OPTIONS },
  regimenLine: { label: 'Regimen line', type: 'select', options: ['First line', 'Second line', 'Third line'] },
  artRefillDate: { label: 'ART refill / next refill', placeholder: 'Refill date and next refill' },
  vlResult: { label: 'VL result', type: 'number', placeholder: 'copies/ml' },
  vlCategory: { label: 'VL category', type: 'select', options: ['Undetectable', '<200 copies', '200-999 copies', '>=1000 copies', 'Pending'] },
  repeatVlDate: { label: 'Repeat VL date', type: 'date' },
  tbScreeningResult: { label: 'TB screening result', type: 'select', options: ['No signs', 'Screen positive', 'TB confirmed', 'On TB treatment'] },
  tptStarted: { label: 'TPT started / completed', placeholder: 'Started / completed' },
  syphilisResult: { label: 'Syphilis result', type: 'select', options: ['Negative', 'Positive', 'Pending'] },
  hbvResult: { label: 'Hepatitis B result', type: 'select', options: ['Negative', 'Positive', 'Pending'] },
  deliveryDate: { label: 'Delivery date', type: 'date' },
  babyStatus: { label: 'Delivery outcome', placeholder: 'Alive / stillbirth / neonatal death' },
  infantId: { label: 'Infant ID', placeholder: 'HEI-0001' },
  infantDob: { label: 'Infant DOB', type: 'date' },
  infantArvProphylaxis: { label: 'Infant ARV prophylaxis', placeholder: 'Started at birth' },
  cotrimoxazoleStartDate: { label: 'Cotrimoxazole start', type: 'date' },
  pcrSixWeeks: { label: 'PCR at 6 weeks', placeholder: 'Done / pending / result' },
  finalInfantOutcome: { label: 'Final infant outcome', type: 'select', options: ['Pending', 'HIV positive', 'Exited HIV negative at 24 months'] },
  feedingOption: { label: 'Infant feeding', type: 'select', options: ['Exclusive breastfeeding', 'Replacement feeding', 'Mixed feeding counselling'] },
  familyPlanningMethod: { label: 'Family planning method' },
  motherOutcome: { label: 'Mother outcome', type: 'select', options: ['Active in PMTCT', 'Transferred out', 'Lost to follow-up', 'Died'] },
  infantOutcome: { label: 'Infant outcome', type: 'select', options: ['Active follow-up', 'Transferred out', 'Lost to follow-up', 'Died', 'HIV positive'] },
  nextAppointment: { label: 'Next appointment', type: 'date' },
  notes: { label: 'PMTCT notes', type: 'textarea', placeholder: 'Clinical notes, referrals, counselling, tracing plan' }
};

function newForm(type = DEFAULT_WORKFLOW, clientId = '') {
  return { pmtctType: type, clientId, recordDate: today };
}

function isPmtctClient(client = {}) {
  const status = String(client.pregnancyStatus || '').toLowerCase();
  const entry = String(client.entryPoint || '').toLowerCase();
  const dsdm = String(client.dsdmGroup || '').toLowerCase();
  const isPregnant = status.includes('pregnant') && !status.includes('not pregnant');
  return isPregnant || status.includes('breast') || entry.includes('pmtct') || dsdm.includes('pmtct');
}

function parseDate(value) {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(String(value || ''))) return null;
  const [year, month, day] = value.split('-').map(Number);
  return new Date(Date.UTC(year, month - 1, day));
}

function toDateInput(date) {
  return date.toISOString().slice(0, 10);
}

function pregnancyDates(lmpValue, recordDateValue) {
  const lmp = parseDate(lmpValue);
  if (!lmp) return { edd: '', gestationalAge: '' };
  const recordDate = parseDate(recordDateValue) || parseDate(today);
  const edd = new Date(lmp);
  edd.setUTCDate(edd.getUTCDate() + 280);
  const days = Math.floor((recordDate - lmp) / 86400000);
  if (days < 0) return { edd: toDateInput(edd), gestationalAge: '' };
  const weeks = Math.floor(days / 7);
  const extraDays = days % 7;
  return {
    edd: toDateInput(edd),
    gestationalAge: `${weeks} weeks${extraDays ? ` ${extraDays} days` : ''}`
  };
}

function formatDate(date) {
  if (!date) return '-';
  const parsed = parseDate(date);
  if (!parsed) return date;
  return new Intl.DateTimeFormat('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }).format(parsed);
}

function pmtctKeyResult(record = {}) {
  const values = [
    record.vlResult ? `VL ${record.vlResult} copies/ml ${record.vlCategory || ''}` : '',
    record.hivTestResult ? `HIV test: ${record.hivTestResult}` : '',
    record.tbScreeningResult ? `TB: ${record.tbScreeningResult}` : '',
    record.syphilisResult ? `Syphilis: ${record.syphilisResult}` : '',
    record.hbvResult ? `HBV: ${record.hbvResult}` : '',
    record.babyStatus ? `Baby: ${record.babyStatus}` : '',
    record.infantArvProphylaxis ? `Infant ARV: ${record.infantArvProphylaxis}` : '',
    record.pcrSixWeeks ? `PCR 6 weeks: ${record.pcrSixWeeks}` : '',
    record.finalInfantOutcome || record.infantOutcome || record.motherOutcome || record.notes
  ];
  return values.find((value) => String(value || '').trim() !== '') || '-';
}

function pmtctNextAction(record = {}) {
  if (record.nextAppointment) return `Next appointment ${formatDate(record.nextAppointment)}`;
  if (record.repeatVlDate) return `Repeat VL ${formatDate(record.repeatVlDate)}`;
  if (record.nextRefillDate) return `Next refill ${formatDate(record.nextRefillDate)}`;
  if (record.actionTaken) return record.actionTaken;
  return '-';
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

export default function Pmtct({ clients = [], onSaved, refreshSignal, waitingQueue = [] }) {
  const [pmtct, setPmtct] = useState({ workflowTypes: [], dashboard: [], mothers: [], records: [], infants: [], reports: {} });
  const [activeType, setActiveType] = useState(DEFAULT_WORKFLOW);
  const [form, setForm] = useState(() => newForm(DEFAULT_WORKFLOW, clients[0]?.id || ''));
  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [message, setMessage] = useState('');

  const pmtctQueue = useMemo(() => {
    return (waitingQueue || []).filter((item) => item.service === 'PMTCT');
  }, [waitingQueue]);

  const fallbackMothers = useMemo(() => clients.filter(isPmtctClient), [clients]);
  const workflowOptions = useMemo(() => {
    const options = pmtct.workflowTypes?.length
      ? pmtct.workflowTypes
      : Object.entries(PMTCT_WORKFLOWS).map(([value, config]) => ({ value, label: config.title }));
    return options
      .filter((workflow) => !HIDDEN_PMTCT_WORKFLOWS.has(workflow.value))
      .map((workflow) => ({
        ...workflow,
        label: PMTCT_WORKFLOWS[workflow.value]?.title || workflow.label
      }));
  }, [pmtct.workflowTypes]);

  const infantByClient = useMemo(() => {
    const map = new Map();
    (pmtct.infants || []).forEach((infant) => {
      const clientId = infant.clientId || '';
      if (!clientId) return;
      const previous = map.get(clientId);
      const currentDate = String(infant.recordDate || infant.createdAt || '');
      const previousDate = String(previous?.recordDate || previous?.createdAt || '');
      if (!previous || currentDate.localeCompare(previousDate) > 0) map.set(clientId, infant);
    });
    return map;
  }, [pmtct.infants]);

  const mothers = pmtct.mothers?.length ? pmtct.mothers : fallbackMothers;
  const activeConfig = PMTCT_WORKFLOWS[activeType] || PMTCT_WORKFLOWS[DEFAULT_WORKFLOW];
  const isExposedInfantFollowup = activeType === 'infant-registration';
  const visibleFields = useMemo(() => [...CORE_FIELDS, ...activeConfig.fields], [activeConfig]);

  async function loadPmtct() {
    setLoading(true);
    setError('');
    try {
      const data = await axiosClient.get('', apiRoute('pmtct'));
      setPmtct(data || {});
    } catch (err) {
      setError(err.message || 'Unable to load PMTCT data.');
      setPmtct({ workflowTypes: [], dashboard: [], mothers: [], records: [], infants: [], reports: {} });
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    loadPmtct();
  }, [refreshSignal]);

  useEffect(() => {
    if (!form.clientId && clients[0]?.id) {
      setForm((current) => ({ ...current, clientId: clients[0].id }));
    }
  }, [clients, form.clientId]);

  useEffect(() => {
    const next = pregnancyDates(form.lmp, form.recordDate);
    setForm((current) => {
      if ((current.edd || '') === next.edd && (current.gestationalAge || '') === next.gestationalAge) return current;
      return { ...current, ...next };
    });
  }, [form.lmp, form.recordDate]);

  function chooseWorkflow(type) {
    const nextType = PMTCT_WORKFLOWS[type] ? type : DEFAULT_WORKFLOW;
    setActiveType(nextType);
    setForm((current) => ({ ...current, pmtctType: nextType }));
  }

  function updateForm(key, value) {
    setMessage('');
    setError('');
    setForm((current) => ({ ...current, [key]: value }));
    if (key === 'pmtctType') chooseWorkflow(value);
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
      const payload = { ...form, pmtctType: activeType };
      const result = await axiosClient.post('', payload, apiRoute('pmtct'));
      setMessage(result.message || 'PMTCT record saved.');
      setForm(newForm(activeType, form.clientId));
      await loadPmtct();
      await onSaved?.();
    } catch (err) {
      setError(err.message || 'Failed to save PMTCT record.');
    } finally {
      setSaving(false);
    }
  }

  async function handleExposedInfantSaved() {
    await loadPmtct();
    await onSaved?.();
  }

  function renderField(key) {
    const field = FIELD_DEFINITIONS[key] || { label: key };
    const value = form[key] ?? '';
    const labelClass = field.type === 'textarea' ? 'span-2' : '';

    if (field.type === 'client') {
      return (
        <label key={key}>Mother / client
          <ClientSearchInput clients={clients} value={value} onChange={(id) => updateForm(key, id)} />
        </label>
      );
    }

    if (key === 'pmtctType') {
      return (
        <label key={key}>Workflow area
          <select value={activeType} onChange={(event) => updateForm(key, event.target.value)}>
            {workflowOptions.map((workflow) => <option key={workflow.value} value={workflow.value}>{workflow.label}</option>)}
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

  return (
    <div className="pmtct-page stack">
      {message && <div className="success">{message}</div>}
      {error && <div className="alert">{error}</div>}

      <div className="vl-toolbar" style={{ margin: 0, paddingBottom: '12px', borderBottom: '1px solid #e2e8f0', display: 'flex', justifyContent: 'flex-end' }}>
        <button type="button" className="secondary-btn" onClick={loadPmtct} style={{ display: 'inline-flex', alignItems: 'center', gap: '8px' }}>
          <RefreshCcw size={16} className={loading ? 'spin' : ''} />
          {loading ? 'Refreshing PMTCT...' : 'Refresh PMTCT'}
        </button>
      </div>

      <div className="vl-menu cbs-menu" style={{ marginBottom: '24px' }} role="tablist" aria-label="PMTCT workflows">
        {workflowOptions.map((workflow) => {
          const config = PMTCT_VIEW_CONFIGS[workflow.value] || { icon: RefreshCcw, color: '#6B7280' };
          const Icon = config.icon;
          const color = config.color;
          const active = activeType === workflow.value;
          return (
            <button
              key={workflow.value}
              type="button"
              role="tab"
              aria-selected={active}
              className={active ? 'active' : ''}
              onClick={() => chooseWorkflow(workflow.value)}
              style={active ? { borderLeft: `4px solid ${color}`, background: hexToRgba(color, 0.08) } : { borderLeft: '4px solid transparent' }}
            >
              <Icon size={16} style={{ color }} />
              {workflow.label}
            </button>
          );
        })}
      </div>

      {isExposedInfantFollowup ? (
        <WorkflowPage
          definition={workflowDefinitions['exposed-infant-enrollment']}
          clients={clients}
          onSaved={handleExposedInfantSaved}
          waitingQueue={waitingQueue}
        />
      ) : (
        <>
          <WaitingQueuePanel 
            queue={pmtctQueue} 
            serviceName="PMTCT" 
            onServePatient={(id) => updateForm('clientId', id)} 
          />

          <form className="panel form-grid pmtct-form" onSubmit={submit}>
            <div className="section-title span-2">
              <div>
                <h2>{activeConfig.title}</h2>
                <span>{activeConfig.summary}</span>
              </div>
              <button type="submit" disabled={saving}><Save size={16} />{saving ? 'Saving...' : 'Save PMTCT record'}</button>
            </div>
            {visibleFields.map(renderField)}
          </form>

          <section className="panel">
            <div className="section-title">
              <div>
                <h2>Mother-Baby Pair Follow-up</h2>
                <span>{loading ? 'Loading PMTCT mothers...' : `${mothers.length} pregnant or breastfeeding clients`}</span>
              </div>
            </div>
            <div className="table-scroll">
              <table>
                <thead>
                  <tr>
                    <th>Mother</th>
                    <th>Pregnancy</th>
                    <th>Latest PMTCT service</th>
                    <th>Infant</th>
                    <th>VL</th>
                    <th>Next appointment</th>
                  </tr>
                </thead>
                <tbody>
                  {mothers.map((client) => {
                    const latest = client.latestPmtctRecord || {};
                    const infant = infantByClient.get(client.id) || {};
                    const infantText = infant.infantName || infant.infantId
                      ? `${infant.infantName || 'Infant'} (${infant.infantId || '-'})`
                      : (latest.infantName || latest.infantId ? `${latest.infantName || 'Infant'} (${latest.infantId || '-'})` : '-');
                    return (
                      <tr key={client.id}>
                        <td><ClientSummary client={client} /></td>
                        <td>{client.pregnancyStatus || latest.pregnancyStatus || '-'}</td>
                        <td><strong>{latest.typeLabel || 'No PMTCT record'}</strong><small>{formatDate(latest.recordDate)}</small></td>
                        <td>{infantText}</td>
                        <td>{latest.vlResult || client.lastViralLoad || '-'} <small>{latest.vlCategory || client.viralLoadStatus || ''}</small></td>
                        <td>{formatDate(latest.nextAppointment || client.nextAppointmentDate)}</td>
                      </tr>
                    );
                  })}
                  {!loading && mothers.length === 0 && (
                    <tr><td colSpan="6" className="empty-state">No PMTCT mother-baby pairs found.</td></tr>
                  )}
                </tbody>
              </table>
            </div>
          </section>

          <section className="panel">
            <div className="section-title">
              <div>
                <h2>PMTCT Records</h2>
                <span>All workflow records captured from ANC to final outcome</span>
              </div>
            </div>
            <div className="table-scroll">
              <table>
                <thead>
                  <tr>
                    <th>Date</th>
                    <th>Mother</th>
                    <th>Workflow</th>
                    <th>Key result</th>
                    <th>Next action</th>
                  </tr>
                </thead>
                <tbody>
                  {(pmtct.records || []).map((record) => (
                    <tr key={record.id}>
                      <td>{formatDate(record.recordDate)}</td>
                      <td><strong>{record.clientName || 'Unknown client'}</strong><small>{record.patientId || record.clientId || '-'}</small></td>
                      <td><span className="status-pill info">{record.typeLabel || '-'}</span></td>
                      <td>{pmtctKeyResult(record)}</td>
                      <td>{pmtctNextAction(record)}</td>
                    </tr>
                  ))}
                  {!loading && (!pmtct.records || pmtct.records.length === 0) && (
                    <tr><td colSpan="5" className="empty-state">No PMTCT workflow records captured yet.</td></tr>
                  )}
                </tbody>
              </table>
            </div>
          </section>
        </>
      )}
    </div>
  );
}

