import { useEffect, useMemo, useRef, useState } from 'react';
import InvestigationHeiForm from '../components/InvestigationHeiForm.jsx';
import {
  Plus,
  Save,
  Trash2,
  ClipboardList,
  Search,
  Zap,
  Users,
  Activity,
  HeartPulse,
  RefreshCcw,
  TrendingDown,
  FileBarChart,
  LogOut,
  Sparkles,
  Heart,
  Shield,
  Eye,
  AlertTriangle,
  CheckCircle2,
  X,
  FlaskConical
} from 'lucide-react';
import Swal from 'sweetalert2';
import axiosClient, { apiRoute } from '../api/axiosClient.js';
import { workflowDefinitions } from '../workflows/medisoftWorkflows.js';
import ClinicalHistoryModal from '../components/ClinicalHistoryModal.jsx';
import ClientSearchInput from '../components/ClientSearchInput.jsx';
import AddressSelects from '../components/AddressSelects.jsx';
import { assessVital, VITAL_KEYS } from '../utils/vitals.js';
import PhysicalExamForm from '../components/PhysicalExamForm.jsx';
import OutcomeLabTests from '../components/OutcomeLabTests.jsx';
import ArtLabPanel from '../components/ArtLabPanel.jsx';
import WaitingQueuePanel from '../components/WaitingQueuePanel.jsx';

function today() {
  return new Date().toISOString().slice(0, 10);
}

function clone(value) {
  return JSON.parse(JSON.stringify(value));
}

function emptyValue(field) {
  if (field.type === 'number') return '';
  return field.defaultValue || '';
}

function buildInitialData(definition) {
  const data = {
    clientId: '',
    recordDate: today(),
    status: 'Draft'
  };

  definition.tabs.forEach((tab) => {
    (tab.fields || []).forEach((field) => {
      data[field.key] = emptyValue(field);
    });
    (tab.tables || []).forEach((table) => {
      data[table.key] = clone(table.seeds || []);
    });
  });

  return data;
}

function recordSummary(definition, data) {
  const values = (definition.summaryFields || [])
    .map((key) => data[key])
    .filter(Boolean);
  return values.length ? values.join(' | ') : definition.title;
}

function clientLabel(client) {
  if (!client) return '';
  return `${client.fullName || 'Unnamed client'} - ${client.patientId || client.code || client.id}`;
}

function normalizeIdentifier(value) {
  return String(value || '').toLowerCase().replace(/[^a-z0-9]/g, '');
}

// TDF (Tenofovir) is contraindicated below 30 kg body weight.
function isTdfRegimen(value) {
  return /\b(tdf|tenofovir)\b/i.test(String(value || ''));
}

function FieldInput({ field, value, onChange, onAction, tdfLocked }) {
  if (field.type === 'button') {
    return (
      <button type="button" className="secondary-btn" onClick={() => onAction?.(field)}>
        {field.label}
      </button>
    );
  }

  if (field.type === 'textarea') {
    return (
      <textarea
        rows={3}
        value={value || ''}
        readOnly={field.readOnly}
        onChange={(event) => onChange(event.target.value)}
      />
    );
  }

  if (field.type === 'select') {
    let options = field.options || [];
    if (field.key === 'dsdmGroup' || field.key === 'dsdModel') {
      try {
        const localSettings = JSON.parse(localStorage.getItem('medisoft.hiv.systemSettings') || '{}');
        const adminOptions = (localSettings.dsdmModels || []).filter(m => m.enabled !== false).map(m => m.name).filter(Boolean);
        if (adminOptions.length > 0) options = adminOptions;
      } catch (e) {}
    } else if (field.options === 'DYNAMIC:LAB_CATALOG') {
      try {
        const localSettings = JSON.parse(localStorage.getItem('medisoft.hiv.systemSettings') || '{}');
        if (localSettings.labTests) {
          options = localSettings.labTests.filter(m => m.enabled !== false).map(m => m.name);
        }
      } catch (e) {}
    }
    const tdfBlocked = tdfLocked && field.key === 'regimen';
    if (tdfBlocked) options = (options || []).filter((o) => !isTdfRegimen(o));

    return (
      <>
        <select value={value || ''} disabled={field.readOnly} onChange={(event) => onChange(event.target.value)}>
          <option value="">Select</option>
          {options.map((option) => (
            <option key={option} value={option}>{option}</option>
          ))}
        </select>
        {tdfBlocked && (
          <small style={{ display: 'block', marginTop: '4px', color: '#b91c1c', fontWeight: 600 }}>
            TDF/Tenofovir not allowed when weight &lt; 30 kg / TDF interdit si poids &lt; 30 kg
          </small>
        )}
      </>
    );
  }

  if (field.type === 'multiselect') {
    const options = field.options || [];
    const selectedValues = Array.isArray(value) ? value : (value ? value.split(', ') : []);
    
    return (
      <div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px' }}>
        {options.map((option) => (
          <label key={option} style={{ display: 'flex', alignItems: 'center', gap: '4px', fontSize: '14px' }}>
            <input
              type="checkbox"
              checked={selectedValues.includes(option)}
              disabled={field.readOnly}
              onChange={(event) => {
                const newValues = event.target.checked
                  ? [...selectedValues, option]
                  : selectedValues.filter(v => v !== option);
                onChange(newValues.join(', '));
              }}
            />
            <span>{option}</span>
          </label>
        ))}
      </div>
    );
  }

  return (
    <input
      type={field.type || 'text'}
      value={value || ''}
      readOnly={field.readOnly}
      onChange={(event) => onChange(event.target.value)}
    />
  );
}

function tableDraftDefaults(table) {
  const draft = {};
  (table.columns || []).forEach((column) => {
    draft[column.key] = column.defaultValue || '';
  });
  return draft;
}

function ChildTable({ table, rows = [], onRowsChange, tdfLocked }) {
  const [draft, setDraft] = useState(() => tableDraftDefaults(table));

  useEffect(() => {
    setDraft(tableDraftDefaults(table));
  }, [table.key]);

  function applyColumnValue(row, column, value) {
    const nextRow = { ...row, [column.key]: value };
    if (column.mirrorTo) {
      nextRow[column.mirrorTo] = value;
    }
    return nextRow;
  }

  function setDraftValue(column, value) {
    setDraft((current) => applyColumnValue(current, column, value));
  }

  function addRow() {
    const nextRow = {};
    table.columns.forEach((column) => {
      nextRow[column.key] = draft[column.key] || column.defaultValue || '';
    });

    const hasValue = Object.values(nextRow).some((value) => String(value).trim() !== '');
    if (!hasValue) return;

    onRowsChange([...(rows || []), nextRow]);
    setDraft(tableDraftDefaults(table));
  }

  function updateRow(index, column, value) {
    onRowsChange((rows || []).map((row, rowIndex) => (
      rowIndex === index ? applyColumnValue(row, column, value) : row
    )));
  }

  function removeRow(index) {
    onRowsChange((rows || []).filter((_, rowIndex) => rowIndex !== index));
  }

  const colVisible = (column, row) => !column.condition || column.condition(row || {});
  const headerColumns = (table.columns || []).filter(
    (column) => !column.condition || column.condition(draft) || (rows || []).some((row) => column.condition(row))
  );

  return (
    <section className="child-table">
      <div className="section-title">
        <h3>{table.title}</h3>
      </div>
      <div className="table-scroll">
        <table>
          <thead>
            <tr>
              {headerColumns.map((column) => <th key={column.key}>{column.label}</th>)}
              <th aria-label="Actions" />
            </tr>
          </thead>
          <tbody>
            {(rows || []).map((row, index) => (
              <tr key={`${table.key}-${index}`}>
                {headerColumns.map((column) => (
                  <td key={column.key}>
                    {colVisible(column, row) ? (
                      <FieldInput
                        field={column}
                        value={row[column.key]}
                        onChange={(value) => updateRow(index, column, value)}
                        tdfLocked={tdfLocked}
                      />
                    ) : '—'}
                  </td>
                ))}
                <td>
                  <button className="icon-btn danger" type="button" onClick={() => removeRow(index)} title="Remove row">
                    <Trash2 size={16} />
                  </button>
                </td>
              </tr>
            ))}
            {/* 12 Dec 2026: a row typed in the last (empty) line is added to the table as soon as the cursor
                leaves that line - no need to press + - so it is auto-saved with the rest of the form.
                (Before, it stayed only on the screen until + was pressed, and was lost when leaving.) */}
            <tr className="draft-row" onBlur={(event) => {
              if (event.currentTarget.contains(event.relatedTarget)) return;   // still inside this line
              addRow();
            }}>
              {headerColumns.map((column) => (
                <td key={column.key}>
                  {colVisible(column, draft) ? (
                    <FieldInput
                      field={column}
                      value={draft[column.key] || ''}
                      onChange={(value) => setDraftValue(column, value)}
                      tdfLocked={tdfLocked}
                    />
                  ) : ''}
                </td>
              ))}
              <td>
                <button className="icon-btn" type="button" onClick={addRow} title="Add row">
                  <Plus size={16} />
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  );
}

