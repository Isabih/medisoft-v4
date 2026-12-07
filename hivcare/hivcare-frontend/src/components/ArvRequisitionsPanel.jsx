import { useCallback, useEffect, useState } from 'react';
import { PackagePlus, RefreshCcw, Send, Trash2 } from 'lucide-react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';
import { formatDate, quantity } from '../pages/arvPharmacyShared.js';

/**
 * ARVs Request - the HIV pharmacy's requisition to the central store.
 * Writes the shared req/req_code tables, so sent requisitions appear in
 * medisoft/pharmacy/stock/index.php#Requisitions for the storekeeper, and
 * the store confirmation feeds both products.qtty and the stock dashboard.
 */
export default function ArvRequisitionsPanel() {
  const [current, setCurrent] = useState(null);
  const [products, setProducts] = useState([]);
  const [low, setLow] = useState([]);
  const [pending, setPending] = useState([]);
  const [search, setSearch] = useState('');
  const [pick, setPick] = useState('');
  const [qty, setQty] = useState('');
  const [comment, setComment] = useState('');
  const [error, setError] = useState('');
  const [message, setMessage] = useState('');
  const [busy, setBusy] = useState(false);

  const load = useCallback(async () => {
    setError('');
    try {
      const [cur, prods, lowRows, pend] = await Promise.all([
        axiosClient.get('', apiRoute('arv-requisitions', { action: 'current' })),
        axiosClient.get('', apiRoute('arv-requisitions', { action: 'products' })),
        axiosClient.get('', apiRoute('arv-requisitions', { action: 'low' })),
        axiosClient.get('', apiRoute('arv-requisitions', { action: 'pending' }))
      ]);
      setCurrent(cur || null);
      setProducts(prods?.data || []);
      setLow(lowRows?.data || []);
      setPending(pend?.data || []);
      if (!comment && cur?.comment) setComment(cur.comment);
    } catch (err) {
      setError(err.message || 'Could not load requisitions');
    }
  }, []);

  useEffect(() => { load(); }, [load]);

  async function post(action, body) {
    setBusy(true);
    setError('');
    setMessage('');
    try {
      const res = await axiosClient.post('', { action, ...body }, apiRoute('arv-requisitions', { action }));
      setMessage(res?.message || 'Done');
      await load();
      return true;
    } catch (err) {
      setError(err.message || 'Action failed');
      return false;
    } finally {
      setBusy(false);
    }
  }

  async function addLine() {
    if (!pick) { setError('Choose a product first'); return; }
    if (!qty || Number(qty) <= 0) { setError('Enter the quantity to order'); return; }
    const ok = await post('add', {
      req_number: current?.req_number,
      product: Number(pick),
      qtty: Number(qty),
      date: current?.date || new Date().toISOString().slice(0, 10),
      comment
    });
    if (ok) { setPick(''); setQty(''); }
  }

  async function quickAdd(row) {
    await post('add', {
      req_number: current?.req_number,
      product: row.prod_id,
      qtty: row.suggested,
      date: current?.date || new Date().toISOString().slice(0, 10),
      comment
    });
  }

  async function updateQty(line, value) {
    const next = Number(value);
    if (!Number.isFinite(next) || next < 0) return;
    await post('update', { req_number: current?.req_number, product: line.prod_id, qtty: next });
  }

  async function removeLine(line) {
    await post('remove', { req_number: current?.req_number, product: line.prod_id });
  }

  async function sendRequisition() {
    if (!window.confirm(`Send requisition No. ${current?.req_number} to the store? It will appear in the central stock module for confirmation.`)) return;
    await post('send', { req_number: current?.req_number });
  }

  const filtered = products.filter((p) => !search || p.description.toLowerCase().includes(search.toLowerCase()));
  const lines = current?.lines || [];
  const sent = current?.sent;

  return (
    <div className="arv-requisitions">
      {error && <div className="alert">{error}</div>}
      {message && <div className="success">{message}</div>}

      <section className="panel">
        <div className="section-title">
          <div>
            <h2>Requisition No. {current?.req_number ?? '…'}</h2>
            <span>{sent ? 'Sent to the store - waiting for confirmation' : 'Being prepared - not yet sent'}</span>
          </div>
          <div style={{ display: 'flex', gap: '8px' }}>
            <button type="button" className="secondary-btn" onClick={load} disabled={busy}><RefreshCcw size={15} />Refresh</button>
            {!sent && lines.length > 0 && (
              <button type="button" className="action-btn primary" onClick={sendRequisition} disabled={busy}>
                <Send size={15} />Send to store
              </button>
            )}
          </div>
        </div>

        {!sent && (
          <div className="req-add-bar" style={{ display: 'flex', gap: '8px', flexWrap: 'wrap', alignItems: 'flex-end', marginBottom: '12px' }}>
            <label style={{ flex: '2 1 220px' }}>Product
              <input list="arv-req-products" placeholder="Type to filter ARVs…" value={search} onChange={(e) => setSearch(e.target.value)} style={{ marginBottom: 4 }} />
              <select value={pick} onChange={(e) => setPick(e.target.value)}>
                <option value="">Select ARV</option>
                {filtered.map((p) => (
                  <option key={p.prod_id} value={p.prod_id}>
                    {p.description} — counter: {quantity(p.counter_qty)}{p.store_balance !== null ? ` · store: ${quantity(p.store_balance)}` : ''}
                  </option>
                ))}
              </select>
            </label>
            <label style={{ flex: '0 1 110px' }}>Quantity
              <input type="number" min="1" value={qty} onChange={(e) => setQty(e.target.value)} />
            </label>
            <label style={{ flex: '1 1 160px' }}>Comment
              <input value={comment} onChange={(e) => setComment(e.target.value)} placeholder="optional" />
            </label>
            <button type="button" onClick={addLine} disabled={busy}><PackagePlus size={15} />Add line</button>
          </div>
        )}

        <div className="table-scroll">
          <table className="vl-table pharmacy-table">
            <thead>
              <tr>
                <th>Product</th>
                <th>Counter stock</th>
                <th>Store balance</th>
                <th>Quantity ordered</th>
                {!sent && <th></th>}
              </tr>
            </thead>
            <tbody>
              {lines.map((line) => (
                <tr key={line.prod_id}>
                  <td><strong>{line.description}</strong></td>
                  <td>{quantity(line.counter_qty)}</td>
                  <td>{line.store_balance === null ? '-' : quantity(line.store_balance)}</td>
                  <td>
                    {sent ? quantity(line.order_qtty) : (
                      <input type="number" min="0" defaultValue={line.order_qtty} style={{ width: 90 }}
                        onBlur={(e) => { if (Number(e.target.value) !== line.order_qtty) updateQty(line, e.target.value); }} />
                    )}
                  </td>
                  {!sent && (
                    <td><button type="button" className="secondary-btn" onClick={() => removeLine(line)} disabled={busy}><Trash2 size={14} /></button></td>
                  )}
                </tr>
              ))}
              {lines.length === 0 && (
                <tr><td colSpan="5" className="empty-state">No lines yet - add ARVs above or quick-add from the low-stock list below.</td></tr>
              )}
            </tbody>
          </table>
        </div>
      </section>

      {low.length > 0 && !sent && (
        <section className="panel">
          <div className="section-title">
            <div>
              <h2>Low stock at the ARV counter</h2>
              <span>{low.length} products at or below their reorder level - quick-add the suggested quantity</span>
            </div>
          </div>
          <div className="table-scroll">
            <table className="vl-table pharmacy-table">
              <thead>
                <tr><th>Product</th><th>On hand</th><th>Reorder level</th><th>Store balance</th><th>Suggested</th><th></th></tr>
              </thead>
              <tbody>
                {low.map((row) => (
                  <tr key={row.prod_id}>
                    <td><strong>{row.description}</strong></td>
                    <td style={{ color: row.counter_qty <= 0 ? '#dc2626' : '#b45309', fontWeight: 600 }}>{quantity(row.counter_qty)}</td>
                    <td>{quantity(row.urg_qty)}</td>
                    <td>{row.store_balance === null ? '-' : quantity(row.store_balance)}</td>
                    <td>{quantity(row.suggested)}</td>
                    <td><button type="button" className="secondary-btn" onClick={() => quickAdd(row)} disabled={busy}>Add</button></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>
      )}

      <section className="panel">
        <div className="section-title">
          <div>
            <h2>Sent requisitions</h2>
            <span>Tracked here until the store confirms them in the central stock module</span>
          </div>
        </div>
        <div className="table-scroll">
          <table className="vl-table pharmacy-table">
            <thead>
              <tr><th>No.</th><th>Date</th><th>Lines</th><th>Units</th><th>Comment</th><th>Status</th></tr>
            </thead>
            <tbody>
              {pending.map((row) => (
                <tr key={row.req_number}>
                  <td><strong>{row.req_number}</strong></td>
                  <td>{formatDate(row.date)}</td>
                  <td>{row.line_count}</td>
                  <td>{quantity(row.units)}</td>
                  <td>{row.comment || '-'}</td>
                  <td>
                    {Number(row.confirmed) === 1
                      ? <span className="badge b-available">Confirmed by store</span>
                      : <span className="badge b-waiting">Waiting for store</span>}
                  </td>
                </tr>
              ))}
              {pending.length === 0 && <tr><td colSpan="6" className="empty-state">No requisition sent yet.</td></tr>}
            </tbody>
          </table>
        </div>
      </section>
    </div>
  );
}
