import { useState, useEffect } from 'react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';
import { useI18n } from '../i18n/I18nProvider.jsx';
import ClientSearchInput from '../components/ClientSearchInput.jsx';

export default function ExitCare({ clients = [], onSaved, onNavigate, prefillClientId }) {
  const { t } = useI18n();
  const [form, setForm] = useState({
    clientId: prefillClientId || '',
    date: new Date().toISOString().split('T')[0],
    exitReason: '',
    transferFacility: '',
    notes: ''
  });
  const [isSubmitting, setIsSubmitting] = useState(false);

  useEffect(() => {
    if (prefillClientId) {
      setForm(f => ({ ...f, clientId: prefillClientId }));
    }
  }, [prefillClientId]);

  const updateField = (name, value) => setForm(f => ({ ...f, [name]: value }));

  async function submit(event) {
    event.preventDefault();
    if (!form.clientId) return alert('Please select a client');
    if (!form.exitReason) return alert('Please select an exit reason');

    setIsSubmitting(true);
    try {
      await axiosClient.post('', form, apiRoute('exits'));
      onSaved?.();
      onNavigate('client-profile', { clientId: form.clientId, toast: 'Client successfully exited from care' });
    } catch (err) {
      alert('Error saving exit: ' + err.message);
    } finally {
      setIsSubmitting(false);
    }
  }

  const selectedClient = clients.find(c => c.id === form.clientId);

  return (
    <div style={{ maxWidth: '800px', margin: '0 auto', padding: '20px' }}>
      <div style={{ display: 'flex', alignItems: 'center', gap: '12px', marginBottom: '24px' }}>
        <button 
          type="button" 
          onClick={() => form.clientId ? onNavigate('client-profile', { clientId: form.clientId }) : onNavigate('clients')}
          style={{ background: 'transparent', border: 'none', color: '#94a3b8', cursor: 'pointer', fontSize: '1.2rem' }}
        >
          <i className="fas fa-arrow-left"></i>
        </button>
        <h2 style={{ margin: 0, fontSize: '1.8rem', color: '#f8fafc', display: 'flex', alignItems: 'center', gap: '10px' }}>
          <i className="fas fa-sign-out-alt" style={{ color: '#ef4444' }}></i> Exit from Care
        </h2>
      </div>

      <form className="panel form-grid" onSubmit={submit} style={{ padding: '30px' }}>
        <div className="form-subsection span-3">Client Exit Form</div>
        
        <label className="span-3">Client
          {prefillClientId ? (
            <input 
               disabled 
               value={selectedClient ? `${selectedClient.fullName} (${selectedClient.nationalId || selectedClient.identifier})` : 'Loading...'} 
               style={{ background: '#1e293b', cursor: 'not-allowed' }} 
            />
          ) : (
            <ClientSearchInput 
               clients={clients} 
               value={form.clientId} 
               onChange={(val) => updateField('clientId', val)} 
            />
          )}
        </label>

        {selectedClient && (
          <div className="span-3" style={{ background: '#0f172a', padding: '15px', borderRadius: '8px', marginBottom: '15px', borderLeft: '4px solid #3b82f6' }}>
            <div style={{ fontWeight: '600', color: '#e2e8f0', marginBottom: '5px' }}>{selectedClient.fullName}</div>
            <div style={{ fontSize: '0.9rem', color: '#94a3b8', display: 'flex', gap: '15px' }}>
              <span><i className="fas fa-id-card"></i> {selectedClient.identifier || 'N/A'}</span>
              <span><i className="fas fa-phone"></i> {selectedClient.phone || 'N/A'}</span>
              <span><i className="fas fa-map-marker-alt"></i> {selectedClient.district}, {selectedClient.sector}</span>
            </div>
          </div>
        )}

        <label>Exit Date
          <input 
            name="date" 
            type="date" 
            required 
            value={form.date} 
            onChange={(e) => updateField('date', e.target.value)} 
          />
        </label>

        <label className="span-2">Exit Reason
          <select 
            name="exitReason" 
            required 
            value={form.exitReason} 
            onChange={(e) => updateField('exitReason', e.target.value)}
          >
            <option value="">-- Select Reason --</option>
            <option value="Transfer out">Transferred out (Transfert sortant)</option>
            <option value="Lost to follow-up">Lost to follow-up (Perdu de vue)</option>
            <option value="Died">Died (Décédé)</option>
            <option value="Stopped Treatment">Stopped Treatment (Arrêt du traitement)</option>
            <option value="Other">Other</option>
          </select>
        </label>

        {form.exitReason === 'Transfer out' && (
          <label className="span-3">Receiving Facility
            <input 
              name="transferFacility" 
              required 
              placeholder="Enter the name of the facility"
              value={form.transferFacility} 
              onChange={(e) => updateField('transferFacility', e.target.value)} 
            />
          </label>
        )}

        <label className="span-3">Notes / Comments
          <textarea 
            name="notes" 
            rows="4" 
            placeholder="Add any additional context or notes here..."
            value={form.notes} 
            onChange={(e) => updateField('notes', e.target.value)} 
          />
        </label>

        <div className="span-3" style={{ display: 'flex', gap: '15px', marginTop: '20px' }}>
          <button 
            type="button" 
            onClick={() => form.clientId ? onNavigate('client-profile', { clientId: form.clientId }) : onNavigate('clients')}
            style={{ padding: '12px 20px', background: '#334155', color: '#f8fafc', border: 'none', borderRadius: '8px', cursor: 'pointer', flex: 1, fontWeight: '600' }}
          >
            Cancel
          </button>
          <button 
            type="submit" 
            disabled={isSubmitting}
            style={{ padding: '12px 20px', background: '#ef4444', color: '#fff', border: 'none', borderRadius: '8px', cursor: isSubmitting ? 'wait' : 'pointer', flex: 2, fontWeight: '600', display: 'flex', justifyContent: 'center', alignItems: 'center', gap: '8px' }}
          >
            {isSubmitting ? <i className="fas fa-circle-notch fa-spin"></i> : <i className="fas fa-sign-out-alt"></i>}
            Confirm Exit from Care
          </button>
        </div>
      </form>
    </div>
  );
}