function StiScreeningForm({ formData, onChange }) {
  const result = formData.stiScreeningResult || '';
  const sexuallyActive = formData.stiSexuallyActive || '';
  const lmp = formData.stiLmp || '';
  const fpUsed = formData.stiFamilyPlanningUsed || '';
  const fpMethod = formData.stiFpMethod || '';
  const fpMethodOther = formData.stiFpMethodOther || '';
  const pregnant = formData.stiPregnant || '';
  const edd = formData.stiEdd || '';
  const diagnostic = formData.stiDiagnostic || '';
  const cat = formData.stiCat || '';
  const sympAutresText = formData.stiSympAutresText || '';

  // Symptoms helper
  const symptoms = formData.stiSymptoms || {};
  function toggleSymptom(key) {
    const next = { ...symptoms, [key]: !symptoms[key] };
    onChange('stiSymptoms', next);
  }

  return (
    <section className="sti-screening-form panel" style={{
      border: '2px solid #6B7280',
      borderRadius: '8px',
      padding: '24px',
      background: '#ffffff',
      marginTop: '16px',
      boxShadow: '0 4px 12px rgba(0,0,0,0.04)',
      gridColumn: '1 / -1',
      fontFamily: 'Inter, system-ui, -apple-system, sans-serif'
    }}>
      {/* Header Box */}
      <div style={{
        borderBottom: '2.5px solid #1e293b',
        paddingBottom: '12px',
        marginBottom: '16px'
      }}>
        <h3 style={{ margin: 0, fontSize: '15px', fontWeight: '900', color: '#1e293b', letterSpacing: '0.5px', textTransform: 'uppercase' }}>
          SCREENING IST / STI SCREENING
        </h3>
        
        {/* NEGATIF / POSTIF checkboxes */}
        <div style={{ display: 'flex', gap: '24px', alignItems: 'center', marginTop: '10px' }}>
          <label style={{ display: 'flex', alignItems: 'center', gap: '8px', cursor: 'pointer', color: '#1e293b', fontWeight: '700', fontSize: '13px' }}>
            <input 
              type="checkbox" 
              checked={result === 'NEGATIF'} 
              onChange={() => onChange('stiScreeningResult', result === 'NEGATIF' ? '' : 'NEGATIF')} 
              style={{ width: '18px', height: '18px', cursor: 'pointer' }}
            />
            NEGATIF / NEGATIVE
          </label>
          <label style={{ display: 'flex', alignItems: 'center', gap: '8px', cursor: 'pointer', color: '#1e293b', fontWeight: '700', fontSize: '13px' }}>
            <input 
              type="checkbox" 
              checked={result === 'POSITIF'} 
              onChange={() => onChange('stiScreeningResult', result === 'POSITIF' ? '' : 'POSITIF')} 
              style={{ width: '18px', height: '18px', cursor: 'pointer' }}
            />
            POSITIF / POSITIVE
          </label>
        </div>
      </div>

      {/* Symptoms Box Checklist */}
      <div style={{
        background: '#ffffff',
        border: '1.5px solid #6B7280',
        padding: '16px',
        marginBottom: '16px',
        display: 'flex',
        flexDirection: 'column',
        gap: '12px'
      }}>
        {/* First row of symptoms (4 items) */}
        <div style={{
          display: 'flex',
          flexWrap: 'wrap',
          gap: '16px 24px',
          borderBottom: '1px dashed #cbd5e1',
          paddingBottom: '12px'
        }}>
          <label style={{ display: 'flex', alignItems: 'center', gap: '8px', cursor: 'pointer', fontWeight: '600', color: '#1e293b', fontSize: '12.5px' }}>
            <input type="checkbox" checked={!!symptoms.risque} onChange={() => toggleSymptom('risque')} style={{ width: '16px', height: '16px' }} />
            Rapport sexuel à risque récent (Dans les 3 derniers mois) / Recent risky sexual intercourse (In the past 3 months)
          </label>
          <label style={{ display: 'flex', alignItems: 'center', gap: '8px', cursor: 'pointer', fontWeight: '600', color: '#1e293b', fontSize: '12.5px' }}>
            <input type="checkbox" checked={!!symptoms.dysurie} onChange={() => toggleSymptom('dysurie')} style={{ width: '16px', height: '16px' }} />
            Douleur à la miction / Painful urination (Dysuria)
          </label>
          <label style={{ display: 'flex', alignItems: 'center', gap: '8px', cursor: 'pointer', fontWeight: '600', color: '#1e293b', fontSize: '12.5px' }}>
            <input type="checkbox" checked={!!symptoms.pertes} onChange={() => toggleSymptom('pertes')} style={{ width: '16px', height: '16px' }} />
            Pertes vaginales inhabituelles / Unusual vaginal discharge
          </label>
          <label style={{ display: 'flex', alignItems: 'center', gap: '8px', cursor: 'pointer', fontWeight: '600', color: '#1e293b', fontSize: '12.5px' }}>
            <input type="checkbox" checked={!!symptoms.ulceration} onChange={() => toggleSymptom('ulceration')} style={{ width: '16px', height: '16px' }} />
            Plaies/ulcérations dans la région génitale / Genital sores or ulcers
          </label>
        </div>

        {/* Second row of symptoms (6 items) */}
        <div style={{
          display: 'flex',
          flexWrap: 'wrap',
          gap: '16px 24px',
          borderBottom: '1px dashed #cbd5e1',
          paddingBottom: '12px'
        }}>
          <label style={{ display: 'flex', alignItems: 'center', gap: '8px', cursor: 'pointer', fontWeight: '600', color: '#1e293b', fontSize: '12.5px' }}>
            <input type="checkbox" checked={!!symptoms.basVentre} onChange={() => toggleSymptom('basVentre')} style={{ width: '16px', height: '16px' }} />
            Douleurs dans le bas ventre / Lower abdominal pain
          </label>
          <label style={{ display: 'flex', alignItems: 'center', gap: '8px', cursor: 'pointer', fontWeight: '600', color: '#1e293b', fontSize: '12.5px' }}>
            <input type="checkbox" checked={!!symptoms.prurit} onChange={() => toggleSymptom('prurit')} style={{ width: '16px', height: '16px' }} />
            Prurit vaginal / Vaginal itching (Pruritus)
          </label>
          <label style={{ display: 'flex', alignItems: 'center', gap: '8px', cursor: 'pointer', fontWeight: '600', color: '#1e293b', fontSize: '12.5px' }}>
            <input type="checkbox" checked={!!symptoms.oculaire} onChange={() => toggleSymptom('oculaire')} style={{ width: '16px', height: '16px' }} />
            Écoulement oculaire chez le nouveau-né / Ocular discharge in newborn (Neonatal conjunctivitis)
          </label>
          <label style={{ display: 'flex', alignItems: 'center', gap: '8px', cursor: 'pointer', fontWeight: '600', color: '#1e293b', fontSize: '12.5px' }}>
            <input type="checkbox" checked={!!symptoms.scrotal} onChange={() => toggleSymptom('scrotal')} style={{ width: '16px', height: '16px' }} />
            Gonflement scrotal / Scrotal swelling
          </label>
          <label style={{ display: 'flex', alignItems: 'center', gap: '8px', cursor: 'pointer', fontWeight: '600', color: '#1e293b', fontSize: '12.5px' }}>
            <input type="checkbox" checked={!!symptoms.vegetations} onChange={() => toggleSymptom('vegetations')} style={{ width: '16px', height: '16px' }} />
            Végétations génito-anales / Genital-anal warts (vegetations)
          </label>
          <label style={{ display: 'flex', alignItems: 'center', gap: '8px', cursor: 'pointer', fontWeight: '600', color: '#1e293b', fontSize: '12.5px' }}>
            <input type="checkbox" checked={!!symptoms.dyspareunie} onChange={() => toggleSymptom('dyspareunie')} style={{ width: '16px', height: '16px' }} />
            Notion de dyspareunie / Painful intercourse (Dyspareunia)
          </label>
        </div>

        {/* Third row: Autres */}
        <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
          <label style={{ display: 'flex', alignItems: 'center', gap: '8px', cursor: 'pointer', fontWeight: '600', color: '#1e293b', fontSize: '12.5px' }}>
            <input type="checkbox" checked={!!symptoms.autres} onChange={() => toggleSymptom('autres')} style={{ width: '16px', height: '16px' }} />
            Autres / Others
          </label>
          <input 
            type="text" 
            placeholder="Spécifier... / Specify..." 
            value={sympAutresText} 
            disabled={!symptoms.autres}
            onChange={e => {
              onChange('stiSympAutresText', e.target.value);
              if (!symptoms.autres) {
                toggleSymptom('autres');
              }
            }} 
            style={{ 
              border: 'none', 
              borderBottom: '1.5px solid #6B7280', 
              borderRadius: 0, 
              padding: '2px 8px', 
              flex: 1, 
              fontSize: '12.5px', 
              fontWeight: '600',
              background: 'transparent',
              outline: 'none',
              color: '#1e293b',
              marginLeft: '8px'
            }} 
          />
        </div>
      </div>

      {/* Diagnostic & CAT side-by-side row */}
      <div style={{ display: 'flex', gap: '32px', marginBottom: '24px', alignItems: 'center' }}>
        <div style={{ display: 'flex', flex: 1, alignItems: 'center', gap: '8px' }}>
          <span style={{ fontWeight: '800', fontSize: '13px', color: '#1e293b', whiteSpace: 'nowrap' }}>DIAGNOSTIC / DIAGNOSIS:</span>
          <input 
            type="text" 
            placeholder="Saisir le diagnostic... / Enter diagnosis..."
            value={diagnostic} 
            onChange={e => onChange('stiDiagnostic', e.target.value)} 
            style={{
              border: 'none',
              borderBottom: '1.5px solid #6B7280',
              borderRadius: 0,
              padding: '4px 8px',
              flex: 1,
              fontSize: '13px',
              fontWeight: '600',
              background: 'transparent',
              outline: 'none',
              color: '#1e293b'
            }}
          />
        </div>
        <div style={{ display: 'flex', flex: 1, alignItems: 'center', gap: '8px' }}>
          <span style={{ fontWeight: '800', fontSize: '13px', color: '#1e293b', whiteSpace: 'nowrap' }}>CAT (Conduite à tenir) / Action plan:</span>
          <input 
            type="text" 
            placeholder="Conduite à tenir... / Management action plan..."
            value={cat} 
            onChange={e => onChange('stiCat', e.target.value)} 
            style={{
              border: 'none',
              borderBottom: '1.5px solid #6B7280',
              borderRadius: 0,
              padding: '4px 8px',
              flex: 1,
              fontSize: '13px',
              fontWeight: '600',
              background: 'transparent',
              outline: 'none',
              color: '#1e293b'
            }}
          />
        </div>
      </div>

      {/* Bottom bordered grid table */}
      <table style={{
        width: '100%',
        borderCollapse: 'collapse',
        border: '1.5px solid #6B7280',
        fontFamily: 'Inter, system-ui, sans-serif'
      }}>
        <tbody>
          {/* Row 1: Actif Sexuellement */}
          <tr style={{ borderBottom: '1.5px solid #6B7280' }}>
            <td style={{
              width: '240px',
              background: '#f1f5f9',
              padding: '12px',
              fontWeight: '800',
              fontSize: '13px',
              color: '#1e293b',
              borderRight: '1.5px solid #6B7280',
              verticalAlign: 'middle'
            }}>
              Actif sexuellement / Sexually active:
            </td>
            <td style={{
              padding: '12px',
              verticalAlign: 'middle'
            }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: '32px' }}>
                <div style={{ display: 'flex', gap: '16px' }}>
                  <label style={{ display: 'flex', alignItems: 'center', gap: '6px', cursor: 'pointer', fontSize: '13px', fontWeight: '600', color: '#334155' }}>
                    <input 
                      type="checkbox" 
                      checked={sexuallyActive === 'Non'} 
                      onChange={() => onChange('stiSexuallyActive', sexuallyActive === 'Non' ? '' : 'Non')} 
                      style={{ width: '16px', height: '16px' }}
                    />
                    Non / No
                  </label>
                  <label style={{ display: 'flex', alignItems: 'center', gap: '6px', cursor: 'pointer', fontSize: '13px', fontWeight: '600', color: '#334155' }}>
                    <input 
                      type="checkbox" 
                      checked={sexuallyActive === 'Oui'} 
                      onChange={() => onChange('stiSexuallyActive', sexuallyActive === 'Oui' ? '' : 'Oui')} 
                      style={{ width: '16px', height: '16px' }}
                    />
                    Oui / Yes
                  </label>
                </div>
                
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginLeft: 'auto', fontSize: '13px', fontWeight: '700', color: '#6B7280' }}>
                  Dernières règles (DDR) / Last Menstrual Period (LMP):
                  <input 
                    type="date" 
                    value={lmp} 
                    onChange={e => onChange('stiLmp', e.target.value)} 
                    style={{
                      border: 'none',
                      borderBottom: '1.5px solid #6B7280',
                      borderRadius: 0,
                      padding: '2px 8px',
                      fontSize: '12px',
                      fontWeight: '600',
                      background: 'transparent',
                      outline: 'none',
                      color: '#1e293b',
                      width: '130px'
                    }} 
                  />
                </div>
              </div>
            </td>
          </tr>

          {/* Row 2: Planification Familiale */}
          <tr style={{ borderBottom: '1.5px solid #6B7280' }}>
            <td style={{
              width: '240px',
              background: '#f1f5f9',
              padding: '12px',
              fontWeight: '800',
              fontSize: '13px',
              color: '#1e293b',
              borderRight: '1.5px solid #6B7280',
              verticalAlign: 'middle'
            }}>
              Planification familiale / Family planning:
            </td>
            <td style={{
              padding: '12px'
            }}>
              <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '16px', flexWrap: 'wrap' }}>
                  <span style={{ fontSize: '13px', fontWeight: '600', color: '#6B7280' }}>
                    Est-ce que le patient utilise la planification familiale ? / Is the patient using family planning?
                  </span>
                  <div style={{ display: 'flex', gap: '12px' }}>
                    <label style={{ display: 'flex', alignItems: 'center', gap: '6px', cursor: 'pointer', fontSize: '12px', fontWeight: '600', color: '#334155' }}>
                      <input 
                        type="checkbox" 
                        checked={fpUsed === 'Non'} 
                        onChange={() => {
                          onChange('stiFamilyPlanningUsed', fpUsed === 'Non' ? '' : 'Non');
                          if (fpUsed !== 'Oui') {
                            onChange('stiFpMethod', '');
                            onChange('stiFpMethodOther', '');
                          }
                        }} 
                        style={{ width: '16px', height: '16px' }}
                      />
                      Non / No
                    </label>
                    <label style={{ display: 'flex', alignItems: 'center', gap: '6px', cursor: 'pointer', fontSize: '12px', fontWeight: '600', color: '#334155' }}>
                      <input 
                        type="checkbox" 
                        checked={fpUsed === 'Oui'} 
                        onChange={() => onChange('stiFamilyPlanningUsed', fpUsed === 'Oui' ? '' : 'Oui')} 
                        style={{ width: '16px', height: '16px' }}
                      />
                      Oui / Yes
                    </label>
                    <label style={{ display: 'flex', alignItems: 'center', gap: '6px', cursor: 'pointer', fontSize: '12px', fontWeight: '600', color: '#334155' }}>
                      <input 
                        type="checkbox" 
                        checked={fpUsed === 'N/A'} 
                        onChange={() => {
                          onChange('stiFamilyPlanningUsed', fpUsed === 'N/A' ? '' : 'N/A');
                          if (fpUsed !== 'Oui') {
                            onChange('stiFpMethod', '');
                            onChange('stiFpMethodOther', '');
                          }
                        }} 
                        style={{ width: '16px', height: '16px' }}
                      />
                      N/A
                    </label>
                  </div>
                </div>

                <div style={{ display: 'flex', gap: '16px', flexWrap: 'wrap', alignItems: 'center', borderTop: '1px dashed #e2e8f0', paddingTop: '10px' }}>
                  {[
                    { val: 'Abstinence', label: 'Abstinence / Abstinence' },
                    { val: 'Contraceptifs oraux', label: 'Contraceptifs oraux / Oral contraceptives' },
                    { val: 'Condoms', label: 'Préservatifs (Condoms) / Condoms' },
                    { val: 'Injectables', label: 'Injectables / Injectables' },
                    { val: 'Implants', label: 'Implants / Implants' }
                  ].map(method => (
                    <label key={method.val} style={{ display: 'flex', alignItems: 'center', gap: '6px', cursor: 'pointer', fontSize: '12px', fontWeight: '600', color: '#334155' }}>
                      <input 
                        type="checkbox" 
                        checked={fpMethod === method.val} 
                        onChange={() => {
                          const nextMethod = fpMethod === method.val ? '' : method.val;
                          onChange('stiFpMethod', nextMethod);
                          if (nextMethod) {
                            onChange('stiFamilyPlanningUsed', 'Oui');
                          }
                        }} 
                        style={{ width: '15px', height: '15px' }}
                      />
                      {method.label}
                    </label>
                  ))}
                  <label style={{ display: 'flex', alignItems: 'center', gap: '6px', cursor: 'pointer', fontSize: '12px', fontWeight: '600', color: '#334155', flexGrow: 1 }}>
                    <input 
                      type="checkbox" 
                      checked={fpMethod === 'Autres'} 
                      onChange={() => {
                        const nextMethod = fpMethod === 'Autres' ? '' : 'Autres';
                        onChange('stiFpMethod', nextMethod);
                        if (nextMethod) {
                          onChange('stiFamilyPlanningUsed', 'Oui');
                        } else {
                          onChange('stiFpMethodOther', '');
                        }
                      }} 
                      style={{ width: '15px', height: '15px' }}
                    />
                    <span>Autres (À spécifier) / Others (Specify)</span>
                    <input 
                      type="text" 
                      value={fpMethodOther} 
                      disabled={fpMethod !== 'Autres'}
                      onChange={e => {
                        onChange('stiFpMethodOther', e.target.value);
                        if (fpMethod !== 'Autres') {
                          onChange('stiFpMethod', 'Autres');
                          onChange('stiFamilyPlanningUsed', 'Oui');
                        }
                      }} 
                      style={{
                        border: 'none',
                        borderBottom: '1.5px solid #6B7280',
                        borderRadius: 0,
                        padding: '0 8px',
                        fontSize: '12px',
                        fontWeight: '600',
                        background: 'transparent',
                        outline: 'none',
                        color: '#1e293b',
                        flexGrow: 1,
                        marginLeft: '8px'
                      }} 
                    />
                  </label>
                </div>
              </div>
            </td>
          </tr>

          {/* Row 3: Enceinte */}
          <tr>
            <td style={{
              width: '240px',
              background: '#f1f5f9',
              padding: '12px',
              fontWeight: '800',
              fontSize: '13px',
              color: '#1e293b',
              borderRight: '1.5px solid #6B7280',
              verticalAlign: 'middle'
            }}>
              Enceinte / Pregnant:
            </td>
            <td style={{
              padding: '12px',
              verticalAlign: 'middle'
            }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: '32px' }}>
                <div style={{ display: 'flex', gap: '16px' }}>
                  <label style={{ display: 'flex', alignItems: 'center', gap: '6px', cursor: 'pointer', fontSize: '13px', fontWeight: '600', color: '#334155' }}>
                    <input 
                      type="checkbox" 
                      checked={pregnant === 'Non'} 
                      onChange={() => {
                        onChange('stiPregnant', pregnant === 'Non' ? '' : 'Non');
                        if (pregnant !== 'Oui') {
                          onChange('stiEdd', '');
                        }
                      }} 
                      style={{ width: '16px', height: '16px' }}
                    />
                    Non / No
                  </label>
                  <label style={{ display: 'flex', alignItems: 'center', gap: '6px', cursor: 'pointer', fontSize: '13px', fontWeight: '600', color: '#334155' }}>
                    <input 
                      type="checkbox" 
                      checked={pregnant === 'Oui'} 
                      onChange={() => onChange('stiPregnant', pregnant === 'Oui' ? '' : 'Oui')} 
                      style={{ width: '16px', height: '16px' }}
                    />
                    Oui / Yes
                  </label>
                  <label style={{ display: 'flex', alignItems: 'center', gap: '6px', cursor: 'pointer', fontSize: '13px', fontWeight: '600', color: '#334155' }}>
                    <input 
                      type="checkbox" 
                      checked={pregnant === 'N/A'} 
                      onChange={() => {
                        onChange('stiPregnant', pregnant === 'N/A' ? '' : 'N/A');
                        if (pregnant !== 'Oui') {
                          onChange('stiEdd', '');
                        }
                      }} 
                      style={{ width: '16px', height: '16px' }}
                    />
                    N/A
                  </label>
                </div>

                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginLeft: 'auto', fontSize: '13px', fontWeight: '700', color: '#6B7280' }}>
                  Si Oui, DPA (Date Probable d'Accouchement) / If Yes, EDD (Expected Date of Delivery):
                  <input 
                    type="date" 
                    value={edd} 
                    disabled={pregnant !== 'Oui'}
                    onChange={e => {
                      onChange('stiEdd', e.target.value);
                      if (pregnant !== 'Oui') {
                        onChange('stiPregnant', 'Oui');
                      }
                    }} 
                    style={{
                      border: 'none',
                      borderBottom: '1.5px solid #6B7280',
                      borderRadius: 0,
                      padding: '2px 8px',
                      fontSize: '12px',
                      fontWeight: '600',
                      background: 'transparent',
                      outline: 'none',
                      color: '#1e293b',
                      width: '130px'
                    }} 
                  />
                </div>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </section>
  );
}

function hexToRgba(hex, alpha = 0.08) {
  const h = hex.replace('#', '');
  const r = parseInt(h.substring(0, 2), 16);
  const g = parseInt(h.substring(2, 4), 16);
  const b = parseInt(h.substring(4, 6), 16);
  return `rgba(${r}, ${g}, ${b}, ${alpha})`;
}

const FOLLOWUP_TAB_CONFIGS = {
  'ARV Consultation': { icon: ClipboardList, color: '#0f766e' },
  'Clinical Status & Symptoms': { icon: Activity, color: '#0891b2' },
  'Clinical Monitoring & Signs': { icon: Activity, color: '#0891b2' },
  'Investigations / Diagnostics': { icon: Search, color: '#7c3aed' },
  'Biological Monitoring': { icon: HeartPulse, color: '#0891b2' },
  'Investigations': { icon: Search, color: '#7c3aed' },
  'Treatment': { icon: Zap, color: '#16a34a' },
  'Psychosocial Monitoring': { icon: Users, color: '#0284c7' },
  'Psychological Evaluation': { icon: Activity, color: '#be185d' },
  'Pharmacy Visits': { icon: RefreshCcw, color: '#2563eb' },
  'CBS Followup': { icon: TrendingDown, color: '#6B7280' },
  'EAC & AHD Tracking': { icon: Activity, color: '#4f46e5' },
  'TPT Info': { icon: FileBarChart, color: '#ca8a04' },
  'NCDs Screening': { icon: Sparkles, color: '#ea580c' },
  'Outcome': { icon: LogOut, color: '#e11d48' },
  'Lab tests / Examens de laboratoire': { icon: FlaskConical, color: '#1d4ed8' }
};

function WorkflowGeneralExplanation({ workflowId, tabTitle }) {
  const configs = {
    'hiv-testing': {
      descFr: "Enregistrer les résultats de dépistage rapide du VIH, les examens de laboratoire et les motifs de consultation au point d'entrée clinique.",
      descEn: "Document clinical HIV testing indicators including rapid test outcomes, clinical lab exams, and patient consultation entry points.",
      icon: Activity,
      color: '#16a34a',
      abbrevs: [
        { term: "OPD / CCE", definition: "Consultations Externes / Outpatient Department" },
        { term: "VCT / CDV", definition: "Conseil et Dépistage Volontaire / Voluntary Counselling and Testing" },
        { term: "ANC / CPN", definition: "Consultation Prénatale / Antenatal Care" },
        { term: "PMTCT / PTME", definition: "Prévention de la Transmission Mère-Enfant / Prevention of Mother-to-Child Transmission" },
        { term: "TB", definition: "Tuberculose / Tuberculosis" },
        { term: "Index Testing", definition: "Dépistage index (dépister les partenaires et enfants d'un cas positif) / Index partner contact testing" }
      ]
    },
    'adult-hiv-enrollment': {
      descFr: "Gérer l'enrôlement initial des adultes infectés par le VIH, enregistrer le profil psychosocial de base, le stade OMS et les indicateurs SCS.",
      descEn: "Coordinate the initial clinical enrollment of HIV-positive adults, logging baseline psychosocial indicators, WHO staging, and case surveillance.",
      icon: ClipboardList,
      color: '#0f766e',
      abbrevs: [
        { term: "UPID", definition: "Identifiant Unique du Patient / Unique Patient Identifier" },
        { term: "TRACnet", definition: "Système national de suivi et de rapportage VIH du Rwanda / Rwanda's National HIV Tracking and Reporting System" },
        { term: "DSDM", definition: "Modèles de Prestation de Services Différenciés / Differentiated Service Delivery Models" },
        { term: "WHO / OMS", definition: "Organisation Mondiale de la Santé / World Health Organization" },
        { term: "ART / TAR", definition: "Thérapie Antirétrovirale / Antiretroviral Therapy" },
        { term: "CBS / SCS", definition: "Surveillance Axée sur les Cas / Case-Based Surveillance" }
      ]
    },
    'pediatric-hiv-enrollment': {
      descFr: "Gérer l'enrôlement des enfants vivant avec le VIH, évaluer l'état nutritionnel (Z-score), le niveau de divulgation du diagnostic et le traitement.",
      descEn: "Manage clinical enrollment of HIV-positive children and adolescents, tracking growth metrics (Z-scores), diagnostic disclosure status, and ART initiation.",
      icon: Users,
      color: '#db2777',
      abbrevs: [
        { term: "UPID", definition: "Identifiant Unique du Patient / Unique Patient Identifier" },
        { term: "TRACnet", definition: "Système national de suivi et de rapportage VIH du Rwanda / Rwanda's National HIV Tracking and Reporting System" },
        { term: "WHO / OMS", definition: "Organisation Mondiale de la Santé / World Health Organization" },
        { term: "Z-Score", definition: "Écart-type par rapport aux courbes de croissance de référence de l'OMS / Standard deviation score for growth charts" },
        { term: "ART / TAR", definition: "Thérapie Antirétrovirale / Antiretroviral Therapy" }
      ]
    },
    'exposed-infant-enrollment': {
      descFr: "Assurer le suivi clinique complet des nourrissons exposés au VIH (HEI), gérer les prophylaxies ARV et planifier les tests PCR systématiques.",
      descEn: "Coordinate complete clinical follow-up for HIV-Exposed Infants (HEI), manage ARV/Cotrimoxazole prophylaxis, and track systematic PCR testing cycles.",
      icon: HeartPulse,
      color: '#84cc16',
      abbrevs: [
        { term: "HEI / NMS", definition: "Nourrisson Exposé au VIH / HIV-Exposed Infant" },
        { term: "PCR", definition: "Réaction en chaîne par polymérase (test virologique direct chez le nourrisson) / Polymerase Chain Reaction DNA test" },
        { term: "AZT", definition: "Zidovudine / Zidovudine" },
        { term: "NVP", definition: "Névirapine / Nevirapine" },
        { term: "EID", definition: "Diagnostic Précoce du Nourrisson / Early Infant Diagnosis" }
      ]
    },
    'hiv-cbs': {
      descFr: "Enregistrer les données démographiques détaillées, les facteurs de risque clinique, l'historique des partenaires et les rapports SCS nationaux.",
      descEn: "Register case-specific clinical and demographic surveillance indicators, track sexual contacts, and log national CBS reporting metrics.",
      icon: TrendingDown,
      color: '#4f46e5',
      abbrevs: [
        { term: "CBS / SCS", definition: "Surveillance Axée sur les Cas / Case-Based Surveillance" },
        { term: "TRACnet", definition: "Système national de suivi et de rapportage VIH du Rwanda / Rwanda's National HIV Tracking and Reporting System" },
        { term: "KP / PC", definition: "Populations Clés / Key Populations (FSW, MSM, etc.)" }
      ]
    },
    'vmmc': {
      descFr: "Gérer le registre des services de circoncision masculine médicale volontaire (VMMC), suivre les méthodes, la vaccination antitétanique et le suivi des plaies.",
      descEn: "Manage the Voluntary Medical Male Circumcision (VMMC) clinical register, logging surgical or medical device methods, tetanus shots, and post-op wound care.",
      icon: Shield,
      color: '#6B7280',
      abbrevs: [
        { term: "VMMC / CMMV", definition: "Circoncision Masculine Médicale Volontaire / Voluntary Medical Male Circumcision" },
        { term: "AE / ES", definition: "Effet Secondaire ou Indésirable / Adverse Event (wound bleeding, infection, swelling)" }
      ]
    },
    'prep-management': {
      descFr: "Registre PrEP Rwanda MoH : évaluation de l'éligibilité, dépistage VIH/IST/rénal de référence, initiation TDF/FTC, suivi trimestriel obligatoire (test VIH, CrCl, observance, IST) et arrêt. Couvre les populations clés : TS, HSH, couples sérodiscordants, adolescentes à risque (AGYW), PWID.",
      descEn: "Rwanda MoH PrEP full register: eligibility assessment for key populations (FSW, MSM, discordant couples, AGYW, PWID), baseline HIV/STI/renal screening, TDF/FTC or TDF initiation, mandatory quarterly HIV retesting + STI screen + adherence assessment, 6–12 monthly renal labs, dispensing log, and structured discontinuation pathway.",
      icon: Zap,
      color: '#ca8a04',
      abbrevs: [
        { term: "PrEP", definition: "Prophylaxie Pré-Exposition / Pre-Exposure Prophylaxis (TDF/FTC daily oral tablet to prevent HIV)" },
        { term: "TDF/FTC", definition: "Ténofovir Disoproxil Fumarate / Emtricitabine (Truvada 300/200mg) – schéma PrEP standard Rwanda / standard Rwanda PrEP regimen" },
        { term: "CrCl / DFG", definition: "Clairance de la Créatinine / Creatinine Clearance (≥60 mL/min requis / required) — surveillance rénale TDF / TDF renal monitoring" },
        { term: "KP / PC", definition: "Populations Clés / Key Populations (FSW / TS, MSM / HSH, Couples discordants, AGYW, PWID)" },
        { term: "FSW / TS", definition: "Travailleuse du Sexe / Female Sex Worker (population prioritaire PrEP Rwanda)" },
        { term: "MSM / HSH", definition: "Hommes ayant rapports avec hommes / Men who have Sex with Men" },
        { term: "AGYW", definition: "Adolescent Girls and Young Women – Adolescentes et Jeunes Femmes à risque" },
        { term: "PWID / UD", definition: "Usagers de Drogues Injectables / People Who Inject Drugs" },
        { term: "IST / STI", definition: "Infections Sexuellement Transmissibles / Sexually Transmitted Infections (dépistage tous les 3 mois / screened every 3 months)" },
        { term: "VHB / HBV", definition: "Virus Hépatite B / Hepatitis B Virus (AgHBs – surveillance si positif lors arrêt TDF / monitor if positive at TDF stop)" },
        { term: "eGFR / DFGe", definition: "Débit de Filtration Glomérulaire estimé / Estimated Glomerular Filtration Rate" },
        { term: "TAR / ART", definition: "Thérapie Antirétrovirale / Antiretroviral Therapy (référence si séroconversion VIH / referral if HIV seroconversion)" }
      ]
    },
    'family-planning': {
      descFr: "Enregistrer la planification familiale, l'utilisation de méthodes contraceptives, le conseil et les rendez-vous de resucette.",
      descEn: "Record family planning status, chosen contraceptive methods, clinical counselling logs, and resupply refilling appointments.",
      icon: ClipboardList,
      color: '#7c3aed',
      abbrevs: [
        { term: "FP / PF", definition: "Planification Familiale / Family Planning" },
        { term: "LMP / DDR", definition: "Date des Dernières Règles / Last Menstrual Period" },
        { term: "LAM / MAMA", definition: "Méthode de l'Allaitement Maternel et de l'Aménorrhée / Lactational Amenorrhea Method" }
      ]
    }
  };

  const data = configs[workflowId];
  // Guide hidden on all HIV Enrollment tabs (adult, pediatric, exposed infant).
  const ENROLLMENT_IDS = ['adult-hiv-enrollment', 'pediatric-hiv-enrollment', 'exposed-infant-enrollment'];
  if (!data || ENROLLMENT_IDS.includes(workflowId)) return null;

  const color = data.color;
  const Icon = data.icon;

  return (
    <div style={{
      background: `linear-gradient(135deg, ${hexToRgba(color, 0.08)}, ${hexToRgba(color, 0.03)})`,
      border: `1.5px solid ${hexToRgba(color, 0.35)}`,
      borderLeft: `6px solid ${color}`,
      borderRadius: '12px',
      padding: '18px 24px',
      marginBottom: '22px',
      boxShadow: '0 4px 12px rgba(0,0,0,0.02)',
      fontFamily: 'Inter, system-ui, -apple-system, sans-serif'
    }}>
      <div style={{ display: 'flex', gap: '14px', alignItems: 'flex-start' }}>
        <div style={{
          background: hexToRgba(color, 0.15),
          color: color,
          width: '38px',
          height: '38px',
          borderRadius: '8px',
          display: 'grid',
          placeItems: 'center',
          flexShrink: 0
        }}>
          <Icon size={20} />
        </div>
        
        <div style={{ flex: 1 }}>
          <h4 style={{
            margin: 0,
            fontSize: '13.5px',
            fontWeight: '900',
            color: color,
            textTransform: 'uppercase',
            letterSpacing: '0.75px',
            display: 'flex',
            alignItems: 'center',
            gap: '8px'
          }}>
            {tabTitle ? `${tabTitle} — Guide Clinique / Clinical Guide` : 'Guide Clinique / Clinical Guide'}
          </h4>
          
          <div style={{ marginTop: '8px', display: 'flex', flexDirection: 'column', gap: '6px' }}>
            <p style={{ margin: 0, fontSize: '12.5px', color: '#1e293b', fontWeight: '600', lineHeight: '1.45' }}>
              🇫🇷 {data.descFr}
            </p>
            <p style={{ margin: 0, fontSize: '12.5px', color: '#6B7280', fontWeight: '500', lineHeight: '1.45', fontStyle: 'italic' }}>
              🇬🇧 {data.descEn}
            </p>
          </div>

          {data.abbrevs && data.abbrevs.length > 0 && (
            <div style={{
              marginTop: '14px',
              borderTop: '1px dashed rgba(71, 85, 105, 0.15)',
              paddingTop: '10px'
            }}>
              <span style={{
                fontSize: '11px',
                fontWeight: '800',
                color: '#64748b',
                textTransform: 'uppercase',
                letterSpacing: '0.5px',
                display: 'block',
                marginBottom: '6px'
              }}>
                Abreviations Expliquées / Abbreviations Decoded:
              </span>
              <div style={{
                display: 'grid',
                gridTemplateColumns: 'repeat(auto-fit, minmax(280px, 1fr))',
                gap: '8px 16px'
              }}>
                {data.abbrevs.map((a, idx) => (
                  <div key={idx} style={{ fontSize: '11.5px', color: '#334155', lineHeight: '1.4' }}>
                    <strong style={{
                      color: color,
                      background: hexToRgba(color, 0.08),
                      padding: '1.5px 5px',
                      borderRadius: '4px',
                      fontSize: '10.5px',
                      marginRight: '6px',
                      border: `1px solid ${hexToRgba(color, 0.15)}`
                    }}>{a.term}</strong>
                    <span style={{ fontWeight: '500' }}>{a.definition}</span>
                  </div>
                ))}
              </div>
            </div>
          )}
        </div>
      </div>
    </div>
  );
}

