import { useEffect, useMemo, useRef, useState } from 'react';
import UpdatePatientModal from '../components/UpdatePatientModal.jsx';
import { AlertCircle, CheckCircle2, Edit3, HeartPulse, IdCard, Lock, MapPin, Search, ShieldCheck, Unlock, User, UserCheck, UserPlus, Users } from 'lucide-react';
import Swal from 'sweetalert2';
import axiosClient, { apiRoute } from '../api/axiosClient.js';

const hivServices = [
  { id: 19, label: 'HIV Testing & Counselling' },
  { id: 20, label: 'HIV Follow-up' },
  { id: 18, label: 'HIV Testing Services' },
  { id: 6, label: 'ARV' },
  { id: 2, label: 'CPN' },
  { id: 1, label: 'OPD ADULTS' }
];

const insuranceOptions = [
  'musa',
  'rssb',
  'mmi',
  'prive',
  'sanlam',
  'radiant',
  'eden care',
  'ubf',
  'MIS.UR',
  'prime',
  'indigent',
  'ALIGHT/UNHCR',
  'prisoner'
];

const defaultService = hivServices[0].label;

function todayIso() {
  return new Date().toISOString().slice(0, 10);
}

function createEmptyClient() {
  const date = todayIso();
  return {
    id: '',
    documentType: '',
    nationalId: '',
    patientId: '',
    upid: '',
    cbhiNida: '',
    registrationDate: date,
  dob: '',
  dobDay: '',
  dobMonth: '',
  dobYear: '',
  familyName: '',
  givenName: '',
  fullName: '',
  sex: '',
  phone: '',
  insurance: '',
  identifier: '',
  member: '',
  chefHouseholdName: '',
  registryAge: '',
  zone: '',
  disability: false,
  prisoner: false,
  district: '',
  sector: '',
  cell: '',
  village: '',
  facility: '',
  address: '',
  percentage: '',
  station: '',
  service: defaultService,
  serviceId: hivServices[0].id,
  insuranceNumber: '',
  serie: '',
  adherent: '',
  departement: '',
  num_affiliation: '',
  marital: '',
  fatherName: '',
  motherName: '',
  guardianName: '',
  spouse: '',
  diagnosisDate: date,
  enrollmentDate: date,
  tracnetNumber: '',
  entryPoint: defaultService,
  treatmentSupporter: '',
  status: 'active',
  nextAppointmentDate: '',
  nextViralLoadDate: '',
  notes: ''
  };
}

function splitDisplayName(name = '') {
  const parts = String(name).trim().split(/\s+/).filter(Boolean);
  if (parts.length <= 1) {
    return { givenName: parts[0] || '', familyName: '' };
  }
  return { givenName: parts[0], familyName: parts.slice(1).join(' ') };
}

function splitDob(dob = '') {
  const match = String(dob).match(/^(\d{4})-(\d{2})-(\d{2})$/);
  if (!match) return { dobYear: '', dobMonth: '', dobDay: '' };
  return { dobYear: match[1], dobMonth: match[2], dobDay: match[3] };
}

function normalizeDob(values) {
  const rawDob = String(values.dob || '').trim();
  if (rawDob) return rawDob;

  const rawDay = String(values.dobDay || values.dob_day || '').trim();
  const rawMonth = String(values.dobMonth || values.dob_month || '').trim();
  const year = String(values.dobYear || values.dob_year || '').trim();
  if (!rawDay || !rawMonth || year.length !== 4) return '';
  const day = rawDay.padStart(2, '0');
  const month = rawMonth.padStart(2, '0');
  return `${year}-${month}-${day}`;
}

function serviceIdFor(label) {
  if (label === null || label === undefined || label === '') return '';
  if (Number.isFinite(Number(label)) && Number(label) > 0) return Number(label);

  const normalized = String(label).trim();
  const direct = hivServices.find((service) => service.label === normalized);
  if (direct) return Number(direct.id);

  const aliasMap = {
    'HIV Follow Up': 20,
    'HIV Follow-up': 20,
    'HIV Testing & Counselling': 19,
    'HIV Testing & Counseling': 19,
    'HIV Testing Services': 18,
    'HIV Testing Service': 18,
    'ARV': 6,
    'CPN': 2,
    'OPD ADULTS': 1
  };

  const aliasId = aliasMap[normalized];
  return aliasId !== undefined ? Number(aliasId) : '';
}

function documentTypeFor(client = {}) {
  if (client.documentType) return client.documentType;
  if (client.nationalId || client.national_id || client.nida) return 'NID';
  if (client.upid) return 'UPI';
  return '';
}

function getPercentageOptions(insurance) {
  if (insurance === 'musa') return ['1', '2', '3'];
  if (insurance === 'rssb' || insurance === 'mmi') return ['15'];
  if (insurance === 'indigent' || insurance === 'prisoner') return ['100'];
  if (insurance === 'prive') return ['0'];
  if (insurance) return ['0', '5', '10', '15', '20', '25', '50', '100'];
  return [];
}

function defaultPercentage(insurance) {
  const options = getPercentageOptions(insurance);
  return options.length === 1 ? options[0] : '';
}

function createTempId() {
  const stamp = new Date().toISOString().slice(2, 10).replace(/-/g, '');
  const random = Math.random().toString(36).slice(2, 8).toUpperCase();
  return `TP-HIV-${stamp}-${random}`;
}

function createLocalUpid() {
  const yymmdd = new Date().toISOString().slice(2, 10).replace(/-/g, '');
  const random = Math.floor(Math.random() * 10000).toString().padStart(4, "0");
  return `${yymmdd}-0000-${random}`;
}

function parseDateParts(value = '') {
  const text = String(value || '').trim();
  if (!text) return { dobDay: '', dobMonth: '', dobYear: '', dob: '' };

  let match = text.match(/^(\d{4})-(\d{2})-(\d{2})$/);
  if (match) {
    return { dobYear: match[1], dobMonth: match[2], dobDay: match[3], dob: text };
  }

  match = text.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
  if (match) {
    const dobDay = match[1].padStart(2, '0');
    const dobMonth = match[2].padStart(2, '0');
    const dobYear = match[3];
    return { dobDay, dobMonth, dobYear, dob: `${dobYear}-${dobMonth}-${dobDay}` };
  }

  return { dobDay: '', dobMonth: '', dobYear: '', dob: '' };
}

function normalizeGender(value = '') {
  const text = String(value || '').trim().toLowerCase();
  if (['m', 'male', '1'].includes(text)) return 'Male';
  if (['f', 'female', '2'].includes(text)) return 'Female';
  return '';
}

function schemeForInsurance(insurance) {
  if (insurance === 'cbhi' || insurance === 'musa') return 'cbhi';
  if (insurance === 'rssb' || insurance === 'rama') return 'rama';
  return '';
}

function normalizeMemberName(member = {}) {
  const firstName = member.firstName || member.givenName || '';
  const lastName = member.lastName || member.familyName || '';
  const fullName = `${firstName} ${lastName}`.trim() || member.beneficiary || member.fullName || '';
  const split = splitDisplayName(fullName);
  return {
    firstName: firstName || split.givenName,
    lastName: lastName || split.familyName,
    fullName
  };
}

function eligibilityMembers(payload, scheme) {
  const mode = payload?.mode || 'rssb_v1';

  if (mode === 'insurance_v2') {
    const data = payload?.data?.data;
    if (!data || typeof data !== 'object') return [];
    
    // In V2, the head of household is the root data object itself.
    const head = { ...data, type: 'HEAD' };
    const dependants = Array.isArray(data.dependants) ? data.dependants.map(d => ({ ...d, type: 'DEPENDANT' })) : [];
    const allMembers = [head, ...dependants];

    return allMembers.map((member) => {
      const name = normalizeMemberName({ fullName: member.fullName, firstName: member.firstName, lastName: member.lastName });
      const docNum = member.documentNumber || member.nid || '';
      return {
        value: String(member.patientId || docNum || `${name.fullName}-${member.type}`),
        label: `${name.fullName || 'Unnamed member'} (${member.type})`,
        firstName: name.firstName,
        lastName: name.lastName,
        fullName: name.fullName,
        gender: member.gender || '',
        dateOfBirth: member.dateOfBirth || '',
        documentNumber: docNum,
        insuranceNumber: member.type === 'HEAD' ? docNum : '',
        type: member.type || '',
        source: scheme
      };
    });
  }

  // Fallback for rssb_v1
  if (scheme === 'cbhi') {
    const members = payload?.data?.details?.members || [];
    return members.map((member) => {
      const name = normalizeMemberName(member);
      return {
        value: String(member.memberId || member.documentNumber || `${name.fullName}-${member.type || 'CBHI'}`),
        label: `${name.fullName || 'Unnamed member'}${member.type ? ` (${member.type})` : ''}`,
        firstName: name.firstName,
        lastName: name.lastName,
        fullName: name.fullName,
        gender: member.gender || '',
        dateOfBirth: member.dateOfBirth || '',
        documentNumber: member.documentNumber || '',
        insuranceNumber: member.type === 'HEAD' ? (member.documentNumber || '') : '',
        type: member.type || '',
        source: 'cbhi'
      };
    });
  }

  const member = payload?.data?.details;
  if (!member || typeof member !== 'object') return [];
  const name = normalizeMemberName(member);
  return [{
    value: String(member.cardId || member.nationalId || name.fullName || 'rssb-member'),
    label: `${name.fullName || 'RSSB member'} (RSSB)`,
    firstName: name.firstName,
    lastName: name.lastName,
    fullName: name.fullName,
    gender: member.gender || '',
    dateOfBirth: member.dateOfBirth || '',
    documentNumber: member.nationalId || '',
    insuranceNumber: member.mainAffiliateId || member.cardId || '',
    source: 'rssb'
  }];
}

function ensureSelectedOption(options, value, label = value) {
  if (!value || options.some((option) => String(option.value) === String(value))) return options;
  return [{ value: String(value), label: String(label || value) }, ...options];
}

async function fetchAddressOptions(path, params = {}, signal) {
  const response = await fetch(medisoftApiUrl(path, params), { signal });
  const payload = await response.json();
  // hearts360/api/locations.php wraps rows in { ok, data } - the legacy fetch_*.php returned a bare array
  if (Array.isArray(payload)) return payload;
  if (Array.isArray(payload?.data)) return payload.data;
  return [];
}

function clientToForm(client = {}) {
  const emptyClient = createEmptyClient();
  const fullName = client.fullName || client.beneficiary || '';
  const derivedName = splitDisplayName(fullName);
  const dobParts = splitDob(client.dob || '');
  const service = client.service || client.entryPoint || defaultService;
  const registrationDate = client.registrationDate || client.date || todayIso();

  return {
    ...emptyClient,
    ...Object.fromEntries(Object.keys(emptyClient).map((key) => [key, client[key] ?? emptyClient[key]])),
    documentType: documentTypeFor(client),
    nationalId: client.nationalId || client.national_id || client.nida || '',
    upid: client.upid || '',
    cbhiNida: client.cbhiNida || client.cbhi_nida || client.nationalId || client.national_id || client.nida || '',
    patientId: client.patientId || client.patient_code || client.code || '',
    registrationDate,
    enrollmentDate: client.enrollmentDate || todayIso(),
    tracnetNumber: client.tracnetNumber || client.tracnet || '',
    dobDay: client.dobDay || client.dob_day || dobParts.dobDay,
    dobMonth: client.dobMonth || client.dob_month || dobParts.dobMonth,
    dobYear: client.dobYear || client.dob_year || dobParts.dobYear,
    familyName: client.familyName || derivedName.familyName,
    givenName: client.givenName || derivedName.givenName,
    fullName,
    insurance: client.insurance || '',
    identifier: client.identifier || '',
    member: client.member || '',
    chef: client.chef || client.chefHouseholdName || '',
    registryAge: client.registryAge || '',
    disability: Boolean(client.disability && client.disability !== '0'),
    prisoner: Boolean(client.prisoner && client.prisoner !== '0'),
    service,
    serviceId: client.serviceId || client.service_id || serviceIdFor(service),
    /* MUSA: an empty card number is the Head of Household Identifier (12 Dec 2026) */
    insuranceNumber: client.insuranceNumber
      || (['musa', 'cbhi'].includes(String(client.insurance || '').toLowerCase()) ? (client.identifier || '') : ''),
    status: client.status || 'active'
  };
}


