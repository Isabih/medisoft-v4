import React, { useState } from 'react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';

export default function ResumeToCareModal({ client, onClose, onSaved }) {
  const [returnDate, setReturnDate] = useState(new Date().toISOString().slice(0,10));
  const [reason, setReason] = useState('Traced by Peer Educator');
  const [clinicalNotes, setClinicalNotes] = useState('');
  const [actionPlan, setActionPlan] = useState('Restart ART');
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');

  const handleSave = async (e) => {
    e.preventDefault();
    setSaving(true);
    setError('');
    
    const updatedNotes = `[RESUMED TO CARE on ${returnDate}]\nReason: ${reason}\nPlan: ${actionPlan}\nNotes: ${clinicalNotes}\n\n${client.notes || ''}`;
    
    try {
      await axiosClient.post('', {
        id: client.id,
        status: 'Active',
        statusLabel: 'Active',
        notes: updatedNotes.trim()
      }, apiRoute('clients'));
      
      onSaved();
    } catch (err) {
      setError(err.message || 'Failed to resume client to care');
      setSaving(false);
    }
  };

  return (
    <div style={{ position: 'fixed', top: 0, left: 0, right: 0, bottom: 0, backgroundColor: 'rgba(0,0,0,0.5)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 1000 }}>
      <div style={{ background: '#fff', borderRadius: '8px', width: '500px', maxWidth: '90%', padding: '24px', boxShadow: '0 4px 6px rgba(0,0,0,0.1)' }}>
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '16px', borderBottom: '1px solid #e2e8f0', paddingBottom: '12px' }}>
          <h3 style={{ margin: 0, fontSize: '18px', color: '#0f172a' }}>Resume Client to Care</h3>
          <button onClick={onClose} style={{ background: 'none', border: 'none', fontSize: '20px', cursor: 'pointer', color: '#64748b' }}>&times;</button>
        </div>
        
        {error && <div style={{ padding: '10px', background: '#fef2f2', color: '#dc2626', borderRadius: '6px', marginBottom: '16px', fontSize: '14px' }}>{error}</div>}
        
        <div style={{ marginBottom: '16px', padding: '12px', background: '#f8fafc', borderRadius: '6px', fontSize: '14px' }}>
          <strong>{client.fullName}</strong> ({client.patientId || client.code})<br/>
          Current Status: <span style={{ color: '#dc2626', fontWeight: '600' }}>{client.status || 'Exited'}</span>
        </div>
        
        <form onSubmit={handleSave} style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
          <label style={{ display: 'flex', flexDirection: 'column', gap: '4px', fontSize: '14px', fontWeight: '500', color: '#6B7280' }}>
            Date of Return to Care (RTC)
            <input 
              type="date" 
              value={returnDate} 
              onChange={e => setReturnDate(e.target.value)} 
              required
              style={{ padding: '8px 12px', border: '1px solid #cbd5e1', borderRadius: '6px' }}
            />
          </label>
          
          <label style={{ display: 'flex', flexDirection: 'column', gap: '4px', fontSize: '14px', fontWeight: '500', color: '#6B7280' }}>
            Point of Entry / Reason for Return
            <select 
              value={reason} 
              onChange={e => setReason(e.target.value)}
              style={{ padding: '8px 12px', border: '1px solid #cbd5e1', borderRadius: '6px' }}
            >
              <option>Traced by Peer Educator / CHW</option>
              <option>Self-returned</option>
              <option>Transferred from another facility</option>
              <option>Other</option>
            </select>
          </label>
          
          <label style={{ display: 'flex', flexDirection: 'column', gap: '4px', fontSize: '14px', fontWeight: '500', color: '#6B7280' }}>
            Clinical Action Plan (MoH/RBC Guidelines)
            <select 
              value={actionPlan} 
              onChange={e => setActionPlan(e.target.value)}
              style={{ padding: '8px 12px', border: '1px solid #cbd5e1', borderRadius: '6px' }}
            >
              <option>Restart current ART regimen</option>
              <option>Substitute / Change ART regimen</option>
              <option>Request Viral Load / CD4 testing</option>
              <option>Treat opportunistic infections first</option>
            </select>
          </label>
          
          <label style={{ display: 'flex', flexDirection: 'column', gap: '4px', fontSize: '14px', fontWeight: '500', color: '#6B7280' }}>
            Clinical Notes & Assessment
            <textarea 
              rows="3" 
              value={clinicalNotes} 
              onChange={e => setClinicalNotes(e.target.value)}
              placeholder="e.g., Patient asymptomatic, adherence counseling provided..."
              style={{ padding: '8px 12px', border: '1px solid #cbd5e1', borderRadius: '6px', resize: 'vertical' }}
            ></textarea>
          </label>
          
          <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '12px', marginTop: '16px' }}>
            <button type="button" onClick={onClose} disabled={saving} style={{ padding: '8px 16px', background: '#f1f5f9', color: '#6B7280', border: 'none', borderRadius: '6px', cursor: 'pointer', fontWeight: '500' }}>Cancel</button>
            <button type="submit" disabled={saving} style={{ padding: '8px 16px', background: '#2563eb', color: '#fff', border: 'none', borderRadius: '6px', cursor: 'pointer', fontWeight: '500' }}>
              {saving ? 'Saving...' : 'Confirm Resume to Care'}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
}