/* Lab results requested for the selected client, shown inside the follow-up
   Biological Monitoring / Outcome tabs so requested results map to the visit
   outcome without leaving the workflow. */
function ClientLabResultsPanel({ clientId }) {
  const [records, setRecords] = useState([]);
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    if (!clientId) { setRecords([]); return; }
    let cancelled = false;
    const load = async () => {
      setLoading(true);
      try {
        const data = await axiosClient.get('', apiRoute('labs', { clientId }));
        if (!cancelled) {
          const mine = (data.records || []).filter((r) => !r.clientId || r.clientId === clientId);
          mine.sort((a, b) => String(b.requestDate || b.date || '').localeCompare(String(a.requestDate || a.date || '')));
          setRecords(mine.slice(0, 15));
        }
      } catch (e) {
        if (!cancelled) setRecords([]);
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    load();
    const timer = setInterval(load, 45000);
    return () => { cancelled = true; clearInterval(timer); };
  }, [clientId]);

  if (!clientId) return null;

  const statusColor = (s) => {
    const v = String(s || '').toLowerCase();
    if (v.includes('release') || v.includes('validat')) return '#15803d';
    if (v.includes('reject')) return '#b91c1c';
    if (v.includes('process') || v.includes('analy') || v.includes('transit') || v.includes('collect') || v.includes('receiv')) return '#b45309';
    return '#475569';
  };

  return (
    <div className="span-2" style={{ border: '1px solid #e2e8f0', borderRadius: '10px', padding: '14px 16px', marginBottom: '18px', background: '#f8fafc' }}>
      <div style={{ fontSize: '12px', fontWeight: 800, color: '#0f172a', textTransform: 'uppercase', letterSpacing: '0.4px', marginBottom: '8px' }}>
        Résultats de laboratoire demandés / Requested Laboratory Results
      </div>
      {loading && records.length === 0 && (
        <div style={{ fontSize: '12px', color: '#64748b' }}>Chargement des résultats… / Loading results…</div>
      )}
      {!loading && records.length === 0 && (
        <div style={{ fontSize: '12px', color: '#64748b' }}>Aucun examen demandé pour ce client. / No lab requests for this client.</div>
      )}
      {records.length > 0 && (
        <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '12.5px' }}>
          <thead>
            <tr style={{ textAlign: 'left', color: '#64748b', borderBottom: '1px solid #e2e8f0' }}>
              <th style={{ padding: '4px 8px 4px 0' }}>Examen / Test</th>
              <th style={{ padding: '4px 8px' }}>Demandé / Requested</th>
              <th style={{ padding: '4px 8px' }}>Statut / Status</th>
              <th style={{ padding: '4px 8px' }}>Résultat / Result</th>
            </tr>
          </thead>
          <tbody>
            {records.map((r) => (
              <tr key={r.id} style={{ borderBottom: '1px solid #eef2f7' }}>
                <td style={{ padding: '5px 8px 5px 0' }}>{(r.tests || [r.testName]).join(', ')}</td>
                <td style={{ padding: '5px 8px' }}>{r.requestDate || r.date || '—'}</td>
                <td style={{ padding: '5px 8px', fontWeight: 700, color: statusColor(r.status) }}>{r.status || 'Requested'}</td>
                <td style={{ padding: '5px 8px' }}>
                  {r.result || (r.results ? Object.values(r.results).filter(Boolean).join('; ') : '') || '—'}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      )}
    </div>
  );
}

export default function WorkflowPage({ definition, clients = [], onSaved, waitingQueue = [], prefillClientId = '' }) {
  const [activeTab, setActiveTab] = useState(0);
  const [activeNcdModal, setActiveNcdModal] = useState(null);
  const [records, setRecords] = useState([]);
  const [servedQueueClient, setServedQueueClient] = useState(null);
  const [formData, setFormData] = useState(() => {
    const baseDef = (definition.id === 'hiv-enrollment')
      ? workflowDefinitions['adult-hiv-enrollment']
      : (definition.id === 'hiv-followup' ? workflowDefinitions['adult-hiv-followup'] : definition);
    const initial = buildInitialData(baseDef);
    initial.clientId = prefillClientId;
    return initial;
  });
  const [editingId, setEditingId] = useState('');
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');
  const [missingKeys, setMissingKeys] = useState([]);
  const [saveState, setSaveState] = useState(''); // '' | 'saving' | 'saved' | 'error'
  const dirtyRef = useRef(false);
  const saveBusyRef = useRef(false);
  const autoSaveTimer = useRef(null);
  const formDataRef = useRef(formData);
  const editingIdRef = useRef(editingId);
  formDataRef.current = formData;
  editingIdRef.current = editingId;
  const [modalConfig, setModalConfig] = useState(null);
  const [showTptFile, setShowTptFile] = useState(false);
  const [labExams, setLabExams] = useState([]);
  const [biologicalExams, setBiologicalExams] = useState([]);
  const [cervicalStage, setCervicalStage] = useState(1);
  const [breastStage, setBreastStage] = useState(1);


  const activeServiceNames = useMemo(() => {
    const serviceNames = {
      'hiv-testing': ['HIV Testing Services', 'HIV Testing & Counselling'],
      'adult-hiv-enrollment': ['HIV Enrollment'],
      'pediatric-hiv-enrollment': ['HIV Enrollment'],
      'hiv-enrollment': ['HIV Enrollment'],
      'adult-hiv-followup': ['HIV Follow-up'],
      'pediatric-hiv-followup': ['HIV Follow-up'],
      'hiv-followup': ['HIV Follow-up'],
      'family-planning': ['Family Planning'],
      vmmc: ['VMMC'],
      'prep-management': ['PrEP Management']
    };
    return serviceNames[definition.id] || [];
  }, [definition.id]);

  const serviceQueue = useMemo(() => {
    return (waitingQueue || []).filter((item) => activeServiceNames.includes(item.service));
  }, [waitingQueue, activeServiceNames]);

  const selectedClient = useMemo(
    () => {
      const selectedIdentifier = normalizeIdentifier(formData.clientId);
      if (!selectedIdentifier) return undefined;
      return clients.find((client) => normalizeIdentifier(client.id) === selectedIdentifier)
        || clients.find((client) => [
        client.id,
        client.patientId,
        client.patientCode,
        client.patient_code,
        client.code,
        client.nationalId,
        client.nida,
        client.upid
        ].some((identifier) => normalizeIdentifier(identifier) === selectedIdentifier))
        || (servedQueueClient && normalizeIdentifier(servedQueueClient.id || servedQueueClient.clientId) === selectedIdentifier
          ? servedQueueClient
          : undefined);
    },
    [clients, formData?.clientId, servedQueueClient]
  );

  // TDF (Tenofovir) is contraindicated below 30 kg - resolve the client's
  // current weight from the form, the client profile, then record history.
  const clientWeight = useMemo(() => {
    for (const v of [formData.weight, selectedClient?.weight]) {
      const n = parseFloat(v);
      if (Number.isFinite(n) && n > 0) return n;
    }
    const rec = [...records]
      .filter((r) => parseFloat(r?.data?.weight) > 0)
      .sort((a, b) => String(b.recordDate || '').localeCompare(String(a.recordDate || '')))[0];
    return rec ? parseFloat(rec.data.weight) : NaN;
  }, [formData.weight, selectedClient, records]);
  const tdfLocked = Number.isFinite(clientWeight) && clientWeight < 30;

  useEffect(() => {
    if (!tdfLocked) return;
    setFormData((current) => (isTdfRegimen(current.regimen) ? { ...current, regimen: '' } : current));
  }, [tdfLocked]);

  useEffect(() => {
    if (selectedClient) {
      setFormData((current) => {
        const next = { ...current, clientId: selectedClient.id || current.clientId };
        const aliases = {
          diagnosticDate: ['diagnosticDate', 'diagnosisDate'],
          diagnosisDate: ['diagnosisDate', 'diagnosticDate'],
          dob: ['dob', 'dateOfBirth'],
          phone: ['phone', 'phoneNumber', 'tel'],
          nationalId: ['nationalId', 'nida', 'national_id'],
          tracnet: ['tracnet', 'tracnetId', 'tracnet_id'],
          /* 12 Dec 2026: names first - the client's address is stored as codes (21 / 211 / 2111) */
          district: ['districtName', 'district'],
          sector: ['sectorName', 'sector'],
          cell: ['cellName', 'cell', 'cellule'],
          village: ['villageName', 'village'],
          province: ['provinceName', 'province'],
          fatherName: ['fatherName', 'father_name'],
          motherName: ['motherName', 'mother_name'],
          guardianName: ['guardianName', 'guardian_name'],
          spouse: ['spouse'],
          sex: ['sex', 'gender'],
          familyName: ['familyName', 'lastName'],
          givenName: ['givenName', 'firstName'],
          fullName: ['fullName', 'beneficiary', 'name'],
          enrollmentDate: ['enrollmentDate', 'registrationDate'],
        };

        /* UPID is the patient's permanent registration identifier.  Always
           replace a value left by a previously selected client with the
           selected client's canonical value; never manufacture a new one in
           an enrollment or follow-up form. */
        const canonicalUpid = ['upid', 'UPID']
          .map((key) => selectedClient[key])
          .find((value) => value !== undefined && value !== null && value !== '');
        next.upid = canonicalUpid || '';

        Object.entries(aliases).forEach(([field, sourceKeys]) => {
          if (current[field]) return;
          const sourceValue = sourceKeys.map((key) => selectedClient[key]).find(Boolean);
          if (sourceValue !== undefined && sourceValue !== null && sourceValue !== '') {
            next[field] = sourceValue;
          }
        });
        return next;
      });
    }
    /* 12 Dec 2026: also after a draft is re-opened (editingId), so client fields the draft left empty
       (Province...) are filled in */
  }, [selectedClient, editingId]);

  useEffect(() => {
    async function loadExams() {
      try {
        const response = await axiosClient.get('', apiRoute('exams'));
        if (response.ok || response.labExams) {
          setLabExams(response.labExams || []);
          setBiologicalExams(response.biologicalExams || []);
        }
      } catch (err) {
        console.error("Failed to load exams:", err);
      }
    }
    loadExams();
  }, []);

  /* Laboratory-appointment detection: when any next-appointment slot is typed
     "Examens de laboratoire / Laboratory Exams", a dedicated Lab tests tab is
     injected into the workflow. The exams are scheduled: orders carry the
     appointment date and surface in the laboratory queue that morning. */
  const labApptSlots = [
    ['nextAppointmentType', 'nextAppointmentDate'],
    ['nextAppointmentType2', 'nextAppointmentDate2'],
    ['nextAppointmentType3', 'nextAppointmentDate3'],
    ['nextAppointmentType4', 'nextAppointmentDate4'],
  ].filter(([typeKey]) => /laboratoire|laboratory/i.test(formData?.[typeKey] || ''));
  const labApptActive = labApptSlots.length > 0;
  const labApptDate = labApptSlots.map(([, dateKey]) => formData?.[dateKey]).filter(Boolean).sort()[0] || '';

  const resolvedDefinition = useMemo(() => {
    let baseDef = definition;
    if (definition.id === 'hiv-enrollment') {
      if (selectedClient && selectedClient.age !== null && selectedClient.age !== undefined) {
        const clientAge = Number(selectedClient.age);
        if (!isNaN(clientAge)) {
          baseDef = clientAge > 14
            ? workflowDefinitions['adult-hiv-enrollment']
            : workflowDefinitions['pediatric-hiv-enrollment'];
        }
      } else {
        baseDef = workflowDefinitions['adult-hiv-enrollment'];
      }
    } else if (definition.id === 'hiv-followup') {
      if (selectedClient && selectedClient.age !== null && selectedClient.age !== undefined) {
        const clientAge = Number(selectedClient.age);
        if (!isNaN(clientAge)) {
          baseDef = clientAge > 14
            ? workflowDefinitions['adult-hiv-followup']
            : workflowDefinitions['pediatric-hiv-followup'];
        }
      } else {
        baseDef = workflowDefinitions['adult-hiv-followup'];
      }
    }

    // Dynamically modify the definition: exam-driven select options, the lab-tests
    // tab injection, and removal of the placeholder outcomeLabTests checklist.
    // Always clone - the imported module object must never be mutated.
    if (baseDef.tabs) {
      // deep clone baseDef so we don't mutate the original imported module object
      const cloned = JSON.parse(JSON.stringify(baseDef));
      cloned.tabs.forEach(tab => {
        if (tab.tables) {
          /* The outcomeLabTests checklist only recorded test NAMES in the form
             json - no real order ever reached the laboratory. The injected Lab
             tests tab (real shared-queue ordering, OPD style) replaces it. */
          tab.tables = tab.tables.filter((table) => table.key !== 'outcomeLabTests');
          tab.tables.forEach(table => {
            if (table.key === 'investigations' && labExams.length > 0) {
              table.columns = table.columns.map(col => {
                if (col.key === 'test') {
                  return {
                    ...col,
                    type: 'select',
                    options: labExams.map(e => e.exam)
                  };
                }
                return col;
              });
            }
            if (table.key === 'biologicalMonitoring' && biologicalExams.length > 0) {
              table.columns = table.columns.map(col => {
                if (col.key === 'test') {
                  return {
                    ...col,
                    type: 'select',
                    options: biologicalExams.map(e => e.exam)
                  };
                }
                return col;
              });
            }
          });
        }
      });
      /* Laboratory appointment type selected -> the Lab tests tab joins the
         workflow. It disappears again if every laboratory type is un-picked,
         so a tab is never shown for a visit without laboratory exams. */
      if (labApptActive) {
        cloned.tabs.push({
          title: 'Lab tests / Examens de laboratoire',
          fields: [],
          tables: [{ key: 'outcomeLabOrder', title: 'Lab tests / Examens de laboratoire', columns: [] }],
        });
      }
      return cloned;
    }

    return baseDef;
  }, [definition, selectedClient, labExams, biologicalExams, labApptActive]);



  async function loadRecords() {
    let typeParam = definition.id;
    if (typeParam === 'hiv-enrollment' || typeParam === 'hiv-followup') {
      typeParam = ''; // Fetch all types
    }
    const data = await axiosClient.get('', apiRoute('workflows', { type: typeParam }));
    let fetchedRecords = data.records || [];
    if (definition.id === 'hiv-enrollment') {
      fetchedRecords = fetchedRecords.filter(r => r.type === 'adult-hiv-enrollment' || r.type === 'pediatric-hiv-enrollment');
    } else if (definition.id === 'hiv-followup') {
      fetchedRecords = fetchedRecords.filter(r => r.type === 'adult-hiv-followup' || r.type === 'pediatric-hiv-followup');
    }
    setRecords(fetchedRecords);
  }

  useEffect(() => {
    setActiveTab(0);
    const baseDef = (definition.id === 'hiv-enrollment')
      ? workflowDefinitions['adult-hiv-enrollment']
      : (definition.id === 'hiv-followup' ? workflowDefinitions['adult-hiv-followup'] : definition);
    setFormData(buildInitialData(baseDef));
    savedSnapshotRef.current = null;
    setEditingId('');
    setMessage('');
    setError('');
    loadRecords().catch((err) => setError(err.message));
  }, [definition.id]);

  useEffect(() => {
    setFormData((current) => {
      const initial = buildInitialData(resolvedDefinition);
      return {
        ...initial,
        ...current
      };
    });
    setActiveTab(0);
  }, [resolvedDefinition.id]);

  const isHivFollowUp = definition.id === 'hiv-followup' || resolvedDefinition.id === 'adult-hiv-followup' || resolvedDefinition.id === 'pediatric-hiv-followup';

  function triggerWhoStagePopup(stageValue) {
    let title = '';
    let conditions = [];
    
    if (stageValue.includes('Stage IV') || stageValue.includes('Stade OMS IV')) {
      title = 'WHO Stage IV Conditions';
      conditions = [
        'HIV wasting syndrome / Syndrome de dépérissement dû au VIH',
        'Pneumocystis pneumonia (PCP) / Pneumonie à Pneumocystis',
        'Recurrent severe bacterial pneumonia / Pneumonie bactérienne sévère récurrente',
        'Chronic herpes simplex infection / Infection chronique à virus herpès simplex',
        'Oesophageal candidiasis / Candidose œsophagienne',
        'Extrapulmonary TB / Tuberculose extra-pulmonaire',
        'Kaposi sarcoma / Sarcome de Kaposi',
        'CMV infection / Infection à cytomégalovirus',
        'CNS toxoplasmosis / Toxoplasmose du SNC',
        'HIV encephalopathy / Encéphalopathie due au VIH',
        'Extrapulmonary cryptococcosis / Cryptococcose extra-pulmonaire'
      ];
    } else if (stageValue.includes('Stage III') || stageValue.includes('Stade OMS III')) {
      title = 'WHO Stage III Conditions';
      conditions = [
        'Unexplained severe weight loss (>10%) / Perte de poids sévère inexpliquée (>10%)',
        'Unexplained chronic diarrhea (>1 month) / Diarrhée chronique inexpliquée (>1 mois)',
        'Unexplained persistent fever (>1 month) / Fièvre persistante inexpliquée (>1 mois)',
        'Persistent oral candidiasis / Candidose buccale persistante',
        'Oral hairy leukoplakia / Leucoplasie chevelue buccale',
        'Pulmonary tuberculosis (TB) / Tuberculose pulmonaire',
        'Severe presumed bacterial infections / Infections bactériennes sévères présumées'
      ];
    } else if (stageValue.includes('Stage II') || stageValue.includes('Stade OMS II')) {
      title = 'WHO Stage II Conditions';
      conditions = [
        'Moderate unexplained weight loss (<10%) / Perte de poids modérée inexpliquée (<10%)',
        'Recurrent respiratory tract infections / Infections récurrentes des voies respiratoires',
        'Herpes zoster / Zona',
        'Angular cheilitis / Perlèche',
        'Recurrent oral ulcerations / Ulcérations buccales récurrentes',
        'Papular pruritic eruptions / Éruptions papulo-prurigineuses',
        'Seborrhoeic dermatitis / Dermatite séborrhéique',
        'Fungal nail infections / Infections fongiques des ongles'
      ];
    } else if (stageValue.includes('Stage I') || stageValue.includes('Stade OMS I')) {
      title = 'WHO Stage I Conditions';
      conditions = [
        'Asymptomatic / Asymptomatique',
        'Persistent generalized lymphadenopathy (PGL) / Polyadénopathie généralisée persistante'
      ];
    }

    if (conditions.length === 0) return;

    const htmlOptions = conditions.map((cond, idx) => `
      <div style="display: flex; align-items: start; margin-bottom: 8px; text-align: left;">
        <input type="checkbox" id="who-cond-${idx}" value="${cond}" style="margin-right: 10px; margin-top: 4px;" class="who-condition-checkbox">
        <label for="who-cond-${idx}" style="font-size: 14px; line-height: 1.4; color: #333; font-weight: normal; margin: 0; cursor: pointer;">${cond}</label>
      </div>
    `).join('');

    Swal.fire({
      title: title,
      html: `
        <p style="text-align: left; font-size: 14px; margin-bottom: 15px;">Select all conditions that confirm this clinical stage:</p>
        <div style="max-height: 300px; overflow-y: auto; border: 1px solid #ccc; padding: 10px; border-radius: 5px; background: #fafafa;">
          ${htmlOptions}
        </div>
      `,
      icon: 'info',
      showCancelButton: true,
      confirmButtonText: 'Save Conditions',
      cancelButtonText: 'Skip',
      width: '600px',
      preConfirm: () => {
        const checkboxes = document.querySelectorAll('.who-condition-checkbox:checked');
        return Array.from(checkboxes).map(cb => cb.value);
      }
    }).then((result) => {
      if (result.isConfirmed) {
        const selected = result.value || [];
        if (selected.length > 0) {
          setFormData(prev => ({
            ...prev,
            whoStageConditions: selected.join(' | ')
          }));
        }
      }
    });
  }

  /* ── Auto-save: debounced draft save after every user edit ────────── */
  function scheduleAutoSave() {
    dirtyRef.current = true;
    clearTimeout(autoSaveTimer.current);
    autoSaveTimer.current = setTimeout(doAutoSave, 2000);
  }

  async function doAutoSave() {
    if (saveBusyRef.current) { autoSaveTimer.current = setTimeout(doAutoSave, 1500); return; }
    const data = formDataRef.current;
    if (!dirtyRef.current || !data?.clientId) return;
    saveBusyRef.current = true;
    setSaveState('saving');
    try {
      const payload = {
        id: editingIdRef.current,
        type: resolvedDefinition.id,
        clientId: data.clientId,
        recordDate: data.recordDate,
        status: data.status || 'Draft',
        summary: recordSummary(resolvedDefinition, data),
        data
      };
      const resp = await axiosClient.post('', payload, apiRoute('workflows'));
      if (resp.record?.id) {
        setEditingId(resp.record.id);
        setRecords((current) => [resp.record, ...current.filter((r) => r.id !== resp.record.id)]);
      }
      dirtyRef.current = false;
      savedSnapshotRef.current = JSON.stringify(data);
      setSaveState('saved');
    } catch (err) {
      setSaveState('error');
      // keep dirty flag so the next edit retries
    } finally {
      saveBusyRef.current = false;
      if (dirtyRef.current) scheduleAutoSave();
    }
  }

  useEffect(() => () => clearTimeout(autoSaveTimer.current), []);

  /* 12 Dec 2026: auto-save EVERY change of the form, not only the fields that go through updateValue():
     the physical examination grid, symptom ticks, tables, values filled in from the client or the queue,
     choices made in the pop-up windows... A change is anything that makes the form differ from what was
     last loaded or saved; nothing is saved until a client is chosen. */
  const savedSnapshotRef = useRef(null);
  useEffect(() => {
    const snap = JSON.stringify(formData);
    if (savedSnapshotRef.current === null) { savedSnapshotRef.current = snap; return; }
    if (snap === savedSnapshotRef.current) return;
    if (!formData?.clientId) return;
    if (!dirtyRef.current) scheduleAutoSave();
  }, [formData]);

  function markTouched(key) {
    setMissingKeys((current) => (current.includes(key) ? current.filter((k) => k !== key) : current));
  }

  function updateValue(key, value) {
    scheduleAutoSave();
    markTouched(key);
    setFormData((current) => {
      const next = { ...current, [key]: value };

      if (key === 'whoStage' && value) {
        setTimeout(() => triggerWhoStagePopup(value), 50);
      }

      if (key === 'weight' || key === 'height') {
        const w = parseFloat(next.weight);
        const h = parseFloat(next.height) / 100;
        if (!isNaN(w) && !isNaN(h) && h > 0) {
          const bmiVal = w / (h * h);
          let category = '';
          if (bmiVal < 18.5) category = 'Underweight';
          else if (bmiVal <= 24.9) category = 'Normal';
          else if (bmiVal <= 29.9) category = 'Overweight';
          else category = 'Obese';

          next.bmi = `${bmiVal.toFixed(1)} - ${category}`;
        } else {
          next.bmi = '';
        }
      }

      // PrEP Management validation logic
      if (definition.id === 'prep-management') {
        // HIV Positive - End form and refer to ART
        if (key === 'finalHivResult' && value.includes('Positif')) {
          Swal.fire({
            icon: 'warning',
            title: 'Client HIV Positive',
            text: 'Client is HIV positive. Please enroll in ART service. PrEP form will be stopped.',
            confirmButtonText: 'OK'
          });
          next.eligibilityDecision = 'Non éligible – VIH positif / Not eligible – HIV positive (refer to ART)';
        }

        // Age-based validation
        if (key === 'ageGroup' && value.includes('< 15')) {
          Swal.fire({
            icon: 'warning',
            title: 'Age Restriction',
            text: 'Client is under 15 years and not eligible for PrEP.',
            confirmButtonText: 'OK'
          });
          next.eligibilityDecision = 'Non éligible – Âge (< 15 ans) / Not eligible – Age (< 15 years)';
        }

        // Lenacapavir age restriction
        if (key === 'ageGroup' && value.includes('15–17')) {
          next.lenacapavirEligible = 'Non éligible – âge < 16 ans / Not eligible – age < 16 years';
        }

        // Renal function validation
        if (key === 'calculatedCrCl' || key === 'renalAssessment') {
          const crCl = parseFloat(next.calculatedCrCl);
          if (!isNaN(crCl) && crCl < 60) {
            Swal.fire({
              icon: 'warning',
              title: 'Renal Function Alert',
              text: 'CrCl < 60 mL/min. Client is not eligible for Oral PrEP.',
              confirmButtonText: 'OK'
            });
            next.renalAssessment = 'CrCl < 60 – Non éligible PrEP orale / CrCl < 60 – Not eligible for Oral PrEP';
          }
        }

        if (key === 'historyRenalDysfunction' && value === 'Oui / Yes') {
          Swal.fire({
            icon: 'warning',
            title: 'Renal Dysfunction',
            text: 'Client has history of renal dysfunction. Not eligible for Oral PrEP.',
            confirmButtonText: 'OK'
          });
          next.renalAssessment = 'CrCl < 60 – Non éligible PrEP orale / CrCl < 60 – Not eligible for Oral PrEP';
        }

        // Hepatitis B - Link to service
        if (key === 'hbsAgResult' && value.includes('Positif')) {
          Swal.fire({
            icon: 'warning',
            title: 'Hepatitis B Positive',
            text: 'Client is HBsAg positive. Please link to HBV service. Client is not eligible for PrEP.',
            confirmButtonText: 'OK'
          });
          next.eligibilityDecision = 'Non éligible – Contre-indication médicale / Not eligible – Medical contraindication';
        }

        // Cabotegravir eligibility
        if (key === 'cabotegravirHistoryLiverDisease' && value === 'Oui / Yes') {
          Swal.fire({
            icon: 'warning',
            title: 'Cabotegravir Ineligible',
            text: 'Client has liver disease. Not eligible for Cabotegravir. Consider other PrEP options.',
            confirmButtonText: 'OK'
          });
          next.cabotegravirEligible = 'Non éligible – condition non remplie / Not eligible – condition not met';
        }

        if (key === 'cabotegravirHistoryHypersensitivity' && value === 'Oui / Yes') {
          Swal.fire({
            icon: 'warning',
            title: 'Cabotegravir Ineligible',
            text: 'Client has hypersensitivity to integrase inhibitors. Not eligible for Cabotegravir. Consider other PrEP options.',
            confirmButtonText: 'OK'
          });
          next.cabotegravirEligible = 'Non éligible – condition non remplie / Not eligible – condition not met';
        }

        // Lenacapavir allergy
        if (key === 'lenacapavirAllergyHistory' && value === 'Oui / Yes') {
          Swal.fire({
            icon: 'warning',
            title: 'Lenacapavir Ineligible',
            text: 'Client has allergy to Lenacapavir. Not eligible. Consider other PrEP options.',
            confirmButtonText: 'OK'
          });
          next.lenacapavirEligible = 'Non éligible – condition non remplie / Not eligible – condition not met';
        }

        // Dapivirine eligibility
        if (key === 'dapivirineHypersensitivityHistory' && value === 'Oui / Yes') {
          Swal.fire({
            icon: 'warning',
            title: 'Dapivirine Ineligible',
            text: 'Client has hypersensitivity to DVR. Not eligible for Dapivirine. Consider other PrEP options.',
            confirmButtonText: 'OK'
          });
          next.dapivirineEligible = 'Non éligible – condition non remplie / Not eligible – condition not met';
        }

        if (key === 'dapivirineVaginalTrauma' && value === 'Oui / Yes') {
          Swal.fire({
            icon: 'warning',
            title: 'Dapivirine Ineligible',
            text: 'Client has vaginal trauma or severe acute ulcerative STIs. Not eligible for Dapivirine. Consider other PrEP options.',
            confirmButtonText: 'OK'
          });
          next.dapivirineEligible = 'Non éligible – condition non remplie / Not eligible – condition not met';
        }
      }

      return next;
    });
  }

  function handleFieldAction(field) {
    if (field.key === 'tptFileView') {
      setShowTptFile(true);
      return;
    }
    if (field.type === 'button' && field.modal) {
      setModalConfig(field.modal);
    }
  }

  /* 12 Dec 2026: choosing a client
     - if this client has a DRAFT of this form (auto-saved earlier), it is re-opened with everything that was
       entered, and auto-save goes on updating that same draft (before, each return started an empty form and
       auto-save created a new draft every time: WF-1519, 1520, 1521...);
     - when another client was in the form, the form starts clean: the fields of the previous client stayed
       (a draft of JUNIOR MUTABAZI held the name, NIDA, sex and DOB of MUKARUGENDO Pelagie). */
  function findClientDraft(clientId) {
    const want = normalizeIdentifier(clientId);
    if (!want) return null;
    const c = clients.find((x) => normalizeIdentifier(x.id) === want);
    const ids = new Set([want, normalizeIdentifier(c?.patientId), normalizeIdentifier(c?.code), normalizeIdentifier(c?.medisoftPatientId)].filter(Boolean));
    return (records || [])
      .filter((r) => /draft/i.test(String(r.status || ''))
        && (ids.has(normalizeIdentifier(r.clientId)) || ids.has(normalizeIdentifier(r.data?.clientId))))
      .sort((a, b) => String(b.updatedAt || b.updated_at || b.recordDate || '').localeCompare(String(a.updatedAt || a.updated_at || a.recordDate || '')))[0] || null;
  }

  function selectClient(clientId) {
    setServedQueueClient(null);
    const current = formDataRef.current || {};
    const sameClient = normalizeIdentifier(current.clientId) === normalizeIdentifier(clientId);
    if (clientId && !sameClient) {
      const draft = findClientDraft(clientId);
      if (draft && draft.id !== editingIdRef.current) {
        editRecord(draft);
        setMessage(`Draft of ${draft.recordDate || 'this client'} re-opened - auto-save continues on it.`);
        return;
      }
      if (current.clientId) {
        /* another client: clean form (same record date), then this client's details are filled in */
        setEditingId('');
        clearTimeout(autoSaveTimer.current);
        dirtyRef.current = false;
        setFormData({ ...buildInitialData(resolvedDefinition), clientId, recordDate: current.recordDate || today() });
        savedSnapshotRef.current = null;
        setMessage('');
        return;
      }
    }
    updateValue('clientId', clientId);
  }

  function serveQueuedPatient(queueItem) {
    const queueClientId = String(queueItem?.clientId || '');
    const queueIdentifiers = [
      queueItem?.patientId,
      queueItem?.patientCode,
      queueItem?.patient_code,
      queueItem?.code,
      queueItem?.nationalId,
      queueItem?.nida,
      queueItem?.upid
    ].filter(Boolean).map(normalizeIdentifier);
    const client = clients.find((candidate) => String(candidate.id || '') === queueClientId)
      || clients.find((candidate) => [
      candidate.id,
      candidate.patientId,
      candidate.patientCode,
      candidate.patient_code,
      candidate.code,
      candidate.nationalId,
      candidate.nida,
      candidate.upid
      ].some((identifier) => queueIdentifiers.includes(normalizeIdentifier(identifier))));

    const selectedId = client?.id || queueClientId;
    const queueClient = {
      ...(client || {}),
      id: selectedId,
      clientId: selectedId,
      fullName: client?.fullName || queueItem?.clientName || '',
      patientId: client?.patientId || client?.code || queueItem?.patientId || queueItem?.code || '',
      code: client?.code || queueItem?.code || queueItem?.patientId || '',
      nationalId: client?.nationalId || client?.nida || queueItem?.nationalId || queueItem?.nida || '',
      upid: client?.upid || queueItem?.upid || '',
      sex: client?.sex || queueItem?.sex || '',
      age: client?.age ?? queueItem?.age ?? '',
      dob: client?.dob || queueItem?.dob || '',
      phone: client?.phone || queueItem?.phone || ''
    };
    setServedQueueClient(queueClient);
    setFormData((current) => {
      const next = { ...current, clientId: selectedId };
      if (queueClient) {
        const fields = {
          upid: queueClient.upid,
          tracnet: queueClient.tracnet || queueItem?.tracnet,
          phone: queueClient.phone,
          sex: queueClient.sex,
          dob: queueClient.dob,
          nationalId: queueClient.nationalId,
          patientId: queueClient.patientId,
          fullName: queueClient.fullName
        };
        Object.entries(fields).forEach(([field, value]) => {
          if (value) next[field] = value;
        });
      }
      return next;
    });
    requestAnimationFrame(() => document.getElementById('workflow-form')?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
  }

  function newRecord() {
    setEditingId('');
    setServedQueueClient(null);
    setFormData(buildInitialData(resolvedDefinition));
    setMessage('');
    setError('');
    setMissingKeys([]);
    setSaveState('');
    dirtyRef.current = false;
    savedSnapshotRef.current = null;   // the empty form is the new starting point
    clearTimeout(autoSaveTimer.current);
  }

  function editRecord(record) {
    const recordClient = clients.find((client) => client.id === record.clientId);
    setEditingId(record.id);
    
    let targetDef = resolvedDefinition;
    if (recordClient && recordClient.age !== null && recordClient.age !== undefined) {
      const clientAge = Number(recordClient.age);
      if (!isNaN(clientAge)) {
        if (definition.id === 'hiv-enrollment') {
          targetDef = clientAge > 14
            ? workflowDefinitions['adult-hiv-enrollment']
            : workflowDefinitions['pediatric-hiv-enrollment'];
        } else if (definition.id === 'hiv-followup') {
          targetDef = clientAge > 14
            ? workflowDefinitions['adult-hiv-followup']
            : workflowDefinitions['pediatric-hiv-followup'];
        }
      }
    }

    setFormData({
      ...buildInitialData(targetDef),
      ...(record.data || {}),
      clientId: record.clientId || '',
      recordDate: record.recordDate || today(),
      status: record.status || 'Draft'
    });
    setActiveTab(0);
    setMessage('');
    setError('');
    setMissingKeys([]);
    setSaveState('');
    dirtyRef.current = false;
    savedSnapshotRef.current = null;   // the opened record is the new starting point
    clearTimeout(autoSaveTimer.current);
  }

  function collectMissingRequired() {
    const missing = [];
    resolvedDefinition.tabs.forEach((t) => {
      (t.fields || []).forEach((field) => {
        if (!field.required) return;
        if (field.condition && !field.condition(formData)) return; // hidden by skip logic
        const v = formData[field.key];
        if (v === undefined || v === null || v === '' || (Array.isArray(v) && v.length === 0)) {
          missing.push({ key: field.key, label: field.label, tab: t.title });
        }
      });
    });
    return missing;
  }

  async function saveRecord(event) {
    event.preventDefault();
    setMessage('');
    setError('');

    if (!formData.clientId) {
      setError('Select a client before saving / Sélectionnez un client avant d\'enregistrer.');
      return;
    }
    const missing = collectMissingRequired();
    if (missing.length) {
      setMissingKeys(missing.map((m) => m.key));
      setError(`Missing required field${missing.length > 1 ? 's' : ''}: ${missing.slice(0, 6).map((m) => m.label).join(' · ')}${missing.length > 6 ? ` (+${missing.length - 6} more)` : ''}`);
      return;
    }
    if (tdfLocked) {
      const rowRegimens = Object.values(formData).flatMap((v) =>
        Array.isArray(v) ? v.map((r) => r && r.regimen) : []);
      if (isTdfRegimen(formData.regimen) || rowRegimens.some(isTdfRegimen)) {
        setError('TDF/Tenofovir-containing regimens are not allowed when the client weighs less than 30 kg. / Les schémas contenant du TDF sont interdits si le poids est < 30 kg.');
        return;
      }
    }

    clearTimeout(autoSaveTimer.current);
    saveBusyRef.current = true;
    try {
      const payload = {
        id: editingId,
        type: resolvedDefinition.id,
        clientId: formData.clientId,
        recordDate: formData.recordDate,
        status: formData.status || 'Draft',
        summary: recordSummary(resolvedDefinition, formData),
        data: formData
      };
      const data = await axiosClient.post('', payload, apiRoute('workflows'));
      setEditingId(data.record?.id || '');
      setMessage(data.message || 'Saved.');
      setSaveState('saved');
      dirtyRef.current = false;
      if (data.record) {
        setRecords((current) => {
          const next = current.filter((record) => record.id !== data.record.id);
          return [data.record, ...next];
        });
      }
      await loadRecords();
      await onSaved?.();
    } catch (err) {
      setError(err.message);
    } finally {
      saveBusyRef.current = false;
    }
  }

  const tab = resolvedDefinition.tabs[activeTab] || resolvedDefinition.tabs[0];
  if (!tab) {
    return (
      <div className="workflow-layout" style={{ gridTemplateColumns: '1fr' }}>
        <section className="panel workflow-form">
          <div className="workflow-head">
            <div>
              <span className="eyebrow">MEDISOFT-STYLE WORKFLOW</span>
              <h2>{definition.title}</h2>
              <p>{definition.subtitle}</p>
            </div>
          </div>
          <div style={{ padding: '40px 24px', textAlign: 'center', color: '#64748b' }}>
            <p style={{ fontSize: '15px', marginBottom: '8px' }}>Sélectionnez un client pour commencer / Select a client to begin.</p>
            <p style={{ fontSize: '13px', color: '#94a3b8' }}>Ce formulaire est disponible une fois qu&apos;un client est sélectionné. / This form is available once a client is selected.</p>
          </div>
        </section>
      </div>
    );
  }

  return (
    <div className="workflow-layout" style={{ gridTemplateColumns: '1fr' }}>
      <section className="panel workflow-form">
        <div className="section-title span-2" style={{ borderBottom: '1px solid #E4E7EC', paddingBottom: '14px', marginBottom: '16px', display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: '12px' }}>
          <div>
            <span className="eyebrow" style={{ display: 'block', fontSize: '10px', fontWeight: '800', color: '#64748b', letterSpacing: '1px', textTransform: 'uppercase', marginBottom: '4px' }}>
              MEDISOFT CLINICAL WORKFLOW
            </span>
            <h2 style={{ fontSize: '20px', fontWeight: '800', color: '#0f172a', margin: 0 }}>
              {definition.id === 'hiv-enrollment' || definition.id === 'hiv-followup' ? definition.title : resolvedDefinition.title}
            </h2>
            <p style={{ fontSize: '12.5px', color: '#64748b', margin: '4px 0 0', fontWeight: 'normal' }}>
              {definition.id === 'hiv-enrollment' || definition.id === 'hiv-followup' ? definition.subtitle : resolvedDefinition.subtitle}
            </p>
          </div>
          <div className="cbs-form-actions" style={{ display: 'flex', gap: '8px', alignItems: 'center' }}>
            {saveState === 'saving' && (
              <span className="autosave-pill saving"><RefreshCcw size={11} className="spin" /> Auto-saving…</span>
            )}
            {saveState === 'saved' && (
              <span className="autosave-pill saved"><CheckCircle2 size={11} /> Auto-saved</span>
            )}
            {saveState === 'error' && (
              <span className="autosave-pill error"><AlertTriangle size={11} /> Auto-save failed</span>
            )}
            <button type="button" className="secondary-btn" style={{ display: 'inline-flex', alignItems: 'center', gap: '6px' }} onClick={newRecord}>
              <RefreshCcw size={14} />
              Reset / Réinitialiser
            </button>
          </div>
        </div>

        {message && <div className="success">{message}</div>}
        {error && <div className="alert">{error}</div>}

        <WaitingQueuePanel 
          queue={serviceQueue} 
          serviceName="this service point" 
          onServePatient={(_, item) => serveQueuedPatient(item)} 
        />        <form id="workflow-form" onSubmit={saveRecord}>
          <div className="patient-strip">
            <label className="client-search-field">
              Client
              <div style={{ display: 'flex', gap: '8px', alignItems: 'center' }}>
                <div style={{ flex: 1 }}>
                  <ClientSearchInput 
                    clients={clients} 
                    value={formData.clientId} 
                    onChange={selectClient} 
                  />
                </div>
                {selectedClient && (definition.id === 'hiv-followup') && (
                  <button
                    type="button"
                    className="secondary-btn"
                    style={{ whiteSpace: 'nowrap', minHeight: '38px', padding: '0 14px' }}
                    onClick={() => setModalConfig({
                      title: 'Clinical History',
                      sections: [
                        { key: 'clinicalHistory', label: 'Clinical History for Client', type: 'history' },
                        { key: 'bmiTrend', label: 'BMI Evolution Trend', type: 'chart' },
                        { key: 'biologicalFollowup', label: 'Biological Follow-up', type: 'biological', guideline: 'MoH/RBC' }
                      ]
                    })}
                  >
                    View Clinical History
                  </button>
                )}
              </div>
            </label>
            <label>
              Record Date
              <input type="date" value={formData.recordDate || ''} onChange={(event) => updateValue('recordDate', event.target.value)} />
            </label>
            <label>
              Status
              <select value={formData.status || 'Draft'} onChange={(event) => updateValue('status', event.target.value)}>
                <option>Draft</option>
                <option>Submitted</option>
                <option>Completed</option>
                <option>Cancelled</option>
              </select>
            </label>
            {/* Action buttons moved to the top CBS-style section-title header */}
          </div>

          {selectedClient && (
            <div className="client-banner" style={{ display: 'flex', flexDirection: 'column', alignItems: 'stretch', gap: '8px' }}>
              <div style={{ display: 'flex', flexWrap: 'wrap', gap: '16px', alignItems: 'center' }}>
                <strong>{selectedClient.fullName}</strong>
                <span>{selectedClient.sex || 'Unknown sex'} / {selectedClient.age ?? 'N/A'} years</span>
                <span>{selectedClient.patientId || selectedClient.code || selectedClient.id}</span>
                <span>{selectedClient.phone || 'No phone'}</span>
                {selectedClient.dob && <span>DOB: {selectedClient.dob}</span>}
                {(selectedClient.nationalId || selectedClient.nida) && <span>NIDA: {selectedClient.nationalId || selectedClient.nida}</span>}
                {selectedClient.upid && <span>UPID: {selectedClient.upid}</span>}
              </div>
              {(selectedClient.fatherName || selectedClient.motherName || selectedClient.diagnosisDate || selectedClient.hivPositiveDate) && (
                <div style={{ borderTop: '1px dashed #cbd5e1', paddingTop: '8px', marginTop: '4px', display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: '12px', fontSize: '12px', color: '#6B7280' }}>
                  {selectedClient.fatherName && (
                    <div><strong>Father:</strong> {selectedClient.fatherName}</div>
                  )}
                  {selectedClient.motherName && (
                    <div><strong>Mother:</strong> {selectedClient.motherName}</div>
                  )}
                  {selectedClient.diagnosisDate && (
                    <div><strong>Diagnostic Date:</strong> {selectedClient.diagnosisDate}</div>
                  )}
                  {selectedClient.hivPositiveDate && (
                    <div><strong>HIV Positive Test Date:</strong> {selectedClient.hivPositiveDate}</div>
                  )}
                </div>
              )}
            </div>
          )}

          {isHivFollowUp ? (
            <div className="vl-menu cbs-menu" role="tablist" style={{ marginBottom: '20px', gap: '6px', width: '100%' }}>
              {resolvedDefinition.tabs.map((item, index) => {
                const config = FOLLOWUP_TAB_CONFIGS[item.title] || { icon: ClipboardList, color: '#6B7280' };
                const Icon = config.icon;
                const color = config.color;
                const active = index === activeTab;
                return (
                  <button
                    key={item.title}
                    type="button"
                    role="tab"
                    aria-selected={active}
                    className={active ? 'active' : ''}
                    onClick={() => setActiveTab(index)}
                    style={active ? { borderLeft: `4px solid ${color}`, background: hexToRgba(color, 0.08), fontWeight: '700' } : { borderLeft: '4px solid transparent' }}
                  >
                    <Icon size={14} style={{ color }} />
                    <span style={{ fontSize: '12px' }}>{item.title}</span>
                  </button>
                );
              })}
            </div>
          ) : (
            <div className="tabs">
              {resolvedDefinition.tabs.map((item, index) => (
                <button
                  key={item.title}
                  type="button"
                  className={index === activeTab ? 'active' : 'available'}
                  onClick={() => setActiveTab(index)}
                >
                  {item.title}
                </button>
              ))}
            </div>
          )}

          <div className="tab-panel">
            {!isHivFollowUp && (
              <WorkflowGeneralExplanation workflowId={resolvedDefinition.id} tabTitle={tab?.title} />
            )}
            {tab.title === 'TPT Info' && (
              <div style={{
                background: 'linear-gradient(135deg, rgba(37, 99, 235, 0.08), rgba(37, 99, 235, 0.04))',
                border: '1px solid rgba(37, 99, 235, 0.25)',
                borderRadius: '10px',
                padding: '16px',
                marginBottom: '20px',
                display: 'flex',
                alignItems: 'center',
                gap: '12px'
              }}>
                <div style={{ background: 'rgba(37, 99, 235, 0.1)', width: '40px', height: '40px', borderRadius: '8px', display: 'grid', placeItems: 'center', color: '#2563eb' }}>
                  <ClipboardList size={22} />
                </div>
                <div>
                  <h3 style={{ margin: 0, fontSize: '15px', fontWeight: '800', color: '#1e3a8a', textTransform: 'uppercase', letterSpacing: '0.5px' }}>FICHE INDIVIDUELLE TPT</h3>
                  <p style={{ margin: '3px 0 0', fontSize: '11px', color: '#64748b' }}>Individual Tuberculosis Preventive Therapy (TPT) screening, initiation card, and monthly follow-up registry.</p>
                </div>
              </div>
            )}

            {tab.title === 'NCDs Screening' && (
              <div style={{ display: 'flex', flexDirection: 'column', gap: '20px', marginBottom: '20px' }}>
                {/* Header Banner */}
                <div style={{
                  background: 'linear-gradient(135deg, rgba(234, 88, 12, 0.08), rgba(234, 88, 12, 0.04))',
                  border: '1px solid rgba(234, 88, 12, 0.25)',
                  borderRadius: '10px',
                  padding: '16px',
                  display: 'flex',
                  alignItems: 'center',
                  gap: '12px'
                }}>
                  <div style={{ background: 'rgba(234, 88, 12, 0.1)', width: '40px', height: '40px', borderRadius: '8px', display: 'grid', placeItems: 'center', color: '#ea580c' }}>
                    <Sparkles size={22} />
                  </div>
                  <div>
                    <h3 style={{ margin: 0, fontSize: '15px', fontWeight: '800', color: '#c2410c', textTransform: 'uppercase', letterSpacing: '0.5px' }}>NON-COMMUNICABLE DISEASES (NCDs) SCREENING</h3>
                    <p style={{ margin: '3px 0 0', fontSize: '11px', color: '#64748b' }}>Integrated screening registry for Diabetes, Cardiovascular Diseases, Breast Cancer, and Cervical Cancer.</p>
                  </div>
                </div>

                {/* Sub-Buttons / Screening Cards Grid */}
                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))', gap: '14px' }}>
                  
                  {/* Card 1: Diabetes Screening */}
                  <div 
                    onClick={() => setActiveNcdModal('diabetes')}
                    style={{
                      background: 'white',
                      border: '1px solid #e2e8f0',
                      borderRadius: '10px',
                      padding: '16px',
                      cursor: 'pointer',
                      transition: 'all 0.2s ease',
                      boxShadow: '0 2px 6px rgba(0,0,0,0.02)',
                      borderTop: '4px solid #f97316'
                    }}
                    onMouseEnter={e => { e.currentTarget.style.transform = 'translateY(-2px)'; e.currentTarget.style.boxShadow = '0 6px 16px rgba(0,0,0,0.06)'; }}
                    onMouseLeave={e => { e.currentTarget.style.transform = 'none'; e.currentTarget.style.boxShadow = '0 2px 6px rgba(0,0,0,0.02)'; }}
                  >
                    <div style={{ display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '8px' }}>
                      <div style={{ background: 'rgba(249, 115, 22, 0.1)', width: '32px', height: '32px', borderRadius: '6px', display: 'grid', placeItems: 'center', color: '#f97316' }}>
                        <Activity size={16} />
                      </div>
                      <h4 style={{ margin: 0, fontSize: '13px', fontWeight: '700', color: '#1e293b' }}>Diabetes Screening</h4>
                    </div>
                    <p style={{ margin: 0, fontSize: '11px', color: '#64748b', lineHeight: '1.4' }}>Assess family history, glucose levels (FBG/RBG), and symptoms.</p>
                    <span className="vl-pill info" style={{ fontSize: '10px', marginTop: '10px', display: 'inline-block' }}>
                      Status: {formData.diabetesScreeningStatus || 'Not screened'}
                    </span>
                  </div>

                  {/* Card 2: Cardiovascular Disease Screening */}
                  <div 
                    onClick={() => setActiveNcdModal('cvd')}
                    style={{
                      background: 'white',
                      border: '1px solid #e2e8f0',
                      borderRadius: '10px',
                      padding: '16px',
                      cursor: 'pointer',
                      transition: 'all 0.2s ease',
                      boxShadow: '0 2px 6px rgba(0,0,0,0.02)',
                      borderTop: '4px solid #ef4444'
                    }}
                    onMouseEnter={e => { e.currentTarget.style.transform = 'translateY(-2px)'; e.currentTarget.style.boxShadow = '0 6px 16px rgba(0,0,0,0.06)'; }}
                    onMouseLeave={e => { e.currentTarget.style.transform = 'none'; e.currentTarget.style.boxShadow = '0 2px 6px rgba(0,0,0,0.02)'; }}
                  >
                    <div style={{ display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '8px' }}>
                      <div style={{ background: 'rgba(239, 68, 68, 0.1)', width: '32px', height: '32px', borderRadius: '6px', display: 'grid', placeItems: 'center', color: '#ef4444' }}>
                        <Heart size={16} />
                      </div>
                      <h4 style={{ margin: 0, fontSize: '13px', fontWeight: '700', color: '#1e293b' }}>CVD Screening</h4>
                    </div>
                    <p style={{ margin: 0, fontSize: '11px', color: '#64748b', lineHeight: '1.4' }}>Track hypertension, blood pressure, heart rate, and lipid risks.</p>
                    <span className="vl-pill danger" style={{ fontSize: '10px', marginTop: '10px', display: 'inline-block' }}>
                      Status: {formData.cvdScreeningStatus || 'Not screened'}
                    </span>
                  </div>

                  {/* Card 3: Breast Cancer Screening */}
                  <div 
                    onClick={() => { setBreastStage(1); setActiveNcdModal('breast'); }}
                    style={{
                      background: 'white',
                      border: '1px solid #e2e8f0',
                      borderRadius: '10px',
                      padding: '16px',
                      cursor: 'pointer',
                      transition: 'all 0.2s ease',
                      boxShadow: '0 2px 6px rgba(0,0,0,0.02)',
                      borderTop: '4px solid #ec4899'
                    }}
                    onMouseEnter={e => { e.currentTarget.style.transform = 'translateY(-2px)'; e.currentTarget.style.boxShadow = '0 6px 16px rgba(0,0,0,0.06)'; }}
                    onMouseLeave={e => { e.currentTarget.style.transform = 'none'; e.currentTarget.style.boxShadow = '0 2px 6px rgba(0,0,0,0.02)'; }}
                  >
                    <div style={{ display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '8px' }}>
                      <div style={{ background: 'rgba(236, 72, 153, 0.1)', width: '32px', height: '32px', borderRadius: '6px', display: 'grid', placeItems: 'center', color: '#ec4899' }}>
                        <Sparkles size={16} />
                      </div>
                      <h4 style={{ margin: 0, fontSize: '13px', fontWeight: '700', color: '#1e293b' }}>Breast Cancer</h4>
                    </div>
                    <p style={{ margin: 0, fontSize: '11px', color: '#64748b', lineHeight: '1.4' }}>Document Clinical Breast Examinations (CBE) and self-exam education.</p>
                    <span className="vl-pill info" style={{ fontSize: '10px', marginTop: '10px', display: 'inline-block', background: '#fce7f3', color: '#db2777' }}>
                      Status: {formData.breastCancerScreeningStatus || 'Not screened'}
                    </span>
                  </div>

                  {/* Card 4: Cervical Cancer Screening */}
                  <div 
                    onClick={() => { setCervicalStage(1); setActiveNcdModal('cervical'); }}
                    style={{
                      background: 'white',
                      border: '1px solid #e2e8f0',
                      borderRadius: '10px',
                      padding: '16px',
                      cursor: 'pointer',
                      transition: 'all 0.2s ease',
                      boxShadow: '0 2px 6px rgba(0,0,0,0.02)',
                      borderTop: '4px solid #0d9488'
                    }}
                    onMouseEnter={e => { e.currentTarget.style.transform = 'translateY(-2px)'; e.currentTarget.style.boxShadow = '0 6px 16px rgba(0,0,0,0.06)'; }}

                    onMouseLeave={e => { e.currentTarget.style.transform = 'none'; e.currentTarget.style.boxShadow = '0 2px 6px rgba(0,0,0,0.02)'; }}
                  >
                    <div style={{ display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '8px' }}>
                      <div style={{ background: 'rgba(13, 148, 136, 0.1)', width: '32px', height: '32px', borderRadius: '6px', display: 'grid', placeItems: 'center', color: '#0d9488' }}>
                        <Shield size={16} />
                      </div>
                      <h4 style={{ margin: 0, fontSize: '13px', fontWeight: '700', color: '#1e293b' }}>Cervical Cancer</h4>
                    </div>
                    <p style={{ margin: 0, fontSize: '11px', color: '#64748b', lineHeight: '1.4' }}>Track Visual Inspections with Acetic Acid (VIA) and thermo interventions.</p>
                    <span className="vl-pill success" style={{ fontSize: '10px', marginTop: '10px', display: 'inline-block' }}>
                      Status: {formData.cervicalCancerScreeningStatus || 'Not screened'}
                    </span>
                  </div>

                </div>
              </div>
            )}

            {['adult-hiv-followup', 'pediatric-hiv-followup', 'hiv-followup'].includes(resolvedDefinition.id)
              && tab.title === 'Biological Monitoring' && (
              <ClientLabResultsPanel clientId={formData.clientId} />
            )}

            {(tab.fields || []).length > 0 && (() => {
              /* 12 Dec 2026: the address (Province / District / Sector / Cell / Village) on ONE line, at the
                 place of its first field; the other fields keep their order and layout */
              const ADDRESS_KEYS = ['province', 'district', 'sector', 'cell', 'village'];
              const addressFields = (tab.fields || []).filter((f) => ADDRESS_KEYS.includes(f.key)
                && f.type !== 'heading' && !(f.condition && !f.condition(formData)));
              const fieldLabel = (field) => (
                <label key={field.key} data-field={field.key} className={`${field.type === 'textarea' ? 'span-2' : ''} ${missingKeys.includes(field.key) ? 'field-missing' : ''}`}>
                  {field.label}
                  {field.required && <span className="req-star" title="Required / Obligatoire">*</span>}
                  <FieldInput
                    field={field}
                    value={formData[field.key]}
                    onChange={(value) => updateValue(field.key, value)}
                    onAction={handleFieldAction}
                    tdfLocked={tdfLocked}
                  />
                  {/* 13 Dec 2026: is this vital sign normal? (age of the chosen client) */}
                  {VITAL_KEYS.includes(field.key) && (() => {
                    const v = assessVital(field.key, formData[field.key], selectedClient?.age ?? formData.age);
                    return v ? <span className={`vital-note vital-${v.level}`}>{v.level === 'ok' ? '✓ ' : '⚠ '}{v.text}</span> : null;
                  })()}
                </label>
              );
              return (
              <div className="form-grid">
                {(tab.fields || []).map((field) => {
                  if (addressFields.length > 1 && ADDRESS_KEYS.includes(field.key) && field.type !== 'heading') {
                    if (field.key !== addressFields[0].key) return null;
                    return (
                      <div key="address-row" className="wf-address-row"
                           style={{ gridColumn: '1 / -1', display: 'grid', gridTemplateColumns: `repeat(${addressFields.length}, minmax(0, 1fr))`, gap: '12px' }}>
                        {/* 12 Dec 2026: linked lists (Province > District > Sector > Cell > Village) that can be changed */}
                        <AddressSelects fields={addressFields} formData={formData} onChange={updateValue} missingKeys={missingKeys} />
                      </div>
                    );
                  }
                  if (field.type === 'heading') {
                    return (
                      <div key={field.key} className="span-2" style={{ gridColumn: '1 / -1', fontSize: '13px', fontWeight: 800, color: '#0f172a', textTransform: 'uppercase', letterSpacing: '0.4px', borderBottom: '1px solid #e2e8f0', paddingBottom: '4px', marginTop: '8px' }}>
                        {field.label}
                      </div>
                    );
                  }
                  if (field.condition && !field.condition(formData)) {
                    return null;
                  }
                  if (field.type === 'button') {
                    return (
                      <div key={field.key} style={{ display: 'flex', alignItems: 'flex-end', minHeight: '38px' }}>
                        <FieldInput
                          field={field}
                          value={formData[field.key]}
                          onChange={(value) => updateValue(field.key, value)}
                          onAction={handleFieldAction}
                          tdfLocked={tdfLocked}
                        />
                      </div>
                    );
                  }
                  return fieldLabel(field);
                })}
              </div>
              );
            })()}

            {(tab.tables || []).map((table) => {
              if (table.key === 'stiScreening') {
                return (
                  <StiScreeningForm
                    key={table.key}
                    formData={formData}
                    onChange={updateValue}
                  />
                );
              }
              if (table.key === 'heiInvestigation') {
                return (
                  <InvestigationHeiForm
                    key={table.key}
                    formData={formData}
                    onChange={updateValue}
                  />
                );
              }
              if (table.key === 'physicalExams') {
                return (
                  <PhysicalExamForm
                    key={table.key}
                    formData={formData}
                    onChange={updateValue}
                  />
                );
              }
              if (table.key === 'outcomeLabTests') {
                return (
                  <OutcomeLabTests
                    key={table.key}
                    formData={formData}
                    onChange={updateValue}
                  />
                );
              }
              /* Real OPD-style laboratory ordering for laboratory-type next
                 appointments: catalog search + quick picks. These are SCHEDULED
                 exams - the orders are dated for the appointment day and surface
                 in the laboratory queue on the morning the client returns. */
              if (table.key === 'outcomeLabOrder') {
                return (
                  <div key={table.key} style={{ gridColumn: '1 / -1' }}>
                    <ArtLabPanel
                      client={selectedClient}
                      orderDate={labApptDate}
                      heading="Lab tests / Examens de laboratoire"
                      subheading={labApptDate
                        ? `Scheduled for ${labApptDate} — they appear in the laboratory queue on that date`
                        : 'Sent to the shared laboratory queue'}
                    />
                  </div>
                );
              }
              return (
                <ChildTable
                  key={table.key}
                  table={table}
                  rows={formData[table.key] || []}
                  onRowsChange={(rows) => updateValue(table.key, rows)}
                  tdfLocked={tdfLocked}
                />
              );
            })}
          </div>
        </form>
      </section>

      {modalConfig && (
        <ClinicalHistoryModal
          config={modalConfig}
          client={selectedClient}
          onClose={() => setModalConfig(null)}
        />
      )}

      {showTptFile && (
        <TptFileModal
          formData={formData}
          client={selectedClient}
          onClose={() => setShowTptFile(false)}
        />
      )}

      {activeNcdModal && (
        <div style={{
          position: 'fixed',
          top: 0,
          left: 0,
          right: 0,
          bottom: 0,
          background: 'rgba(15, 23, 42, 0.35)',
          backdropFilter: 'blur(5px)',
          display: 'grid',
          placeItems: 'center',
          zIndex: 1000,
          padding: '16px'
        }}>
          <div style={{
            background: 'white',
            borderRadius: '12px',
            border: '1px solid #e2e8f0',
            boxShadow: '0 10px 25px -5px rgba(0,0,0,0.1), 0 8px 10px -6px rgba(0,0,0,0.1)',
            width: '100%',
            maxWidth: (activeNcdModal === 'breast' || activeNcdModal === 'cervical') ? '950px' : '600px',
            maxHeight: '90vh',
            display: 'flex',
            flexDirection: 'column'
          }}>
            {/* Modal Header */}
            <div style={{
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'space-between',
              padding: '16px 20px',
              borderBottom: '1px solid #f1f5f9',
              background: '#f8fafc',
              borderTopLeftRadius: '12px',
              borderTopRightRadius: '12px'
            }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                {activeNcdModal === 'diabetes' && <Activity size={18} style={{ color: '#f97316' }} />}
                {activeNcdModal === 'cvd' && <Heart size={18} style={{ color: '#ef4444' }} />}
                {activeNcdModal === 'breast' && <Sparkles size={18} style={{ color: '#ec4899' }} />}
                {activeNcdModal === 'cervical' && <Shield size={18} style={{ color: '#0d9488' }} />}
                <h3 style={{ margin: 0, fontSize: '15px', fontWeight: '800', color: '#0f172a' }}>
                  {activeNcdModal === 'diabetes' && 'FICHE DE DÉPISTAGE DU DIABÈTE (Diabetes)'}
                  {activeNcdModal === 'cvd' && 'DÉPISTAGE DES MALADIES CARDIOVASCULAIRES (CVD)'}
                  {activeNcdModal === 'breast' && 'DÉPISTAGE DU CANCER DU SEIN (Breast Cancer - MoH/RBC)'}
                  {activeNcdModal === 'cervical' && 'DÉPISTAGE DU CANCER DU COL DE L\'UTÉRUS (Cervical Cancer - MoH/RBC)'}
                </h3>
              </div>
              <button 
                type="button" 
                onClick={() => setActiveNcdModal(null)} 
                style={{ background: 'transparent', border: 0, cursor: 'pointer', color: '#94a3b8' }}
              >
                <X size={18} />
              </button>
            </div>

            {/* Modal Content */}
            <div style={
              (activeNcdModal === 'breast' || activeNcdModal === 'cervical') 
                ? { display: 'flex', width: '100%', flex: 1, overflow: 'hidden' }
                : { padding: '20px', display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: '14px', overflowY: 'auto' }
            }>
              
              {/* Diabetes Modal Forms */}
              {activeNcdModal === 'diabetes' && (
                <>
                  <label>Screening Date
                    <input type="date" value={formData.ncdDiabDate || today()} onChange={e => updateValue('ncdDiabDate', e.target.value)} />
                  </label>
                  <label>Diabetes Family History?
                    <select value={formData.ncdDiabFamilyHistory || ''} onChange={e => updateValue('ncdDiabFamilyHistory', e.target.value)}>
                      <option value="">Select</option>
                      <option value="Yes">Yes</option>
                      <option value="No">No</option>
                      <option value="Unknown">Unknown</option>
                    </select>
                  </label>
                  <label>Blood Glucose Test Type
                    <select value={formData.ncdDiabTestType || ''} onChange={e => updateValue('ncdDiabTestType', e.target.value)}>
                      <option value="">Select</option>
                      <option value="Fasting Blood Glucose (FBG)">Fasting Blood Glucose (FBG)</option>
                      <option value="Random Blood Glucose (RBG)">Random Blood Glucose (RBG)</option>
                      <option value="HbA1c">HbA1c</option>
                      <option value="Not done">Not done</option>
                    </select>
                  </label>
                  <label style={{ display: 'grid', gridTemplateColumns: '1fr 80px', gap: '6px' }}>
                    <span>Glucose Value</span>
                    <span style={{ gridColumn: 2 }}>Unit</span>
                    <input type="number" step="0.1" value={formData.ncdDiabGlucoseValue || ''} onChange={e => updateValue('ncdDiabGlucoseValue', e.target.value)} />
                    <select value={formData.ncdDiabUnit || 'mg/dL'} onChange={e => updateValue('ncdDiabUnit', e.target.value)}>
                      <option value="mg/dL">mg/dL</option>
                      <option value="mmol/L">mmol/L</option>
                    </select>
                  </label>
                  <label className="span-2">Glycemic Symptoms Present
                    <select value={formData.ncdDiabSymptoms || ''} onChange={e => updateValue('ncdDiabSymptoms', e.target.value)}>
                      <option value="">Select</option>
                      <option value="None">None</option>
                      <option value="Polyuria (frequent urination)">Polyuria (frequent urination)</option>
                      <option value="Polydipsia (excessive thirst)">Polydipsia (excessive thirst)</option>
                      <option value="Polyphagia (excessive hunger)">Polyphagia (excessive hunger)</option>
                      <option value="Unexplained weight loss">Unexplained weight loss</option>
                      <option value="Multiple symptoms">Multiple symptoms</option>
                    </select>
                  </label>
                  <label className="span-2">Diabetes Assessment Outcome
                    <select value={formData.ncdDiabAssessment || ''} onChange={e => updateValue('ncdDiabAssessment', e.target.value)}>
                      <option value="">Select</option>
                      <option value="Normal">Normal</option>
                      <option value="Pre-diabetes">Pre-diabetes</option>
                      <option value="Suspected Diabetes - Referred">Suspected Diabetes - Referred</option>
                      <option value="Known Diabetic">Known Diabetic</option>
                    </select>
                  </label>
                </>
              )}

              {/* CVD Modal Forms */}
              {activeNcdModal === 'cvd' && (
                <>
                  <label>Screening Date
                    <input type="date" value={formData.ncdCvdDate || today()} onChange={e => updateValue('ncdCvdDate', e.target.value)} />
                  </label>
                  <label>Hypertension History?
                    <select value={formData.ncdCvdHyperHistory || ''} onChange={e => updateValue('ncdCvdHyperHistory', e.target.value)}>
                      <option value="">Select</option>
                      <option value="Yes">Yes</option>
                      <option value="No">No</option>
                    </select>
                  </label>
                  <label>Systolic Blood Pressure (mmHg)
                    <input type="number" placeholder="e.g. 120" value={formData.ncdCvdSystolic || ''} onChange={e => updateValue('ncdCvdSystolic', e.target.value)} />
                  </label>
                  <label>Diastolic Blood Pressure (mmHg)
                    <input type="number" placeholder="e.g. 80" value={formData.ncdCvdDiastolic || ''} onChange={e => updateValue('ncdCvdDiastolic', e.target.value)} />
                  </label>
                  <label>Heart Rate (bpm)
                    <input type="number" placeholder="e.g. 72" value={formData.ncdCvdHeartRate || ''} onChange={e => updateValue('ncdCvdHeartRate', e.target.value)} />
                  </label>
                  <label>Smoking Status
                    <select value={formData.ncdCvdSmoking || ''} onChange={e => updateValue('ncdCvdSmoking', e.target.value)}>
                      <option value="">Select</option>
                      <option value="Never smoker">Never smoker</option>
                      <option value="Current smoker">Current smoker</option>
                      <option value="Former smoker">Former smoker</option>
                    </select>
                  </label>
                  <label>Cholesterol Level (mg/dL)
                    <input type="number" placeholder="e.g. 180" value={formData.ncdCvdCholesterol || ''} onChange={e => updateValue('ncdCvdCholesterol', e.target.value)} />
                  </label>
                  <label>CVD Risk Classification
                    <select value={formData.ncdCvdRiskCategory || ''} onChange={e => updateValue('ncdCvdRiskCategory', e.target.value)}>
                      <option value="">Select</option>
                      <option value="Low Risk">Low Risk</option>
                      <option value="Moderate Risk">Moderate Risk</option>
                      <option value="High Risk">High Risk</option>
                      <option value="Very High Risk">Very High Risk</option>
                    </select>
                  </label>
                  <label className="span-2">Clinical Action Taken
                    <select value={formData.ncdCvdAction || ''} onChange={e => updateValue('ncdCvdAction', e.target.value)}>
                      <option value="">Select</option>
                      <option value="Routine monitoring">Routine monitoring</option>
                      <option value="Lifestyle counselling">Lifestyle counselling</option>
                      <option value="Refer for clinical workup">Refer for clinical workup</option>
                      <option value="Initiate antihypertensive treatment">Initiate antihypertensive treatment</option>
                    </select>
                  </label>
                </>
              )}

              {/* Cervical Cancer Modal Forms */}
              {activeNcdModal === 'cervical' && (
                <div style={{
                  display: 'flex',
                  flexDirection: 'row',
                  width: '100%',
                  minHeight: '480px',
                  flex: 1
                }}>
                  {/* Left Sidebar Timeline */}
                  <div style={{
                    width: '250px',
                    background: '#f0fdfa',
                    borderRight: '1px solid #cbd5e1',
                    padding: '16px',
                    display: 'flex',
                    flexDirection: 'column',
                    gap: '8px'
                  }}>
                    <span style={{ fontSize: '11px', fontWeight: '800', color: '#0f766e', letterSpacing: '1px', textTransform: 'uppercase', marginBottom: '8px', display: 'block' }}>
                      Étapes du dépistage
                    </span>
                    {[
                      { num: 1, label: '1. Antécédents & Risques' },
                      { num: 2, label: '2. Dépistage Primaire (HPV/VIA)' },
                      { num: 3, label: '3. Triage & Traitement' },
                      { num: 4, label: '4. Biopsie & Références' },
                      { num: 5, label: '5. Suivi & Résultats' }
                    ].map(st => {
                      const isActive = cervicalStage === st.num;
                      // Let's determine if completed
                      let isCompleted = false;
                      if (st.num === 1) {
                        isCompleted = !!(formData.ncdCervicalSymptoms || formData.ncdCervicalParity);
                      } else if (st.num === 2) {
                        isCompleted = !!(formData.ncdCervicalMethod && formData.ncdCervicalResult);
                      } else if (st.num === 3) {
                        isCompleted = !!formData.ncdCervicalIntervention;
                      } else if (st.num === 4) {
                        isCompleted = !!formData.ncdCervicalHistopathology;
                      } else if (st.num === 5) {
                        isCompleted = !!formData.ncdCervicalAssessment;
                      }
                      
                      return (
                        <button
                          key={st.num}
                          type="button"
                          onClick={() => setCervicalStage(st.num)}
                          style={{
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'space-between',
                            width: '100%',
                            padding: '10px 12px',
                            borderRadius: '6px',
                            border: isActive ? '1px solid #0d9488' : '1px solid transparent',
                            background: isActive ? '#ccfbf1' : 'transparent',
                            color: isActive ? '#0f766e' : '#6B7280',
                            fontWeight: isActive ? '700' : '500',
                            fontSize: '12px',
                            cursor: 'pointer',
                            textAlign: 'left',
                            transition: 'all 0.2s'
                          }}
                        >
                          <span>{st.label}</span>
                          {isCompleted && (
                            <span style={{ color: '#0d9488', fontWeight: 'bold', fontSize: '12px' }}>✓</span>
                          )}
                        </button>
                      );
                    })}
                  </div>

                  {/* Right Form Fields Area */}
                  <div style={{
                    flex: 1,
                    padding: '20px 24px',
                    maxHeight: '480px',
                    overflowY: 'auto',
                    display: 'grid',
                    gridTemplateColumns: 'repeat(2, 1fr)',
                    gap: '14px',
                    alignContent: 'start'
                  }}>
                    {cervicalStage === 1 && (
                      <>
                        <h4 style={{ gridColumn: 'span 2', margin: '0 0 6px 0', fontSize: '13px', fontWeight: '800', color: '#0f766e', borderBottom: '1px solid #e2e8f0', paddingBottom: '6px' }}>
                          STAGE 1: ANTÉCÉDENTS ET ÉVALUATION DES RISQUES
                        </h4>
                        <label>Parité (Nombre d'enfants)
                          <select value={formData.ncdCervicalParity || ''} onChange={e => updateValue('ncdCervicalParity', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="0">0 (Nullipare)</option>
                            <option value="1-2">1 - 2</option>
                            <option value="3-4">3 - 4</option>
                            <option value="5+">5 enfants ou plus</option>
                          </select>
                        </label>
                        <label>Âge au premier rapport sexuel
                          <input type="number" placeholder="e.g. 18" value={formData.ncdCervicalAgeFirstIntercourse || ''} onChange={e => updateValue('ncdCervicalAgeFirstIntercourse', e.target.value)} />
                        </label>
                        <label>Dépistage antérieur du cancer du col?
                          <select value={formData.ncdCervicalPrevScreened || ''} onChange={e => updateValue('ncdCervicalPrevScreened', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="Non">Non</option>
                            <option value="Oui">Oui</option>
                          </select>
                        </label>
                        {formData.ncdCervicalPrevScreened === 'Oui' && (
                          <>
                            <label>Date du dernier dépistage
                              <input type="date" value={formData.ncdCervicalLastScreenDate || ''} onChange={e => updateValue('ncdCervicalLastScreenDate', e.target.value)} />
                            </label>
                            <label>Dernier résultat obtenu
                              <select value={formData.ncdCervicalLastScreenResult || ''} onChange={e => updateValue('ncdCervicalLastScreenResult', e.target.value)}>
                                <option value="">Sélectionner</option>
                                <option value="Normal">Normal / Négatif</option>
                                <option value="Abnormal">Anormal / Positif</option>
                                <option value="Unknown">Inconnu</option>
                              </select>
                            </label>
                          </>
                        )}
                        <label className="span-2">Symptômes gynécologiques rapportés
                          <select value={formData.ncdCervicalSymptoms || ''} onChange={e => updateValue('ncdCervicalSymptoms', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="None">Aucun symptôme (Asymptomatique)</option>
                            <option value="Postcoital bleeding">Saignement postcoïtal / Contact</option>
                            <option value="Intermenstrual bleeding">Saignements intermenstruels</option>
                            <option value="Postmenopausal bleeding">Saignement postménopausique</option>
                            <option value="Foul vaginal discharge">Pertes vaginales persistantes et fétides</option>
                            <option value="Pelvic pain">Douleur pelvienne persistante</option>
                          </select>
                        </label>
                      </>
                    )}

                    {cervicalStage === 2 && (
                      <>
                        <h4 style={{ gridColumn: 'span 2', margin: '0 0 6px 0', fontSize: '13px', fontWeight: '800', color: '#0f766e', borderBottom: '1px solid #e2e8f0', paddingBottom: '6px' }}>
                          STAGE 2: DÉPISTAGE PRIMAIRE ET INSPECTION VISUELLE
                        </h4>
                        <label>Date de dépistage
                          <input type="date" value={formData.ncdCervicalDate || today()} onChange={e => updateValue('ncdCervicalDate', e.target.value)} />
                        </label>
                        <label>Éligibilité au dépistage
                          <select value={formData.ncdCervicalEligible || ''} onChange={e => updateValue('ncdCervicalEligible', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="Yes">Éligible (Femme de 25-49 ans ou VIH positive)</option>
                            <option value="No - Under age 25">Non éligible - Moins de 25 ans</option>
                            <option value="No - Over age 49">Non éligible - Plus de 49 ans</option>
                            <option value="No - Hysterectomy">Non éligible - Hystérectomie totale</option>
                          </select>
                        </label>
                        <label>Méthode de dépistage utilisée
                          <select value={formData.ncdCervicalMethod || ''} onChange={e => updateValue('ncdCervicalMethod', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="HPV DNA Test">Test d'ADN du HPV (Recommandé RBC)</option>
                            <option value="VIA (Visual Inspection with Acetic Acid)">Inspection Visuelle à l'Acide Acétique (IVA)</option>
                            <option value="VILI (Visual Inspection with Lugol Iodine)">Inspection Visuelle au Lugol (IVL)</option>
                            <option value="Pap Smear">Frottis cervical (Pap Smear / Cytologie)</option>
                          </select>
                        </label>
                        {formData.ncdCervicalMethod === 'HPV DNA Test' && (
                          <label>Résultat du test HPV
                            <select value={formData.ncdCervicalHpvResult || ''} onChange={e => updateValue('ncdCervicalHpvResult', e.target.value)}>
                              <option value="">Sélectionner</option>
                              <option value="HPV Negative">Négatif pour HPV à haut risque</option>
                              <option value="HPV Positive (Type 16/18)">Positif pour HPV Type 16/18</option>
                              <option value="HPV Positive (Other High-Risk Types)">Positif pour autres types HPV à haut risque</option>
                            </select>
                          </label>
                        )}
                        {(formData.ncdCervicalMethod === 'VIA (Visual Inspection with Acetic Acid)' || formData.ncdCervicalMethod === 'VILI (Visual Inspection with Lugol Iodine)' || formData.ncdCervicalHpvResult?.startsWith('HPV Positive')) && (
                          <label className="span-2">Observations de l'inspection visuelle (Cervix)
                            <select value={formData.ncdCervicalViaFindings || ''} onChange={e => updateValue('ncdCervicalViaFindings', e.target.value)}>
                              <option value="">Sélectionner</option>
                              <option value="Normal cervix / VIA Negative">Col normal / IVA Négatif</option>
                              <option value="VIA Positive (Eligible for Ablation)">IVA Positif - Éligible au traitement ablatif</option>
                              <option value="VIA Positive (Not Eligible for Ablation)">IVA Positif - Non éligible à l'ablation (Grande lésion, etc.)</option>
                              <option value="Suspicious of Invasive Cancer">Suspect de cancer invasif</option>
                              <option value="Cervicitis / Inflammation">Cervicite sévère / Inflammation</option>
                            </select>
                          </label>
                        )}
                        <label className="span-2">Résultat Final du Dépistage Primaire
                          <select value={formData.ncdCervicalResult || ''} onChange={e => updateValue('ncdCervicalResult', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="VIA Negative">Négatif (VIA/HPV Négatif)</option>
                            <option value="VIA Positive">Positif (VIA/HPV Positif)</option>
                            <option value="Suspicious of invasive cancer">Suspect de cancer invasif du col</option>
                            <option value="Inadequate / Invalid">Non concluant / Test invalide</option>
                          </select>
                        </label>
                      </>
                    )}

                    {cervicalStage === 3 && (
                      <>
                        <h4 style={{ gridColumn: 'span 2', margin: '0 0 6px 0', fontSize: '13px', fontWeight: '800', color: '#0f766e', borderBottom: '1px solid #e2e8f0', paddingBottom: '6px' }}>
                          STAGE 3: TRIAGE ET TRAITEMENT IMMÉDIAT (SCREEN-AND-TREAT)
                        </h4>
                        <label className="span-2">Évaluation pour traitement local immédiat
                          <select value={formData.ncdCervicalTriageTreatment || ''} onChange={e => updateValue('ncdCervicalTriageTreatment', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="None - Screening Negative">Aucun - Dépistage Négatif</option>
                            <option value="Eligible for Ablative Treatment">Éligible pour traitement ablatif (Lésion visible, &lt; 75% du col)</option>
                            <option value="Not Eligible for Ablation - Referred for LEEP">Non éligible à l'ablation (Référer pour LEEP/Exérèse)</option>
                            <option value="Suspected Invasive Cancer - Referred for Oncology">Suspect de cancer invasif - Référer d'urgence en oncologie</option>
                          </select>
                        </label>
                        <label>Intervention effectuée aujourd'hui
                          <select value={formData.ncdCervicalIntervention || ''} onChange={e => updateValue('ncdCervicalIntervention', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="None">Aucune intervention directe</option>
                            <option value="Thermal Ablation / Thermocoagulation done">Ablation Thermique (Thermocoagulation - Recommandé MoH)</option>
                            <option value="Cryotherapy done">Cryothérapie effectuée</option>
                            <option value="Loop Electrosurgical Excision Procedure (LEEP) done">LEEP / Conisation effectuée</option>
                            <option value="Referred only">Référée sans traitement local</option>
                          </select>
                        </label>
                        {formData.ncdCervicalIntervention && formData.ncdCervicalIntervention !== 'None' && (
                          <>
                            <label>Date du traitement
                              <input type="date" value={formData.ncdCervicalTreatmentDate || today()} onChange={e => updateValue('ncdCervicalTreatmentDate', e.target.value)} />
                            </label>
                            <label className="span-2">Complications post-intervention immédiates
                              <select value={formData.ncdCervicalComplications || ''} onChange={e => updateValue('ncdCervicalComplications', e.target.value)}>
                                <option value="">Sélectionner</option>
                                <option value="None">Aucune complication signalée</option>
                                <option value="Bleeding">Saignement modéré/sévère</option>
                                <option value="Severe pain">Douleur pelvienne sévère</option>
                                <option value="Infection">Infection locale / Pertes malodorantes</option>
                                <option value="Excessive watery discharge">Écoulement aqueux excessif</option>
                              </select>
                            </label>
                          </>
                        )}
                      </>
                    )}

                    {cervicalStage === 4 && (
                      <>
                        <h4 style={{ gridColumn: 'span 2', margin: '0 0 6px 0', fontSize: '13px', fontWeight: '800', color: '#0f766e', borderBottom: '1px solid #e2e8f0', paddingBottom: '6px' }}>
                          STAGE 4: BIOPSIE, DIAGNOSTIC ANAPATH ET RÉFÉRENCES
                        </h4>
                        <label>Statut de la colposcopie
                          <select value={formData.ncdCervicalColposcopyStatus || ''} onChange={e => updateValue('ncdCervicalColposcopyStatus', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="Not needed">Non requise</option>
                            <option value="Referred for Colposcopy">Référée pour Colposcopy</option>
                            <option value="Colposcopy completed">Colposcopy effectuée</option>
                          </select>
                        </label>
                        <label>Statut de la biopsie cervicale
                          <select value={formData.ncdCervicalBiopsyStatus || ''} onChange={e => updateValue('ncdCervicalBiopsyStatus', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="Not indicated">Non indiquée</option>
                            <option value="Referred for Biopsy">Référée pour biopsie cervicale</option>
                            <option value="Biopsy completed">Biopsie effectuée</option>
                          </select>
                        </label>
                        <label className="span-2">Résultat de l'analyse histologique (Biopsie / LEEP)
                          <select value={formData.ncdCervicalHistopathology || ''} onChange={e => updateValue('ncdCervicalHistopathology', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="N/A">Non applicable / Pas de biopsie</option>
                            <option value="Normal / Chronic Cervicitis">Normal / Cervicite chronique simple</option>
                            <option value="CIN 1 (Mild dysplasia)">CIN 1 (Dysplasie légère / Lésion de bas grade)</option>
                            <option value="CIN 2 (Moderate dysplasia)">CIN 2 (Dysplasie modérée / Lésion de haut grade)</option>
                            <option value="CIN 3 / CIS (Severe dysplasia / Carcinoma in situ)">CIN 3 / CIS (Dysplasie sévère / Carcinome in situ)</option>
                            <option value="Invasive Cervical Cancer">Cancer Invasif du Col de l'utérus</option>
                            <option value="Pending">En attente des résultats</option>
                          </select>
                        </label>
                        <label className="span-2">Orientation clinique (Référence)
                          <select value={formData.ncdCervicalOncoReferral || ''} onChange={e => updateValue('ncdCervicalOncoReferral', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="No referral">Pas d'orientation nécessaire</option>
                            <option value="Referred to Gynecologist">Référée chez un Gynécologue (Hôpital de district)</option>
                            <option value="Referred to Oncology Care">Référée en Oncologie (e.g. Butaro, CHUK, RMH)</option>
                          </select>
                        </label>
                        {formData.ncdCervicalOncoReferral && formData.ncdCervicalOncoReferral !== 'No referral' && (
                          <label className="span-2">Date de référence
                            <input type="date" value={formData.ncdCervicalReferralDate || ''} onChange={e => updateValue('ncdCervicalReferralDate', e.target.value)} />
                          </label>
                        )}
                      </>
                    )}

                    {cervicalStage === 5 && (
                      <>
                        <h4 style={{ gridColumn: 'span 2', margin: '0 0 6px 0', fontSize: '13px', fontWeight: '800', color: '#0f766e', borderBottom: '1px solid #e2e8f0', paddingBottom: '6px' }}>
                          STAGE 5: RÉSULTATS GLOBAUX ET SUIVI CLINIQUES
                        </h4>
                        <label>Date du prochain dépistage prévu
                          <input type="date" value={formData.ncdCervicalNextScreenDate || ''} onChange={e => updateValue('ncdCervicalNextScreenDate', e.target.value)} />
                        </label>
                        <label className="span-2">Évaluation Finale du Parcours Cancer du Col (RBC)
                          <select value={formData.ncdCervicalAssessment || ''} onChange={e => updateValue('ncdCervicalAssessment', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="Normal screening">Dépistage Normal / Négatif (Suivi de routine)</option>
                            <option value="Positive screening - Treated">Dépistage Positif - Traité avec succès (Ablation/LEEP)</option>
                            <option value="Positive screening - Referred">Dépistage Positif - Référée pour LEEP ou diagnostic</option>
                            <option value="Suspected cancer">Cancer Suspecté / Confirmé - Prise en charge spécialisée</option>
                          </select>
                        </label>
                      </>
                    )}
                  </div>
                </div>
              )}

              {/* Breast Cancer Modal Forms */}
              {activeNcdModal === 'breast' && (
                <div style={{
                  display: 'flex',
                  flexDirection: 'row',
                  width: '100%',
                  minHeight: '480px',
                  flex: 1
                }}>
                  {/* Left Sidebar Timeline */}
                  <div style={{
                    width: '250px',
                    background: '#fdf2f8',
                    borderRight: '1px solid #cbd5e1',
                    padding: '16px',
                    display: 'flex',
                    flexDirection: 'column',
                    gap: '8px'
                  }}>
                    <span style={{ fontSize: '11px', fontWeight: '800', color: '#be185d', letterSpacing: '1px', textTransform: 'uppercase', marginBottom: '8px', display: 'block' }}>
                      Étapes du dépistage
                    </span>
                    {[
                      { num: 1, label: '1. Antécédents & Risques' },
                      { num: 2, label: '2. Examen Clinique des Seins' },
                      { num: 3, label: '3. Imagerie & Biopsie' },
                      { num: 4, label: '4. Traitement & Résultats' }
                    ].map(st => {
                      const isActive = breastStage === st.num;
                      // Let's determine if completed
                      let isCompleted = false;
                      if (st.num === 1) {
                        isCompleted = !!(formData.ncdBreastSymptoms || formData.ncdBreastFamilyHistory);
                      } else if (st.num === 2) {
                        isCompleted = !!(formData.ncdBreastCbeDone && formData.ncdBreastFindings);
                      } else if (st.num === 3) {
                        isCompleted = !!formData.ncdBreastImagingReferral;
                      } else if (st.num === 4) {
                        isCompleted = !!formData.ncdBreastAssessment;
                      }
                      
                      return (
                        <button
                          key={st.num}
                          type="button"
                          onClick={() => setBreastStage(st.num)}
                          style={{
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'space-between',
                            width: '100%',
                            padding: '10px 12px',
                            borderRadius: '6px',
                            border: isActive ? '1px solid #db2777' : '1px solid transparent',
                            background: isActive ? '#fce7f3' : 'transparent',
                            color: isActive ? '#be185d' : '#6B7280',
                            fontWeight: isActive ? '700' : '500',
                            fontSize: '12px',
                            cursor: 'pointer',
                            textAlign: 'left',
                            transition: 'all 0.2s'
                          }}
                        >
                          <span>{st.label}</span>
                          {isCompleted && (
                            <span style={{ color: '#db2777', fontWeight: 'bold', fontSize: '12px' }}>✓</span>
                          )}
                        </button>
                      );
                    })}
                  </div>

                  {/* Right Form Fields Area */}
                  <div style={{
                    flex: 1,
                    padding: '20px 24px',
                    maxHeight: '480px',
                    overflowY: 'auto',
                    display: 'grid',
                    gridTemplateColumns: 'repeat(2, 1fr)',
                    gap: '14px',
                    alignContent: 'start'
                  }}>
                    {breastStage === 1 && (
                      <>
                        <h4 style={{ gridColumn: 'span 2', margin: '0 0 6px 0', fontSize: '13px', fontWeight: '800', color: '#be185d', borderBottom: '1px solid #e2e8f0', paddingBottom: '6px' }}>
                          STAGE 1: ANTECEDENTS PERSONNELS & ÉVALUATION DES RISQUES
                        </h4>
                        <label>Antécédents personnels de maladie du sein
                          <select value={formData.ncdBreastPrevHistory || ''} onChange={e => updateValue('ncdBreastPrevHistory', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="No history">Aucun antécédent particulier</option>
                            <option value="Previous benign breast disease">Maladie bénigne du sein connue (Fibroadénome/kyste)</option>
                            <option value="Previous breast biopsy / surgery">Biopsie ou chirurgie antérieure du sein</option>
                          </select>
                        </label>
                        <label>Antécédents familiaux de cancer du sein/ovaire
                          <select value={formData.ncdBreastFamilyHistory || ''} onChange={e => updateValue('ncdBreastFamilyHistory', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="No family history">Aucun antécédent familial</option>
                            <option value="Mother with breast/ovarian cancer">Mère atteinte de cancer</option>
                            <option value="Sister/Daughter with breast/ovarian cancer">Sœur / Fille atteinte de cancer</option>
                            <option value="Multiple relatives">Plusieurs parents éloignés atteints</option>
                          </select>
                        </label>
                        <label className="span-2">Antécédents reproductifs (Facteurs de risque)
                          <select value={formData.ncdBreastReproductive || ''} onChange={e => updateValue('ncdBreastReproductive', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="Normal reproductive history">Pas de facteurs reproductifs majeurs</option>
                            <option value="Nulliparous">Nullipare (Jamais eu de grossesse à terme)</option>
                            <option value="First pregnancy age > 30">Première grossesse à terme après 30 ans</option>
                            <option value="Early menarche">Puberté précoce (Premières règles avant 12 ans)</option>
                          </select>
                        </label>
                        <label className="span-2">Symptômes mammaires rapportés
                          <select value={formData.ncdBreastSymptoms || ''} onChange={e => updateValue('ncdBreastSymptoms', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="None">Aucun symptôme (Asymptomatique)</option>
                            <option value="Palpable lump in breast">Masse/Nodule palpable au sein</option>
                            <option value="Palpable lump in axilla">Masse/Adénopathie palpable sous l'aisselle (aisselle)</option>
                            <option value="Breast pain or tenderness">Douleur ou sensibilité inhabituelle au sein (Mastodynie)</option>
                            <option value="Nipple discharge">Écoulement suspect par le mamelon (sanglant, séreux, unilatéral)</option>
                            <option value="Nipple retraction">Rétraction ou déviation récente du mamelon</option>
                            <option value="Skin changes">Modifications cutanées (fossette, rougeur, aspect peau d'orange)</option>
                          </select>
                        </label>
                      </>
                    )}

                    {breastStage === 2 && (
                      <>
                        <h4 style={{ gridColumn: 'span 2', margin: '0 0 6px 0', fontSize: '13px', fontWeight: '800', color: '#be185d', borderBottom: '1px solid #e2e8f0', paddingBottom: '6px' }}>
                          STAGE 2: EXAMEN CLINIQUE DES SEINS (CBE)
                        </h4>
                        <label>Date de l'examen clinique
                          <input type="date" value={formData.ncdBreastDate || today()} onChange={e => updateValue('ncdBreastDate', e.target.value)} />
                        </label>
                        <label>Examen effectué aujourd'hui?
                          <select value={formData.ncdBreastCbeDone || ''} onChange={e => updateValue('ncdBreastCbeDone', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="Yes">Oui</option>
                            <option value="No">No</option>
                          </select>
                        </label>
                        <label>Inspection visuelle (Sein Gauche)
                          <select value={formData.ncdBreastInspectionLeft || ''} onChange={e => updateValue('ncdBreastInspectionLeft', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="Normal / Symmetrical">Normal & Symétrique</option>
                            <option value="Asymmetrical">Asymétrie mammaire suspecte</option>
                            <option value="Skin dimpling / retraction">Rétraction cutanée / Fossette</option>
                            <option value="Nipple retraction / deviation">Rétraction / Déviation mamelonnaire</option>
                            <option value="Redness / Peau d'orange">Rougeur / Aspect peau d'orange</option>
                          </select>
                        </label>
                        <label>Inspection visuelle (Sein Droit)
                          <select value={formData.ncdBreastInspectionRight || ''} onChange={e => updateValue('ncdBreastInspectionRight', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="Normal / Symmetrical">Normal & Symétrique</option>
                            <option value="Asymmetrical">Asymétrie mammaire suspecte</option>
                            <option value="Skin dimpling / retraction">Rétraction cutanée / Fossette</option>
                            <option value="Nipple retraction / deviation">Rétraction / Déviation mamelonnaire</option>
                            <option value="Redness / Peau d'orange">Rougeur / Aspect peau d'orange</option>
                          </select>
                        </label>
                        <label>Palpation (Sein Gauche)
                          <select value={formData.ncdBreastPalpationLeft || ''} onChange={e => updateValue('ncdBreastPalpationLeft', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="Normal - No mass">Normal - Aucune masse palpable</option>
                            <option value="Suspicious mass / Lump">Masse / Nodule suspect palpable</option>
                            <option value="Benign-feeling nodule">Masse d'aspect bénin simple</option>
                            <option value="Tenderness">Sensibilité douloureuse isolée</option>
                          </select>
                        </label>
                        <label>Palpation (Sein Droit)
                          <select value={formData.ncdBreastPalpationRight || ''} onChange={e => updateValue('ncdBreastPalpationRight', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="Normal - No mass">Normal - Aucune masse palpable</option>
                            <option value="Suspicious mass / Lump">Masse / Nodule suspect palpable</option>
                            <option value="Benign-feeling nodule">Masse d'aspect bénin simple</option>
                            <option value="Tenderness">Sensibilité douloureuse isolée</option>
                          </select>
                        </label>
                        <label>Palpation des Ganglions Axillaires
                          <select value={formData.ncdBreastAxillaryNodes || ''} onChange={e => updateValue('ncdBreastAxillaryNodes', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="Normal / No lymphadenopathy">Normal - Aucune adénopathie suspecte</option>
                            <option value="Enlarge Left Axillary Lymph Node">Adénopathie axillaire gauche suspecte</option>
                            <option value="Enlarge Right Axillary Lymph Node">Adénopathie axillaire droite suspecte</option>
                          </select>
                        </label>
                        {(formData.ncdBreastPalpationLeft === 'Suspicious mass / Lump' || formData.ncdBreastPalpationRight === 'Suspicious mass / Lump') && (
                          <label>Taille et mobilité de la masse
                            <select value={formData.ncdBreastLumpSize || ''} onChange={e => updateValue('ncdBreastLumpSize', e.target.value)}>
                              <option value="">Sélectionner</option>
                              <option value="&lt; 2 cm">Masse mobile, petite (&lt; 2 cm)</option>
                              <option value="2 - 5 cm">Masse mobile, moyenne (2 - 5 cm)</option>
                              <option value="&gt; 5 cm">Masse volumineuse (&gt; 5 cm)</option>
                              <option value="Fixed mass">Masse fixée au muscle pectoral / à la peau</option>
                            </select>
                          </label>
                        )}
                        <label className="span-2">Enseignement de l'Auto-Examen des Seins (BSE)
                          <select value={formData.ncdBreastSelfExamTaught || ''} onChange={e => updateValue('ncdBreastSelfExamTaught', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="Yes">Oui, enseigné aujourd'hui</option>
                            <option value="No">Non</option>
                            <option value="Already knows">Sait déjà le pratiquer (Éducation confirmée)</option>
                          </select>
                        </label>
                        <label className="span-2">Constatations cliniques de l'examen clinique (Findings)
                          <select value={formData.ncdBreastFindings || ''} onChange={e => updateValue('ncdBreastFindings', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="Normal - No mass detected">Examen Normal (Aucune anomalie détectée)</option>
                            <option value="Abnormal - Mass in Left Breast">Anomalie - Masse au sein gauche</option>
                            <option value="Abnormal - Mass in Right Breast">Anomalie - Masse au sein droit</option>
                            <option value="Abnormal - Nipple discharge">Anomalie - Écoulement mamelonnaire suspect</option>
                            <option value="Abnormal - Skin dimpling/retraction">Anomalie - Rétraction cutanée mammaire</option>
                          </select>
                        </label>
                      </>
                    )}

                    {breastStage === 3 && (
                      <>
                        <h4 style={{ gridColumn: 'span 2', margin: '0 0 6px 0', fontSize: '13px', fontWeight: '800', color: '#be185d', borderBottom: '1px solid #e2e8f0', paddingBottom: '6px' }}>
                          STAGE 3: IMAGERIE CLINIQUE ET HISTOLOGIE (BI-RADS & PATHOLOGIE)
                        </h4>
                        <label className="span-2">Orientation vers l'imagerie mammaire diagnostic
                          <select value={formData.ncdBreastImagingReferral || ''} onChange={e => updateValue('ncdBreastImagingReferral', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="No referral">Pas d'imagerie nécessaire</option>
                            <option value="Referred for Ultrasound">Référée pour Échographie mammaire (Recommandé &lt; 35 ans)</option>
                            <option value="Referred for Mammography">Référée pour Mammographie diagnostic (Recommandé &gt;= 35 ans)</option>
                          </select>
                        </label>
                        {formData.ncdBreastImagingReferral && formData.ncdBreastImagingReferral !== 'No referral' && (
                          <>
                            <label className="span-2">Classification diagnostic d'imagerie (BI-RADS)
                              <select value={formData.ncdBreastBiradsResult || ''} onChange={e => updateValue('ncdBreastBiradsResult', e.target.value)}>
                                <option value="">Sélectionner</option>
                                <option value="BI-RADS 1: Negative (Normal)">BI-RADS 1: Examen normal / Négatif</option>
                                <option value="BI-RADS 2: Benign findings">BI-RADS 2: Anomalies bénignes simples (Kystes...)</option>
                                <option value="BI-RADS 3: Probably benign">BI-RADS 3: Probablement bénin (Contrôle à 6 mois)</option>
                                <option value="BI-RADS 4: Suspicious">BI-RADS 4: Lésion suspecte (Biopsie recommandée)</option>
                                <option value="BI-RADS 5: Highly suggestive of malignancy">BI-RADS 5: Lésion fortement évocatrice de cancer</option>
                                <option value="BI-RADS 6: Known biopsy-proven malignancy">BI-RADS 6: Cancer histologiquement prouvé</option>
                              </select>
                            </label>
                            <label>Statut de la biopsie diagnostic
                              <select value={formData.ncdBreastBiopsyType || ''} onChange={e => updateValue('ncdBreastBiopsyType', e.target.value)}>
                                <option value="">Sélectionner</option>
                                <option value="Not indicated">Non indiquée</option>
                                <option value="Referred for FNA">Référée pour Cytoponction (FNA)</option>
                                <option value="Referred for Core Needle Biopsy">Référée pour Micro/Macro Biopsie (Core Biopsy)</option>
                                <option value="Completed">Biopsie effectuée</option>
                              </select>
                            </label>
                            <label className="span-2">Résultat de l'analyse anatomo-pathologique
                              <select value={formData.ncdBreastHistopathology || ''} onChange={e => updateValue('ncdBreastHistopathology', e.target.value)}>
                                <option value="">Sélectionner</option>
                                <option value="N/A">Non applicable / Pas de biopsie</option>
                                <option value="Normal / Fibrocystic change">Normal / Lésions fibrokystiques bénignes</option>
                                <option value="Benign (e.g. Fibroadenoma)">Bénin (Fibroadénome simple...)</option>
                                <option value="Atypical Hyperplasia">Hyperplasie atypique (Lésion précancéreuse)</option>
                                <option value="Ductal Carcinoma In Situ (DCIS)">Carcinome canalaire in situ (CCIS)</option>
                                <option value="Invasive Ductal Carcinoma">Carcinome canalaire invasif (Cancer du sein)</option>
                                <option value="Invasive Lobular Carcinoma">Carcinome lobulaire invasif (Cancer du sein)</option>
                                <option value="Pending">Résultats en attente</option>
                              </select>
                            </label>
                          </>
                        )}
                      </>
                    )}

                    {breastStage === 4 && (
                      <>
                        <h4 style={{ gridColumn: 'span 2', margin: '0 0 6px 0', fontSize: '13px', fontWeight: '800', color: '#be185d', borderBottom: '1px solid #e2e8f0', paddingBottom: '6px' }}>
                          STAGE 4: PARCOURS THÉRAPEUTIQUE ET PRISE EN CHARGE GLOBALE
                        </h4>
                        <label className="span-2">Référence médicale spécialisée
                          <select value={formData.ncdBreastReferral || ''} onChange={e => updateValue('ncdBreastReferral', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="No referral">Pas de référence nécessaire</option>
                            <option value="Referred to Surgeon / Gynecologist">Référée en Chirurgie / Gynécologie</option>
                            <option value="Referred to oncology Care">Référée en Oncologie Spécialisée (e.g. Butaro Cancer Center)</option>
                          </select>
                        </label>
                        {formData.ncdBreastReferral && formData.ncdBreastReferral !== 'No referral' && (
                          <label className="span-2">Date de référence
                            <input type="date" value={formData.ncdBreastReferralDate || ''} onChange={e => updateValue('ncdBreastReferralDate', e.target.value)} />
                          </label>
                        )}
                        <label className="span-2">Protocole thérapeutique initié
                          <select value={formData.ncdBreastTreatmentPlan || ''} onChange={e => updateValue('ncdBreastTreatmentPlan', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="None">Aucun traitement en cours</option>
                            <option value="Surgery planned/completed">Chirurgie mammaire planifiée / effectuée (Mastectomie/Tumorectomie)</option>
                            <option value="Chemotherapy initiated/ongoing">Chimiothérapie initiée ou en cours</option>
                            <option value="Radiotherapy planned/ongoing">Radiothérapie en cours ou planifiée</option>
                            <option value="Hormonal therapy initiated">Hormonothérapie en cours (Tamoxifène / Anastrozole)</option>
                            <option value="Palliative care">Soins palliatifs de confort</option>
                          </select>
                        </label>
                        <label className="span-2">Évaluation Finale du Parcours Cancer du Sein (MoH)
                          <select value={formData.ncdBreastAssessment || ''} onChange={e => updateValue('ncdBreastAssessment', e.target.value)}>
                            <option value="">Sélectionner</option>
                            <option value="Normal examination">Normal (Examen des seins sans anomalie - Suivi de routine)</option>
                            <option value="Abnormal CBE - Referred">Anomalie clinique - Orientée pour imagerie / biopsie diagnostic</option>
                            <option value="Benign breast disease under monitoring">Pathologie mammaire bénigne confirmée sous surveillance active</option>
                            <option value="Malignancy - Under active oncology care">Cancer Confirmé - Sous traitement actif en oncologie (Butaro, etc.)</option>
                          </select>
                        </label>
                      </>
                    )}
                  </div>
                </div>
              )}

            </div>

            {/* Modal Footer */}
            <div style={{
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'flex-end',
              gap: '12px',
              padding: '16px 20px',
              borderTop: '1px solid #f1f5f9',
              background: '#f8fafc',
              borderBottomLeftRadius: '12px',
              borderBottomRightRadius: '12px'
            }}>
              <button 
                type="button" 
                className="secondary-btn" 
                onClick={() => setActiveNcdModal(null)}
                style={{ minHeight: '34px', padding: '0 14px' }}
              >
                Cancel
              </button>
              <button 
                type="button" 
                className="primary-btn" 
                style={{ background: '#2563eb', color: 'white', border: 0, borderRadius: '6px', minHeight: '34px', padding: '0 16px', fontWeight: '700', cursor: 'pointer' }}
                onClick={() => {
                  if (activeNcdModal === 'diabetes') {
                    updateValue('diabetesScreeningStatus', formData.ncdDiabAssessment || 'Normal');
                  } else if (activeNcdModal === 'cvd') {
                    updateValue('cvdScreeningStatus', formData.ncdCvdRiskCategory || 'Low Risk');
                  } else if (activeNcdModal === 'breast') {
                    const assessment = formData.ncdBreastAssessment || 'Normal examination';
                    let statusVal = 'Normal examination';
                    if (assessment === 'Abnormal CBE - Referred' || formData.ncdBreastFindings?.startsWith('Abnormal')) {
                      statusVal = 'Abnormal CBE - Referred';
                    }
                    updateValue('breastCancerScreeningStatus', statusVal);
                  } else if (activeNcdModal === 'cervical') {
                    const assessment = formData.ncdCervicalAssessment || '';
                    const resultVal = formData.ncdCervicalResult || '';
                    
                    let statusVal = 'VIA Negative';
                    if (assessment === 'Normal screening' || resultVal === 'VIA Negative') {
                      statusVal = 'VIA Negative';
                    } else if (assessment === 'Positive screening - Treated') {
                      statusVal = 'VIA Positive - Treated';
                    } else if (assessment === 'Positive screening - Referred' || resultVal === 'VIA Positive') {
                      statusVal = 'VIA Positive - Referred';
                    } else if (assessment === 'Suspected cancer' || resultVal === 'Suspicious of invasive cancer') {
                      statusVal = 'Suspected cancer - Referred';
                    }
                    updateValue('cervicalCancerScreeningStatus', statusVal);
                  }
                  setActiveNcdModal(null);
                }}
              >
                Save & Apply Status
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}


function TptFileModal({ formData, client, onClose }) {
  const d = formData || {};
  const rows = Array.isArray(d.tptMonthlyFollowup)
    ? d.tptMonthlyFollowup
    : Object.values(d.tptMonthlyFollowup || {}).filter((v) => v && typeof v === 'object');
  const fields = [
    ['Éligibilité TPT / TPT Eligibility', d.tptEligibility],
    ['Schéma TPT / TPT Regimen', d.tptRegimen],
    ['Début TPT / TPT Start', d.tptStartDate],
    ['Fin prévue / Planned End', d.tptPlannedEndDate],
    ['Dose INH', d.tptIsoniazidDose],
    ['Dose Pyridoxine (B6)', d.tptPyridoxineDose],
    ['Dose Rifapentine/Rifampicine', d.tptSecondaryDrugDose],
    ['Contre-indications vérifiées / Contraindications checked', d.tptContraindications],
    ['Consentement / Consent', d.tptConsent]
  ];
  return (
    <div style={{ position: 'fixed', inset: 0, background: 'rgba(15,23,42,0.4)', display: 'grid', placeItems: 'center', zIndex: 1100, padding: '16px' }}>
      <div style={{ background: '#fff', borderRadius: '12px', width: '720px', maxWidth: '100%', maxHeight: '85vh', overflow: 'auto', boxShadow: '0 20px 40px rgba(0,0,0,0.2)' }}>
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '16px 20px', borderBottom: '1px solid #e2e8f0' }}>
          <div>
            <h3 style={{ margin: 0, fontSize: '16px' }}>Dossier TPT / TPT File</h3>
            <div style={{ fontSize: '12px', color: '#64748b' }}>{client?.fullName || client?.name || d.patientName || ''} {client?.patientId || client?.code ? `— ${client.patientId || client.code}` : ''}</div>
          </div>
          <div style={{ display: 'flex', gap: '8px' }}>
            <button type="button" className="secondary-btn" onClick={() => window.print()}>Imprimer / Print</button>
            <button type="button" className="secondary-btn" onClick={onClose}>Fermer / Close</button>
          </div>
        </div>
        <div style={{ padding: '16px 20px' }}>
          <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '13px', marginBottom: '16px' }}>
            <tbody>
              {fields.map(([label, value]) => (
                <tr key={label}>
                  <td style={{ padding: '6px 8px', borderBottom: '1px solid #f1f5f9', fontWeight: 600, color: '#475569', width: '45%' }}>{label}</td>
                  <td style={{ padding: '6px 8px', borderBottom: '1px solid #f1f5f9' }}>{value || '—'}</td>
                </tr>
              ))}
            </tbody>
          </table>
          <h4 style={{ margin: '0 0 8px', fontSize: '14px' }}>FICHE INDIVIDUELLE TPT — Suivi des visites / TPT Individual Card — Visit tracking</h4>
          {rows.length === 0 ? (
            <p style={{ fontSize: '13px', color: '#64748b' }}>Aucune visite enregistrée / No visits recorded yet.</p>
          ) : (
            <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '12px' }}>
              <thead>
                <tr style={{ background: '#f8fafc' }}>
                  {['Mois / Month', 'Date', 'Poids kg', 'Observance', 'Effets secondaires', 'Symptômes TB', 'Décision'].map((h) => (
                    <th key={h} style={{ padding: '6px 8px', textAlign: 'left', borderBottom: '1px solid #e2e8f0' }}>{h}</th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {rows.map((r, idx) => (
                  <tr key={idx}>
                    {[r.visitMonth, r.visitDate, r.weight, r.adherence, r.sideEffects, r.tbSymptoms, r.outcome].map((v, i) => (
                      <td key={i} style={{ padding: '6px 8px', borderBottom: '1px solid #f1f5f9' }}>{v || '—'}</td>
                    ))}
                  </tr>
                ))}
              </tbody>
            </table>
          )}
        </div>
      </div>
    </div>
  );
}