function registryPatientToForm(patient = {}) {
  const patientId = String(patient.patient_id || '');
  const sex = String(patient.sex || '').toUpperCase();
  const fullName = patient.beneficiary || '';
  const derivedName = splitDisplayName(fullName);
  const documentType = patient.nida ? 'NID' : patient.upid ? 'UPI' : 'TEMPID';
  const date = todayIso();

  return {
    ...createEmptyClient(),
    documentType,
    nationalId: patient.nida || '',
    patientId,
    upid: patient.upid || '',
    cbhiNida: patient.nida || '',
    registrationDate: date,
    familyName: derivedName.familyName,
    givenName: derivedName.givenName,
    fullName,
    sex: sex === 'M' ? 'Male' : sex === 'F' ? 'Female' : 'Female',
    phone: patient.tel || '',
    insurance: patient.insurance || '',
    percentage: defaultPercentage(patient.insurance || ''),
    chef: patient.chef || '',
    registryAge: patient.age || '',
    district: patient.district || '',
    sector: patient.sector || '',
    cell: patient.cellule || patient.cell || '',
    village: patient.village || '',
    service: defaultService,
    serviceId: hivServices[0].id,
    diagnosisDate: date,
    enrollmentDate: date,
    entryPoint: defaultService,
    notes: patientId ? `Imported from Medisoft registry patient ${patientId}` : 'Imported from Medisoft registry'
  };
}

function medisoftApiUrl(path, params = {}) {
  const { origin, pathname } = window.location;
  const marker = '/medisoft/';
  const root = pathname.includes(marker)
    ? `${origin}${pathname.slice(0, pathname.indexOf(marker) + marker.length)}`
    : `${origin}/hie/medisoft/`;
  const url = new URL(path, root);
  Object.entries(params).forEach(([key, value]) => {
    if (value !== undefined && value !== null) url.searchParams.set(key, value);
  });
  return url.toString();
}

function hivcareApiUrl(path, params = {}) {
  const { origin, pathname } = window.location;
  const marker = '/hivcare/';
  const root = pathname.includes(marker)
    ? `${origin}${pathname.slice(0, pathname.indexOf(marker) + marker.length)}`
    : `${origin}/hie/hivcare/`;
  const url = new URL(path, root);
  Object.entries(params).forEach(([key, value]) => {
    if (value !== undefined && value !== null) url.searchParams.set(key, value);
  });
  return url.toString();
}

const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

function dobDate(form) {
  const day = Number(form.dobDay);
  const month = Number(form.dobMonth);
  const year = Number(form.dobYear);
  if (!day || !month || String(form.dobYear || '').length !== 4) return null;
  const date = new Date(year, month - 1, day);
  if (date.getFullYear() !== year || date.getMonth() !== month - 1 || date.getDate() !== day) return null;
  return date;
}

/* 12 Dec 2026: was called by the Existing list (DOB column) but never written - a registry patient aged 0
   made the whole HIV Care page go blank ("calculateAge is not defined"). Whole years from a yyyy-mm-dd date. */
