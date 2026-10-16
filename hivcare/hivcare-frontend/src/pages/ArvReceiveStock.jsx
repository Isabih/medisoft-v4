import { useMemo, useState } from 'react';
import { RefreshCcw, Save } from 'lucide-react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';
import { ART_REGIMEN_OPTIONS } from '../workflows/medisoftWorkflows.js';
import { downloadCSV, formatDate, quantity, today, usePharmacyData } from './arvPharmacyShared.js';

const unitOptions = ['tablets', 'packs', 'bottles', 'ml', 'units'];
const drugOptions = Array.from(new Set([...ART_REGIMEN_OPTIONS, 'Cotrimoxazole', 'NVP prophylaxis']));

const initialForm = {
  drug: '',
  batchNumber: '',
  expiryDate: '',
  minimumStock: '',
  source: '',
  quantity: '',
  unit: 'tablets',
  receivedDate: today,
  receivedBy: '',
  notes: ''
};

function validate(form) {
  const errors = {};
  if (!form.drug) errors.drug = 'Drug is required.';
  if (!form.batchNumber) errors.batchNumber = 'Batch number is required.';
  if (!form.expiryDate) errors.expiryDate = 'Expiry date is required.';
  else if (form.expiryDate <= today) errors.expiryDate = 'Expiry must be in the future.';
  if (!form.minimumStock || Number(form.minimumStock) <= 0) errors.minimumStock = 'Minimum stock must be positive.';
  if (!form.source) errors.source = 'Source is required.';
  if (!form.quantity || Number(form.quantity) <= 0) errors.quantity = 'Quantity must be positive.';
  return errors;
}

