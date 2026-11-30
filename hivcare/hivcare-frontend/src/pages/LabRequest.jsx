import { useEffect, useMemo, useState } from 'react';
import { FlaskConical, RefreshCcw, Send, CheckCircle2, Clock, AlertTriangle } from 'lucide-react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';
import ClientSearchInput from '../components/ClientSearchInput.jsx';

function today() { return new Date().toISOString().slice(0, 10); }

const STATUS_STYLE = {
  Requested: { bg: '#eff6ff', fg: '#1d4ed8', label: 'Sent to lab' },
  Collected: { bg: '#fef3c7', fg: '#b45309', label: 'Sample collected' },
  Processing: { bg: '#fef3c7', fg: '#b45309', label: 'Processing' },
  Received: { bg: '#fef3c7', fg: '#b45309', label: 'Received at lab' },
  'In Transit': { bg: '#fef3c7', fg: '#b45309', label: 'In transit' },
  Validated: { bg: '#ecfeff', fg: '#0e7490', label: 'Validated' },
  Released: { bg: '#ecfdf5', fg: '#047857', label: 'Results released' },
  Rejected: { bg: '#fff1f2', fg: '#be123c', label: 'Rejected' },
};

export default function LabRequest({ clients = [], onSaved }) {
  const [exams, setExams] = useState([]);
  const [labs, setLabs] = useState([]);
  const [clientId, setClientId] = useState('');
  const [date, setDate] = useState(today());
  const [priority, setPriority] = useState('Routine');
  const [indication, setIndication] = useState('');
  const [other, setOther] = useState('');
  const [picked, setPicked] = useState([]);
  const [busy, setBusy] = useState(false);
  const [note, setNote] = useState(null); // {type, text}

  async function loadLabs() {
    try {
      const d = await axiosClient.get('', apiRoute('labs'));
      setLabs(d.records || []);
    } catch { /* keep list */ }
  }

  useEffect(() => {
    loadLabs();
    (async () => {
      try {
        const d = await axiosClient.get('', apiRoute('exams'));
        setExams(d.labExams || []);
      } catch { setExams([]); }
    })();
    const iv = setInterval(loadLabs, 45000); // poll for released results
    return () => clearInterval(iv);
  }, []);

  const clientLabs = useMemo(() => {
    if (!clientId) return labs.slice(0, 30);
    const norm = (v) => String(v || '').toLowerCase().replace(/[^a-z0-9]/g, '');
    const c = clients.find((x) => norm(x.id) === norm(clientId));
    const ids = new Set([clientId, c?.id, c?.patientId, c?.code].filter(Boolean).map(norm));
    return labs.filter((l) => ids.has(norm(l.clientId))).slice(0, 30);
  }, [labs, clientId, clients]);

  const releasedCount = useMemo(() => labs.filter((l) => l.status === 'Released').length, [labs]);

  function toggleTest(name) {
    setPicked((cur) => (cur.includes(name) ? cur.filter((t) => t !== name) : [...cur, name]));
  }

  async function submit(e) {
    e.preventDefault();
    setNote(null);
    if (!clientId) { setNote({ type: 'err', text: 'Select a client first.' }); return; }
    if (!picked.length && !other.trim()) { setNote({ type: 'err', text: 'Pick at least one exam.' }); return; }
    setBusy(true);
    try {
      const payload = {
        clientId,
        date,
        priority,
        clinicalIndication: indication,
        labTests: picked,
        otherTests: other.trim()
      };
      const d = await axiosClient.post('', payload, apiRoute('labs'));
      const sent = d.sentToLab || [];
      const skipped = d.skippedTests || [];
      let text = `Sent ${sent.length} exam${sent.length === 1 ? '' : 's'} to the laboratory service.`;
      if (skipped.length) text += ` Not in the lab catalog (kept on the request only): ${skipped.join(', ')}.`;
      setNote({ type: skipped.length ? 'warn' : 'ok', text });
      setPicked([]);
      setOther('');
      await loadLabs();
      await onSaved?.();
    } catch (err) {
      setNote({ type: 'err', text: err.message });
    } finally {
      setBusy(false);
    }
  }

  return (
    <div style={{ display: 'grid', gap: '16px' }}>
      <form className="panel" onSubmit={submit} style={{ padding: '18px 20px' }}>
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: '10px', marginBottom: '14px' }}>
          <div>
            <span className="eyebrow">LABORATORY</span>
            <h2 style={{ margin: '2px 0 0', fontSize: '18px' }}><FlaskConical size={17} style={{ verticalAlign: '-3px' }} /> Lab Requests / Demandes d'examens</h2>
            <p style={{ margin: '4px 0 0', fontSize: '12.5px', color: '#64748b' }}>
              Orders go straight into the <b>laboratory service queue</b>; released results appear below automatically.
            </p>
          </div>
          <span className="autosave-pill saved"><CheckCircle2 size={11} /> {releasedCount} released</span>
        </div>

        <div className="form-grid" style={{ marginBottom: '12px' }}>
          <label>Client
            <ClientSearchInput clients={clients} value={clientId} onChange={setClientId} />
          </label>
          <label>Request date
            <input type="date" value={date} onChange={(e) => setDate(e.target.value)} />
          </label>
          <label>Priority
            <select value={priority} onChange={(e) => setPriority(e.target.value)}>
              <option>Routine</option><option>Urgent</option><option>STAT</option>
            </select>
          </label>
          <label className="span-2">Clinical indication
            <input value={indication} onChange={(e) => setIndication(e.target.value)} placeholder="e.g. 6-month VL monitoring, baseline CrCl…" />
          </label>
        </div>

        <div style={{ fontSize: '12px', fontWeight: 800, color: '#475569', textTransform: 'uppercase', letterSpacing: '.4px', marginBottom: '8px' }}>
          Exams ({picked.length} selected)
        </div>
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill,minmax(230px,1fr))', gap: '4px 12px', maxHeight: '240px', overflow: 'auto', border: '1px solid #e2e8f0', borderRadius: '10px', padding: '10px 12px', marginBottom: '12px' }}>
          {exams.map((ex) => (
            <label key={ex.id || ex.exam} style={{ display: 'flex', alignItems: 'center', gap: '7px', fontSize: '12.5px', fontWeight: 500, cursor: 'pointer' }}>
              <input type="checkbox" checked={picked.includes(ex.exam)} onChange={() => toggleTest(ex.exam)} />
              {ex.exam}
            </label>
          ))}
          {!exams.length && <span style={{ color: '#94a3b8', fontSize: '12.5px' }}>Loading lab catalog…</span>}
        </div>

        <label style={{ display: 'block', marginBottom: '12px' }}>Other exams (not in catalog)
          <input value={other} onChange={(e) => setOther(e.target.value)} placeholder="Comma-separated…" />
        </label>

        {note && (
          <div className={note.type === 'err' ? 'alert' : 'success'} style={{ marginBottom: '10px' }}>
            {note.type === 'warn' && <AlertTriangle size={13} style={{ verticalAlign: '-2px' }} />} {note.text}
          </div>
        )}

        <button className="primary-btn" disabled={busy} style={{ display: 'inline-flex', alignItems: 'center', gap: '7px' }}>
          <Send size={14} /> {busy ? 'Sending…' : 'Send to laboratory →'}
        </button>
      </form>

      <section className="panel" style={{ padding: '18px 20px' }}>
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px' }}>
          <h3 style={{ margin: 0, fontSize: '15px' }}>Requests &amp; results {clientId ? '(this client)' : '(recent)'}</h3>
          <button type="button" className="secondary-btn" onClick={loadLabs} style={{ display: 'inline-flex', alignItems: 'center', gap: '5px', fontSize: '12px' }}>
            <RefreshCcw size={12} /> Refresh
          </button>
        </div>
        <div style={{ overflowX: 'auto' }}>
          <table className="data-table" style={{ width: '100%', fontSize: '12.5px' }}>
            <thead>
              <tr><th>Date</th><th>Client</th><th>Exams</th><th>Status</th><th>Results</th></tr>
            </thead>
            <tbody>
              {clientLabs.map((l) => {
                const st = STATUS_STYLE[l.status] || STATUS_STYLE.Requested;
                return (
                  <tr key={l.id}>
                    <td style={{ whiteSpace: 'nowrap' }}>{l.requestDate}</td>
                    <td><b>{l.patientName || l.client?.fullName || l.clientId}</b></td>
                    <td>{(l.tests || []).join(', ')}</td>
                    <td>
                      <span style={{ background: st.bg, color: st.fg, padding: '2px 9px', borderRadius: '999px', fontSize: '11px', fontWeight: 800, whiteSpace: 'nowrap' }}>
                        {l.status === 'Released' ? <CheckCircle2 size={10} style={{ verticalAlign: '-1px' }} /> : <Clock size={10} style={{ verticalAlign: '-1px' }} />} {st.label}
                      </span>
                    </td>
                    <td style={{ fontSize: '12px' }}>
                      {l.results && Object.keys(l.results).length
                        ? Object.entries(l.results).map(([t, r]) => <div key={t}><b>{t}:</b> {String(r)}</div>)
                        : '—'}
                    </td>
                  </tr>
                );
              })}
              {!clientLabs.length && (
                <tr><td colSpan={5} style={{ textAlign: 'center', color: '#94a3b8', padding: '18px' }}>No lab requests yet.</td></tr>
              )}
            </tbody>
          </table>
        </div>
      </section>
    </div>
  );
}