function calculateAge(dob) {
  const m = String(dob || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
  if (!m) return '-';
  const birth = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
  if (Number.isNaN(birth.getTime())) return '-';
  const now = new Date();
  let years = now.getFullYear() - birth.getFullYear();
  if (now.getMonth() < birth.getMonth() || (now.getMonth() === birth.getMonth() && now.getDate() < birth.getDate())) years -= 1;
  return years < 0 ? '-' : String(years);
}

function ageFromDob(form) {
  const date = dobDate(form);
  if (!date) return null;
  const now = new Date();
  let months = (now.getFullYear() - date.getFullYear()) * 12 + (now.getMonth() - date.getMonth());
  if (now.getDate() < date.getDate()) months -= 1;
  if (months < 0) return { invalid: true };
  const years = Math.floor(months / 12);
  return { years, months, label: years >= 2 ? `${years} yrs` : `${months} mo` };
}

// Rwandan NID: 1 YYYY G ... (G = 8 male, 7 female)
function nidaInsights(nid = '') {
  const value = String(nid || '');
  if (!/^\d{16}$/.test(value)) return null;
  const year = value.slice(1, 5);
  const genderDigit = value.charAt(5);
  const sex = genderDigit === '8' ? 'Male' : genderDigit === '7' ? 'Female' : '';
  const yearNum = Number(year);
  const validYear = yearNum > 1900 && yearNum <= new Date().getFullYear();
  return { year: validYear ? year : '', sex };
}

function normalizePhone(value = '') {
  return String(value || '').replace(/[\s-]/g, '');
}

function isValidRwandaPhone(value = '') {
  return /^(\+?250|0)?7[2389]\d{7}$/.test(normalizePhone(value));
}

function initialsOf(name = '') {
  const parts = String(name).trim().split(/\s+/).filter(Boolean);
  return (parts[0]?.[0] || '') + (parts[1]?.[0] || '') || '?';
}

function validateClientForm(form, ctx) {
  const errors = {};
  const need = (key, message) => {
    if (!String(form[key] ?? '').trim()) errors[key] = message;
  };
  need('insurance', 'Select an insurance.');
  if (ctx.showIdentifier) need('identifier', `${ctx.identifierLabel} is required.`);
  need('documentType', 'Select a document type.');
  if (form.documentType === 'NID') {
    if (!/^\d{16}$/.test(String(form.nationalId || ''))) errors.nationalId = 'NIDA must be exactly 16 digits.';
  } else if (form.documentType === 'TEMPID') {
    need('nationalId', 'Temporary ID is required.');
  }
  if (form.documentType && !String(form.upid || '').trim()) errors.upid = 'UPID is required (it is generated automatically).';
  need('familyName', 'Family name is required.');
  need('givenName', 'Given name is required.');
  need('sex', 'Select sex.');
  if (!form.dobDay || !form.dobMonth || !form.dobYear) {
    errors.dob = 'Complete date of birth.';
  } else {
    const age = ageFromDob(form);
    if (!age) errors.dob = 'Date of birth is not a valid date.';
    else if (age.invalid) errors.dob = 'Date of birth cannot be in the future.';
    else if (age.years > 120) errors.dob = 'Check the year of birth (age over 120).';
  }
  if (!String(form.phone || '').trim()) errors.phone = 'Phone number is required.';
  else if (!isValidRwandaPhone(form.phone)) errors.phone = 'Use a Rwandan mobile number, e.g. 078 123 4567.';
  need('district', 'Select a district.');
  if (form.district) need('sector', 'Select a sector.');
  if (form.sector) need('cell', 'Select a cell.');
  if (form.cell) need('village', 'Select a village.');
  need('serviceId', 'Select a service.');
  if (ctx.hasInsurance && form.insurance !== 'prive') need('insuranceNumber', 'Insurance / card number is required.');
  if (ctx.percentageOptions.length > 1) need('percentage', `${ctx.percentageLabel} is required.`);
  if (ctx.isMusa) need('zone', 'Select a zone.');
  return errors;
}

const SECTION_FIELDS = {
  insurance: ['insurance', 'identifier', 'insuranceNumber', 'percentage', 'zone'],
  identity: ['documentType', 'nationalId', 'upid'],
  personal: ['familyName', 'givenName', 'sex', 'dob', 'phone'],
  address: ['district', 'sector', 'cell', 'village'],
  care: ['serviceId']
};

const FIELD_LABELS = {
  insurance: 'Insurance', identifier: 'Card / household ID', insuranceNumber: 'Insurance number', percentage: 'Category / percentage',
  zone: 'Zone', documentType: 'Document type', nationalId: 'NIDA', upid: 'UPID', familyName: 'Family name', givenName: 'Given name',
  sex: 'Sex', dob: 'Date of birth', phone: 'Phone', district: 'District', sector: 'Sector', cell: 'Cell', village: 'Village', serviceId: 'Service'
};

function RfField({ label, required, error, hint, span = 1, children, badge }) {
  return (
    <div className={`rf-field rf-span-${span}${error ? ' has-error' : ''}`}>
      <label className="rf-label">
        <span>{label}{required && <span className="rf-req" aria-hidden="true">*</span>}</span>
        {badge}
      </label>
      {children}
      {error ? (
        <div className="rf-error"><AlertCircle size={13} />{error}</div>
      ) : hint ? (
        <div className="rf-hint">{hint}</div>
      ) : null}
    </div>
  );
}

function RfSection({ children, action }) {
  return (
    <section className="rf-section">
      {action && <div className="rf-section-action">{action}</div>}
      <div className="rf-grid">{children}</div>
    </section>
  );
}

function AddClientForm({ form, setForm, editing, onSubmit, onNew, onCancel }) {
  function updateField(key, value) {
    if (key === 'dob_day') key = 'dobDay';
    if (key === 'dob_month') key = 'dobMonth';
    if (key === 'dob_year') key = 'dobYear';
    if (key === 'service_id') {
      const service = hivServices.find((item) => item.id === value);
      setForm((current) => ({ ...current, serviceId: value, service: service?.label || current.service, entryPoint: service?.label || current.entryPoint }));
      return;
    }
    if (['insurance', 'documentType', 'nationalId'].includes(key)) setIdentityVerified(false);
    setForm((current) => {
      const next = { ...current, [key]: value };

      /* 12 Dec 2026: for MUSA (CBHI) the Head of Household Identifier IS the insurance / card number:
         typing the identifier fills the card number too. A card number typed by hand (different from
         the identifier) is kept. */
      if (key === 'identifier' && (current.insurance === 'musa' || current.insurance === 'cbhi')) {
        const prevId = String(current.identifier || '').trim();
        const prevCard = String(current.insuranceNumber || '').trim();
        if (!prevCard || prevCard === prevId) next.insuranceNumber = String(value || '').trim();
      }

      if (key === 'insurance') {
        next.percentage = defaultPercentage(value);
        next.identifier = '';
        next.member = '';
        if (value !== 'musa') {
          next.zone = '';
          next.disability = false;
          next.prisoner = false;
          next.chefHouseholdName = '';
          next.cbhiNida = '';
        }
        if (!['sanlam', 'radiant', 'rssb', 'mmi'].includes(value)) {
          next.serie = '';
          next.adherent = '';
        }
        if (value !== 'rssb') next.departement = '';
        if (value !== 'prisoner') next.station = '';
      }

      if (key === 'documentType') {
        if (value === 'NID') {
          next.upid = '';
          next.cbhiNida = current.nationalId || '';
          next.nationalId = current.nationalId;
        } else if (value === 'UPI') {
          next.nationalId = '';
          next.cbhiNida = '';
        } else if (value === 'TEMPID') {
          const fosaValue = '0001';
          const YYMMDD = new Date().toISOString().slice(2, 10).replace(/-/g, '');
          const randomPart = Math.floor(Math.random() * 10000).toString().padStart(4, '0');
          const tempId = `${YYMMDD}-${fosaValue}-${randomPart}`;
          next.nationalId = tempId;
          next.upid = tempId;
          next.cbhiNida = '';
        }
      }

      if (key === 'nationalId' && current.documentType === 'NID') {
        next.cbhiNida = value;
      }

      if (key === 'givenName' || key === 'familyName') {
        const givenName = key === 'givenName' ? value : current.givenName;
        const familyName = key === 'familyName' ? value : current.familyName;
        next.fullName = `${givenName} ${familyName}`.trim();
      }

      if (key === 'service') {
        next.serviceId = serviceIdFor(value);
        next.entryPoint = value;
      }

      if (key === 'registrationDate') {
        next.diagnosisDate = value;
        next.enrollmentDate = value;
      }

      return next;
    });
  }

  const hasInsurance = Boolean(form.insurance) && form.insurance !== 'none';
  const isMusa = form.insurance === 'cbhi' || form.insurance === 'musa';
  const isRssb = form.insurance === 'rssb' || form.insurance === 'rama';
  const selectedScheme = schemeForInsurance(form.insurance);
  const showIdentifier = isMusa || isRssb;
  const showInsuranceExtra = ['sanlam', 'radiant', 'rssb', 'mmi'].includes(form.insurance);
  const showPrisonerStation = form.insurance === 'prisoner';
  const percentageOptions = getPercentageOptions(form.insurance);
  const canEditNida = hasInsurance && ['NID', 'TEMPID'].includes(form.documentType);
  const canEditUpid = hasInsurance && ['UPI', 'TEMPID'].includes(form.documentType);

  const identifierLabel = isMusa ? 'Head of Household Identifier' : 'Card ID';
  const percentageLabel = isMusa ? 'Category' : 'Percentage';
  const [memberOptions, setMemberOptions] = useState([]);
  const [identityVerified, setIdentityVerified] = useState(false);
  const lastLookupRef = useRef('');
  /* 12 Dec 2026: tell the user, before saving, that this person is already in the database */
  const [existingInDb, setExistingInDb] = useState(null);
  useEffect(() => {
    const nida = String(form.nationalId || '').replace(/\D/g, '');
    if (editing || nida.length < 10) { setExistingInDb(null); return undefined; }
    let cancelled = false;
    const timer = window.setTimeout(async () => {
      try {
        const res = await axiosClient.get('', apiRoute('clients/exists', { nida }));
        if (!cancelled) setExistingInDb(res && (res.medisoft || res.hiv) ? res : null);
      } catch {
        if (!cancelled) setExistingInDb(null);
      }
    }, 500);
    return () => { cancelled = true; window.clearTimeout(timer); };
  }, [form.nationalId, editing]);
  /* 12 Dec 2026: Head of Household Identifier -> which people of this household are already in the database
     (same card number / CBHI family, or one of the members' NIDAs). Shown under the member list and on each member. */
  const [householdInDb, setHouseholdInDb] = useState([]);
  useEffect(() => {
    const identifier = String(form.identifier || '').trim();
    if (editing || identifier.length < 6) { setHouseholdInDb([]); return undefined; }
    const nidas = memberOptions.map((m) => String(m.documentNumber || '').trim()).filter((n) => n.length >= 6);
    let cancelled = false;
    const timer = window.setTimeout(async () => {
      try {
        const res = await axiosClient.get('', apiRoute('clients/exists', { identifier, nidas: nidas.join(',') }));
        if (!cancelled) setHouseholdInDb(Array.isArray(res?.household) ? res.household : []);
      } catch {
        if (!cancelled) setHouseholdInDb([]);
      }
    }, 600);
    return () => { cancelled = true; window.clearTimeout(timer); };
  }, [form.identifier, memberOptions, editing]);
  const memberInDb = (m) => {
    const n = String(m.documentNumber || '').trim();
    return n ? householdInDb.find((h) => h.nida === n) : undefined;
  };
  /* a function: lookupLoading is declared further down */
  const householdBanner = () => showIdentifier && String(form.identifier || '').trim().length >= 6 && !lookupLoading ? (
    householdInDb.length ? (
      <div data-ms-exists="1" className="rf-banner warning rf-span-3" role="status" style={{ gridColumn: '1 / -1', alignItems: 'flex-start' }}>
        <Users size={16} />
        <span>
          <strong>{householdInDb.length} patient{householdInDb.length === 1 ? '' : 's'} of this household already in the database:</strong>
          {householdInDb.map((h) => (
            <span key={h.patientId} style={{ display: 'block', marginTop: 2 }}>
              • {h.name || 'Patient'} – #{h.patientId}{h.nida ? ` · NIDA ${h.nida}` : ''}{h.registered ? ` · registered ${h.registered}` : ''}
              {h.hivCode ? ` · in HIV Care (${h.hivCode}${h.hivStatus ? `, ${h.hivStatus}` : ''})` : ''}
            </span>
          ))}
        </span>
      </div>
    ) : (
      <div data-ms-exists="1" className="rf-banner info rf-span-3" role="status" style={{ gridColumn: '1 / -1' }}>
        <Users size={16} />
        <span>No patient of this household is in the database yet.</span>
      </div>
    )
  ) : null;
  const existingBanner = existingInDb ? (
    <div data-ms-exists="1" className="rf-banner warning rf-span-3" role="status" style={{ gridColumn: '1 / -1' }}>
      <AlertCircle size={16} />
      <span>
        <strong>This patient is already in the database</strong>
        {existingInDb.medisoft && <>: {existingInDb.medisoft.name || 'patient'} – Medisoft patient #{existingInDb.medisoft.patientId}{existingInDb.medisoft.registered ? ` (registered ${existingInDb.medisoft.registered})` : ''}</>}
        {existingInDb.hiv
          ? <>. Already in HIV Care as {existingInDb.hiv.code}{existingInDb.hiv.status ? ` (${existingInDb.hiv.status})` : ''}.</>
          : <>. Saving uses this existing record; no new patient is created.</>}
      </span>
    </div>
  ) : null;
  const [touched, setTouched] = useState({});
  const [submitAttempted, setSubmitAttempted] = useState(false);
  const [lookupMessage, setLookupMessage] = useState('');
  const [lookupTone, setLookupTone] = useState('info');
  const [lookupLoading, setLookupLoading] = useState(false);
  const [districtOptions, setDistrictOptions] = useState([]);
  const [sectorOptions, setSectorOptions] = useState([]);
  const [cellOptions, setCellOptions] = useState([]);
  const [villageOptions, setVillageOptions] = useState([]);
  const headMember = useMemo(() => memberOptions.find((member) => member.type === 'HEAD'), [memberOptions]);

  useEffect(() => {
    const controller = new AbortController();
    fetchAddressOptions('hearts360/api/locations.php', { level: 'districts' }, controller.signal)
      .then((rows) => setDistrictOptions(rows.map((row) => ({
        value: String(row.id),
        label: row.name,
        province: row.province
      }))))
      .catch(() => setDistrictOptions([]));
    return () => controller.abort();
  }, []);

  useEffect(() => {
    if (!form.district) {
      setSectorOptions([]);
      setCellOptions([]);
      setVillageOptions([]);
      return undefined;
    }

    const controller = new AbortController();
    fetchAddressOptions('hearts360/api/locations.php', { level: 'sectors', district_id: form.district }, controller.signal)
      .then((rows) => setSectorOptions(rows.map((row) => ({
        value: String(row.id),
        label: row.name
      }))))
      .catch(() => setSectorOptions([]));
    return () => controller.abort();
  }, [form.district]);

  useEffect(() => {
    if (!form.sector) {
      setCellOptions([]);
      setVillageOptions([]);
      return undefined;
    }

    const controller = new AbortController();
    fetchAddressOptions('hearts360/api/locations.php', { level: 'cells', sector_id: form.sector }, controller.signal)
      .then((rows) => setCellOptions(rows.map((row) => ({
        value: String(row.id),
        label: row.name
      }))))
      .catch(() => setCellOptions([]));
    return () => controller.abort();
  }, [form.sector]);

  useEffect(() => {
    if (!form.cell) {
      setVillageOptions([]);
      return undefined;
    }

    const controller = new AbortController();
    fetchAddressOptions('hearts360/api/locations.php', { level: 'villages', cell_id: form.cell }, controller.signal)
      .then((rows) => setVillageOptions(rows.map((row) => ({
        value: String(row.id),
        label: row.name
      }))))
      .catch(() => setVillageOptions([]));
    return () => controller.abort();
  }, [form.cell]);

  const districtChoices = ensureSelectedOption(districtOptions, form.district);
  const sectorChoices = ensureSelectedOption(sectorOptions, form.sector);
  const cellChoices = ensureSelectedOption(cellOptions, form.cell);
  const villageChoices = ensureSelectedOption(villageOptions, form.village);

  function updateLocationField(key, value) {
    setForm((current) => {
      const next = { ...current, [key]: value };
      if (key === 'district') {
        next.sector = '';
        next.cell = '';
        next.village = '';
      }
      if (key === 'sector') {
        next.cell = '';
        next.village = '';
      }
      if (key === 'cell') {
        next.village = '';
      }
      return next;
    });
  }

  function setStatus(message, tone = 'info') {
    setLookupMessage(message);
    setLookupTone(tone);
  }

  async function checkEligibility() {
    if (!form.insurance || !form.identifier) {
      setStatus('Please select insurance and enter identifier', 'warning');
      return;
    }

    try {
      setStatus('Checking eligibility...', 'info');
      const scheme = isMusa ? 'cbhi' : isRssb ? 'rama' : '';
      const response = await fetch(medisoftApiUrl('app/api/rssb_lookup.php', { scheme, identifier: form.identifier }));
      const result = await response.json();
      
      if (result.status === 'error' && result.http === 404) {
        setStatus('Not found. Please verify the Head of Household Identifier.', 'warning');
        return;
      }
      
      if (result.status !== 'success') {
        setStatus(result.message || 'Eligibility check failed', 'error');
        return;
      }
      
      if (!result.data.is_eligible) {
        setStatus('Patient is not eligible', 'error');
        return;
      }
      
      // Populate members based on scheme
      if (scheme === 'cbhi' && result.data.details?.members) {
        const members = result.data.details.members.map((m) => ({
          value: m.memberId,
          label: `${m.firstName} ${m.lastName} (${m.type})`,
          firstName: m.firstName,
          lastName: m.lastName,
          gender: m.gender,
          dateOfBirth: m.dateOfBirth,
          documentNumber: m.documentNumber,
          type: m.type,
          insuranceNumber: m.type === 'HEAD' ? m.documentNumber : ''
        }));
        setMemberOptions(members);
        setStatus('CBHI eligibility confirmed', 'success');
      } else if (scheme === 'rama' && result.data.details) {
        const d = result.data.details;
        const members = [{
          value: d.cardId,
          label: `${d.firstName} ${d.lastName} (RSSB)`,
          firstName: d.firstName,
          lastName: d.lastName,
          gender: d.gender,
          dateOfBirth: d.dateOfBirth,
          documentNumber: d.nationalId,
          insuranceNumber: d.mainAffiliateId
        }];
        setMemberOptions(members);
        setStatus('RSSB eligibility confirmed', 'success');
      }
    } catch (err) {
      setStatus('Unable to reach insurance service', 'error');
    }
  }

  function applyCitizenPayload(payload, requestedType, requestedNumber) {
    if (!payload || payload.status !== 'ok') return false;

    if (payload.source === 'CLIENT_REGISTRY') {
      const patient = payload.data || {};
      const name = patient.name?.[0] || {};
      const identifiers = patient.identifier || [];
      const nida = identifiers.find((identifier) => identifier.system === 'NID')?.value || '';
      const upi = identifiers.find((identifier) => identifier.system === 'UPI')?.value || '';
      const phone = (patient.telecom || []).find((item) => item.system === 'phone')?.value || '';
      const dobParts = parseDateParts(patient.birthDate || '');
      const address = patient.address?.[0] || {};

      setForm((current) => ({
        ...current,
        familyName: name.family || current.familyName,
        givenName: name.given?.[0] || current.givenName,
        fullName: `${name.given?.[0] || current.givenName || ''} ${name.family || current.familyName || ''}`.trim() || current.fullName,
        sex: normalizeGender(patient.gender) || current.sex,
        phone: phone || current.phone,
        nationalId: nida || current.nationalId,
        cbhiNida: isMusa ? (nida || current.cbhiNida) : current.cbhiNida,
        upid: upi || current.upid,
        district: address.district || current.district,
        sector: address.city || current.sector,
        cell: address.extension?.find((e) => e.url === 'http://example.com/cell')?.valueString || current.cell,
        village: address.extension?.find((e) => e.url === 'http://example.com/village')?.valueString || current.village,
        ...Object.fromEntries(Object.entries(dobParts).filter(([, value]) => value))
      }));
      return true;
    }

    const citizen = payload.data || {};
    const dobParts = parseDateParts(citizen.dateOfBirth || '');
    const isLocalTemp = citizen.documentType === 'TEMPID';
    const nextNationalId = requestedType === 'TEMPID'
      ? (citizen.documentNumber || requestedNumber)
      : (isLocalTemp ? requestedNumber : (citizen.nid || citizen.documentNumber || requestedNumber));

    setForm((current) => {
      const familyName = citizen.surName || current.familyName;
      const givenName = citizen.postNames || current.givenName;
      return {
        ...current,
        documentType: requestedType === 'TEMPID' ? 'TEMPID' : current.documentType,
        nationalId: nextNationalId || current.nationalId,
        cbhiNida: isMusa && requestedType === 'NID' ? (nextNationalId || current.cbhiNida) : current.cbhiNida,
        upid: citizen.upi || current.upid,
        familyName,
        givenName,
        fullName: `${givenName || ''} ${familyName || ''}`.trim() || current.fullName,
        sex: normalizeGender(citizen.sex) || current.sex,
        fatherName: citizen.fatherName || current.fatherName,
        motherName: citizen.motherName || current.motherName,
        spouse: citizen.spouse || current.spouse,
        marital: citizen.maritalStatus || current.marital,
        district: citizen.district || citizen.districtName || current.district,
        sector: citizen.sector || citizen.sectorName || citizen.section || current.sector,
        cell: citizen.cellule || citizen.cell || citizen.cellName || current.cell,
        village: citizen.village || citizen.villageName || current.village,
        ...Object.fromEntries(Object.entries(dobParts).filter(([, value]) => value))
      };
    });
    return true;
  }

  async function fetchCitizen(documentType, documentNumber, signal) {
    if (!documentType || !documentNumber) return false;

    try {
      setStatus('Fetching citizen data...', 'info');
      const response = await fetch(medisoftApiUrl('app/views/forms/fetch_citizen.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ documentType, documentNumber }),
        signal
      });
      const payload = await response.json();
      const loaded = applyCitizenPayload(payload, documentType, documentNumber);
      if (loaded) setIdentityVerified(true);
      setStatus(loaded ? 'Citizen data loaded successfully.' : (payload.message || 'Citizen data was not found.'), loaded ? 'success' : 'warning');
      return loaded;
    } catch (error) {
      if (error.name !== 'AbortError') setStatus('Unable to fetch citizen data now.', 'warning');
      return false;
    }
  }

  async function generateTempIdentifiers(signal) {
    const fallback = { tempid: createTempId(), upid: createLocalUpid(), offline: true };

    try {
      setStatus('Generating UPID...', 'info');
      const response = await fetch(hivcareApiUrl('api/generate_identifiers.php') + '?_t=' + Date.now(), { signal });
      const payload = await response.json();
      if (!payload.success || !payload.upid) throw new Error(payload.message || 'UPID generation failed');
      setForm((current) => ({
        ...current,
        nationalId: current.documentType === 'TEMPID' ? (payload.tempid || current.nationalId || fallback.tempid) : current.nationalId,
        upid: payload.upid || current.upid
      }));
      setStatus('UPID generated successfully.', 'success');
      return true;
    } catch (error) {
      if (error.name === 'AbortError') return false;
      setForm((current) => ({
        ...current,
        nationalId: current.documentType === 'TEMPID' ? (current.nationalId || fallback.tempid) : current.nationalId,
        upid: current.upid || fallback.upid
      }));
      setStatus('Local UPID generated while the registry service is unavailable.', 'warning');
      return true;
    }
  }

  function applyMember(value) {
    const member = memberOptions.find((item) => item.value === value);
    if (!member) {
      updateField('member', value);
      return;
    }

    const name = normalizeMemberName(member);
    const dobParts = parseDateParts(member.dateOfBirth || '');
    const documentNumber = member.documentNumber || '';
    const upid = member.upid || '';
    const chefName = headMember ? normalizeMemberName(headMember).fullName : '';

    setIdentityVerified(true);
    setForm((current) => ({
      ...current,
      member: value,
      familyName: name.lastName,
      givenName: name.firstName,
      fullName: name.fullName,
      documentType: documentNumber ? 'NID' : current.documentType,
      nationalId: documentNumber || current.nationalId,
      cbhiNida: isMusa ? (documentNumber || current.cbhiNida) : current.cbhiNida,
      upid: upid || current.upid,
      patientId: member.patientId || current.patientId,
      registryAge: member.registryAge || current.registryAge,
      sex: normalizeGender(member.gender) || current.sex,
      /* MUSA: the card number is the Head of Household Identifier (12 Dec 2026) */
      insuranceNumber: isMusa ? (String(current.identifier || '').trim() || headMember?.insuranceNumber || headMember?.documentNumber || current.insuranceNumber) : (member.insuranceNumber || current.insuranceNumber),
      chefHouseholdName: isMusa ? (chefName || current.chefHouseholdName) : current.chefHouseholdName,
      ...Object.fromEntries(Object.entries(dobParts).filter(([, item]) => item))
    }));

    if (documentNumber && !upid) {
      fetchCitizen('NID', documentNumber);
    }
  }

  useEffect(() => {
    if (!showIdentifier) {
      setMemberOptions([]);
      setStatus('');
      return undefined;
    }

    const identifier = form.identifier.trim();
    if (identifier.length < 3) {
      setMemberOptions([]);
      setStatus(identifier ? 'Enter at least 3 characters to search members.' : '');
      return undefined;
    }

    const controller = new AbortController();
    const timer = window.setTimeout(async () => {
      setLookupLoading(true);
      setStatus('Checking eligibility...', 'info');
      let foundMembers = false;

      function publishMembers(members, label) {
        if (controller.signal.aborted || !members.length) return;
        foundMembers = true;
        setMemberOptions(members);
        setStatus(`${members.length} ${label} member${members.length === 1 ? '' : 's'} found.`, 'success');
      }

      const eligibilityLookup = fetch(medisoftApiUrl('app/api/rssb_lookup.php', { scheme: selectedScheme, identifier }))
        .then((response) => response.json())
        .then((json) => {
          if (json.status === 'error' && json.http === 404) {
            setStatus('Not found. Please verify the Head of Household Identifier.', 'warning');
            return;
          }
          
          if (json.status !== 'success') {
            setStatus(json.message || 'Eligibility check failed', 'error');
            return;
          }
          
          if (!json.data.is_eligible) {
            setStatus('Patient is not eligible', 'error');
            return;
          }
          
          if (selectedScheme === 'cbhi' && json.data.details?.members) {
            const members = json.data.details.members.map((m) => ({
              value: m.memberId,
              label: `${m.firstName} ${m.lastName} (${m.type})`,
              firstName: m.firstName,
              lastName: m.lastName,
              gender: m.gender,
              dateOfBirth: m.dateOfBirth,
              documentNumber: m.documentNumber,
              type: m.type,
              insuranceNumber: m.type === 'HEAD' ? m.documentNumber : ''
            }));
            publishMembers(members, 'CBHI');
          } else if (selectedScheme === 'rama' && json.data.details) {
            const d = json.data.details;
            const members = [{
              value: d.cardId,
              label: `${d.firstName} ${d.lastName} (RSSB)`,
              firstName: d.firstName,
              lastName: d.lastName,
              gender: d.gender,
              dateOfBirth: d.dateOfBirth,
              documentNumber: d.nationalId,
              insuranceNumber: d.mainAffiliateId
            }];
            publishMembers(members, 'RSSB');
          }
        })
        .catch((error) => {
          if (error.name !== 'AbortError') setStatus('Unable to reach insurance service', 'error');
        });

      await eligibilityLookup;
      if (controller.signal.aborted) return;
      if (!foundMembers) setMemberOptions([]);
      setLookupLoading(false);
    }, 450);

    return () => {
      window.clearTimeout(timer);
      controller.abort();
    };
  }, [form.identifier, form.insurance, selectedScheme, showIdentifier]);

  useEffect(() => {
    if (form.upid && (form.documentType !== 'TEMPID' || form.nationalId)) return undefined;

    const controller = new AbortController();
    const timeout = window.setTimeout(() => controller.abort(), 9000);
    generateTempIdentifiers(controller.signal).finally(() => window.clearTimeout(timeout));
    return () => {
      window.clearTimeout(timeout);
      controller.abort();
    };
  }, [form.documentType, form.upid, form.nationalId]);

  useEffect(() => {
    const nationalId = form.nationalId.trim();
    if (form.documentType !== 'NID' || nationalId.length !== 16) return undefined;
    if (lastLookupRef.current === nationalId) return undefined;

    const controller = new AbortController();
    const timer = window.setTimeout(() => {
      // Sync to CBHI NIDA for MUSA
      if (isMusa) {
        setForm((current) => ({ ...current, cbhiNida: nationalId }));
      }
      lastLookupRef.current = nationalId;
      fetchCitizen('NID', nationalId, controller.signal).then((loaded) => {
        if (!loaded) lastLookupRef.current = '';
      });
    }, 700);
    return () => {
      window.clearTimeout(timer);
      controller.abort();
    };
  }, [form.documentType, form.nationalId, isMusa]);

  const canEditIdentity = editing || (hasInsurance && Boolean(form.documentType) && !identityVerified);
  const canEditGeneral = hasInsurance || editing;
  const age = ageFromDob(form);
  const nida = form.documentType === 'NID' ? nidaInsights(form.nationalId) : null;
  const nidaSexMismatch = nida?.sex && form.sex && nida.sex !== form.sex;
  const nidaYearMismatch = nida?.year && form.dobYear && String(form.dobYear) !== nida.year;
  const showSpouse = form.marital === 'Married' || Boolean(form.spouse);

  const errors = validateClientForm(form, {
    showIdentifier, identifierLabel, hasInsurance, percentageOptions, percentageLabel, isMusa
  });
  const visibleError = (key) => ((submitAttempted || touched[key]) ? errors[key] : '');
  const touch = (key) => () => setTouched((current) => (current[key] ? current : { ...current, [key]: true }));

  const sectionStatus = (key) => {
    const keys = SECTION_FIELDS[key];
    const hasErrors = keys.some((field) => errors[field]);
    if (!hasErrors) return 'done';
    if (submitAttempted && hasErrors) return 'error';
    return 'progress';
  };

  const requiredKeys = Object.values(SECTION_FIELDS).flat().filter((key) => {
    if (key === 'identifier') return showIdentifier;
    if (key === 'percentage') return percentageOptions.length > 1;
    if (key === 'zone') return isMusa;
    if (key === 'insuranceNumber') return hasInsurance && form.insurance !== 'prive';
    if (['sector', 'cell', 'village'].includes(key)) return true;
    return true;
  });
  const missingKeys = requiredKeys.filter((key) => errors[key]);
  const filledKeys = requiredKeys.filter((key) => !errors[key] && String((key === 'dob' ? form.dobYear : form[key]) ?? '').trim());
  const completion = Math.round((filledKeys.length / requiredKeys.length) * 100);

  // Fill year of birth / sex from the NIDA when they are still empty
  useEffect(() => {
    if (!nida || !canEditIdentity) return;
    setForm((current) => {
      const patch = {};
      if (!current.dobYear && nida.year) patch.dobYear = nida.year;
      if (!current.sex && nida.sex) patch.sex = nida.sex;
      return Object.keys(patch).length ? { ...current, ...patch } : current;
    });
  }, [nida?.year, nida?.sex, canEditIdentity]);

  useEffect(() => {
    if (form.insurance) return;
    setTouched({});
    setSubmitAttempted(false);
    setIdentityVerified(false);
  }, [form.insurance]);

  function focusField(key) {
    const target = document.querySelector(`[data-field="${key}"]`);
    if (!target) return;
    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
    window.setTimeout(() => target.focus?.({ preventScroll: true }), 250);
  }

  function handleSubmit(event) {
    setSubmitAttempted(true);
    const firstError = Object.values(SECTION_FIELDS).flat().find((key) => errors[key]);
    if (firstError) {
      event.preventDefault();
      focusField(firstError);
      return;
    }
    onSubmit(event);
  }

  function resetForm() {
    setTouched({});
    setSubmitAttempted(false);
    setIdentityVerified(false);
    setMemberOptions([]);
    setStatus('');
    onNew?.();
  }

  const statusTone = lookupTone === 'success' ? 'success' : lookupTone === 'error' ? 'danger' : lookupTone === 'warning' ? 'warning' : 'info';
  const insuranceLabel = form.insurance ? form.insurance.toUpperCase() : '';
  const serviceLabel = hivServices.find((service) => service.id === form.serviceId)?.label || form.service;
  const locationLabel = [
    districtChoices.find((item) => item.value === String(form.district))?.label,
    sectorChoices.find((item) => item.value === String(form.sector))?.label,
    cellChoices.find((item) => item.value === String(form.cell))?.label,
    villageChoices.find((item) => item.value === String(form.village))?.label
  ].filter(Boolean).join(' › ');

  return (
    <div className="rf-layout">
      <form id="patientForm" method="POST" className="rf-form" onSubmit={handleSubmit} noValidate>
        <input type="hidden" name="id" value={form.id} />
        <input type="hidden" name="patientId" value={form.patientId} />
        <input type="hidden" name="nationalId" value={form.nationalId} />
        <input type="hidden" name="nida" value={form.nationalId} />
        <input type="hidden" name="upid" value={form.upid} />
        <input type="hidden" name="cbhi_nida" value={form.cbhiNida} />
        <input type="hidden" name="beneficiary" value={form.fullName} />
        <input type="hidden" name="date" value={form.registrationDate} />
        <input type="hidden" name="registryAge" value={form.registryAge} />
        <input type="hidden" name="service_id" value={form.serviceId} />
        <input type="hidden" name="entryPoint" value={form.entryPoint || form.service} />
        <input type="hidden" name="diagnosisDate" value={form.diagnosisDate || form.registrationDate} />
        <input type="hidden" name="enrollmentDate" value={form.enrollmentDate || form.registrationDate} />
        <input type="hidden" name="status" value={form.status} />
        <input type="hidden" name="facility" value={form.facility} />
        <input type="hidden" name="address" value={form.address} />
        <input type="hidden" name="notes" value={form.notes} />
        <input type="hidden" id="scheme" value="" />
        <input type="hidden" id="fosa" value="1" />
        <input type="hidden" id="section" name="section" value="1" />
        <input type="hidden" id="user_id" name="user_id" value="1" />

        {submitAttempted && missingKeys.length > 0 && (
          <div className="rf-banner danger" role="alert">
            <AlertCircle size={18} />
            <div>
              <strong>{missingKeys.length} field{missingKeys.length === 1 ? '' : 's'} need{missingKeys.length === 1 ? 's' : ''} attention before saving.</strong>
              <div className="rf-banner-links">
                {missingKeys.map((key) => (
                  <button key={key} type="button" onClick={() => focusField(key)}>{FIELD_LABELS[key] || key}</button>
                ))}
              </div>
            </div>
          </div>
        )}

        <div className="rf-card">
        {/* ================= 1. INSURANCE ================= */}
        <RfSection icon={ShieldCheck} step={1} title="Insurance" subtitle="Choose the insurance first. The other fields unlock after that." status={sectionStatus('insurance')}>
          <RfField label="Insurance" required error={visibleError('insurance')}>
            <select id="insurance" name="insurance" data-field="insurance" className="rf-input" required value={form.insurance} onBlur={touch('insurance')} onChange={(event) => updateField('insurance', event.target.value)}>
              <option value="">-- Select insurance --</option>
              {insuranceOptions.map((option) => <option key={option} value={option}>{option.toUpperCase()}</option>)}
            </select>
          </RfField>

          {showIdentifier && (
            <RfField label={identifierLabel} required error={visibleError('identifier')} hint={lookupLoading ? 'Searching members…' : 'Type at least 3 characters to search for members.'}>
              <input type="text" id="identifier" name="identifier" data-field="identifier" className="rf-input" placeholder="Enter identifier" value={form.identifier} onBlur={touch('identifier')} onChange={(event) => updateField('identifier', event.target.value)} />
            </RfField>
          )}

          {showIdentifier && (
            <RfField label="Select member" hint={memberOptions.length ? `${memberOptions.length} member(s) available` : 'Members appear after the lookup.'}>
              <select id="members" name="member" className="rf-input" value={form.member} onChange={(event) => applyMember(event.target.value)} disabled={memberOptions.length === 0}>
                <option value="">-- Select member --</option>
                {memberOptions.map((member) => <option key={member.value} value={member.value}>{member.label}{memberInDb(member) ? ' ✓ in database' : ''}</option>)}
              </select>
            </RfField>
          )}

          {hasInsurance && (
            <RfField label="Insurance / card number" required={form.insurance !== 'prive'} error={visibleError('insuranceNumber')}>
              <input type="text" id="insuranceNumber" name="insuranceNumber" data-field="insuranceNumber" className="rf-input" value={form.insuranceNumber} onBlur={touch('insuranceNumber')} onChange={(event) => updateField('insuranceNumber', event.target.value)} />
            </RfField>
          )}

          {percentageOptions.length > 0 && (
            <RfField label={percentageLabel} required={percentageOptions.length > 1} error={visibleError('percentage')} hint={percentageOptions.length === 1 ? 'Set automatically for this insurance.' : ''}>
              <select id="percentage" name="percentage" data-field="percentage" className="rf-input" disabled={percentageOptions.length === 1} value={form.percentage} onBlur={touch('percentage')} onChange={(event) => updateField('percentage', event.target.value)}>
                <option value="">-- Select --</option>
                {percentageOptions.map((opt) => <option key={opt} value={opt}>{isMusa ? `Category ${opt}` : `${opt}%`}</option>)}
              </select>
              {percentageOptions.length === 1 && <input type="hidden" name="percentage" value={form.percentage} />}
            </RfField>
          )}

          {hasInsurance && (
            <RfField label="Num affiliation">
              <input type="text" id="num_affiliation" name="num_affiliation" className="rf-input" value={form.num_affiliation} onChange={(event) => updateField('num_affiliation', event.target.value)} />
            </RfField>
          )}

          {showInsuranceExtra && (
            <>
              <RfField label="Serie">
                <input type="text" name="serie" className="rf-input" value={form.serie} onChange={(event) => updateField('serie', event.target.value)} />
              </RfField>
              <RfField label="Scheme / adherent name">
                <input type="text" id="adherent" name="adherent" className="rf-input" value={form.adherent} onChange={(event) => updateField('adherent', event.target.value)} />
              </RfField>
            </>
          )}

          {isRssb && (
            <RfField label="Department">
              <input type="text" id="departement" name="departement" className="rf-input" value={form.departement} onChange={(event) => updateField('departement', event.target.value)} />
            </RfField>
          )}

          {isMusa && (
            <>
              <RfField label="Zone" required error={visibleError('zone')}>
                <select id="zone" name="zone" data-field="zone" className="rf-input" value={form.zone} onBlur={touch('zone')} onChange={(event) => updateField('zone', event.target.value)}>
                  <option value="">Select a zone</option>
                  <option value="Z">Zone</option>
                  <option value="HZ">Hors Zone</option>
                  <option value="HD">Hors District</option>
                </select>
              </RfField>
              <RfField label="Special category">
                <div className="rf-checks">
                  <label className="rf-check">
                    <input type="checkbox" id="disability" name="disability" value="1" checked={form.disability} onChange={(event) => updateField('disability', event.target.checked)} />
                    Disability
                  </label>
                  <label className="rf-check">
                    <input type="checkbox" id="prisoner" name="prisoner" value="1" checked={form.prisoner} onChange={(event) => updateField('prisoner', event.target.checked)} />
                    Prisoner
                  </label>
                </div>
              </RfField>
            </>
          )}

          {showPrisonerStation && (
            <RfField label="Police station">
              <select id="station" name="station" className="rf-input" value={form.station} onChange={(event) => updateField('station', event.target.value)}>
                <option value="">Select station</option>
                <option value="1">Station 1</option>
                <option value="2">Station 2</option>
              </select>
            </RfField>
          )}

          {showIdentifier && lookupMessage && (
            <div id="statusBox" className={`rf-banner ${statusTone} rf-span-3`}>
              {statusTone === 'success' ? <CheckCircle2 size={16} /> : <AlertCircle size={16} />}
              <span>{lookupMessage}</span>
            </div>
          )}
          {householdBanner()}
          {showIdentifier && !householdInDb.some((h) => h.nida && h.nida === String(form.nationalId || '').replace(/\D/g, '')) && existingBanner}
        </RfSection>

        {/* ================= 2. IDENTIFICATION ================= */}
        <RfSection icon={IdCard} step={2} title="Identification" subtitle="Entering a valid NIDA loads the client's details from the national registry." status={hasInsurance ? sectionStatus('identity') : undefined}>
          {!showIdentifier && existingBanner}
          <RfField label="Document type" required error={visibleError('documentType')}>
            <select id="documentType" name="documentType" data-field="documentType" className="rf-input" required disabled={!canEditGeneral} value={form.documentType} onBlur={touch('documentType')} onChange={(event) => updateField('documentType', event.target.value)}>
              <option value="">-- Select document type --</option>
              <option value="NID">NIDA</option>
              <option value="UPI">UPID</option>
              <option value="TEMPID">Unknown (temporary ID)</option>
            </select>
          </RfField>

          {form.documentType !== 'UPI' && (
            <RfField
              label={form.documentType === 'TEMPID' ? 'Temporary ID' : 'NIDA'}
              required={Boolean(form.documentType)}
              error={visibleError('nationalId')}
              hint={form.documentType === 'NID' ? `${String(form.nationalId || '').length}/16 digits${nida?.year ? ` · born ${nida.year}` : ''}${nida?.sex ? ` · ${nida.sex}` : ''}` : ''}
              badge={identityVerified ? <span className="rf-verified"><CheckCircle2 size={12} /> Verified</span> : null}
            >
              <input type="text" id="nida" name="nida" data-field="nationalId" className="rf-input rf-mono" required disabled={!canEditNida} maxLength={form.documentType === 'NID' ? 16 : undefined} inputMode={form.documentType === 'NID' ? 'numeric' : 'text'} placeholder={form.documentType === 'NID' ? '16-digit National ID' : ''} value={form.nationalId} onBlur={touch('nationalId')} onChange={(event) => {
                const value = form.documentType === 'NID' ? event.target.value.replace(/\D/g, '').slice(0, 16) : event.target.value;
                updateField('nationalId', value);
                if (isMusa) updateField('cbhiNida', value);
              }} />
            </RfField>
          )}

          <RfField label="UPID" required={Boolean(form.documentType)} error={visibleError('upid')} hint={!canEditUpid && form.upid ? 'Generated automatically.' : ''}>
            <input type="text" id="upid" name="upid" data-field="upid" className="rf-input rf-mono" required disabled={!canEditUpid} value={form.upid} onBlur={touch('upid')} onChange={(event) => updateField('upid', event.target.value)} />
          </RfField>

          {isMusa && (
            <RfField label="CBHI NIDA" hint="Copied from the NIDA.">
              <input type="text" id="cbhi_nida" className="rf-input rf-mono" disabled value={form.cbhiNida} readOnly />
            </RfField>
          )}
        </RfSection>

        {/* ================= 3. PERSONAL ================= */}
        <RfSection
          icon={User}
          step={3}
          title="Personal details"
          subtitle={identityVerified ? 'Filled in from the registry.' : 'Enter these manually if the registry finds no record.'}
          status={hasInsurance ? sectionStatus('personal') : undefined}
          action={identityVerified && !editing ? (
            <button type="button" className="rf-link" onClick={() => setIdentityVerified(false)}><Unlock size={14} /> Edit details</button>
          ) : null}
        >
          <RfField label="Family name / surname" required error={visibleError('familyName')}>
            <input type="text" id="familyName" name="familyName" data-field="familyName" className="rf-input" required disabled={!canEditIdentity} value={form.familyName} onBlur={touch('familyName')} onChange={(event) => updateField('familyName', event.target.value)} />
          </RfField>
          <RfField label="Given name / post-name" required error={visibleError('givenName')}>
            <input type="text" id="givenName" name="givenName" data-field="givenName" className="rf-input" required disabled={!canEditIdentity} value={form.givenName} onBlur={touch('givenName')} onChange={(event) => updateField('givenName', event.target.value)} />
          </RfField>
          <RfField label="Beneficiary (full name)" hint="Filled in from the names.">
            <input type="text" id="beneficiary" className="rf-input" readOnly disabled value={form.fullName} />
          </RfField>

          <RfField label="Sex / gender" required error={visibleError('sex') || (nidaSexMismatch ? `NIDA suggests ${nida.sex}. Please check.` : '')}>
            <div className="rf-segment" role="radiogroup" data-field="sex" tabIndex={-1}>
              {['Male', 'Female'].map((option) => (
                <button key={option} type="button" role="radio" aria-checked={form.sex === option} className={form.sex === option ? 'active' : ''} disabled={!canEditGeneral} onClick={() => { updateField('sex', option); touch('sex')(); }}>
                  {option}
                </button>
              ))}
            </div>
            <input type="hidden" name="sex" value={form.sex} />
          </RfField>

          <RfField
            label="Date of birth"
            required
            span={2}
            error={visibleError('dob') || (nidaYearMismatch ? `NIDA suggests the year ${nida.year}. Please check.` : '')}
            badge={age && !age.invalid ? <span className="rf-age">Age: {age.label}</span> : null}
          >
            <div className="rf-dob" data-field="dob" tabIndex={-1}>
              <input type="number" id="dob_day" name="dob_day" className="rf-input" placeholder="DD" min={1} max={31} disabled={!canEditIdentity} value={form.dobDay} onBlur={touch('dob')} onChange={(event) => updateField('dob_day', event.target.value.slice(0, 2))} />
              <select id="dob_month" name="dob_month" className="rf-input" disabled={!canEditIdentity} value={form.dobMonth ? String(form.dobMonth).padStart(2, '0') : ''} onBlur={touch('dob')} onChange={(event) => updateField('dob_month', event.target.value)}>
                <option value="">Month</option>
                {MONTHS.map((month, index) => <option key={month} value={String(index + 1).padStart(2, '0')}>{month}</option>)}
              </select>
              <input type="number" id="dob_year" name="dob_year" className="rf-input" placeholder="YYYY" min={1900} max={new Date().getFullYear()} disabled={!canEditIdentity} value={form.dobYear} onBlur={touch('dob')} onChange={(event) => updateField('dob_year', event.target.value.slice(0, 4))} />
            </div>
          </RfField>

          <RfField label="Phone" required error={visibleError('phone')} hint="Example: 078 123 4567">
            <input type="tel" id="phone" name="phone" data-field="phone" className="rf-input" required disabled={!canEditGeneral} placeholder="07X XXX XXXX" value={form.phone} onBlur={touch('phone')} onChange={(event) => updateField('phone', event.target.value.replace(/[^\d+\s-]/g, ''))} />
          </RfField>

          <RfField label="Marital status">
            <select className="rf-input" id="marital" name="marital" disabled={!canEditGeneral} value={form.marital} onChange={(event) => updateField('marital', event.target.value)}>
              <option value="">-- Select --</option>
              <option>Single</option>
              <option>Married</option>
              <option>Divorced</option>
              <option>Separated</option>
              <option>Widowed</option>
            </select>
          </RfField>
        </RfSection>

        {/* ================= 4. ADDRESS ================= */}
        <RfSection icon={MapPin} step={4} title="Address" subtitle="Each level unlocks after you choose the one above it." status={hasInsurance ? sectionStatus('address') : undefined}>
          <div className="rf-span-3 rf-address">
            <RfField label="District" required error={visibleError('district')}>
              <select id="district" data-field="district" className="rf-input" name="district" required disabled={!canEditGeneral} value={form.district} onBlur={touch('district')} onChange={(event) => updateLocationField('district', event.target.value)}>
                <option value="">Select a district</option>
                {districtChoices.map((district) => <option key={district.value} value={district.value}>{district.label}</option>)}
              </select>
            </RfField>
            <RfField label="Sector" required error={visibleError('sector')}>
              <select id="sector" data-field="sector" className="rf-input" name="sector" required disabled={!form.district} value={form.sector} onBlur={touch('sector')} onChange={(event) => updateLocationField('sector', event.target.value)}>
                <option value="">{form.district ? 'Select a sector' : '—'}</option>
                {sectorChoices.map((sector) => <option key={sector.value} value={sector.value}>{sector.label}</option>)}
              </select>
            </RfField>
            <RfField label="Cell" required error={visibleError('cell')}>
              <select id="cell" data-field="cell" className="rf-input" name="cell" required disabled={!form.sector} value={form.cell} onBlur={touch('cell')} onChange={(event) => updateLocationField('cell', event.target.value)}>
                <option value="">{form.sector ? 'Select a cell' : '—'}</option>
                {cellChoices.map((cell) => <option key={cell.value} value={cell.value}>{cell.label}</option>)}
              </select>
            </RfField>
            <RfField label="Village" required error={visibleError('village')}>
              <select id="village" data-field="village" className="rf-input" name="village" required disabled={!form.cell} value={form.village} onBlur={touch('village')} onChange={(event) => updateLocationField('village', event.target.value)}>
                <option value="">{form.cell ? 'Select a village' : '—'}</option>
                {villageChoices.map((village) => <option key={village.value} value={village.value}>{village.label}</option>)}
              </select>
            </RfField>
          </div>
        </RfSection>

        {/* ================= 5. FAMILY & SUPPORT ================= */}
        <RfSection icon={Users} step={5} title="Family & support" subtitle="Optional. Helps with follow-up and contact tracing.">
          {isMusa && (
            <RfField label="Head of household">
              <input type="text" id="chefHouseholdName" name="chefHouseholdName" className="rf-input" disabled={!canEditIdentity} value={form.chefHouseholdName} onChange={(event) => updateField('chefHouseholdName', event.target.value)} />
            </RfField>
          )}
          <RfField label="Father's name">
            <input id="fatherName" name="fatherName" type="text" className="rf-input" disabled={!canEditGeneral} value={form.fatherName} onChange={(event) => updateField('fatherName', event.target.value)} />
          </RfField>
          <RfField label="Mother's name">
            <input id="motherName" name="motherName" type="text" className="rf-input" disabled={!canEditGeneral} value={form.motherName} onChange={(event) => updateField('motherName', event.target.value)} />
          </RfField>
          <RfField label="Guardian name" hint={age && !age.invalid && age.years < 18 ? 'Recommended: the client is a minor.' : ''}>
            <input id="guardianName" name="guardianName" type="text" className="rf-input" disabled={!canEditGeneral} value={form.guardianName} onChange={(event) => updateField('guardianName', event.target.value)} />
          </RfField>
          {showSpouse && (
            <RfField label="Spouse name">
              <input id="spouse" name="spouse" type="text" className="rf-input" disabled={!canEditGeneral} value={form.spouse} onChange={(event) => updateField('spouse', event.target.value)} />
            </RfField>
          )}
          <RfField label="Treatment supporter">
            <input type="text" id="treatmentSupporter" name="treatmentSupporter" className="rf-input" value={form.treatmentSupporter} onChange={(event) => updateField('treatmentSupporter', event.target.value)} />
          </RfField>
        </RfSection>

        {/* ================= 6. HIV CARE ================= */}
        <RfSection icon={HeartPulse} step={6} title="HIV care" subtitle="After saving, the client is added to this service's waiting list." status={hasInsurance ? sectionStatus('care') : undefined}>
          <RfField label="Service" required error={visibleError('serviceId')}>
            <select id="service_id" data-field="serviceId" className="rf-input" required disabled={!canEditGeneral} value={form.serviceId} onBlur={touch('serviceId')} onChange={(event) => updateField('service_id', event.target.value)}>
              <option value="">Select a service</option>
              {hivServices.map((service) => <option key={service.id} value={service.id}>{service.label}</option>)}
            </select>
          </RfField>
          <RfField label="Entry point">
            <select id="entryPoint" className="rf-input" value={form.entryPoint} onChange={(event) => updateField('entryPoint', event.target.value)}>
              {hivServices.map((service) => <option key={service.id} value={service.label}>{service.label}</option>)}
            </select>
          </RfField>
          <RfField label="Registration date" hint="Editable">
            <input type="date" id="date" className="rf-input" value={form.registrationDate} onChange={(event) => updateField('registrationDate', event.target.value)} />
          </RfField>
          <RfField label="Enrollment date" hint="Editable">
            <input type="date" id="enrollmentDate" className="rf-input" value={form.enrollmentDate} onChange={(event) => updateField('enrollmentDate', event.target.value)} />
          </RfField>
          <RfField label="TracNet number" hint="Format: facility_code-XXXXXX (e.g., 00-000001)">
            <input type="text" id="tracnetNumber" className="rf-input rf-mono" value={form.tracnetNumber} onChange={(event) => updateField('tracnetNumber', event.target.value)} />
          </RfField>
        </RfSection>

        </div>

        <div className="rf-actions">
          <span className="rf-actions-note">
            {missingKeys.length === 0 ? <><CheckCircle2 size={15} /> Ready to save</> : `${missingKeys.length} required field${missingKeys.length === 1 ? '' : 's'} remaining`}
          </span>
          {!editing && <button type="button" className="rf-btn ghost" onClick={resetForm}>Clear form</button>}
          {onCancel && <button type="button" className="rf-btn ghost" onClick={onCancel}>Cancel</button>}
          <button className="rf-btn primary" type="submit" disabled={!hasInsurance && !editing}>
            {editing ? 'Update patient' : 'Save & send to queue'}
          </button>
        </div>
      </form>

      {/* ================= SUMMARY ================= */}
      <aside className="rf-summary" aria-label="Registration summary">
        <div className="rf-summary-card">
          <div className="rf-avatar">{form.fullName ? initialsOf(form.fullName).toUpperCase() : <User size={22} />}</div>
          <div className="rf-summary-name">{form.fullName || 'New client'}</div>
          <div className="rf-summary-sub">
            {[form.sex, age && !age.invalid ? age.label : ''].filter(Boolean).join(' · ') || 'No details yet'}
          </div>
          {identityVerified && <span className="rf-verified big"><CheckCircle2 size={13} /> Registry verified</span>}

          <div className="rf-progress" aria-label={`${completion}% complete`}>
            <div className="rf-progress-bar"><span style={{ width: `${completion}%` }} /></div>
            <span>{completion}% complete</span>
          </div>

          <dl className="rf-summary-list">
            <div><dt>Insurance</dt><dd>{insuranceLabel || '—'}{form.percentage ? ` · ${isMusa ? 'Cat. ' : ''}${form.percentage}${isMusa ? '' : '%'}` : ''}</dd></div>
            <div><dt>NIDA</dt><dd className="rf-mono">{form.nationalId || '—'}</dd></div>
            <div><dt>UPID</dt><dd className="rf-mono">{form.upid || '—'}</dd></div>
            <div><dt>Phone</dt><dd>{form.phone || '—'}</dd></div>
            <div><dt>Location</dt><dd>{locationLabel || '—'}</dd></div>
            <div><dt>Service</dt><dd>{serviceLabel || '—'}</dd></div>
          </dl>

          {missingKeys.length > 0 && (
            <div className="rf-missing">
              <div className="rf-missing-title">Still needed</div>
              <div className="rf-missing-list">
                {missingKeys.map((key) => (
                  <button key={key} type="button" onClick={() => focusField(key)}>{FIELD_LABELS[key] || key}</button>
                ))}
              </div>
            </div>
          )}
        </div>
      </aside>
    </div>
  );
}

function ExistingClients({ clients, onEdit, onUseRegistry }) {
  const [source, setSource] = useState('registry');
  const [identitySearch, setIdentitySearch] = useState('');
  const [codeSearch, setCodeSearch] = useState('');
  const [registryPatients, setRegistryPatients] = useState([]);
  const [registryLoading, setRegistryLoading] = useState(false);
  const [registryMessage, setRegistryMessage] = useState('');

  const filteredClients = useMemo(() => {
    const identityNeedle = identitySearch.trim().toLowerCase();
    const codeNeedle = codeSearch.trim().toLowerCase();

    return clients.filter((client) => {
      const identityText = [
        client.nationalId,
        client.fullName,
        client.phone,
        client.facility,
        client.district
      ].join(' ').toLowerCase();
      const codeText = [
        client.patientId,
        client.code,
        client.id
      ].join(' ').toLowerCase();

      return (!identityNeedle || identityText.includes(identityNeedle))
        && (!codeNeedle || codeText.includes(codeNeedle));
    });
  }, [clients, identitySearch, codeSearch]);

  useEffect(() => {
    if (source !== 'registry') return undefined;

    const controller = new AbortController();
    const timer = window.setTimeout(async () => {
      const identityNeedle = identitySearch.trim();
      const codeNeedle = codeSearch.trim();
      const endpoint = codeNeedle ? 'app/api/get_client_by_client_id.php' : 'app/api/get_client_by_any.php';
      const params = codeNeedle
        ? { code: codeNeedle, limit: 30, _t: Date.now() }
        : { any: identityNeedle, limit: 30, _t: Date.now() };

      try {
        setRegistryLoading(true);
        setRegistryMessage('');
        const response = await fetch(medisoftApiUrl(endpoint, params), { signal: controller.signal });
        const payload = await response.json();
        if (payload.status === 'success') {
          setRegistryPatients(payload.data || []);
          setRegistryMessage('');
        } else {
          setRegistryPatients([]);
          setRegistryMessage(payload.message || 'No clients found.');
        }
      } catch (error) {
        if (error.name !== 'AbortError') {
          setRegistryPatients([]);
          setRegistryMessage(error.message || 'Could not search the Medisoft registry.');
        }
      } finally {
        if (!controller.signal.aborted) setRegistryLoading(false);
      }
    }, 300);

    return () => {
      window.clearTimeout(timer);
      controller.abort();
    };
  }, [source, identitySearch, codeSearch]);

  const registeredLookup = useMemo(() => {
    const lookup = new Map();
    clients.forEach((client) => {
      [client.patientId, client.code, client.nationalId].filter(Boolean).forEach((key) => {
        lookup.set(String(key).toLowerCase(), client);
      });
    });
    return lookup;
  }, [clients]);

  function findRegisteredClient(patient) {
    return registeredLookup.get(String(patient.patient_id || '').toLowerCase())
      || registeredLookup.get(String(patient.nida || '').toLowerCase())
      || null;
  }

  const rows = source === 'registry' ? registryPatients : filteredClients;

  return (
    <div className="existing-client-panel">
      <div className="existing-source-switch" role="tablist" aria-label="Existing client source">
        <button type="button" className={source === 'registry' ? 'active' : ''} onClick={() => setSource('registry')}>
          Medisoft Registry
        </button>
        <button type="button" className={source === 'hiv' ? 'active' : ''} onClick={() => setSource('hiv')}>
          HIV Clinic
        </button>
      </div>

      <div className="existing-client-search">
        <label>
          <Search size={15} />
          <input value={identitySearch} onChange={(event) => setIdentitySearch(event.target.value)} placeholder="Search by NIDA, UPID, phone, or name..." />
        </label>
        <label>
          <Search size={15} />
          <input value={codeSearch} onChange={(event) => setCodeSearch(event.target.value)} placeholder="Search by code..." />
        </label>
      </div>

      <div className="table-scroll">
        <table>
          <thead>
            <tr>
              {/* 12 Dec 2026: the 2nd column is the NIDA / document number (UPID or temporary ID for those without
                  a NIDA), it was labelled "TRACnet ID". The real TRACnet number has its own column now. */}
              <th>Local Client ID</th>
              <th>NIDA / ID</th>
              <th>TRACnet ID</th>
              <th>Beneficiary</th>
              <th>UPID</th>
              <th>Age</th>
              <th>DOB</th>
              <th>Medication</th>
              <th>DSDM</th>
              <th>Line</th>
              <th>Enrollment Date</th>
              <th>Recent Visit</th>
              <th>Next Appt</th>
              <th>Recent VL Date</th>
              <th>Recent VL</th>
              <th>Sex</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            {source === 'registry' && rows.map((registryRow) => {
              const registeredClient = findRegisteredClient(registryRow);
              /* 12 Dec 2026: a patient already in the HIV clinic shows his HIV data (medication, DSDM, line,
                 enrollment, visits, viral load) where the registry has none; the registry values come first. */
              const patient = registeredClient
                ? { ...registeredClient, ...Object.fromEntries(Object.entries(registryRow).filter(([, v]) => v !== null && v !== undefined && v !== '')),
                    dob: registryRow.dob || registryRow.birth_date || registeredClient.dob }
                : { ...registryRow, dob: registryRow.dob || registryRow.birth_date };
              return (
                <tr key={`registry-${patient.patient_id}`}>
                  <td>{patient.patient_id || '-'}</td>
                  <td>{patient.nida || '-'}</td>
                  <td>{registeredClient ? (registeredClient.tracnetNumber || registeredClient.openmrsTracnetId || '-') : '-'}</td>
                  <td><strong>{patient.beneficiary}</strong><small>{patient.tel || 'No phone'}</small></td>
                  <td>{patient.upid || '-'}</td>
                  <td>{patient.age || (patient.dob ? calculateAge(patient.dob) : '-')}</td>
                  <td>{patient.dob || '-'}</td>
                  <td>{patient.medicationText || patient.currentMedications?.join(', ') || patient.regimen || '-'}</td>
                  <td>{patient.dsdmGroup || '-'}</td>
                  <td>{patient.regimenLine || '-'}</td>
                  <td>{patient.enrollmentDate || patient.artStartDate || '-'}</td>
                  <td>{patient.lastVisitDate || '-'}</td>
                  <td>{patient.nextAppointmentDate || '-'}</td>
                  <td>{patient.lastViralLoadDate || '-'}</td>
                  <td>{patient.lastViralLoad || '-'}</td>
                  <td>{patient.sex || '-'}</td>
                  <td>{registeredClient ? 'In HIV clinic' : patient.insurance || '-'}</td>
                  <td>
                    <button type="button" className="link-button compact-action" onClick={() => registeredClient ? onEdit(registeredClient) : onUseRegistry(patient)}>
                      {registeredClient ? <Edit3 size={14} /> : <UserCheck size={14} />}
                      {registeredClient ? 'Update HIV' : 'Add to HIV Clinic'}
                    </button>
                  </td>
                </tr>
              );
            })}

            {source === 'hiv' && rows.map((client) => (
              <tr key={client.id}>
                <td>{client.patientId || client.code || client.id}</td>
                <td>{client.nationalId || '-'}</td>
                <td>{client.tracnetNumber || client.openmrsTracnetId || '-'}</td>
                <td><strong>{client.fullName}</strong><small>{client.phone || 'No phone'}</small></td>
                <td>{client.upid || '-'}</td>
                <td>{client.age ?? '-'}</td>
                {/* 12 Dec 2026: the HIV Clinic rows had 8 cells under 18 headings (Sex under DOB...) */}
                <td>{client.dob || '-'}</td>
                <td>{client.medicationText || client.currentMedications?.join(', ') || client.regimen || '-'}</td>
                <td>{client.dsdmGroup || '-'}</td>
                <td>{client.regimenLine || '-'}</td>
                <td>{client.enrollmentDate || client.artStartDate || '-'}</td>
                <td>{client.lastVisitDate || '-'}</td>
                <td>{client.nextAppointmentDate || '-'}</td>
                <td>{client.lastViralLoadDate || '-'}</td>
                <td>{client.lastViralLoad || '-'}</td>
                <td>{client.sex || '-'}</td>
                <td>{client.statusLabel || client.status || '-'}</td>
                <td>
                  <button type="button" className="link-button compact-action" onClick={() => onEdit(client)}>
                    <Edit3 size={14} />
                    Update
                  </button>
                </td>
              </tr>
            ))}
            {registryLoading && (
              <tr>
                <td colSpan="19" className="empty-state">Searching Medisoft registry...</td>
              </tr>
            )}
            {!registryLoading && rows.length === 0 && (
              <tr>
                <td colSpan="19" className="empty-state">{registryMessage || 'No existing client matched your search.'}</td>
              </tr>
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
}

export default function RegisterClient({ clients = [], onSaved, editClientId, onCancel }) {
  const [activeTab, setActiveTab] = useState('add');
  const [form, setForm] = useState(() => createEmptyClient());
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');
  const [queueModalPatient, setQueueModalPatient] = useState(null);
  const [selectedQueueService, setSelectedQueueService] = useState(hivServices[0].label);

  const editing = Boolean(form.id);
  const [existingEdit, setExistingEdit] = useState(null);

  useEffect(() => {
    if (editClientId && clients.length > 0) {
      const client = clients.find((c) => String(c.id) === String(editClientId));
      if (client) {
        editClient(client);
      }
    }
  }, [editClientId, clients]);

  function startNew() {
    setForm(createEmptyClient());
    setActiveTab('add');
    setMessage('');
    setError('');
  }

  function editClient(client) {
    setForm(clientToForm(client));
    setActiveTab('add');
    setMessage('');
    setError('');
  }

  function useRegistryPatient(patient) {
    setQueueModalPatient(patient);
    setSelectedQueueService(hivServices[0].label);
  }

  async function handleConfirmSendToHIVClinic() {
    if (!queueModalPatient) return;
    const patientForm = registryPatientToForm(queueModalPatient);
    const payload = {
      ...patientForm,
      sendToWaitingService: selectedQueueService
    };

    try {
      setError('');
      setMessage('');
      const response = await axiosClient.post('', payload, apiRoute('clients'));
      setMessage(response.message || `Client ${queueModalPatient.beneficiary || 'from registry'} imported and queued successfully.`);
      setQueueModalPatient(null);
      await onSaved?.();
    } catch (err) {
      setError(err.message);
    }
  }

  async function submit(event) {
    event.preventDefault();
    const formData = Object.fromEntries(new FormData(event.currentTarget).entries());
    const payload = { ...form, ...formData };
    payload.upid = payload.upid || form.upid || createLocalUpid();
    payload.fullName = (payload.fullName || `${payload.givenName || ''} ${payload.familyName || ''}`.trim()).trim();
    payload.beneficiary = payload.fullName;
    payload.nationalId = payload.nationalId || payload.nida || '';
    payload.nida = payload.nationalId;
    payload.cbhiNida = payload.cbhiNida || payload.cbhi_nida || '';
    payload.dob = normalizeDob(payload);
    payload.service = payload.service || defaultService;
    payload.serviceId = payload.serviceId || serviceIdFor(payload.service);
    payload.service_id = payload.service_id || payload.serviceId;
    payload.entryPoint = payload.entryPoint || payload.service;
    payload.registrationDate = payload.registrationDate || payload.date || todayIso();
    payload.date = payload.registrationDate;
    payload.diagnosisDate = payload.diagnosisDate || payload.registrationDate;
    payload.enrollmentDate = payload.enrollmentDate || payload.registrationDate;
    payload.disability = payload.disability ? 1 : 0;
    payload.prisoner = payload.prisoner ? 1 : 0;

    try {
      setError('');
      if (!editing && payload.service) {
        payload.sendToWaitingService = payload.service;
      }
      
      // First submit to Medisoft PatientController to create the patient
      const maritalMap = { 'Single': '1', 'Married': '2', 'Divorced': '3', 'Separated': '4', 'Widowed': '5' };
      const medisoftPayload = {
        documentType: payload.documentType,
        nida: payload.nida,
        upid: payload.upid,
        cbhi_nida: payload.cbhiNida || '',
        dob_day: payload.dobDay,
        dob_month: payload.dobMonth,
        dob_year: payload.dobYear,
        familyName: payload.familyName,
        givenName: payload.givenName,
        beneficiary: payload.fullName,
        chefHouseholdName: payload.chefHouseholdName || '',
        sex: payload.sex === 'Male' ? '1' : payload.sex === 'Female' ? '2' : '',
        marital: maritalMap[payload.marital] || payload.marital || '',
        phone: payload.phone,
        insurance: payload.insurance,
        insuranceNumber: payload.insuranceNumber,
        percentage: payload.percentage,
        service_id: payload.serviceId,
        district: payload.district,
        section: payload.sector, // section maps to sector in Medisoft
        sector: payload.sector,
        cell: payload.cell,
        village: payload.village,
        date: payload.date,
        fatherName: payload.fatherName,
        motherName: payload.motherName,
        guardianName: payload.guardianName,
        spouse: payload.spouse,
        num_affiliation: payload.num_affiliation || '',
        serie: payload.serie || '',
        adherent: payload.adherent || '',
        departement: payload.departement || '',
        station: payload.station || '',
        zone: payload.zone || '',
        disability: payload.disability ? 1 : 0,
        prisoner: payload.prisoner ? 1 : 0,
        user_id: 1 // Default user ID
      };

      const medisoftUrl = medisoftApiUrl('app/controllers/PatientController.php');
      const medisoftResponse = await fetch(medisoftUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(medisoftPayload)
      });
      const medisoftResult = await medisoftResponse.json();
      /* 12 Dec 2026: signed out of Medisoft (idle / no session) -> back to the login page, no error box */
      if (medisoftResponse.status === 401) {
        window.location.href = '/medisoft/logout.php?idle=1';
        return;
      }

      if (medisoftResult.status !== 'success') {
        throw new Error(medisoftResult.message || 'Medisoft registration failed');
      }

      // Link Medisoft patient ID to HIV Care record
      payload.medisoftPatientId = medisoftResult.patient_id;
      payload.patient_code = medisoftResult.patient_id; // Medisoft uses patient_id as the code

      // Then create HIV Care record
      const response = await axiosClient.post('', payload, apiRoute('clients'));
      setMessage(response.message || (editing ? 'Client updated successfully.' : 'Client registered successfully.'));
      
      const responseClient = response?.client || response?.data?.client || response?.data || {};
      const savedClient = {
        ...payload,
        ...responseClient,
        id: responseClient.id || responseClient.clientId || responseClient.client_id || response.clientId || response.client_id || payload.id || '',
        code: responseClient.code || responseClient.patientCode || responseClient.patient_code || responseClient.patientId || response.patientCode || response.patient_code || response.patientId || response.code || payload.code || payload.patientId || '',
        nationalId: responseClient.nationalId || responseClient.national_id || responseClient.nida || payload.nationalId || payload.nida || '',
        upid: responseClient.upid || responseClient.UPID || payload.upid || ''
      };
      if (!editing) {
        payload.sendToWaitingService = payload.service; // Ensures they are added to the waiting list!
        
        await Swal.fire({
          title: 'Registration Successful!',
          html: `
            <div style="text-align: left; font-size: 1.1em; line-height: 1.5;">
              <p><strong>Client ID:</strong> ${savedClient.id || '-'}</p>
              <p><strong>Patient Code:</strong> ${savedClient.code || '-'}</p>
              <p><strong>National ID:</strong> ${savedClient.nationalId || savedClient.nida || '-'}</p>
              <p><strong>UPID:</strong> ${savedClient.upid || '-'}</p>
            </div>
          `,
          icon: 'success',
          confirmButtonColor: '#3b82f6'
        });
        setForm(createEmptyClient());
      } else {
        /* 12 Dec 2026: update done -> short confirmation, then the form closes and the user is back where he
           came from: the Update patient popup closes (its onSaved), and an update opened in this page goes
           back to the Existing list. */
        Swal.fire({ title: 'Patient updated', text: savedClient.fullName || '', icon: 'success', timer: 1400, showConfirmButton: false });
        if (!editClientId) {
          setForm(createEmptyClient());
          setActiveTab('existing');
        }
      }

      await onSaved?.();
    } catch (err) {
      setError(err.message);
    }
  }

  return (
    <section className="panel registration-tabs-panel">
      {!editClientId && (
        <div className="tabs" role="tablist" aria-label="Client registration">
          <button type="button" role="tab" className={activeTab === 'add' ? 'active' : 'available'} onClick={() => setActiveTab('add')}>
            Add New Client
          </button>
          <button type="button" role="tab" className={activeTab === 'existing' ? 'active' : 'available'} onClick={() => setActiveTab('existing')}>
            Existing
          </button>
        </div>
      )}

      {message && <div className="success">{message}</div>}
      {error && <div className="alert">{error}</div>}

      <div className="tab-panel">
        {activeTab === 'add' && <AddClientForm form={form} setForm={setForm} editing={editing} onSubmit={submit} onNew={startNew} onCancel={onCancel} />}
        {/* 12 Dec 2026: "Update HIV" / "Edit" in Existing opens the patient form in a popup; the list stays (was: jump to Add New Client) */}
        {activeTab === 'existing' && !editClientId && <ExistingClients clients={clients} onEdit={(client) => setExistingEdit(client)} onUseRegistry={useRegistryPatient} />}
        {existingEdit && (
          <UpdatePatientModal client={existingEdit} clients={clients}
            onClose={() => setExistingEdit(null)}
            onSaved={async () => { setExistingEdit(null); await onSaved?.(); }} />
        )}
      </div>

      {queueModalPatient && (
        <div className="modal-overlay" onClick={() => setQueueModalPatient(null)}>
          <div className="modal-dialog" onClick={(e) => e.stopPropagation()} style={{ width: '500px', maxWidth: '95vw' }}>
            <header className="modal-header">
              <div>
                <h2>Import Patient to HIV Clinic</h2>
                <span>Queueing {queueModalPatient.beneficiary} inside the Waiting Room</span>
              </div>
            </header>
            <div className="modal-body" style={{ minHeight: '120px' }}>
              <p style={{ marginBottom: '16px', color: '#6B7280' }}>
                Please select which service waiting list to queue the patient into after importing from the Medisoft Registry:
              </p>
              <label style={{ display: 'grid', gap: '8px', fontWeight: 'bold' }}>
                Service Queue
                <select 
                  value={selectedQueueService} 
                  onChange={(e) => setSelectedQueueService(e.target.value)}
                  style={{ width: '100%', padding: '10px', fontSize: '14px' }}
                >
                  {hivServices.map((service) => (
                    <option key={service.id} value={service.label}>
                      {service.label}
                    </option>
                  ))}
                </select>
              </label>
            </div>
            <footer className="modal-footer">
              <button 
                type="button" 
                className="secondary-btn" 
                onClick={() => setQueueModalPatient(null)}
                style={{ marginRight: '8px' }}
              >
                Cancel
              </button>
              <button 
                type="button" 
                onClick={handleConfirmSendToHIVClinic}
              >
                Confirm Import & Queue
              </button>
            </footer>
          </div>
        </div>
      )}
    </section>
  );
}