export default function ArvReceiveStock({ onSaved }) {
  const [form, setForm] = useState(initialForm);
  const [errors, setErrors] = useState({});
  const [message, setMessage] = useState('');
  const [fail, setFail] = useState('');
  const { pharmacy, loading, error, reload } = usePharmacyData();

  const receipts = useMemo(() => [...(pharmacy.receipts || [])].sort((a, b) => {
    const left = b.receivedDate || b.createdAt || '';
    const right = a.receivedDate || a.createdAt || '';
    return left.localeCompare(right);
  }), [pharmacy.receipts]);

  function updateForm(key, value) {
    setForm((current) => ({ ...current, [key]: value }));
    setErrors((current) => ({ ...current, [key]: undefined }));
    setMessage('');
    setFail('');
  }

  async function submit(event) {
    event.preventDefault();
    const nextErrors = validate(form);
    setErrors(nextErrors);
    setMessage('');
    setFail('');
    if (Object.keys(nextErrors).length > 0) {
      setFail('Please fix the highlighted fields.');
      return;
    }

    try {
      const response = await axiosClient.post('', form, apiRoute('arv-stock-receipts'));
      setMessage(response.message || 'ARV stock received.');
      setForm({ ...initialForm, receivedBy: form.receivedBy });
      await reload();
      await onSaved?.();
    } catch (err) {
      setFail(err.message || 'Failed to receive stock.');
    }
  }

  function exportCSV() {
    downloadCSV('arv_stock_receipts.csv', [
      { header: 'Date', value: 'receivedDate' },
      { header: 'Drug', value: 'drug' },
      { header: 'Batch', value: 'batchNumber' },
      { header: 'Expiry', value: 'expiryDate' },
      { header: 'Minimum Stock', value: 'minimumStock' },
      { header: 'Quantity', value: 'quantity' },
      { header: 'Unit', value: 'unit' },
      { header: 'Source', value: 'source' },
      { header: 'Received By', value: 'receivedBy' },
      { header: 'Notes', value: 'notes' }
    ], receipts);
  }

  return (
    <div className="arv-pharmacy">
      <form className="panel form-grid" onSubmit={submit} noValidate>
        <div className="section-title span-2">
          <div>
            <h2>Receive ARV Stock</h2>
            <span>Batch, expiry, minimum stock, source and quantity</span>
          </div>
        </div>

        {message && <div className="success span-2">{message}</div>}
        {(fail || error) && <div className="alert span-2">{fail || error}</div>}

        <label>Drug
          <select value={form.drug} onChange={(event) => updateForm('drug', event.target.value)} required>
            <option value="">Select drug</option>
            {drugOptions.map((drug) => <option key={drug} value={drug}>{drug}</option>)}
          </select>
          {errors.drug && <small className="field-error">{errors.drug}</small>}
        </label>
        <label>Batch Number
          <input value={form.batchNumber} onChange={(event) => updateForm('batchNumber', event.target.value)} required />
          {errors.batchNumber && <small className="field-error">{errors.batchNumber}</small>}
        </label>
        <label>Expiry Date
          <input type="date" value={form.expiryDate} onChange={(event) => updateForm('expiryDate', event.target.value)} required />
          {errors.expiryDate && <small className="field-error">{errors.expiryDate}</small>}
        </label>
        <label>Minimum Stock
          <input type="number" min="1" value={form.minimumStock} onChange={(event) => updateForm('minimumStock', event.target.value)} required />
          {errors.minimumStock && <small className="field-error">{errors.minimumStock}</small>}
        </label>
        <label>Quantity
          <input type="number" min="1" value={form.quantity} onChange={(event) => updateForm('quantity', event.target.value)} required />
          {errors.quantity && <small className="field-error">{errors.quantity}</small>}
        </label>
        <label>Unit
          <select value={form.unit} onChange={(event) => updateForm('unit', event.target.value)}>
            {unitOptions.map((unit) => <option key={unit} value={unit}>{unit}</option>)}
          </select>
        </label>
        <label>Source
          <input value={form.source} onChange={(event) => updateForm('source', event.target.value)} required />
          {errors.source && <small className="field-error">{errors.source}</small>}
        </label>
        <label>Received Date
          <input type="date" value={form.receivedDate} onChange={(event) => updateForm('receivedDate', event.target.value)} />
        </label>
        <label>Received By
          <input value={form.receivedBy} onChange={(event) => updateForm('receivedBy', event.target.value)} />
        </label>
        <label className="span-2">Notes
          <textarea rows="3" value={form.notes} onChange={(event) => updateForm('notes', event.target.value)} />
        </label>
        <div className="form-actions span-2">
          <button type="submit"><Save size={16} />Receive Stock</button>
        </div>
      </form>

      <section className="panel">
        <div className="section-title">
          <div>
            <h2>Received Batches</h2>
            <span>{loading ? 'Loading receipts...' : `${receipts.length} receipts`}</span>
          </div>
          <div className="button-row">
            <button type="button" className="secondary-btn" onClick={reload}><RefreshCcw size={16} />Refresh</button>
            <button type="button" onClick={exportCSV}>Export CSV</button>
          </div>
        </div>
        <div className="table-scroll">
          <table>
            <thead>
              <tr>
                <th>Date</th>
                <th>Drug</th>
                <th>Batch</th>
                <th>Expiry</th>
                <th>Min Stock</th>
                <th>Quantity</th>
                <th>Source</th>
                <th>Received By</th>
              </tr>
            </thead>
            <tbody>
              {receipts.map((receipt) => (
                <tr key={receipt.id || `${receipt.drug}-${receipt.batchNumber}`}>
                  <td>{formatDate(receipt.receivedDate)}</td>
                  <td><strong>{receipt.drug}</strong><small>{receipt.unit || 'units'}</small></td>
                  <td>{receipt.batchNumber}</td>
                  <td>{formatDate(receipt.expiryDate)}</td>
                  <td>{quantity(receipt.minimumStock)}</td>
                  <td>{quantity(receipt.quantity)}</td>
                  <td>{receipt.source || '-'}</td>
                  <td>{receipt.receivedBy || '-'}</td>
                </tr>
              ))}
              {!loading && receipts.length === 0 && (
                <tr><td colSpan="8" className="empty-state">No ARV stock receipts yet.</td></tr>
              )}
            </tbody>
          </table>
        </div>
      </section>
    </div>
  );
}
