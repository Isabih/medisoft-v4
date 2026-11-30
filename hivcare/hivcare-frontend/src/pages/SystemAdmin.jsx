import { useEffect, useMemo, useRef, useState } from 'react';
import { CalendarDays, Clock, Database, FileText, FlaskConical, Globe, LogOut, Pill, RefreshCcw, Shield, Users } from 'lucide-react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';
import { mergeSystemSettings, mergeSystemSettingsSnapshot } from '../data/hivSystemDefaults.js';
import { useI18n } from '../i18n/I18nProvider.jsx';

const STORAGE_KEY = 'medisoft.hiv.systemSettings';

const ADMIN_VIEWS = [
  ['schedule', 'Working schedule', Clock, 'Facility'],
  ['holidays', 'Holidays & days off', CalendarDays, 'Facility'],
  ['formulary', 'ARV formulary', Pill, 'Clinical'],
  ['labs', 'Lab tests catalog', FlaskConical, 'Clinical'],
  ['protocols', 'Care protocols', FileText, 'Clinical'],
  ['languages', 'Languages', Globe, 'Clinical'],
  ['dsdm', 'DSDM Models / Groups', Users, 'Clinical'],
  ['program', 'Program defaults', Shield, 'System'],
  ['audits', 'Audit log', Shield, 'System'],
  ['users', 'Users & roles', Users, 'System'],
  ['sessions', 'Active logins', Users, 'System'],
  ['openmrs', 'OpenMRS Integration', Database, 'System'],
  ['duplicates', 'Find Duplicate Clients', Users, 'System']
];

const ROLE_CARDS = [
  ['System Admin', 'Full configuration access'],
  ['Clinician', 'Clinical follow-up, labs, viral load'],
  ['Pharmacy', 'Drug refills and stock-facing views'],
  ['Data Manager', 'Reports, cohorts, and data quality']
];

function Field({ label, children, className = '' }) {
  return <label className={className}>{label}{children}</label>;
}

function Switch({ checked, onChange }) {
  return (
    <label className="switch">
      <input type="checkbox" checked={checked} onChange={(event) => onChange(event.target.checked)} />
      <span />
    </label>
  );
}

