import React, { useEffect, useMemo, useState } from 'react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';

const ORIENT_SERVICES = [
  { key: 'adult-hiv-enrollment', label: 'Adult HIV Enrollment' },
  { key: 'pediatric-hiv-enrollment', label: 'Pediatric HIV Enrollment' },
  { key: 'exposed-infant-enrollment', label: 'Exposed Infant Follow-up' },
  { key: 'hiv-followup', label: 'HIV Follow-up' },
  { key: 'enroll', label: 'ART Initiation' },
  { key: 'pmtct', label: 'PMTCT' },
  { key: 'family-planning', label: 'Family Planning' },
  { key: 'lab-management', label: 'Laboratory Management' },
  { key: 'viral-load', label: 'Viral Load Monitoring' },
  { key: 'refills', label: 'ARV Pharmacy' },
  { key: 'exit', label: 'Exit from Care' },
];

const today = () => new Date().toISOString().slice(0, 10);
const GENDER = { '1': 'Male', '2': 'Female', M: 'Male', F: 'Female', Male: 'Male', Female: 'Female' };

const card = { background: '#fff', border: '1px solid #dbe7f5', borderRadius: 16, padding: '14px 16px', boxShadow: '0 8px 22px rgba(15,23,42,.05)' };
const btn = { borderRadius: 8, padding: '8px 14px', fontSize: 12.5, fontWeight: 800, cursor: 'pointer', border: '1px solid #cbd5e1', background: '#fff', color: '#334155' };
const btnPrimary = { ...btn, background: 'var(--primary,#2563eb)', color: '#fff', borderColor: 'var(--primary,#2563eb)' };
const inp = { padding: '8px 10px', border: '1px solid #cbd5e1', borderRadius: 8, fontSize: 13 };

