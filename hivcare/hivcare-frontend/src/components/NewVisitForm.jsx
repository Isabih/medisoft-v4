import React, { useState } from 'react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';
import { X, Save, Activity, Calendar } from 'lucide-react';

export default function NewVisitForm({ clientId, onClose, onSaved }) {
  const [formData, setFormData] = useState({
    clientId,
    date: new Date().toISOString().split('T')[0],
    weight: '',
    height: '',
    adherence: '',
    sideEffects: '',
    clinicalNotes: ''
  });
  const [isSaving, setIsSaving] = useState(false);
  const [error, setError] = useState('');

  const bmi = (formData.weight && formData.height) 
    ? (parseFloat(formData.weight) / Math.pow(parseFloat(formData.height)/100, 2)).toFixed(1)
    : '';

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');
    setIsSaving(true);
    try {
      await axiosClient.post('', { ...formData, bmi }, apiRoute('consultations'));
      onSaved();
      onClose();
    } catch (err) {
      setError(err.message || 'Failed to save visit.');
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
            <Activity size={20} color="#0284c7" />
            Log Clinical Visit
          </h2>
          <button onClick={onClose} style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#64748b' }}>
            <X size={20} />
          </button>
        </div>

        {/* Body */}
        <div style={{ padding: '24px', overflowY: 'auto' }}>
          {error && <div style={{ background: '#fef2f2', color: '#ef4444', padding: '12px', borderRadius: '8px', marginBottom: '16px', fontSize: '14px' }}>{error}</div>}
          
          <form id="new-visit-form" onSubmit={handleSubmit} style={{ display: 'grid', gap: '16px' }}>
            <div>
              <label style={{ display: 'block', marginBottom: '6px', fontSize: '13px', fontWeight: '600', color: '#334155' }}>Visit Date</label>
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

            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px' }}>
              <div>
                <label style={{ display: 'block', marginBottom: '6px', fontSize: '13px', fontWeight: '600', color: '#334155' }}>Weight (kg)</label>
                <input 
                  type="number" step="0.1"
                  value={formData.weight} 
                  onChange={e => setFormData({ ...formData, weight: e.target.value })}
                  style={{ width: '100%', padding: '10px 12px', border: '1px solid #cbd5e1', borderRadius: '8px', boxSizing: 'border-box' }} 
                />
              </div>
              <div>
                <label style={{ display: 'block', marginBottom: '6px', fontSize: '13px', fontWeight: '600', color: '#334155' }}>Height (cm)</label>
                <input 
                  type="number" step="0.1"
                  value={formData.height} 
                  onChange={e => setFormData({ ...formData, height: e.target.value })}
                  style={{ width: '100%', padding: '10px 12px', border: '1px solid #cbd5e1', borderRadius: '8px', boxSizing: 'border-box' }} 
                />
              </div>
            </div>

            {bmi && (
              <div style={{ fontSize: '13px', color: '#059669', fontWeight: '600', background: '#d1fae5', padding: '8px 12px', borderRadius: '6px', display: 'inline-block' }}>
                Calculated BMI: {bmi}
              </div>
            )}

            <div>
              <label style={{ display: 'block', marginBottom: '6px', fontSize: '13px', fontWeight: '600', color: '#334155' }}>Adherence</label>
              <select 
                value={formData.adherence} 
                onChange={e => setFormData({ ...formData, adherence: e.target.value })}
                style={{ width: '100%', padding: '10px 12px', border: '1px solid #cbd5e1', borderRadius: '8px', boxSizing: 'border-box' }}
              >
                <option value="">Select...</option>
                <option value="Good">Good</option>
                <option value="Fair">Fair</option>
                <option value="Poor">Poor</option>
              </select>
            </div>

            <div>
              <label style={{ display: 'block', marginBottom: '6px', fontSize: '13px', fontWeight: '600', color: '#334155' }}>Side Effects</label>
              <input 
                type="text" 
                value={formData.sideEffects} 
                onChange={e => setFormData({ ...formData, sideEffects: e.target.value })}
                placeholder="None or list effects"
                style={{ width: '100%', padding: '10px 12px', border: '1px solid #cbd5e1', borderRadius: '8px', boxSizing: 'border-box' }} 
              />
            </div>

            <div>
              <label style={{ display: 'block', marginBottom: '6px', fontSize: '13px', fontWeight: '600', color: '#334155' }}>Clinical Notes</label>
              <textarea 
                rows="3"
                value={formData.clinicalNotes} 
                onChange={e => setFormData({ ...formData, clinicalNotes: e.target.value })}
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
            type="submit" form="new-visit-form" disabled={isSaving}
            style={{ 
              padding: '10px 16px', border: 'none', background: '#0284c7', borderRadius: '8px', 
              fontWeight: '600', color: '#fff', cursor: 'pointer', display: 'flex', alignItems: 'center', gap: '8px' 
            }}
          >
            <Save size={18} />
            {isSaving ? 'Saving...' : 'Save Visit'}
          </button>
        </div>
      </div>
    </div>
  );
}