export default function SystemAdmin() {
  const { isAdmin, reloadLanguageFromSettings, t } = useI18n();
  const [activeView, setActiveView] = useState('schedule');
  const [settings, setSettings] = useState(() => {
    try {
      return mergeSystemSettings(JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}'));
    } catch {
      return mergeSystemSettings();
    }
  });
  const [draft, setDraft] = useState(settings);
  const [audits, setAudits] = useState([]);
  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [saveState, setSaveState] = useState('');
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');
  const draftRef = useRef(draft);
  draftRef.current = draft;
  const settingsRef = useRef(settings);
  settingsRef.current = settings;
  const lastPersistedRef = useRef(JSON.stringify(settings));
  const autoSaveTimer = useRef(null);
  const saveBusyRef = useRef(false);
  const [activeProtocolId, setActiveProtocolId] = useState(settings.protocols[0]?.id || '');
  const [formularySearch, setFormularySearch] = useState('');
  const [labSearch, setLabSearch] = useState('');

  const [newDsdm, setNewDsdm] = useState('');
  const [newFormulary, setNewFormulary] = useState('');
  const [newLab, setNewLab] = useState('');
  const [newHolidayName, setNewHolidayName] = useState('');
  const [newHolidayDate, setNewHolidayDate] = useState('');

  const [ipAddress, setIpAddress] = useState('');
  const [currentUser, setCurrentUser] = useState(null);
  const [location, setLocation] = useState('Fetching device location...');

  const [users, setUsers] = useState([]);
  const [usersLoading, setUsersLoading] = useState(false);
  const [usersMessage, setUsersMessage] = useState('');
  const [usersError, setUsersError] = useState('');

  const [showAddUser, setShowAddUser] = useState(false);
  const [newFullname, setNewFullname] = useState('');
  const [newUsername, setNewUsername] = useState('');
  const [newRole, setNewRole] = useState('nurse');
  const [newPassword, setNewPassword] = useState('');
  const [newPasswordConfirm, setNewPasswordConfirm] = useState('');

  const [sessions, setSessions] = useState([]);
  const [sessionsLoading, setSessionsLoading] = useState(false);
  const [sessionsError, setSessionsError] = useState('');

  const [duplicateGroups, setDuplicateGroups] = useState([]);
  const [duplicatesLoading, setDuplicatesLoading] = useState(false);
  const [duplicatesError, setDuplicatesError] = useState('');
  const [duplicatesSuccess, setDuplicatesSuccess] = useState('');

  const [serverUrl, setServerUrl] = useState('http://192.168.1.15:8080/openmrs');
  const [username, setUsername] = useState('Charles');
  const [password, setPassword] = useState('Admin123');
  const [searchQuery, setSearchQuery] = useState('John');
  const [importLoading, setImportLoading] = useState(false);
  const [sqlImportLoading, setSqlImportLoading] = useState(false);
  const [importMessage, setImportMessage] = useState('');
  const [importError, setImportError] = useState('');

  async function loadDuplicates() {
    setDuplicatesLoading(true);
    setDuplicatesError('');
    setDuplicatesSuccess('');
    try {
      const data = await axiosClient.get('', apiRoute('clients/duplicates'));
      setDuplicateGroups(data.groups || []);
    } catch (err) {
      setDuplicatesError(err.message || 'Failed to load duplicate clients.');
    } finally {
      setDuplicatesLoading(false);
    }
  }

  async function handleMergeClients(targetId, sourceId) {
    setDuplicatesError('');
    setDuplicatesSuccess('');
    try {
      const data = await axiosClient.post('', { targetId, sourceId }, apiRoute('clients/merge'));
      setDuplicatesSuccess(data.message || 'Clients merged successfully.');
      await loadDuplicates();
    } catch (err) {
      setDuplicatesError(err.message || 'Failed to merge clients.');
    }
  }

  async function loadSessions() {
    setSessionsLoading(true);
    setSessionsError('');
    try {
      const data = await axiosClient.get('', apiRoute('auth/logged-in-users'));
      setSessions(data.logins || []);
    } catch (err) {
      setSessionsError(err.message || 'Failed to load active logins.');
    } finally {
      setSessionsLoading(false);
    }
  }

  useEffect(() => {
    if (activeView === 'sessions') {
      loadSessions();
    }
    if (activeView === 'duplicates') {
      loadDuplicates();
    }
  }, [activeView]);

  async function loadSettings() {
    setLoading(true);
    setError('');
    try {
      const data = await axiosClient.get('', apiRoute('system-settings'));
      const merged = mergeSystemSettingsSnapshot(data.settings || {});
      setSettings(merged);
      setDraft(merged);
      lastPersistedRef.current = JSON.stringify(merged);
      setActiveProtocolId(merged.protocols[0]?.id || '');
      localStorage.setItem(STORAGE_KEY, JSON.stringify(merged));
      setIpAddress(data.remoteIp || '127.0.0.1');
      setCurrentUser(data.user);
    } catch (err) {
      setError(err.message || 'Unable to load system settings.');
    } finally {
      setLoading(false);
    }
  }

  async function loadAudits() {
    try {
      const data = await axiosClient.get('', apiRoute('audits'));
      setAudits(data.audits || []);
    } catch {
      setAudits([]);
    }
  }

  async function loadUsers() {
    setUsersLoading(true);
    setUsersError('');
    try {
      const data = await axiosClient.get('', apiRoute('auth/users'));
      setUsers(data.users || []);
    } catch (err) {
      setUsersError(err.message || 'Failed to load users list.');
    } finally {
      setUsersLoading(false);
    }
  }

  useEffect(() => {
    if (activeView === 'users') {
      loadUsers();
    }
  }, [activeView]);

  async function handleUpdateUser(userId, changes) {
    try {
      setUsersMessage('');
      setUsersError('');
      await axiosClient.post('', { id: userId, ...changes }, apiRoute('auth/users/update'));
      setUsersMessage('User updated successfully.');
      loadUsers();
    } catch (err) {
      setUsersError(err.message || 'Failed to update user.');
    }
  }

  async function handleCreateUser(e) {
    e.preventDefault();
    setUsersMessage('');
    setUsersError('');

    if (newPassword !== newPasswordConfirm) {
      setUsersError('Passwords do not match.');
      return;
    }

    try {
      await axiosClient.post('', {
        fullname: newFullname,
        username: newUsername,
        post: newRole,
        password: newPassword
      }, apiRoute('auth/users/create'));
      
      setUsersMessage('User created successfully!');
      setShowAddUser(false);
      setNewFullname('');
      setNewUsername('');
      setNewRole('nurse');
      setNewPassword('');
      setNewPasswordConfirm('');
      loadUsers();
    } catch (err) {
      setUsersError(err.message || 'Failed to create user.');
    }
  }

  useEffect(() => {
    loadSettings();
    loadAudits();

    if (navigator.geolocation) {
      navigator.geolocation.getCurrentPosition(
        (position) => {
          setLocation(`Lat: ${position.coords.latitude.toFixed(4)}, Lon: ${position.coords.longitude.toFixed(4)}`);
        },
        (error) => {
          setLocation('Location access denied');
        }
      );
    } else {
      setLocation('Geolocation not supported');
    }
  }, []);

  const activeProtocol = useMemo(
    () => draft.protocols.find((item) => item.id === activeProtocolId) || draft.protocols[0],
    [activeProtocolId, draft.protocols]
  );

  const filteredFormulary = useMemo(() => {
    const term = formularySearch.trim().toLowerCase();
    if (!term) return draft.formulary;
    return draft.formulary.filter((row) => [row.drug, row.line, row.form, row.strength].some((v) => String(v).toLowerCase().includes(term)));
  }, [draft.formulary, formularySearch]);

  const filteredLabs = useMemo(() => {
    const term = labSearch.trim().toLowerCase();
    if (!term) return draft.labTests;
    return draft.labTests.filter((row) => [row.name, row.sample, row.usedFor].some((v) => String(v).toLowerCase().includes(term)));
  }, [draft.labTests, labSearch]);

  function updateSchedule(key, value) {
    setDraft((current) => ({ ...current, schedule: { ...current.schedule, [key]: value } }));
  }

  function toggleDay(dayKey) {
    setDraft((current) => ({
      ...current,
      schedule: {
        ...current.schedule,
        days: current.schedule.days.map((day) => (day.key === dayKey ? { ...day, enabled: !day.enabled } : day))
      }
    }));
  }

  function updateHoliday(id, patch) {
    setDraft((current) => ({
      ...current,
      holidays: current.holidays.map((row) => (row.id === id ? { ...row, ...patch } : row))
    }));
  }

  function submitNewHoliday() {
    if (!newHolidayName.trim() || !newHolidayDate) return;
    const id = `custom-${Date.now()}`;
    setDraft((current) => ({
      ...current,
      holidays: [
        ...current.holidays,
        { id, date: newHolidayDate, name: newHolidayName, day: '—', type: 'Manual', enabled: true, custom: true }
      ]
    }));
    setNewHolidayName('');
    setNewHolidayDate('');
  }

  function submitNewFormulary() {
    if (!newFormulary.trim()) return;
    setDraft((current) => ({
      ...current,
      formulary: [
        ...current.formulary,
        { id: `drug-${Date.now()}`, drug: newFormulary, strength: '—', form: 'Tablet', line: 'ART', frequency: '1× daily', enabled: true }
      ]
    }));
    setNewFormulary('');
  }

  function submitNewLab() {
    if (!newLab.trim()) return;
    setDraft((current) => ({
      ...current,
      labTests: [
        ...current.labTests,
        { id: `lab-${Date.now()}`, name: newLab, sample: 'Blood', range: '—', units: '—', availability: 'In-house', usedFor: 'HIV care', enabled: true }
      ]
    }));
    setNewLab('');
  }

  function submitNewDsdm() {
    if (!newDsdm.trim()) return;
    setDraft((current) => ({
      ...current,
      dsdmModels: [
        ...(current.dsdmModels || []),
        { id: `dsdm-${Date.now()}`, name: newDsdm, enabled: true }
      ]
    }));
    setNewDsdm('');
  }

  async function persistDraft({ manual = false } = {}) {
    if (saveBusyRef.current) {
      // Re-run after the in-flight save so the latest draft is persisted.
      setTimeout(() => persistDraft(), 300);
      return;
    }
    const current = draftRef.current;
    const snapshot = JSON.stringify(current);
    if (snapshot === lastPersistedRef.current) {
      setSaveState('');
      return;
    }
    const payload = isAdmin
      ? current
      : {
          ...current,
          languages: { ...current.languages, uiLanguage: settingsRef.current.languages.uiLanguage }
        };
    saveBusyRef.current = true;
    setSaving(true);
    setSaveState('saving');
    if (!manual) { setMessage(''); setError(''); }
    try {
      const data = await axiosClient.post('', { settings: payload }, apiRoute('system-settings'));
      // Prefer the API response; if the server did not echo dsdmModels,
      // keep the list the admin just submitted rather than resetting to defaults.
      const responseSettings = { ...(data.settings || {}) };
      if (responseSettings.dsdmModels == null && payload.dsdmModels != null) {
        responseSettings.dsdmModels = payload.dsdmModels;
      }
      const merged = mergeSystemSettingsSnapshot(responseSettings);
      setSettings(merged);
      localStorage.setItem(STORAGE_KEY, JSON.stringify(merged));
      lastPersistedRef.current = snapshot;
      if (payload.languages?.uiLanguage !== settingsRef.current.languages.uiLanguage) {
        await reloadLanguageFromSettings();
      }
      setSaveState('saved');
      if (manual) setMessage(data.message || 'System administration settings saved.');
    } catch (err) {
      try {
        // Keep a local copy so work is not lost, but flag the failed
        // server save so the next edit retries the POST.
        localStorage.setItem(STORAGE_KEY, JSON.stringify(payload));
        setSettings(payload);
        setSaveState('error');
        if (manual) setMessage('Settings saved locally (server unavailable).');
      } catch {
        setSaveState('error');
        if (manual) setError(err.message || 'Failed to save settings.');
      }
    } finally {
      saveBusyRef.current = false;
      setSaving(false);
      if (JSON.stringify(draftRef.current) !== lastPersistedRef.current) {
        setTimeout(() => persistDraft(), 300);
      }
    }
  }

  // Debounced autosave: any draft change persists ~1.5s after the last edit.
  useEffect(() => {
    if (JSON.stringify(draft) === lastPersistedRef.current) return;
    if (autoSaveTimer.current) clearTimeout(autoSaveTimer.current);
    setSaveState('pending');
    autoSaveTimer.current = setTimeout(() => persistDraft(), 1500);
    return () => clearTimeout(autoSaveTimer.current);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [draft]);

  // Fade the "Auto-saved" pill shortly after a successful save.
  useEffect(() => {
    if (saveState !== 'saved') return undefined;
    const t = setTimeout(() => setSaveState(''), 3000);
    return () => clearTimeout(t);
  }, [saveState]);

  function discardChanges() {
    if (autoSaveTimer.current) clearTimeout(autoSaveTimer.current);
    setDraft(settingsRef.current);
    lastPersistedRef.current = JSON.stringify(settingsRef.current);
    setSaveState('');
    setMessage('Unsaved changes discarded.');
  }

  function SchedulePane() {
    return (
      <section className="settings-pane active">
        <h3>Working schedule for ARV Clinic</h3>
        <p className="set-sub">Define the days and hours when the ARV care and treatment clinic accepts appointments, dispensing, and laboratory sample collection.</p>
        <Field label="Clinic name">
          <input value={draft.schedule.clinicName || ''} onChange={(event) => updateSchedule('clinicName', event.target.value)} />
        </Field>
        <h4 className="set-h4">Working days</h4>
        <div className="day-toggles">
          {draft.schedule.days.map((day) => (
            <label key={day.key} className={`day-pill ${day.enabled ? 'on' : ''}`}>
              <input type="checkbox" checked={day.enabled} onChange={() => toggleDay(day.key)} />
              <span>{day.label}</span>
            </label>
          ))}
        </div>
        <h4 className="set-h4">Daily hours</h4>
        <div className="form-grid three-col">
          <Field label="Open time"><input type="time" value={draft.schedule.openTime || ''} onChange={(event) => updateSchedule('openTime', event.target.value)} /></Field>
          <Field label="Close time"><input type="time" value={draft.schedule.closeTime || ''} onChange={(event) => updateSchedule('closeTime', event.target.value)} /></Field>
          <Field label="Lunch break">
            <div className="time-range">
              <input type="time" value={draft.schedule.lunchStart || ''} onChange={(event) => updateSchedule('lunchStart', event.target.value)} />
              <span>→</span>
              <input type="time" value={draft.schedule.lunchEnd || ''} onChange={(event) => updateSchedule('lunchEnd', event.target.value)} />
            </div>
          </Field>
        </div>
      </section>
    );
  }

  function HolidaysPane() {
    return (
      <section className="settings-pane active">
        <h3>Public holidays &amp; days off</h3>
        <p className="set-sub">The ARV clinic is automatically closed on these dates. Enable, disable, or add facility-specific closures.</p>
        <div className="micro-note">Islamic holiday dates are preloaded as estimated until confirmed by the competent authority; admins can adjust them without changing the rest of the schedule.</div>
        <table className="settings-table">
          <thead>
            <tr><th>On</th><th>Date</th><th>Holiday</th><th>Day</th><th>Type</th></tr>
          </thead>
          <tbody>
            {draft.holidays.map((row) => (
              <tr key={row.id}>
                <td><Switch checked={row.enabled !== false} onChange={(enabled) => updateHoliday(row.id, { enabled })} /></td>
                <td>
                  {row.custom ? (
                    <input type="date" value={row.date || ''} onChange={(event) => updateHoliday(row.id, { date: event.target.value })} />
                  ) : row.date}
                </td>
                <td>
                  {row.custom ? (
                    <input value={row.name || ''} onChange={(event) => updateHoliday(row.id, { name: event.target.value })} />
                  ) : row.name}
                </td>
                <td>{row.day || '—'}</td>
                <td>{row.type || '—'}</td>
              </tr>
            ))}
          </tbody>
        </table>
        <div className="settings-toolbar" style={{ display: 'flex', gap: '8px', alignItems: 'center', marginTop: '16px' }}>
          <input type="date" value={newHolidayDate} onChange={(e) => setNewHolidayDate(e.target.value)} />
          <input placeholder="Holiday / day off name" value={newHolidayName} onChange={(e) => setNewHolidayName(e.target.value)} onKeyDown={(e) => e.key === 'Enter' && submitNewHoliday()} style={{ flex: 1 }} />
          <button type="button" onClick={submitNewHoliday}>+ Add day off</button>
        </div>
      </section>
    );
  }

  function FormularyPane() {
    return (
      <section className="settings-pane active">
        <h3>Medications formulary · ARV drugs / regimens</h3>
        <p className="set-sub">National ART regimens and pharmacy items selectable during ART initiation, dispensing, and stock management (MoH/RBC aligned).</p>
        <div className="settings-toolbar" style={{ display: 'flex', gap: '8px', alignItems: 'center' }}>
          <input placeholder="Search formulary…" value={formularySearch} onChange={(event) => setFormularySearch(event.target.value)} style={{ flex: 1 }} />
          <span style={{ color: '#cbd5e1' }}>|</span>
          <input placeholder="New regimen name" value={newFormulary} onChange={(e) => setNewFormulary(e.target.value)} onKeyDown={(e) => e.key === 'Enter' && submitNewFormulary()} style={{ flex: 1 }} />
          <button type="button" onClick={submitNewFormulary}>+ Add regimen</button>
        </div>
        <table className="settings-table">
          <thead>
            <tr><th>On</th><th>Drug / Regimen</th><th>Strength</th><th>Form</th><th>Line</th><th>Frequency</th></tr>
          </thead>
          <tbody>
            {filteredFormulary.map((row) => (
              <tr key={row.id}>
                <td><Switch checked={row.enabled !== false} onChange={(enabled) => setDraft((c) => ({ ...c, formulary: c.formulary.map((item) => (item.id === row.id ? { ...item, enabled } : item)) }))} /></td>
                <td><input value={row.drug} onChange={(event) => setDraft((c) => ({ ...c, formulary: c.formulary.map((item) => (item.id === row.id ? { ...item, drug: event.target.value } : item)) }))} /></td>
                <td><input value={row.strength} onChange={(event) => setDraft((c) => ({ ...c, formulary: c.formulary.map((item) => (item.id === row.id ? { ...item, strength: event.target.value } : item)) }))} /></td>
                <td><input value={row.form} onChange={(event) => setDraft((c) => ({ ...c, formulary: c.formulary.map((item) => (item.id === row.id ? { ...item, form: event.target.value } : item)) }))} /></td>
                <td><input value={row.line} onChange={(event) => setDraft((c) => ({ ...c, formulary: c.formulary.map((item) => (item.id === row.id ? { ...item, line: event.target.value } : item)) }))} /></td>
                <td><input value={row.frequency} onChange={(event) => setDraft((c) => ({ ...c, formulary: c.formulary.map((item) => (item.id === row.id ? { ...item, frequency: event.target.value } : item)) }))} /></td>
              </tr>
            ))}
          </tbody>
        </table>
      </section>
    );
  }

  function LabsPane() {
    return (
      <section className="settings-pane active">
        <h3>Lab tests catalog</h3>
        <p className="set-sub">HIV clinic laboratory tests for VL, EID/PCR, TB/HIV, chemistry, hematology, and serology (in-house or referral to NRL/district lab).</p>
        <div className="settings-toolbar" style={{ display: 'flex', gap: '8px', alignItems: 'center' }}>
          <input placeholder="Search tests…" value={labSearch} onChange={(event) => setLabSearch(event.target.value)} style={{ flex: 1 }} />
          <span style={{ color: '#cbd5e1' }}>|</span>
          <input placeholder="New lab test name" value={newLab} onChange={(e) => setNewLab(e.target.value)} onKeyDown={(e) => e.key === 'Enter' && submitNewLab()} style={{ flex: 1 }} />
          <button type="button" onClick={submitNewLab}>+ Add lab test</button>
        </div>
        <table className="settings-table">
          <thead>
            <tr><th>On</th><th>Test</th><th>Sample</th><th>Reference range</th><th>Units</th><th>Available</th><th>Used for</th></tr>
          </thead>
          <tbody>
            {filteredLabs.map((row) => (
              <tr key={row.id}>
                <td><Switch checked={row.enabled !== false} onChange={(enabled) => setDraft((c) => ({ ...c, labTests: c.labTests.map((item) => (item.id === row.id ? { ...item, enabled } : item)) }))} /></td>
                <td><input value={row.name} onChange={(event) => setDraft((c) => ({ ...c, labTests: c.labTests.map((item) => (item.id === row.id ? { ...item, name: event.target.value } : item)) }))} /></td>
                <td><input value={row.sample} onChange={(event) => setDraft((c) => ({ ...c, labTests: c.labTests.map((item) => (item.id === row.id ? { ...item, sample: event.target.value } : item)) }))} /></td>
                <td><input value={row.range} onChange={(event) => setDraft((c) => ({ ...c, labTests: c.labTests.map((item) => (item.id === row.id ? { ...item, range: event.target.value } : item)) }))} /></td>
                <td><input value={row.units} onChange={(event) => setDraft((c) => ({ ...c, labTests: c.labTests.map((item) => (item.id === row.id ? { ...item, units: event.target.value } : item)) }))} /></td>
                <td><input value={row.availability} onChange={(event) => setDraft((c) => ({ ...c, labTests: c.labTests.map((item) => (item.id === row.id ? { ...item, availability: event.target.value } : item)) }))} /></td>
                <td><input value={row.usedFor} onChange={(event) => setDraft((c) => ({ ...c, labTests: c.labTests.map((item) => (item.id === row.id ? { ...item, usedFor: event.target.value } : item)) }))} /></td>
              </tr>
            ))}
          </tbody>
        </table>
      </section>
    );
  }

  function ProtocolsPane() {
    if (!activeProtocol) return null;
    return (
      <section className="settings-pane active">
        <h3>Care protocols</h3>
        <p className="set-sub">WHO, Rwanda MoH, and RBC HIV care quick guides for clinicians, nurses, and pharmacy staff.</p>
        <div className="protocol-hero">
          <div className="protocol-hero-left">
            <div className="protocol-kicker">HIV clinic quick guide</div>
            <h4>National HIV care protocols aligned with MoH/RBC</h4>
            <p>ART initiation, viral load suppression, PMTCT Option B+, and TB/HIV integration for Rwanda HIV programs.</p>
          </div>
          <div className="protocol-hero-right">
            <div className="hero-stat"><span>Active protocols</span><b>{draft.protocols.filter((p) => p.active).length}</b></div>
            <div className="hero-stat"><span>Guideline sources</span><b>WHO · MoH · RBC</b></div>
          </div>
        </div>
        <div className="protocol-switcher" role="tablist">
          {draft.protocols.map((protocol) => (
            <button
              key={protocol.id}
              type="button"
              className={`protocol-pill ${protocol.id === activeProtocol.id ? 'active' : ''}`}
              onClick={() => setActiveProtocolId(protocol.id)}
            >
              {protocol.title.split('·')[0].trim()}
            </button>
          ))}
        </div>
        <div className="protocol-pane active">
          <div className="care-card protocol-block">
            <div className="protocol-head">
              <div>
                <div className="care-card-title">{activeProtocol.title}</div>
                <div className="protocol-sub">{activeProtocol.source}</div>
              </div>
              <span className="status-chip success">{activeProtocol.active ? 'Active' : 'Reference'}</span>
            </div>
            <p className="set-sub">{activeProtocol.summary}</p>
            <div className="quick-guide-grid">
              {(activeProtocol.quickCards || []).map((card) => (
                <div className="quick-card blue" key={card.label}>
                  <div className="qc-label">{card.label}</div>
                  <div className="qc-value">{card.value}</div>
                  <div className="qc-note">{card.note}</div>
                </div>
              ))}
            </div>
            <h4 className="set-h4">Step-by-step workflow</h4>
            <div className="stepper">
              {(activeProtocol.steps || []).map((step, index) => (
                <div className="step-card" key={step}>
                  <div className="step-no">{index + 1}</div>
                  <div className="step-content">
                    <div className="step-text">{step}</div>
                  </div>
                </div>
              ))}
            </div>
            <label className="toggle-row">
              <input
                type="checkbox"
                checked={activeProtocol.active !== false}
                onChange={(event) => setDraft((current) => ({
                  ...current,
                  protocols: current.protocols.map((item) => (
                    item.id === activeProtocol.id ? { ...item, active: event.target.checked } : item
                  ))
                }))}
              />
              <span>Mark as active protocol for this facility</span>
            </label>
          </div>
        </div>
      </section>
    );
  }

  function LanguagesPane() {
    return (
      <section className="settings-pane active">
        <h3>{t('Languages')}</h3>
        <p className="set-sub">{t('UI language and patient-facing communications for SMS reminders, printouts, and education materials.')}</p>
        <div className="form-grid">
          <Field label={t('UI language (default)')}>
            <select
              value={draft.languages.uiLanguage}
              disabled={!isAdmin}
              title={!isAdmin ? t('Only administrators can change the UI language.') : undefined}
              onChange={(event) => setDraft((c) => ({ ...c, languages: { ...c.languages, uiLanguage: event.target.value } }))}
            >
              <option value="en">English</option>
              <option value="fr">French / Français</option>
              <option value="rw">Kinyarwanda</option>
            </select>
            {!isAdmin && (
              <p className="set-sub" style={{ marginTop: '0.35rem' }}>
                {t('Only administrators can change the UI language. Contact your system admin to switch the interface to French.')}
              </p>
            )}
          </Field>
          <Field label="Patient SMS language">
            <select value={draft.languages.smsLanguage} onChange={(event) => setDraft((c) => ({ ...c, languages: { ...c.languages, smsLanguage: event.target.value } }))}>
              <option value="rw">Kinyarwanda</option>
              <option value="en">English</option>
              <option value="fr">French / Français</option>
            </select>
          </Field>
          <Field label="Print / report language">
            <select value={draft.languages.printLanguage} onChange={(event) => setDraft((c) => ({ ...c, languages: { ...c.languages, printLanguage: event.target.value } }))}>
              <option value="en">English</option>
              <option value="fr">French / Français</option>
              <option value="rw">Kinyarwanda</option>
            </select>
          </Field>
          <Field label="Patient education language">
            <select value={draft.languages.patientEducationLanguage} onChange={(event) => setDraft((c) => ({ ...c, languages: { ...c.languages, patientEducationLanguage: event.target.value } }))}>
              <option value="rw">Kinyarwanda</option>
              <option value="en">English</option>
              <option value="fr">French / Français</option>
            </select>
          </Field>
        </div>
      </section>
    );
  }

  function DsdmPane() {
    return (
      <section className="settings-pane active">
        <h3>Modèle DSDM / DSDM Model / Group</h3>
        <p className="set-sub">Configure the list of Differentiated Service Delivery Models available in enrollment, initiation, and follow-up forms.</p>
        <div className="settings-toolbar" style={{ display: 'flex', gap: '8px', alignItems: 'center' }}>
          <input placeholder="Type new DSDM model name and press Enter..." value={newDsdm} onChange={(e) => setNewDsdm(e.target.value)} onKeyDown={(e) => e.key === 'Enter' && submitNewDsdm()} style={{ flex: 1 }} />
          <button type="button" onClick={submitNewDsdm}>+ Add DSDM Model</button>
        </div>
        <table className="settings-table">
          <thead>
            <tr><th>On</th><th>Model Name</th></tr>
          </thead>
          <tbody>
            {(draft.dsdmModels || []).map((row) => (
              <tr key={row.id}>
                <td><Switch checked={row.enabled !== false} onChange={(enabled) => setDraft((c) => ({ ...c, dsdmModels: c.dsdmModels.map((item) => (item.id === row.id ? { ...item, enabled } : item)) }))} /></td>
                <td><input value={row.name} onChange={(event) => setDraft((c) => ({ ...c, dsdmModels: c.dsdmModels.map((item) => (item.id === row.id ? { ...item, name: event.target.value } : item)) }))} style={{ width: '100%' }} /></td>
              </tr>
            ))}
          </tbody>
        </table>
      </section>
    );
  }

  function ProgramPane() {
    return (
      <section className="settings-pane active">
        <h3>Program defaults</h3>
        <p className="set-sub">Facility-wide HIV care and treatment defaults used across enrollment, appointments, and laboratory workflows.</p>
        <div className="form-grid">
          <Field label="Default facility"><input value={draft.program.defaultFacility || ''} onChange={(event) => setDraft((c) => ({ ...c, program: { ...c.program, defaultFacility: event.target.value } }))} /></Field>
          <Field label="TRACNet facility code"><input value={draft.program.tracnetFacilityCode || ''} onChange={(event) => setDraft((c) => ({ ...c, program: { ...c.program, tracnetFacilityCode: event.target.value } }))} /></Field>
          <Field label="Default appointment interval (days)"><input type="number" min="1" value={draft.program.defaultAppointmentInterval || ''} onChange={(event) => setDraft((c) => ({ ...c, program: { ...c.program, defaultAppointmentInterval: event.target.value } }))} /></Field>
          <Field label="Default VL interval (days)"><input type="number" min="1" value={draft.program.defaultVlInterval || ''} onChange={(event) => setDraft((c) => ({ ...c, program: { ...c.program, defaultVlInterval: event.target.value } }))} /></Field>
          <Field label="Default regimen"><input value={draft.program.defaultRegimen || ''} onChange={(event) => setDraft((c) => ({ ...c, program: { ...c.program, defaultRegimen: event.target.value } }))} /></Field>
          <Field label="Default reference laboratory"><input value={draft.program.defaultLab || ''} onChange={(event) => setDraft((c) => ({ ...c, program: { ...c.program, defaultLab: event.target.value } }))} /></Field>
          <Field label="System timeout interval (minutes)"><input type="number" min="1" value={draft.program.sessionTimeout || '10'} onChange={(event) => setDraft((c) => ({ ...c, program: { ...c.program, sessionTimeout: event.target.value } }))} /></Field>
        </div>
      </section>
    );
  }

  function AuditsPane() {
    return (
      <section className="settings-pane active">
        <h3>Audit logging</h3>
        <p className="set-sub">Login, client registration, viral load updates, system settings, and exit from care.</p>
        <button type="button" className="secondary-btn" onClick={loadAudits}><RefreshCcw size={16} />Refresh audit</button>
        <div className="stack admin-audit-list">
          {audits.length ? audits.slice(0, 20).map((audit) => (
            <article className="mini-card" key={audit.id}>
              <strong>{audit.event}</strong>
              <span>{audit.user || 'system'} · {audit.timestamp || audit.date || '-'}</span>
            </article>
          )) : <span className="empty-state">No audit events found.</span>}
        </div>
      </section>
    );
  }

  function UsersPane() {
    return (
      <section className="settings-pane active">
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '0.85rem' }}>
          <div>
            <h3 style={{ margin: 0 }}>User Management</h3>
            <p className="set-sub" style={{ margin: '4px 0 0' }}>Manage Medisoft user roles and activate or deactivate user accounts.</p>
          </div>
          <button 
            type="button" 
            onClick={() => setShowAddUser(true)}
            style={{ 
              backgroundColor: '#2563eb', 
              color: 'white', 
              border: 'none', 
              borderRadius: '6px', 
              padding: '8px 16px', 
              fontSize: '13px', 
              fontWeight: '600',
              cursor: 'pointer',
              boxShadow: '0 2px 4px rgba(37, 99, 235, 0.2)'
            }}
          >
            + Add New User
          </button>
        </div>
        
        {usersMessage && <div className="success" style={{ marginBottom: '1rem' }}>{usersMessage}</div>}
        {usersError && <div className="alert" style={{ marginBottom: '1rem' }}>{usersError}</div>}
        
        {usersLoading ? (
          <div className="empty-state">Loading user registry...</div>
        ) : (
          <div className="table-scroll">
            <table className="settings-table" style={{ width: '100%' }}>
              <thead>
                <tr>
                  <th>Full Name</th>
                  <th>Username</th>
                  <th>Current Role</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                {users.map((u) => (
                  <tr key={u.id}>
                    <td><strong>{u.fullname}</strong></td>
                    <td><code>{u.username}</code></td>
                    <td>
                      <select 
                        value={u.post} 
                        onChange={(e) => handleUpdateUser(u.id, { post: e.target.value })}
                        style={{ padding: '4px 8px', borderRadius: '6px', border: '1px solid #cbd5e1', fontSize: '13px' }}
                      >
                        <option value="admin">System Admin</option>
                        <option value="doctor">Doctor</option>
                        <option value="nurse">Nurse</option>
                        <option value="pharmacist">Pharmacist</option>
                        <option value="manager">Data Manager</option>
                        <option value="reception">Receptionist</option>
                        <option value="caissiere">Cashier</option>
                        <option value="accountant">Accountant</option>
                      </select>
                    </td>
                    <td>
                      <span className={`status-chip ${Number(u.active) !== 0 ? 'success' : 'danger'}`}>
                        {Number(u.active) !== 0 ? 'Active' : 'Inactive'}
                      </span>
                    </td>
                    <td>
                      <button
                        type="button"
                        className="link-button compact-action"
                        style={{ 
                          color: Number(u.active) !== 0 ? '#ef4444' : '#10b981', 
                          borderColor: Number(u.active) !== 0 ? '#fca5a5' : '#a7f3d0',
                          fontSize: '12px',
                          padding: '4px 10px',
                          borderRadius: '6px',
                          borderWidth: '1px',
                          borderStyle: 'solid',
                          background: 'none',
                          cursor: 'pointer'
                        }}
                        onClick={() => handleUpdateUser(u.id, { active: Number(u.active) !== 0 ? 0 : 1 })}
                      >
                        {Number(u.active) !== 0 ? 'Deactivate' : 'Activate'}
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}

        {showAddUser && (
          <div className="modal-backdrop" style={{
            position: 'fixed', top: 0, left: 0, right: 0, bottom: 0,
            background: 'rgba(15, 23, 42, 0.4)', display: 'flex',
            alignItems: 'center', justifyContent: 'center', zIndex: 1000
          }}>
            <div className="modal-content" style={{
              background: 'white', padding: '24px', borderRadius: '12px',
              boxShadow: '0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04)',
              width: '90%', maxWidth: '440px', color: '#1e293b', textAlign: 'left'
            }}>
              <h3 style={{ margin: '0 0 16px', color: '#2563eb', fontSize: '18px', fontWeight: '600' }}>Add New Medisoft User</h3>
              <form onSubmit={handleCreateUser} style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
                <label style={{ display: 'flex', flexDirection: 'column', fontSize: '13px', fontWeight: '500' }}>
                  Full Name
                  <input 
                    type="text" 
                    required 
                    value={newFullname} 
                    onChange={(e) => setNewFullname(e.target.value)}
                    style={{ marginTop: '4px', padding: '8px 12px', border: '1px solid #cbd5e1', borderRadius: '6px', outline: 'none' }}
                  />
                </label>
                <label style={{ display: 'flex', flexDirection: 'column', fontSize: '13px', fontWeight: '500' }}>
                  Role / Post
                  <select 
                    value={newRole} 
                    onChange={(e) => setNewRole(e.target.value)}
                    style={{ marginTop: '4px', padding: '8px 12px', border: '1px solid #cbd5e1', borderRadius: '6px', outline: 'none', background: 'white' }}
                  >
                    <option value="reception">Reception</option>
                    <option value="caissiere">caissière</option>
                    <option value="Verification">Verification</option>
                    <option value="laboratin">Laboratin</option>
                    <option value="pharmacist">Pharmacist</option>
                    <option value="doctor">Doctor</option>
                    <option value="dentist">Dentist</option>
                    <option value="midwife">Midwife</option>
                    <option value="nurse">Nurse</option>
                    <option value="manager">Data Manager</option>
                    <option value="CBHI Officer">CBHI Officer</option>
                    <option value="babyl">Babyl</option>
                    <option value="other">Other</option>
                  </select>
                </label>
                <label style={{ display: 'flex', flexDirection: 'column', fontSize: '13px', fontWeight: '500' }}>
                  Username
                  <input 
                    type="text" 
                    required 
                    value={newUsername} 
                    onChange={(e) => setNewUsername(e.target.value)}
                    style={{ marginTop: '4px', padding: '8px 12px', border: '1px solid #cbd5e1', borderRadius: '6px', outline: 'none' }}
                  />
                </label>
                <label style={{ display: 'flex', flexDirection: 'column', fontSize: '13px', fontWeight: '500' }}>
                  Password
                  <input 
                    type="password" 
                    required 
                    value={newPassword} 
                    onChange={(e) => setNewPassword(e.target.value)}
                    style={{ marginTop: '4px', padding: '8px 12px', border: '1px solid #cbd5e1', borderRadius: '6px', outline: 'none' }}
                  />
                </label>
                <label style={{ display: 'flex', flexDirection: 'column', fontSize: '13px', fontWeight: '500' }}>
                  Confirm Password
                  <input 
                    type="password" 
                    required 
                    value={newPasswordConfirm} 
                    onChange={(e) => setNewPasswordConfirm(e.target.value)}
                    style={{ marginTop: '4px', padding: '8px 12px', border: '1px solid #cbd5e1', borderRadius: '6px', outline: 'none' }}
                  />
                </label>
                <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '10px', marginTop: '12px' }}>
                  <button 
                    type="button" 
                    className="secondary-btn" 
                    onClick={() => setShowAddUser(false)}
                    style={{ minHeight: '38px', padding: '0 16px', borderRadius: '6px', fontSize: '13px', cursor: 'pointer' }}
                  >
                    Cancel
                  </button>
                  <button 
                    type="submit" 
                    className="primary-btn" 
                    style={{ minHeight: '38px', padding: '0 16px', borderRadius: '6px', fontSize: '13px', background: '#2563eb', color: 'white', cursor: 'pointer', border: 'none' }}
                  >
                    Create
                  </button>
                </div>
              </form>
            </div>
          </div>
        )}
      </section>
    );
  }

  function SessionsPane() {
    return (
      <section className="settings-pane active">
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '0.85rem' }}>
          <div>
            <h3 style={{ margin: 0 }}>Active Logged-in Users</h3>
            <p className="set-sub" style={{ margin: '4px 0 0' }}>Monitor all users currently logged into the system and their last activity times.</p>
          </div>
          <button 
            type="button" 
            onClick={loadSessions}
            style={{ 
              backgroundColor: '#2563eb', 
              color: 'white', 
              border: 'none', 
              borderRadius: '6px', 
              padding: '8px 16px', 
              fontSize: '13px', 
              fontWeight: '600',
              cursor: 'pointer',
              boxShadow: '0 2px 4px rgba(37, 99, 235, 0.2)',
              display: 'flex',
              alignItems: 'center',
              gap: '6px'
            }}
          >
            <RefreshCcw size={14} /> Refresh
          </button>
        </div>

        {sessionsError && <div className="alert" style={{ marginBottom: '1rem' }}>{sessionsError}</div>}

        {sessionsLoading ? (
          <div className="empty-state">Loading active sessions...</div>
        ) : (
          <div className="table-scroll">
            <table className="settings-table" style={{ width: '100%' }}>
              <thead>
                <tr>
                  <th>Full Name</th>
                  <th>Username</th>
                  <th>Role</th>
                  <th>IP Address</th>
                  <th>Login Time</th>
                  <th>Last Activity</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                {sessions.length > 0 ? (
                  sessions.map((s, idx) => {
                    const lastActiveTime = new Date(s.last_activity);
                    const now = new Date();
                    const diffMins = Math.floor((now - lastActiveTime) / 60000);
                    const isActiveNow = diffMins <= 2;
                    
                    return (
                      <tr key={s.id || idx}>
                        <td><strong>{s.fullname || '—'}</strong></td>
                        <td><code>{s.username}</code></td>
                        <td><span style={{ textTransform: 'capitalize' }}>{s.role}</span></td>
                        <td><code>{s.ip_address}</code></td>
                        <td>{s.login_time ? new Date(s.login_time).toLocaleString() : '—'}</td>
                        <td>{s.last_activity ? new Date(s.last_activity).toLocaleString() : '—'}</td>
                        <td>
                          <span className={`status-chip ${isActiveNow ? 'success' : 'warning'}`}>
                            {isActiveNow ? 'Active Now' : `${diffMins}m ago`}
                          </span>
                        </td>
                      </tr>
                    );
                  })
                ) : (
                  <tr>
                    <td colSpan="7" style={{ textAlign: 'center', color: '#64748b', padding: '24px' }}>
                      No active logged-in sessions found.
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        )}
      </section>
    );
  }

  function OpenMRSPane() {

    const handleImport = async (e) => {
      e.preventDefault();
      setImportLoading(true);
      setImportMessage('');
      setImportError('');
      try {
        const data = await axiosClient.post('', { serverUrl, username, password, searchQuery }, apiRoute('openmrs/import'));
        setImportMessage(data.message || 'Import successful.');
      } catch (err) {
        setImportError(err.message || 'Failed to import data from OpenMRS.');
      } finally {
        setImportLoading(false);
      }
    };

    const handleSqlImport = async (e) => {
      e.preventDefault();
      setSqlImportLoading(true);
      setImportMessage('');
      setImportError('');
      try {
        const data = await axiosClient.post('', {}, apiRoute('openmrs/import-sql'));
        setImportMessage(data.message || 'SQL Import successful.');
      } catch (err) {
        setImportError(err.message || 'Failed to import data from SQL Database.');
      } finally {
        setSqlImportLoading(false);
      }
    };

    return (
      <section className="settings-pane active">
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '0.85rem' }}>
          <div>
            <h2>OpenMRS Full Clinical Migration</h2>
            <p className="help-text">
              Connect to an external OpenMRS server to perform a massive extraction of patient data. 
              This will fetch demographics, NID, TRACnet ID, Encounters, Viral Loads, CD4 counts, 
              Weight, Height, and Current Regimens. 
              <br /><strong>Active clients only:</strong> Only patients whose <code>date_completed</code> is <em>empty (NULL)</em> in the <code>patient_program</code> table are imported — transferred out, deceased, and exited patients are automatically excluded.
              <br /><strong>Note:</strong> This process may take several minutes to complete.
            </p>
          </div>
        </div>

        {importMessage && <div className="alert success" style={{ marginBottom: '15px' }}>{importMessage}</div>}
        {importError && <div className="alert" style={{ marginBottom: '1rem' }}>{importError}</div>}
        {(importLoading || sqlImportLoading) && (
            <div style={{ background: '#ebf8ff', borderLeft: '4px solid #3182ce', padding: '16px', borderRadius: '6px', marginBottom: '16px', color: '#2b6cb0' }}>
              <strong><Database size={14} style={{ display: 'inline', marginRight: '5px' }} /> Migration in Progress...</strong>
              <p style={{ marginTop: '8px', fontSize: '0.9rem' }}>
                {sqlImportLoading 
                  ? "Extracting millions of records directly from the OpenMRS SQL backup... This is lightning fast!" 
                  : (searchQuery.toLowerCase() === 'all' 
                  ? "We are currently running an exhaustive search across 676 name combinations to ensure 100% of OpenMRS patients are captured. This brute-force extraction is highly resource intensive and will take approximately 1 to 3 minutes depending on network speed. Please do not refresh or close this tab!" 
                  : `Fetching records for "${searchQuery}"... This should only take a few seconds.`)}
              </p>
            </div>
          )}

          <div className="panel" style={{ background: 'white', padding: '24px', borderRadius: '12px', border: '1px solid #e2e8f0', marginBottom: '24px' }}>
            <h3 style={{ marginBottom: '16px' }}>Option 1: Direct SQL Backup Import ⚡ (Lightning Fast)</h3>
            <p className="help-text" style={{ marginBottom: '16px' }}>
              Requires a local MySQL database named <code>openmrs_backup</code> containing your .sql dump.
              Imports only patients with <code>date_completed IS NULL</code> — i.e., still actively enrolled in the HIV programme.
            </p>
            <button 
              onClick={handleSqlImport} 
              disabled={importLoading || sqlImportLoading}
              style={{
                display: 'flex', alignItems: 'center', gap: '8px',
                padding: '12px 24px', background: '#3182ce', color: 'white', 
                border: 'none', borderRadius: '6px', cursor: (importLoading || sqlImportLoading) ? 'not-allowed' : 'pointer',
                fontWeight: '600', opacity: (importLoading || sqlImportLoading) ? 0.7 : 1
              }}
            >
              <Database size={16} />
              {sqlImportLoading ? 'Importing from SQL...' : 'Run Fast SQL Import'}
            </button>
          </div>

        <div className="panel" style={{ background: 'white', padding: '24px', borderRadius: '12px', border: '1px solid #e2e8f0' }}>
          <h3 style={{ marginBottom: '16px' }}>Option 2: Network API Extraction (Slower — active clients only)</h3>
          <p className="help-text" style={{ marginBottom: '8px', fontSize: '0.85rem', color: '#6b7280' }}>
            Connects live to an OpenMRS server and checks each patient's <code>programenrollment</code> status.
            Only patients with an open (non-completed) HIV programme enrollment are imported.
          </p>
          <form onSubmit={handleImport} style={{ display: 'flex', flexDirection: 'column', gap: '16px', maxWidth: '500px' }}>
            <Field label="OpenMRS Server URL">
              <input 
                type="url" 
                required 
                value={serverUrl} 
                onChange={(e) => setServerUrl(e.target.value)}
                style={{ width: '100%', padding: '8px 12px', border: '1px solid #cbd5e1', borderRadius: '6px' }}
              />
            </Field>
            <Field label="Username">
              <input 
                type="text" 
                required 
                value={username} 
                onChange={(e) => setUsername(e.target.value)}
                style={{ width: '100%', padding: '8px 12px', border: '1px solid #cbd5e1', borderRadius: '6px' }}
              />
            </Field>
            <Field label="Password">
              <input 
                type="password" 
                required 
                value={password} 
                onChange={(e) => setPassword(e.target.value)}
                style={{ width: '100%', padding: '8px 12px', border: '1px solid #cbd5e1', borderRadius: '6px' }}
              />
            </Field>
            <Field label="Search Name (e.g., John, or type 'all' for full migration)">
              <input 
                type="text" 
                required 
                value={searchQuery} 
                onChange={(e) => setSearchQuery(e.target.value)}
                style={{ width: '100%', padding: '8px 12px', border: '1px solid #cbd5e1', borderRadius: '6px' }}
              />
            </Field>
            
            <button 
              type="submit" 
              className="btn btn-primary"
              disabled={importLoading}
              style={{ 
                backgroundColor: '#2563eb', 
                color: 'white', 
                border: 'none', 
                borderRadius: '6px', 
                padding: '10px 16px', 
                fontSize: '14px', 
                fontWeight: '600',
                cursor: importLoading ? 'not-allowed' : 'pointer',
                opacity: importLoading ? 0.7 : 1,
                alignSelf: 'flex-start',
                display: 'flex',
                alignItems: 'center',
                gap: '8px'
              }}
            >
              <Database size={16} />
              {importLoading ? 'Importing Data...' : 'Import Data from OpenMRS'}
            </button>
          </form>
        </div>
      </section>
    );
  }

  function DuplicatesPane() {
    return (
      <section className="settings-pane active">
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '0.85rem' }}>
          <div>
            <h3 style={{ margin: 0 }}>Find Duplicate Clients</h3>
            <p className="set-sub" style={{ margin: '4px 0 0' }}>Identify and merge duplicate active client records sharing the same Patient ID, National ID, or Name and DOB.</p>
          </div>
          <button 
            type="button" 
            onClick={loadDuplicates}
            style={{ 
              backgroundColor: '#2563eb', 
              color: 'white', 
              border: 'none', 
              borderRadius: '6px', 
              padding: '8px 16px', 
              fontSize: '13px', 
              fontWeight: '600',
              cursor: 'pointer',
              boxShadow: '0 2px 4px rgba(37, 99, 235, 0.2)',
              display: 'flex',
              alignItems: 'center',
              gap: '6px'
            }}
          >
            <RefreshCcw size={14} /> Refresh
          </button>
        </div>

        {duplicatesSuccess && <div className="success" style={{ marginBottom: '1rem', padding: '12px', borderRadius: '8px', background: '#ecfdf5', color: '#065f46', border: '1px solid #a7f3d0' }}>{duplicatesSuccess}</div>}
        {duplicatesError && <div className="alert" style={{ marginBottom: '1rem', padding: '12px', borderRadius: '8px', background: '#fef2f2', color: '#991b1b', border: '1px solid #fca5a5' }}>{duplicatesError}</div>}

        {duplicatesLoading ? (
          <div className="empty-state">Scanning active client records for duplicates...</div>
        ) : duplicateGroups.length > 0 ? (
          <div style={{ display: 'flex', flexDirection: 'column', gap: '24px' }}>
            {duplicateGroups.map((group, groupIdx) => {
              const clientIds = group.clients.map(c => c.id);
              
              return (
                <div 
                  key={groupIdx} 
                  style={{ 
                    background: '#fff', 
                    borderRadius: '12px', 
                    border: '1px solid #e2e8f0', 
                    boxShadow: '0 4px 6px -1px rgba(0, 0, 0, 0.05)',
                    overflow: 'hidden'
                  }}
                >
                  {/* Group Header */}
                  <div style={{ 
                    background: '#f8fafc', 
                    padding: '16px 20px', 
                    borderBottom: '1px solid #e2e8f0',
                    display: 'flex',
                    justifyContent: 'space-between',
                    alignItems: 'center'
                  }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                      <span style={{ 
                        background: '#FDECEC', 
                        color: '#991b1b', 
                        padding: '4px 10px', 
                        borderRadius: '20px', 
                        fontSize: '12px', 
                        fontWeight: '600' 
                      }}>
                        Duplicate Group
                      </span>
                      <strong style={{ color: '#334155', fontSize: '14px' }}>{group.reason}</strong>
                    </div>
                    <span style={{ color: '#64748b', fontSize: '13px' }}>
                      {group.clients.length} duplicates found
                    </span>
                  </div>

                  {/* Group Clients List */}
                  <div style={{ 
                    padding: '20px', 
                    display: 'grid', 
                    gridTemplateColumns: `repeat(auto-fit, minmax(300px, 1fr))`, 
                    gap: '20px',
                    background: '#fafafa'
                  }}>
                    {group.clients.map((client) => {
                      const otherIds = clientIds.filter(id => id !== client.id);
                      
                      return (
                        <div 
                          key={client.id} 
                          style={{ 
                            background: '#fff', 
                            border: '1px solid #e2e8f0', 
                            borderRadius: '8px', 
                            padding: '16px', 
                            display: 'flex', 
                            flexDirection: 'column', 
                            justifyContent: 'space-between',
                            gap: '16px',
                            boxShadow: '0 1px 3px rgba(0,0,0,0.02)'
                          }}
                        >
                          <div>
                            {/* Client Identification */}
                            <div style={{ display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '12px' }}>
                              <div style={{ 
                                width: '36px', 
                                height: '36px', 
                                borderRadius: '50%', 
                                background: '#e0e7ff', 
                                color: '#4f46e5', 
                                display: 'flex', 
                                alignItems: 'center', 
                                justifyContent: 'center', 
                                fontSize: '14px', 
                                fontWeight: 'bold' 
                              }}>
                                {client.fullName.charAt(0)}
                              </div>
                              <div>
                                <h4 style={{ margin: 0, fontSize: '15px', color: '#1e293b' }}>{client.fullName}</h4>
                                <span style={{ color: '#64748b', fontSize: '12px' }}>{client.sex} · Age {client.age || '—'}</span>
                              </div>
                            </div>

                            {/* Client Properties */}
                            <div style={{ display: 'flex', flexDirection: 'column', gap: '6px', fontSize: '12px', color: '#6B7280' }}>
                              <div><strong>Patient ID / Code:</strong> <code>{client.patientId || client.code}</code></div>
                              <div><strong>National ID / NIDA:</strong> {client.nationalId || '—'}</div>
                              <div><strong>Date of Birth:</strong> {client.dob || '—'}</div>
                              <div><strong>Registered:</strong> {client.registrationDate || '—'}</div>
                              <div><strong>Current Regimen:</strong> {client.currentRegimen || client.medicationText || '—'}</div>
                              <div>
                                <strong>Status:</strong>{' '}
                                <span className={`status-badge ${client.status === 'Active' ? 'success' : 'warning'}`}>
                                  {client.status || client.statusLabel}
                                </span>
                              </div>
                            </div>
                          </div>

                          {/* Action Button */}
                          <button
                            type="button"
                            onClick={() => {
                              const otherNames = group.clients.filter(c => c.id !== client.id).map(c => c.fullName).join(', ');
                              const confirmed = window.confirm(
                                `Are you sure you want to merge other duplicate records (${otherNames}) into ${client.fullName}?\n\nThis will merge all visits, lab logs, and follow-ups into this record, and permanently delete the duplicate records.`
                              );
                              if (confirmed) {
                                (async () => {
                                  setDuplicatesLoading(true);
                                  try {
                                    for (const sourceId of otherIds) {
                                      await axiosClient.post('', { targetId: client.id, sourceId }, apiRoute('clients/merge'));
                                    }
                                    setDuplicatesSuccess(`All duplicate records merged successfully into ${client.fullName}.`);
                                    await loadDuplicates();
                                  } catch (err) {
                                    setDuplicatesError(err.message || 'Failed to merge some clients.');
                                    setDuplicatesLoading(false);
                                  }
                                })();
                              }
                            }}
                            style={{
                              background: '#10b981',
                              color: '#fff',
                              border: 'none',
                              borderRadius: '6px',
                              padding: '8px 12px',
                              fontWeight: '600',
                              fontSize: '13px',
                              cursor: 'pointer',
                              display: 'flex',
                              alignItems: 'center',
                              justifyContent: 'center',
                              gap: '6px',
                              marginTop: '8px',
                              transition: 'background 0.2s'
                            }}
                          >
                            Keep This &amp; Merge Others
                          </button>
                        </div>
                      );
                    })}
                  </div>
                </div>
              );
            })}
          </div>
        ) : (
          <div style={{ 
            textAlign: 'center', 
            padding: '48px 24px', 
            background: '#fff', 
            border: '1px solid #e2e8f0', 
            borderRadius: '12px',
            color: '#64748b' 
          }}>
            <Users size={40} style={{ margin: '0 auto 12px', color: '#94a3b8' }} />
            <h4 style={{ margin: '0 0 6px', color: '#334155' }}>No duplicate clients found</h4>
            <p style={{ margin: 0, fontSize: '13px' }}>All active client records have unique Patient IDs, National IDs, and Name/DOB configurations.</p>
          </div>
        )}
      </section>
    );
  }

  function renderActivePane() {
    switch (activeView) {
      case 'schedule': return SchedulePane();
      case 'holidays': return HolidaysPane();
      case 'formulary': return FormularyPane();
      case 'labs': return LabsPane();
      case 'protocols': return ProtocolsPane();
      case 'languages': return LanguagesPane();
      case 'dsdm': return DsdmPane();
      case 'program': return ProgramPane();
      case 'audits': return AuditsPane();
      case 'users': return UsersPane();
      case 'sessions': return SessionsPane();
      case 'openmrs': return OpenMRSPane();
      case 'duplicates': return DuplicatesPane();
      default: return SchedulePane();
    }
  }

  const sections = ['Facility', 'Clinical', 'System'];

  return (
    <div className="system-admin-page">
      {message && <div className="success">{message}</div>}
      {error && <div className="alert">{error}</div>}

      <section className="panel system-admin-header">
        <div>
          <span className="eyebrow">System Administration</span>
          <h2>Facility &amp; clinical configuration</h2>
          <p>Working schedule, holidays, ARV formulary, lab catalog, MoH/RBC protocols, and languages.</p>
        </div>
        <div className="system-admin-actions">
          {saveState === 'pending' && <span className="autosave-status" style={{ color: '#92400e', fontWeight: 600 }}>Unsaved changes…</span>}
          {saveState === 'saving' && <span className="autosave-status" style={{ color: '#1d4ed8', fontWeight: 600 }}>Auto-saving…</span>}
          {saveState === 'saved' && <span className="autosave-status" style={{ color: '#15803d', fontWeight: 600 }}>Auto-saved</span>}
          {saveState === 'error' && (
            <button type="button" className="secondary-btn" onClick={() => persistDraft({ manual: true })} style={{ color: '#b91c1c', borderColor: '#fca5a5' }}>
              Auto-save failed — retry
            </button>
          )}
          <button type="button" className="secondary-btn" onClick={discardChanges}>Discard changes</button>
          <button type="button" className="secondary-btn" onClick={loadSettings}><RefreshCcw size={16} />{loading ? 'Loading...' : 'Reload'}</button>
          <button type="button" className="secondary-btn" onClick={() => window.location.href = './logout.php'} style={{ color: '#ef4444', borderColor: '#fca5a5' }}>
            <LogOut size={16} />
            Logout
          </button>
        </div>
      </section>

      <div className="system-admin-access-bar" style={{
        background: 'rgba(30, 41, 59, 0.03)',
        border: '1px solid rgba(226, 232, 240, 0.8)',
        borderRadius: '12px',
        padding: '12px 18px',
        margin: '0 0 24px',
        display: 'flex',
        flexWrap: 'wrap',
        justifyContent: 'space-between',
        alignItems: 'center',
        gap: '12px',
        fontSize: '13px',
        color: '#6B7280',
        boxShadow: '0 1px 3px 0 rgba(0, 0, 0, 0.05)'
      }}>
        <div><strong>Logged in:</strong> {currentUser?.name || 'Loading...'} ({currentUser?.role || 'Admin'})</div>
        <div><strong>IP Address:</strong> {ipAddress || 'Loading...'}</div>
        <div><strong>Device Location:</strong> {location}</div>
      </div>

      <div className="settings-shell">
        <aside className="settings-nav">
          {sections.map((section) => (
            <div key={section}>
              <div className="settings-section-label">{section}</div>
              {ADMIN_VIEWS.filter(([, , , group]) => group === section).map(([key, label, Icon]) => (
                <button
                  key={key}
                  type="button"
                  className={`settings-item ${activeView === key ? 'active' : ''}`}
                  onClick={() => setActiveView(key)}
                >
                  <Icon size={16} />
                  {label}
                </button>
              ))}
            </div>
          ))}
        </aside>
        <div className="settings-content">
          {renderActivePane()}
        </div>
      </div>
    </div>
  );
}

