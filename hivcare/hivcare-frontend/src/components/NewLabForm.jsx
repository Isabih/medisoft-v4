import React, { useState } from 'react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';
import { X, Save, FlaskConical, Calendar } from 'lucide-react';

export default function NewLabForm({ clientId, onClose, onSaved }) {
  const [formData, setFormData] = useState({
    clientId,
    date: new Date().toISOString().split('T')[0],
    testName: '',
    result: '',
    notes: ''
  });
  const [isSaving, setIsSaving] = useState(false);
  const [error, setError] = useState('');

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');
    
    if (!formData.testName) {
      setError('Please select a test name.');
      return;
    }

    setIsSaving(true);
    try {
      // Depending on if it's VL or generic lab, we use different endpoints
      if (formData.testName === 'Viral Load') {
        await axiosClient.post('', {
          clientId,
          date: formData.date,
          result: formData.result,
          vlCategory: 'Routine',
          notes: formData.notes
        }, apiRoute('viral-loads'));
      } else {
        // Send a request and update immediately
        const labReq = await axiosClient.post('', {
          clientId,
          date: formData.date,
          labTests: [formData.testName],
          notes: formData.notes,
          labStatus: 'Released'
        }, apiRoute('labs'));

        if (labReq.ok && labReq.lab) {
          // Immediately update with the result
          await axiosClient.post('', {
            id: labReq.lab.id,
            resultDate: formData.date,
            stage: 'Released',
            notes: formData.notes + ' | Result: ' + formData.result
          }, apiRoute('labs/update'));
        }
      }

      onSaved();
      onClose();
    } catch (err) {
      setError(err.message || 'Failed to save lab result.');
      setIsSaving(false);
    }
  };

  return (
    <div style={{
      position: 'fixed', top: 0, left: 0, right: 0, bottom: 0,
      background: 'rgba(15, 23, 42, 0.75)', backdropFilter: 'blur(4px)',
      display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 9999
    }}>
      <div style={{
        background: '#fff', borderRadius: '16px', width: '100%', maxWidth: '500px',
        boxShadow: '0 25px 50px -12px rgba(0,0,0,0.25)', overflow: 'hidden',
        display: 'flex', flexDirection: 'column', maxHeight: '90vh'
      }}>
        {/* Header */}
        <div style={{
          padding: '20px 24px', borderBottom: '1px solid #e2e8f0', background: '#f8fafc',
          display: 'flex', justifyContent: 'space-between', alignItems: 'center'
        }}>
          <h2 style={{ margin: 0, fontSize: '18px', fontWeight: '700', color: '#0f172a', display: 'flex', alignItems: 'center', gap: '8px' }}>
            <FlaskConical size={20} color="#7c3aed" />
            Log Lab Result
          </h2>
          <button onClick={onClose} style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#64748b' }}>
            <X size={20} />
          </button>
        </div>

        {/* Body */}
        <div style={{ padding: '24px', overflowY: 'auto' }}>
          {error && <div style={{ background: '#fef2f2', color: '#ef4444', padding: '12px', borderRadius: '8px', marginBottom: '16px', fontSize: '14px' }}>{error}</div>}
          
          <form id="new-lab-form" onSubmit={handleSubmit} style={{ display: 'grid', gap: '16px' }}>
            <div>
              <label style={{ display: 'block', marginBottom: '6px', fontSize: '13px', fontWeight: '600', color: '#334155' }}>Lab Date</label>
              <div style={{ position: 'relative' }}>
                <Calendar size={16} style={{ position: 'absolute', left: '12px', top: '50%', transform: 'translateY(-50%)', color: '#94a3b8' }} />
                <input 
                  type="date" required
                  value={formData.date} 
                  onChange={e => setFormData({ ...formData, date: e.target.value })}
                  style={{ width: '100%', padding: '10px 12px 10px 36px', border: '1px solid #cbd5e1', borderRadius: '8px', boxSizing: 'border-box' }} 
                />
              </div>
            </div>

            <div>
              <label style={{ display: 'block', marginBottom: '6px', fontSize: '13px', fontWeight: '600', color: '#334155' }}>Test Name</label>
              <select 
                required
                value={formData.testName} 
                onChange={e => setFormData({ ...formData, testName: e.target.value })}
                style={{ width: '100%', padding: '10px 12px', border: '1px solid #cbd5e1', borderRadius: '8px', boxSizing: 'border-box' }}
              >
                <option value="">Select Test...</option>
                <option value="Viral Load">Viral Load</option>
                <option value="CD4 Count">CD4 Count</option>
                <option value="Hematology (CBC)">Hematology (CBC)</option>
                <option value="Creatinine">Creatinine</option>
                <option value="ALT / AST">ALT / AST</option>
                <option value="TB-LAM">TB-LAM</option>
                <option value="CrAg">CrAg (Cryptococcal Antigen)</option>
              </select>
            </div>

            <div>
              <label style={{ display: 'block', marginBottom: '6px', fontSize: '13px', fontWeight: '600', color: '#334155' }}>Result</label>
              <input 
                type="text" required
                value={formData.result} 
                onChange={e => setFormData({ ...formData, result: e.target.value })}
                placeholder={formData.testName === 'Viral Load' ? "e.g. 50 (copies/mL) or 'Target Not Detected'" : "Enter result value"}
                style={{ width: '100%', padding: '10px 12px', border: '1px solid #cbd5e1', borderRadius: '8px', boxSizing: 'border-box' }} 
              />
            </div>

            <div>
              <label style={{ display: 'block', marginBottom: '6px', fontSize: '13px', fontWeight: '600', color: '#334155' }}>Clinical Notes</label>
              <textarea 
                rows="3"
                value={formData.notes} 
                onChange={e => setFormData({ ...formData, notes: e.target.value })}
                style={{ width: '100%', padding: '10px 12px', border: '1px solid #cbd5e1', borderRadius: '8px', boxSizing: 'border-box', resize: 'vertical' }} 
              />
            </div>
          </form>
        </div>

        {/* Footer */}
        <div style={{
          padding: '16px 24px', borderTop: '1px solid #e2e8f0', background: '#f8fafc',
          display: 'flex', justifyContent: 'flex-end', gap: '12px'
        }}>
          <button 
            type="button" onClick={onClose} disabled={isSaving}
            style={{ padding: '10px 16px', border: '1px solid #cbd5e1', background: '#fff', borderRadius: '8px', fontWeight: '600', cursor: 'pointer', color: '#6B7280' }}
          >
            Cancel
          </button>
          <button 
            type="submit" form="new-lab-form" disabled={isSaving}
            style={{ 
              padding: '10px 16px', border: 'none', background: '#7c3aed', borderRadius: '8px', 
              fontWeight: '600', color: '#fff', cursor: 'pointer', display: 'flex', alignItems: 'center', gap: '8px' 
            }}
          >
            <Save size={18} />
            {isSaving ? 'Saving...' : 'Save Result'}
          </button>
        </div>
      </div>
    </div>
  );
}

