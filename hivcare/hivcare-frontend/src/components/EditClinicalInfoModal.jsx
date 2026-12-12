import React, { useState, useEffect } from 'react';
import { createPortal } from 'react-dom';
import { Pencil, X } from 'lucide-react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';

export default function EditClinicalInfoModal({ client, onClose, onSaved, onNavigate, formulary }) {
  const defaultDsdmGroups = [
    'Stable', 'Unstable', 'New ART / newly initiated', 'PMTCT', 'Adolescent', 'Key Population (KP)', 'Pediatric'
  ];
  const defaultRegimens = [
    'TDF/3TC/DTG', 'ABC/3TC + DTG', 'TDF/3TC/EFV', 'ABC/3TC + EFV', 'AZT/3TC/ATV/r', 'AZT/3TC/LPV/r',
    'AZT/3TC/DTG', 'TDF/3TC/ATV/r', 'TDF/3TC/LPV/r', 'ABC/3TC/ATV/r', 'ABC/3TC/LPV/r', 'TAF/3TC/DTG',
    'DRV/r', 'RAL', 'DTG', 'AZT/3TC', 'ABC/3TC', 'TDF/3TC'
  ];

  let systemSettings = formulary;
  try {
    const stored = localStorage.getItem('medisoft.hiv.systemSettings');
    if (stored) systemSettings = JSON.parse(stored);
  } catch (e) {}

  const activeSystemDsdm = (systemSettings?.dsdmModels || []).filter(m => m.enabled !== false).map(m => m.name).filter(Boolean);
  const dsdmOptions = activeSystemDsdm.length > 0
    ? activeSystemDsdm
    : (systemSettings?.dsdmGroups?.length > 0 ? systemSettings.dsdmGroups : (systemSettings?.defaultDsdmGroups?.length > 0 ? systemSettings.defaultDsdmGroups : defaultDsdmGroups));
  let medicationOptions = [];
  if (systemSettings?.regimens?.length > 0) {
    medicationOptions = systemSettings.regimens.map(r => r.name || r);
  } else {
    medicationOptions = Array.from(new Set([client?.regimen, ...defaultRegimens].filter(Boolean)));
  }

  // TDF (Tenofovir) is contraindicated below 30 kg - TDF options can't be added.
  const tdfLocked = Number.isFinite(parseFloat(client?.weight)) && parseFloat(client.weight) > 0 && parseFloat(client.weight) < 30;
  const isTdf = (m) => /\b(tdf|tenofovir)\b/i.test(String(m || ''));

  const [formData, setFormData] = useState({
    enrollmentDate: '',
    diagnosisDate: '',
    hivPositiveTestDate: '',
    phone: '',
    secondaryPhone: '',
    relativeName: '',
    relativePhone: '',
    dsdmGroup: '',
    regimenLine: '',
    currentMedications: [],
    artStartDate: ''
  });
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState(null);

  useEffect(() => {
    if (client) {
      setFormData({
        enrollmentDate: client.enrollmentDate || '',
        diagnosisDate: client.diagnosisDate || '',
        hivPositiveTestDate: client.hivPositiveTestDate || client.diagnosisDate || '',
        phone: client.phone || '',
        secondaryPhone: client.secondaryPhone || '',
        relativeName: client.relativeName || '',
        relativePhone: client.relativePhone || '',
        dsdmGroup: client.dsdmGroup || '',
        regimenLine: client.regimenLine || '',
        currentMedications: client.currentMedications || [],
        artStartDate: client.artStartDate || ''
      });
    }
  }, [client]);

  const handleChange = (e) => {
    const { name, value } = e.target;
    setFormData(prev => ({ ...prev, [name]: value }));
  };

  const handleMedicationToggle = (med) => {
    setFormData(prev => {
      const current = prev.currentMedications;
      if (current.includes(med)) {
        return { ...prev, currentMedications: current.filter(m => m !== med) };
      } else {
        return { ...prev, currentMedications: [...current, med] };
      }
    });
  };

  const handleSave = async () => {
    setSaving(true);
    setError(null);
    if (tdfLocked && formData.currentMedications.some((m) => isTdf(m) && !(client?.currentMedications || []).includes(m))) {
      setError('TDF/Tenofovir-containing regimens are not allowed when the client weighs less than 30 kg. / Les schémas contenant du TDF sont interdits si le poids est < 30 kg.');
      setSaving(false);
      return;
    }
    const payload = {
      ...client,
      enrollmentDate: formData.enrollmentDate,
      diagnosisDate: formData.diagnosisDate,
      hivPositiveTestDate: formData.hivPositiveTestDate,
      phone: formData.phone,
      secondaryPhone: formData.secondaryPhone,
      relativeName: formData.relativeName,
      relativePhone: formData.relativePhone,
      dsdmGroup: formData.dsdmGroup,
      regimenLine: formData.regimenLine,
      currentMedications: formData.currentMedications,
      artStartDate: formData.artStartDate || client.artStartDate || ''
    };
    try {
      const res = await axiosClient.post('', payload, apiRoute('clients'));
      if (res.ok) {
        if (onSaved) onSaved(res.client);
      } else {
        setError(res.message || 'Failed to save');
      }
    } catch (err) {
      setError(err.message || 'Failed to save');
    } finally {
      setSaving(false);
    }
  };

  /* 12 Dec 2026: Esc closes, as in the other Medisoft popups (not while saving) */
  useEffect(() => {
    const onKey = (e) => { if (e.key === 'Escape' && !saving) onClose(); };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, [saving, onClose]);

  if (!client) return null;

  const clientLabel = [client.fullName || client.clientName || client.name, client.patientId || client.code]
    .filter(Boolean).join(' · #');

  /* 12 Dec 2026: the Medisoft record popup (as the Client profile / Records > Client directory), medium size.
     Rendered into <body> so it opens in front of the Client profile popup it can be opened from. */
  return createPortal(
    <div className="ms-recmodal-overlay ms-recmodal-overlay--top" role="dialog" aria-modal="true" aria-labelledby="msEditClinicalTitle"
         onClick={() => { if (!saving) onClose(); }}>
      <div className="ms-recmodal ms-recmodal--md" onClick={(e) => e.stopPropagation()}>
        <div className="ms-recmodal-bar">
          <Pencil size={16} className="ms-recmodal-icon" aria-hidden="true" />
          <b id="msEditClinicalTitle">Edit Clinical Information{clientLabel ? ` - ${clientLabel}` : ''}</b>
          <span className="ms-recmodal-hint">Esc to close</span>
          <button type="button" className="ms-recmodal-close" onClick={onClose} disabled={saving} aria-label="Close">
            <X size={16} />
          </button>
        </div>

        <div className="ms-recmodal-body ms-recmodal-body--form">
          {error && (
            <div style={{ padding: '12px', background: '#fee2e2', color: '#b91c1c', borderRadius: '6px', marginBottom: '16px', fontSize: '14px' }}>
              <i className="fas fa-exclamation-circle"></i> {error}
            </div>
          )}

          <div style={{ marginBottom: '16px' }}>
            <label style={{ display: 'block', fontSize: '14px', fontWeight: '500', color: '#334155', marginBottom: '6px' }}>Enrollment Date</label>
            <input 
              type="date" 
              className="form-control"
              name="enrollmentDate"
              value={formData.enrollmentDate}
              onChange={handleChange}
            />
          </div>

          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px', marginBottom: '16px' }}>
            <label style={{ fontSize: '14px', fontWeight: '500', color: '#334155' }}>HIV-positive test date
              <input type="date" className="form-control" name="hivPositiveTestDate" value={formData.hivPositiveTestDate} onChange={handleChange} />
            </label>
            <label style={{ fontSize: '14px', fontWeight: '500', color: '#334155' }}>Diagnosis date
              <input type="date" className="form-control" name="diagnosisDate" value={formData.diagnosisDate} onChange={handleChange} />
            </label>
          </div>

          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px', marginBottom: '16px' }}>
            <label style={{ fontSize: '14px', fontWeight: '500', color: '#334155' }}>Primary phone
              <input type="tel" className="form-control" name="phone" value={formData.phone} onChange={handleChange} />
            </label>
            <label style={{ fontSize: '14px', fontWeight: '500', color: '#334155' }}>Other phone
              <input type="tel" className="form-control" name="secondaryPhone" value={formData.secondaryPhone} onChange={handleChange} />
            </label>
          </div>

          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px', marginBottom: '16px' }}>
            <label style={{ fontSize: '14px', fontWeight: '500', color: '#334155' }}>Relative name
              <input type="text" className="form-control" name="relativeName" value={formData.relativeName} onChange={handleChange} />
            </label>
            <label style={{ fontSize: '14px', fontWeight: '500', color: '#334155' }}>Relative phone
              <input type="tel" className="form-control" name="relativePhone" value={formData.relativePhone} onChange={handleChange} />
            </label>
          </div>

          <div style={{ marginBottom: '16px' }}>
            <label style={{ display: 'block', fontSize: '14px', fontWeight: '500', color: '#334155', marginBottom: '6px' }}>DSDM Line (Model/Group)</label>
            <select 
              className="form-control"
              name="dsdmGroup"
              value={formData.dsdmGroup}
              onChange={handleChange}
            >
              <option value="">-- Select --</option>
              {dsdmOptions.map(g => (
                <option key={g} value={g}>{g}</option>
              ))}
            </select>
          </div>

          <div style={{ marginBottom: '16px' }}>
            <label style={{ display: 'block', fontSize: '14px', fontWeight: '500', color: '#334155', marginBottom: '6px' }}>Regimen Line</label>
            <select 
              className="form-control"
              name="regimenLine"
              value={formData.regimenLine}
              onChange={handleChange}
            >
              <option value="">-- Select --</option>
              <option value="First line">First line</option>
              <option value="Second line">Second line</option>
              <option value="Third line">Third line</option>
            </select>
          </div>

          <div style={{ marginBottom: '16px' }}>
            <label style={{ display: 'block', fontSize: '14px', fontWeight: '500', color: '#334155', marginBottom: '6px' }}>Medications</label>
            {tdfLocked && (
              <small style={{ display: 'block', marginBottom: '6px', color: '#b91c1c', fontWeight: 600 }}>
                TDF/Tenofovir not allowed when weight &lt; 30 kg / TDF interdit si poids &lt; 30 kg
              </small>
            )}
            <div style={{ border: '1px solid #e2e8f0', borderRadius: '6px', padding: '12px', maxHeight: '200px', overflowY: 'auto' }}>
              {medicationOptions.map((med, i) => {
                const checked = formData.currentMedications.includes(med);
                const tdfBlocked = tdfLocked && isTdf(med) && !checked;
                return (
                <label key={i} style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '8px', cursor: tdfBlocked ? 'not-allowed' : 'pointer', fontSize: '14px', opacity: tdfBlocked ? 0.45 : 1 }}>
                  <input 
                    type="checkbox" 
                    checked={checked}
                    disabled={tdfBlocked}
                    onChange={() => handleMedicationToggle(med)}
                  />
                  {med}
                </label>
                );
              })}
              {medicationOptions.length === 0 && (
                <div style={{ fontSize: '14px', color: '#64748b' }}>No medications found.</div>
              )}
            </div>
          </div>

          {formData.currentMedications.length > 0 && (
            <div style={{ marginBottom: '16px', background: '#f0fdf4', border: '1px solid #bbf7d0', borderRadius: '8px', padding: '14px' }}>
              <label style={{ display: 'block', fontSize: '14px', fontWeight: '600', color: '#166534', marginBottom: '6px' }}>
                <i className="fas fa-calendar-alt" style={{ marginRight: '6px' }}></i>
                Medication start date (ART Start Date)
              </label>
              <input
                type="date"
                className="form-control"
                name="artStartDate"
                value={formData.artStartDate}
                onChange={handleChange}
                style={{ maxWidth: '220px' }}
              />
              <small style={{ display: 'block', marginTop: '6px', color: '#166534', fontSize: '12px' }}>
                This will be saved as the client's ART start date.
              </small>
            </div>
          )}
        </div>

        <div className="ms-recmodal-foot">
          {String(client.status || '').toLowerCase() !== 'exited' && String(client.status || '').toLowerCase() !== 'dead' && (
            <button type="button" className="ms-btn ms-btn-danger-outline ms-recmodal-foot-left" onClick={() => { onClose(); onNavigate?.('exit', { prefillClientId: client.id }); }} disabled={saving}>
              Exit from Care
            </button>
          )}
          <button 
            type="button"
            className="ms-btn ms-btn-secondary" 
            onClick={onClose}
            disabled={saving}
          >
            Cancel
          </button>
          <button 
            type="button"
            className="ms-btn ms-btn-primary" 
            onClick={handleSave}
            disabled={saving}
            style={{ minWidth: '120px' }}
          >
            {saving ? 'Saving...' : 'Save Changes'}
          </button>
        </div>
        
      </div>
    </div>,
    document.body
  );
}
