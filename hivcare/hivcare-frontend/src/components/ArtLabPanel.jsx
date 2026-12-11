import { useEffect, useMemo, useState } from 'react';
import { FlaskConical, RefreshCcw, Send, Zap } from 'lucide-react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';

/* Lab request with the same logic as the PrEP module's Eligibility screening
   panel (prep/assets/js/app.js): catalog from the shared `acts` table with
   baseline-ART quick picks, orders land in the shared laboratory queue,
   pending orders show inline POC (rapid) result entry, and earlier results
   are listed from the last 90 days. Routes: lab-acts / lab-orders /
   lab-latest / lab-result on the hivcare api (SharedLabController). */

function today() { return new Date().toISOString().slice(0, 10); }

const TONE = { bad: '#be123c', ok: '#047857', warn: '#92400e', info: '#334155' };

export default function ArtLabPanel({ client, orderDate, heading, subheading }) {
  const [acts, setActs] = useState(null);      // {acts, quick} catalog
  const [orders, setOrders] = useState(null);  // {today, earlier, pendingCount}
  const [modalOpen, setModalOpen] = useState(false);
  const [search, setSearch] = useState('');
  const [picked, setPicked] = useState([]);
  const [busy, setBusy] = useState(false);
  const [note, setNote] = useState(null);      // {type,text}

  /* Scheduled exams (HIV follow-up outcome) are dated for the laboratory
     appointment day: they surface in the laboratory queue on that morning,
     when the client returns. Everywhere else (ART initiation) same-day,
     OPD service-1 style. The laboratory queue shows scheduled upcoming
     orders with their dates, so technicians can see what is coming. */
  const effectiveDate = /^\d{4}-\d{2}-\d{2}$/.test(orderDate || '') ? orderDate : today();

  // Same identifiers prep's labClientInfo() sends
  const info = useMemo(() => ({
    clientId: parseInt(client?.medisoftPatientId || client?.patientId || client?.id, 10) || 0,
    clientName: client?.fullName || '',
    nida: client?.nida || client?.nationalId || '',
    sex: client?.sex || '',
    dob: client?.dob || client?.dateOfBirth || '',
    phone: client?.phone || ''
  }), [client]);

  const hasClient = !!(info.clientId || info.nida || info.clientName);

  async function loadCatalog() {
    if (acts) return;
    try {
      const d = await axiosClient.get('', apiRoute('lab-acts', info.clientId ? { client: info.clientId } : {}));
      setActs({ acts: d.acts || [], quick: d.quick || [] });
    } catch (e) { setActs({ acts: [], quick: [] }); setNote({ type: 'err', text: 'Catalog unavailable: ' + e.message }); }
  }

  async function loadOrders() {
    if (!hasClient) { setOrders(null); return; }
    /* Scoped to the order date: for a laboratory-appointment panel that is the
       future appointment day, so the tests just ordered there are the ones listed. */
    const qs = { date: effectiveDate };
    if (info.clientId) qs.client = info.clientId;
    if (info.nida) qs.nida = info.nida;
    if (info.clientName) qs.clientName = info.clientName;
    try {
      const d = await axiosClient.get('', apiRoute('lab-orders', qs));
      setOrders(d);
    } catch (e) { setOrders({ today: [], earlier: [], error: e.message }); }
  }

  useEffect(() => { setOrders(null); setPicked([]); setNote(null); loadOrders(); /* eslint-disable-next-line */ }, [info.clientId, info.nida, effectiveDate]);

  async function openModal() {
    if (!hasClient) { setNote({ type: 'err', text: 'Pick a client first.' }); return; }
    setModalOpen(true); setPicked([]);
    await loadCatalog();
  }

  function toggle(actId) {
    setPicked(cur => (cur.includes(actId) ? cur.filter(x => x !== actId) : [...cur, actId]));
  }

  async function send() {
    if (!picked.length) { setNote({ type: 'err', text: 'Select at least one exam.' }); return; }
    setBusy(true);
    try {
      const d = await axiosClient.post('', { ...info, items: picked, date: effectiveDate }, apiRoute('lab-orders'));
      setModalOpen(false);
      const parts = [`${d.ordered ?? picked.length} sent to laboratory`];
      if (d.skipped) parts.push(`${d.skipped} already requested`);
      if (d.errors?.length) parts.push(`${d.errors.length} failed`);
      setNote({ type: (d.ordered ?? 0) === 0 ? 'err' : 'ok', text: parts.join(' · ') });
      await loadOrders();
    } catch (e) { setNote({ type: 'err', text: 'Order failed: ' + e.message }); }
    finally { setBusy(false); }
  }

  async function savePoc(actId, result) {
    try {
      await axiosClient.post('', { ...info, actId, result, date: effectiveDate }, apiRoute('lab-result'));
      setNote({ type: 'ok', text: 'Result saved.' });
      await loadOrders();
    } catch (e) { setNote({ type: 'err', text: 'Result failed: ' + e.message }); }
  }

  const q = search.toLowerCase();
  const quickIds = new Set((acts?.quick || []).map(a => a.actId));
  const rest = (acts?.acts || []).filter(a => !quickIds.has(a.actId) && (!q || a.label.toLowerCase().includes(q))).slice(0, 60);
  const actRow = (a) => (
    <label key={a.actId} style={{ display: 'flex', alignItems: 'center', gap: 7, padding: '6px 9px', borderBottom: '1px solid #f1f5f9', cursor: 'pointer', fontSize: 12.5, fontWeight: 600, color: '#334155' }}>
      <input type="checkbox" checked={picked.includes(a.actId)} onChange={() => toggle(a.actId)} />
      <span style={{ flex: 1 }}>{a.label}{a.rapid && <span style={{ fontSize: 10, color: '#0e7490', fontWeight: 800 }}> POC</span>}</span>
      <span style={{ color: '#64748b', fontSize: 11, fontWeight: 700 }}>{a.price ? a.price.toLocaleString() + ' RWF' : '-'}</span>
    </label>
  );

  return (
    <section className="panel" style={{ padding: '16px 20px', border: '1px solid #e2e8f0', borderRadius: 12, background: '#f8fafc' }}>
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 8, marginBottom: 10 }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
          <FlaskConical size={16} style={{ color: '#0284c7' }} />
          <b style={{ fontSize: 13.5, color: '#0f172a' }}>{heading || 'Lab request / Demande d\'examens'}</b>
          <small style={{ color: '#64748b', fontWeight: 600 }}>{subheading || 'Baseline ART labs - sent to the shared laboratory queue'}</small>
        </div>
        <span style={{ display: 'flex', gap: 6 }}>
          <button type="button" className="secondary-btn" style={{ fontSize: 11, padding: '4px 10px', display: 'inline-flex', alignItems: 'center', gap: 4 }} onClick={openModal}>
            <Zap size={12} /> Order lab tests
          </button>
          <button type="button" className="secondary-btn" style={{ fontSize: 11, padding: '4px 10px', display: 'inline-flex', alignItems: 'center', gap: 4 }} onClick={loadOrders}>
            <RefreshCcw size={12} /> Refresh
          </button>
        </span>
      </div>

      {note && (
        <div className={note.type === 'err' ? 'alert' : 'success'} style={{ marginBottom: 8, fontSize: 12 }}>
          {note.text}
        </div>
      )}

      {!hasClient && <div className="empty-state" style={{ padding: 8, fontSize: 12 }}>Pick a client to load lab results.</div>}
      {hasClient && orders && (
        <>
          {!!orders.pendingCount && <div style={{ fontSize: 11, color: '#b45309', fontWeight: 700, marginBottom: 6 }}>{orders.pendingCount} pending at the lab</div>}
          <table className="data-table" style={{ width: '100%', fontSize: 12 }}>
            <thead><tr><th>Exam</th><th>Price</th><th>Status / Result</th><th>POC entry</th></tr></thead>
            <tbody>
              {(orders.today || []).map(o => (
                <tr key={o.orderId}>
                  <td>{o.label}{o.rapid && <span style={{ fontSize: 10, color: '#0e7490', fontWeight: 800 }}> POC</span>}</td>
                  <td>{o.price ? o.price.toLocaleString() : '-'}</td>
                  <td>{o.result
                    ? <b style={{ color: TONE[o.result.tone] || '#334155' }}>{o.result.label}</b>
                    : <span style={{ color: '#b45309', fontWeight: 700 }}>Pending</span>}{o.result?.comment && <small> ({o.result.comment})</small>}</td>
                  <td>{o.rapid && !o.result && (
                    <PocEntry actId={o.actId} onSave={savePoc} />
                  )}</td>
                </tr>
              ))}
              {!(orders.today || []).length && <tr><td colSpan={4} className="empty-state">No lab orders for this client on {effectiveDate}.</td></tr>}
            </tbody>
          </table>
          {!!(orders.earlier || []).length && (
            <>
              <div style={{ fontSize: 10, fontWeight: 900, textTransform: 'uppercase', color: '#64748b', margin: '10px 0 4px' }}>Earlier results (90 days)</div>
              <table className="data-table" style={{ width: '100%', fontSize: 12 }}>
                <tbody>
                  {orders.earlier.map((e, i) => (
                    <tr key={i}><td><small>{e.date}</small></td><td>{e.label}</td>
                      <td>{e.result && <b style={{ color: TONE[e.result.tone] || '#047857' }}>{e.result.label}</b>}</td></tr>
                  ))}
                </tbody>
              </table>
            </>
          )}
        </>
      )}

      {modalOpen && (
        <div style={{ position: 'fixed', inset: 0, background: 'rgba(15,23,42,.5)', zIndex: 10000, display: 'flex', alignItems: 'center', justifyContent: 'center', padding: 20 }}>
          <div style={{ background: '#fff', borderRadius: 14, width: 'min(94vw,560px)', maxHeight: '85vh', display: 'flex', flexDirection: 'column', overflow: 'hidden', boxShadow: '0 24px 60px rgba(15,23,42,.25)' }}>
            <div style={{ padding: '14px 18px', background: 'linear-gradient(135deg,#eff6ff,#dbeafe)', borderBottom: '1px solid #bfdbfe', display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
              <b style={{ fontSize: 14, color: '#0f172a' }}>Order lab tests / Demander des examens</b>
              <button type="button" onClick={() => setModalOpen(false)} style={{ width: 30, height: 30, borderRadius: 999, border: '1px solid #bfdbfe', background: '#fff', color: '#1d4ed8', cursor: 'pointer' }}>×</button>
            </div>
            <div style={{ padding: '12px 16px', overflow: 'auto' }}>
              <input type="text" placeholder="🔍 Search exam…" value={search} onChange={e => setSearch(e.target.value)}
                style={{ width: '100%', padding: '7px 10px', border: '1px solid #cbd5e1', borderRadius: 8, fontSize: 12.5, marginBottom: 8 }} />
              {!acts && <div className="empty-state" style={{ padding: 8 }}>Loading catalog…</div>}
              {acts && !!acts.quick.length && !q && (
                <>
                  <div style={{ fontSize: 10, fontWeight: 900, textTransform: 'uppercase', color: '#0e7490', margin: '2px 0' }}>Suggested baseline ART exams</div>
                  <div style={{ border: '1px solid #dbe7f5', borderRadius: 8, maxHeight: 160, overflow: 'auto', background: '#f0fdfa' }}>
                    {acts.quick.map(actRow)}
                  </div>
                </>
              )}
              {acts && (
                <div style={{ border: '1px solid #e2e8f0', borderRadius: 8, maxHeight: 220, overflow: 'auto', marginTop: acts.quick.length && !q ? 8 : 0 }}>
                  {rest.map(actRow)}
                  {!rest.length && <div className="empty-state" style={{ padding: 8 }}>No exams match.</div>}
                </div>
              )}
            </div>
            <div style={{ display: 'flex', justifyContent: 'flex-end', gap: 8, padding: '10px 16px', borderTop: '1px solid #e2e8f0' }}>
              <button type="button" className="secondary-btn" onClick={() => setModalOpen(false)}>Cancel</button>
              <button type="button" className="primary-btn" disabled={busy || !picked.length} onClick={send} style={{ display: 'inline-flex', alignItems: 'center', gap: 6 }}>
                <Send size={13} /> {busy ? 'Sending…' : `Send ${picked.length} exam${picked.length === 1 ? '' : 's'} →`}
              </button>
            </div>
          </div>
        </div>
      )}
    </section>
  );
}

function PocEntry({ actId, onSave }) {
  const [val, setVal] = useState('3');
  return (
    <span style={{ display: 'inline-flex', gap: 6, alignItems: 'center' }}>
      <select value={val} onChange={e => setVal(e.target.value)} style={{ padding: '4px 6px', border: '1px solid #cbd5e1', borderRadius: 6, fontSize: 11 }}>
        <option value="3">Negative</option><option value="1">Positive</option><option value="2">Indeterminate</option>
      </select>
      <button type="button" className="secondary-btn" style={{ padding: '4px 8px', fontSize: 11 }} onClick={() => onSave(actId, val)}>Save</button>
    </span>
  );
}