export default function Worklist({ onNavigate }) {
  const [date, setDate] = useState(today());
  const [rows, setRows] = useState([]);
  const [stats, setStats] = useState({ total: 0, waiting: 0, served: 0 });
  const [search, setSearch] = useState('');
  const [status, setStatus] = useState('');
  const [orient, setOrient] = useState({});
  const [svcList, setSvcList] = useState([]);
  const [error, setError] = useState('');

  const load = async () => {
    try {
      const j = await axiosClient.get('', apiRoute('worklist', { date }));
      setRows(j.worklist || []);
      setStats(j.stats || { total: 0, waiting: 0, served: 0 });
      setError('');
    } catch (e) {
      setError('Error loading worklist');
    }
  };
  useEffect(() => { load(); }, [date]);
  useEffect(() => {
    axiosClient.get('', apiRoute('services'))
      .then(j => setSvcList(j.services || []))
      .catch(() => {});
  }, []);

  const list = useMemo(() => rows.filter(r => {
    if (status && r.status !== status) return false;
    if (search) {
      const s = `${r.clientName} ${r.phone} ${r.nida} ${r.medisoft_id} ${r.clientId}`.toLowerCase();
      if (!s.includes(search.toLowerCase())) return false;
    }
    return true;
  }), [rows, search, status]);

  const orientClient = async (row) => {
    const target = orient[row.ticket_id];
    if (!target) return;
    // svc:<id> = OPD-style internal orientation: queue the client on that
    // Medisoft service's worklist (clientts + internal_transfers) and stay here.
    if (target.startsWith('svc:')) {
      try {
        const j = await axiosClient.post('', {
          clientId: row.medisoft_id, name: row.clientName, nida: row.nida,
          toServiceId: target.slice(4), fromServiceId: row.service_id, ticketId: row.ticket_id,
        }, apiRoute('orient-client'));
        alert(j.alreadyQueued
          ? `${row.clientName} is already on the ${j.service} worklist (ticket #${j.ticket}).`
          : `${row.clientName} oriented to ${j.service} - ticket #${j.ticket}. The client stays on this worklist too.`);
      } catch (e) { alert('Orientation failed: ' + (e?.response?.data?.error || e.message)); }
      return;
    }
    try {
      await axiosClient.post('', { ticketId: row.ticket_id, clientId: row.medisoft_id }, apiRoute('worklist/serve'));
    } catch (e) { /* still navigate */ }
    onNavigate?.(target, { clientId: row.hivRowId || row.clientId, toast: `${row.clientName} oriented to service` });
  };

  const chip = (s) => ({
    display: 'inline-block', padding: '3px 9px', borderRadius: 999, fontSize: 11, fontWeight: 800,
    background: s === 'Waiting' ? '#fff7ed' : s === 'Served' ? '#ecfdf5' : '#eff6ff',
    color: s === 'Waiting' ? '#c2410c' : s === 'Served' ? '#047857' : '#1d4ed8',
  });

  return (
    <div style={{ padding: 16 }}>
      <h2 style={{ margin: '0 0 4px', fontSize: 20, fontWeight: 900 }}>Worklist / File d'attente</h2>
      <p style={{ margin: '0 0 16px', fontSize: 12.5, color: '#64748b' }}>
        Clients sent to HIV Care — pick the service to orient each client / Choisissez le service pour orienter chaque client
      </p>

      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit,minmax(160px,1fr))', gap: 12, marginBottom: 16 }}>
        {[['Coming today', stats.total, 'tickets + transfers'], ['Waiting', stats.waiting, 'not yet oriented'], ['Served / Oriented', stats.served, 'visits completed']].map(([l, v, sub]) => (
          <div key={l} style={card}><span style={{ display: 'block', fontSize: 10, fontWeight: 900, textTransform: 'uppercase', letterSpacing: '.06em', color: '#64748b', marginBottom: 4 }}>{l}</span><b style={{ fontSize: 24 }}>{v}</b><small style={{ display: 'block', marginTop: 3, fontSize: 11, color: '#64748b', fontWeight: 700 }}>{sub}</small></div>
        ))}
      </div>

      <div style={card}>
        <div style={{ display: 'flex', gap: 10, alignItems: 'center', flexWrap: 'wrap', marginBottom: 12 }}>
          <input type="date" style={inp} value={date} onChange={e => setDate(e.target.value)} />
          <button style={btn} onClick={() => setDate(today())}>Today</button>
          <input type="text" style={{ ...inp, minWidth: 240 }} placeholder="Search name, phone, NID, client ID…" value={search} onChange={e => setSearch(e.target.value)} />
          <select style={inp} value={status} onChange={e => setStatus(e.target.value)}>
            <option value="">All statuses</option><option>Waiting</option><option>Served</option>
          </select>
          <button style={btn} onClick={load}>Refresh</button>
        </div>
        {error && <div className="alert">{error}</div>}
        <div style={{ overflow: 'auto', maxHeight: '60vh', border: '1px solid #e2e8f0', borderRadius: 12 }}>
          <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: 12 }}>
            <thead><tr style={{ background: '#f8fafc' }}>
              {['#', 'Client', 'Gender', 'DOB', 'Phone', 'From service', 'Arrived', 'Status', 'Orient to'].map(h => (
                <th key={h} style={{ textAlign: 'left', padding: '9px 10px', fontSize: 11, fontWeight: 800, color: '#475569', borderBottom: '1px solid #e2e8f0', whiteSpace: 'nowrap' }}>{h}</th>
              ))}
            </tr></thead>
            <tbody>
              {!list.length && <tr><td colSpan="9" style={{ padding: 40, textAlign: 'center', color: '#94a3b8' }}>No clients on the worklist for this day.</td></tr>}
              {list.map((r, i) => (
                <tr key={r.ticket_id} style={{ borderBottom: '1px solid #f1f5f9' }}>
                  <td style={{ padding: '8px 10px' }}>{i + 1}</td>
                  <td style={{ padding: '8px 10px' }}><b>{r.clientName || `#${r.medisoft_id}`}</b>{r.clientId ? <small style={{ display: 'block', color: '#64748b' }}>{r.clientId}</small> : null}</td>
                  <td style={{ padding: '8px 10px' }}>{GENDER[String(r.sex)] || r.sex || ''}</td>
                  <td style={{ padding: '8px 10px' }}>{r.dob || ''}</td>
                  <td style={{ padding: '8px 10px' }}>{r.phone || ''}</td>
                  <td style={{ padding: '8px 10px' }}>{r.service}</td>
                  <td style={{ padding: '8px 10px' }}>{r.time}</td>
                  <td style={{ padding: '8px 10px' }}><span style={chip(r.status)}>{r.status}</span></td>
                  <td style={{ padding: '8px 10px', whiteSpace: 'nowrap' }}>
                    {r.status === 'Served' ? '—' : (
                      <>
                        <select style={{ ...inp, padding: '5px 8px', fontSize: 12, marginRight: 6 }} value={orient[r.ticket_id] || ''} onChange={e => setOrient({ ...orient, [r.ticket_id]: e.target.value })}>
                          <option value="">Choose service…</option>
                          <optgroup label="HIV Care workflow">
                            {ORIENT_SERVICES.map(s => <option key={s.key} value={s.key}>{s.label}</option>)}
                          </optgroup>
                          <optgroup label="Send to service worklist (client stays here)">
                            {svcList.map(s => <option key={s.id} value={`svc:${s.id}`}>{s.name}</option>)}
                          </optgroup>
                        </select>
                        <button style={{ ...btnPrimary, padding: '5px 12px', fontSize: 11.5 }} disabled={!orient[r.ticket_id]} onClick={() => orientClient(r)}>Orient</button>
                      </>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
