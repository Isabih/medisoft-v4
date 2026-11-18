import { useEffect, useMemo, useState } from 'react';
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
  X
} from 'lucide-react';
import Swal from 'sweetalert2';
import axiosClient, { apiRoute } from '../api/axiosClient.js';
import { workflowDefinitions } from '../workflows/medisoftWorkflows.js';
import ClinicalHistoryModal from '../components/ClinicalHistoryModal.jsx';
import ClientSearchInput from '../components/ClientSearchInput.jsx';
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

function FieldInput({ field, value, onChange, onAction }) {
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
        if (localSettings.dsdmModels) {
          options = localSettings.dsdmModels.filter(m => m.enabled !== false).map(m => m.name);
        }
      } catch (e) {}
    } else if (field.options === 'DYNAMIC:LAB_CATALOG') {
      try {
        const localSettings = JSON.parse(localStorage.getItem('medisoft.hiv.systemSettings') || '{}');
        if (localSettings.labTests) {
          options = localSettings.labTests.filter(m => m.enabled !== false).map(m => m.name);
        }
      } catch (e) {}
    }

    return (
      <select value={value || ''} disabled={field.readOnly} onChange={(event) => onChange(event.target.value)}>
        <option value="">Select</option>
        {options.map((option) => (
          <option key={option} value={option}>{option}</option>
        ))}
      </select>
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

function ChildTable({ table, rows = [], onRowsChange }) {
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

  return (
    <section className="child-table">
      <div className="section-title">
        <h3>{table.title}</h3>
      </div>
      <div className="table-scroll">
        <table>
          <thead>
            <tr>
              {table.columns.map((column) => <th key={column.key}>{column.label}</th>)}
              <th aria-label="Actions" />
            </tr>
          </thead>
          <tbody>
            {(rows || []).map((row, index) => (
              <tr key={`${table.key}-${index}`}>
                {table.columns.map((column) => (
                  <td key={column.key}>
                    <FieldInput
                      field={column}
                      value={row[column.key]}
                      onChange={(value) => updateRow(index, column, value)}
                    />
                  </td>
                ))}
                <td>
                  <button className="icon-btn danger" type="button" onClick={() => removeRow(index)} title="Remove row">
                    <Trash2 size={16} />
                  </button>
                </td>
              </tr>
            ))}
            <tr className="draft-row">
              {table.columns.map((column) => (
                <td key={column.key}>
                  <FieldInput
                    field={column}
                    value={draft[column.key] || ''}
                    onChange={(value) => setDraftValue(column, value)}
                  />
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
  'Outcome': { icon: LogOut, color: '#e11d48' }
};

function WorkflowTabExplanation({ tabTitle }) {
  const configs = {
    'ARV Consultation': {
      descFr: "Enregistrer les signes vitaux du patient, effectuer l'examen physique systématique et dépister la tuberculose (TB) ou les infections sexuellement transmissibles (IST).",
      descEn: "Record patient vitals, perform systematic physical examinations, and screen for tuberculosis (TB) or sexually transmitted infections (STIs).",
      abbrevs: [
        { term: "ARV", definition: "Antirétroviral / Antiretroviral" },
        { term: "BP / TA", definition: "Tension Artérielle / Blood Pressure" },
        { term: "BMI / IMC", definition: "Indice de Masse Corporelle / Body Mass Index" },
        { term: "WHO / OMS", definition: "Organisation Mondiale de la Santé / World Health Organization" },
        { term: "TB", definition: "Tuberculose / Tuberculosis" },
        { term: "IST / STI", definition: "Infections Sexuellement Transmissibles / Sexually Transmitted Infections" },
        { term: "DDR / LMP", definition: "Date des Dernières Règles / Last Menstrual Period" }
      ]
    },
    'Treatment': {
      descFr: "Enregistrer et gérer le schéma thérapeutique antirétroviral (ARV) actif ainsi que les autres prescriptions cliniques ou prophylaxies du patient.",
      descEn: "Record and manage the patient's active Antiretroviral Therapy (ART) regimen, clinical prescriptions, and prophylactic treatments.",
      abbrevs: [
        { term: "ART / TAR", definition: "Thérapie Antirétrovirale / Antiretroviral Therapy" },
        { term: "TDF", definition: "Ténofovir Disoproxil Fumarate / Tenofovir Disoproxil Fumarate" },
        { term: "3TC", definition: "Lamivudine / Lamivudine" },
        { term: "DTG", definition: "Dolutégravir / Dolutegravir" },
        { term: "ABC", definition: "Abacavir / Abacavir" },
        { term: "EFV", definition: "Éfavirenz / Efavirenz" },
        { term: "AZT", definition: "Zidovudine / Zidovudine" },
        { term: "NVP", definition: "Névirapine / Nevirapine" },
        { term: "RAL", definition: "Raltégravir / Raltegravir" },
        { term: "LPV/r", definition: "Lopinavir/ritonavir / Lopinavir/ritonavir" },
        { term: "ATV/r", definition: "Atazanavir/ritonavir / Atazanavir/ritonavir" },
        { term: "DRV/r", definition: "Darunavir/ritonavir / Darunavir/ritonavir" }
      ]
    },
    'Psychosocial Monitoring': {
      descFr: "Suivre l'observance thérapeutique, évaluer le soutien psychosocial du patient et effectuer des dépistages de traumatismes ou de troubles de panique.",
      descEn: "Monitor treatment adherence, assess the patient's psychosocial support network, and conduct diagnostic screenings for panic or traumatic events.",
      abbrevs: [
        { term: "PTSD / TSPT", definition: "Trouble de Stress Post-Traumatique / Post-Traumatic Stress Disorder" }
      ]
    },
    'Biological Monitoring': {
      descFr: "Suivre le calendrier des examens biologiques de routine (charge virale, CD4) et enregistrer les demandes et résultats d'examens de laboratoire clinique.",
      descEn: "Monitor routine biological monitoring schedules (Viral Load, CD4) and track clinical laboratory test requests and diagnostic assay results.",
      abbrevs: [
        { term: "VL / CV", definition: "Charge Virale / Viral Load" },
        { term: "CD4", definition: "Cluster de Différenciation 4 (cellules immunitaires) / Cluster of Differentiation 4" },
        { term: "M0, M6, M12", definition: "Mois 0, 6, 12 (jalons de suivi clinique) / Month 0, 6, 12 clinical tracking milestones" }
      ]
    },
    'Pharmacy Visits': {
      descFr: "Enregistrer les effets secondaires des ARV ou du Bactrim, suivre les quantités de médicaments dispensées et planifier les rendez-vous de renouvellement de traitement.",
      descEn: "Document ARV or Bactrim side-effects, log the quantities of drugs dispensed, and schedule upcoming pharmacy treatment refill visits.",
      abbrevs: [
        { term: "ARV", definition: "Antirétroviral / Antiretroviral" },
        { term: "IIT", definition: "Interruption de traitement (renouvellement en retard) / Interruption in Treatment" },
        { term: "Bactrim", definition: "Co-trimoxazole (prophylaxie antibiotique) / Co-trimoxazole prophylactic therapy" }
      ]
    },
    'CBS Followup': {
      descFr: "Documenter les indicateurs épidémiologiques de surveillance axée sur les cas, le nombre de partenaires sexuels et les facteurs de risque clinique.",
      descEn: "Document epidemiological indicators for Case-Based Surveillance (CBS), record sexual partner metrics, and monitor clinical risk profiles.",
      abbrevs: [
        { term: "CBS / SCS", definition: "Surveillance Axée sur les Cas / Case-Based Surveillance" }
      ]
    },
    'EAC & AHD Tracking': {
      descFr: "Gérer les séances de conseil renforcé d'observance (EAC) pour les charges virales élevées et exécuter le protocole de dépistage et de traitement de la maladie avancée (AHD).",
      descEn: "Manage Enhanced Adherence Counselling (EAC) sessions for patients with high viral load, and coordinate standard clinical packages for Advanced HIV Disease (AHD).",
      abbrevs: [
        { term: "EAC", definition: "Conseil Renforcé d'Observance / Enhanced Adherence Counselling" },
        { term: "AHD", definition: "Maladie Avancée du VIH (CD4 < 200 ou Stade OMS III/IV) / Advanced HIV Disease" },
        { term: "CD4", definition: "Cluster de Différenciation 4 / Cluster of Differentiation 4" },
        { term: "CrAg", definition: "Antigène Cryptococcique (dépistage de la méningite) / Cryptococcal Antigen" },
        { term: "TB-LAM", definition: "Lipoarabinomannane urinaire (diagnostic rapide TB) / Urinary Lipoarabinomannan" },
        { term: "VL / CV", definition: "Charge Virale / Viral Load" },
        { term: "RDV", definition: "Rendez-vous / Appointment" }
      ]
    },
    'TPT Info': {
      descFr: "Gérer l'éligibilité et le suivi mensuel de la thérapie préventive de la tuberculose (TPT) afin d'exclure une tuberculose active avant initiation.",
      descEn: "Monitor eligibility and track monthly visits for Tuberculosis Preventive Therapy (TPT), ensuring active TB is ruled out before initiating treatment.",
      abbrevs: [
        { term: "TPT / TPB", definition: "Thérapie Préventive de la Tuberculose / Tuberculosis Preventive Therapy" },
        { term: "TB", definition: "Tuberculose / Tuberculosis" },
        { term: "INH", definition: "Isoniazide / Isoniazid" },
        { term: "B6", definition: "Pyridoxine (Vitamine B6 pour prévenir les neuropathies) / Pyridoxine (Vitamin B6)" },
        { term: "3HP", definition: "Isoniazide + Rifapentine hebdomadaire pendant 3 mois / 3-month weekly Isoniazid and Rifapentine" },
        { term: "3HR", definition: "Isoniazide + Rifampicine quotidien pendant 3 mois / 3-month daily Isoniazid and Rifampicin" },
        { term: "6H", definition: "Isoniazide quotidien pendant 6 mois / 6-month daily Isoniazid" }
      ]
    },
    'NCDs Screening': {
      descFr: "Effectuer le dépistage intégré des maladies non transmissibles (diabète, risque cardiovasculaire) et les examens de détection précoce du cancer du sein et du col de l'utérus.",
      descEn: "Perform integrated screening for Non-Communicable Diseases (Diabetes, Cardiovascular Disease) and early detection stages for female breast and cervical cancers.",
      abbrevs: [
        { term: "NCDs / MNT", definition: "Maladies Non Transmissibles / Non-Communicable Diseases" },
        { term: "CVD / MVC", definition: "Maladies Cardiovasculaires / Cardiovascular Diseases" },
        { term: "FBG / Glycémie à jeun", definition: "Glycémie à jeun / Fasting Blood Glucose" },
        { term: "RBG / Glycémie aléatoire", definition: "Glycémie aléatoire / Random Blood Glucose" },
        { term: "CBE / ECC", definition: "Examen Clinique des Seins / Clinical Breast Examination" },
        { term: "VIA / IVA", definition: "Inspection Visuelle à l'Acide Acétique / Visual Inspection with Acetic Acid" },
        { term: "VILI / IVL", definition: "Inspection Visuelle au Lugol / Visual Inspection with Lugol's Iodine" },
        { term: "HPV / VPH", definition: "Papillomavirus Humain / Human Papillomavirus" },
        { term: "BI-RADS", definition: "Système de rapport et de données sur l'imagerie mammaire / Breast Imaging Reporting and Data System" },
        { term: "LEEP", definition: "Électrorésection à l'anse / Loop Electrosurgical Excision Procedure" }
      ]
    },
    'Outcome': {
      descFr: "Enregistrer l'issue clinique finale de la visite du patient (maintien des soins, transfert) et programmer les futurs rendez-vous de suivi thérapeutique.",
      descEn: "Document the patient's clinical outcome (retention, transfer out, etc.) and schedule upcoming clinical, pharmacy, or laboratory appointments.",
      abbrevs: [
        { term: "RDV", definition: "Rendez-vous / Appointment" }
      ]
    }
  };

  const data = configs[tabTitle];
  if (!data) return null;

  const tabConfig = FOLLOWUP_TAB_CONFIGS[tabTitle] || { icon: ClipboardList, color: '#6B7280' };
  const color = tabConfig.color;
  const Icon = tabConfig.icon;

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
            {tabTitle} — Guide Clinique / Clinical Guide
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
      descFr: "Assurer le suivi de la prophylaxie pré-exposition (PrEP) pour les populations à haut risque, évaluer l'éligibilité et planifier le renouvellement.",
      descEn: "Monitor and log Pre-Exposure Prophylaxis (PrEP) therapy for high-risk cohorts, managing clinical eligibility, dispensing regimens, and appointments.",
      icon: Zap,
      color: '#ca8a04',
      abbrevs: [
        { term: "PrEP", definition: "Prophylaxie Pré-Exposition / Pre-Exposure Prophylaxis (preventative daily oral ARV)" },
        { term: "ART / TAR", definition: "Thérapie Antirétrovirale / Antiretroviral Therapy" },
        { term: "KP / PC", definition: "Populations Clés / Key Populations (FSW, MSM, etc.)" },
        { term: "STI / IST", definition: "Infections Sexuellement Transmissibles / Sexually Transmitted Infections" }
      ]
    },
    'pep-management': {
      descFr: "Gérer la prophylaxie post-exposition (PPE) d'urgence après une exposition accidentelle ou sexuelle, initier les ARV dans les 72h et suivre les tests.",
      descEn: "Coordinate emergency Post-Exposure Prophylaxis (PEP) clinical pathways following occupational or non-occupational exposures, initiating daily ART.",
      icon: RefreshCcw,
      color: '#2563eb',
      abbrevs: [
        { term: "PEP / PPE", definition: "Prophylaxie Post-Exposition / Post-Exposure Prophylaxis (emergency 28-day ARV regimen started within 72 hours of exposure)" },
        { term: "ART / TAR", definition: "Thérapie Antirétrovirale / Antiretroviral Therapy" }
      ]
    },
    'kpop-management': {
      descFr: "Gérer le suivi des clients issus des populations clés (KP), documenter l'historique des risques, les services de prévention reçus et les références.",
      descEn: "Manage clinical indicators and preventive package tracking for Key Populations (KP), logging specialized risk profiles and healthcare linkage.",
      icon: Users,
      color: '#ea580c',
      abbrevs: [
        { term: "KPOP / PC", definition: "Populations Clés / Key Populations" },
        { term: "FSW / TS", definition: "Professionnelle du Sexe / Female Sex Worker" },
        { term: "MSM / HSH", definition: "Hommes ayant des rapports sexuels avec des hommes / Men who have Sex with Men" },
        { term: "PWID / UD", definition: "Usagers de drogues injectables / People Who Inject Drugs" }
      ]
    },
    'discordant-couples': {
      descFr: "Suivi clinique des couples sérodiscordants, offre de PrEP au partenaire négatif, conseil pour l'utilisation du préservatif et tests VIH réguliers.",
      descEn: "Coordinate clinical tracking for sero-discordant couples, managing PrEP linkage for the negative partner, condom adherence, and routine HIV testing schedules.",
      icon: Heart,
      color: '#e11d48',
      abbrevs: [
        { term: "PrEP", definition: "Prophylaxie Pré-Exposition / Pre-Exposure Prophylaxis" },
        { term: "RDV", definition: "Rendez-vous / Appointment" }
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
  if (!data) return null;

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
  const [modalConfig, setModalConfig] = useState(null);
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
      'prep-management': ['PrEP Management'],
      'pep-management': ['PEP Management'],
      'discordant-couples': ['Discordant Couples'],
      'kpop-management': ['Key population', 'Key Population']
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
          upid: ['upid', 'UPID'],
          tracnet: ['tracnet', 'tracnetId', 'tracnet_id'],
          district: ['district'],
          sector: ['sector'],
          cell: ['cell', 'cellule'],
          province: ['province'],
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
  }, [selectedClient]);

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

    // Now dynamically modify the definition if exams are loaded
    if (baseDef.tabs && (labExams.length > 0 || biologicalExams.length > 0)) {
      // deep clone baseDef so we don't mutate the original imported module object
      const cloned = JSON.parse(JSON.stringify(baseDef));
      cloned.tabs.forEach(tab => {
        if (tab.tables) {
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
      return cloned;
    }

    return baseDef;
  }, [definition, selectedClient, labExams, biologicalExams]);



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

  function updateValue(key, value) {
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
      return next;
    });
  }

  function handleFieldAction(field) {
    if (field.type === 'button' && field.modal) {
      setModalConfig(field.modal);
    }
  }

  function selectClient(clientId) {
    setServedQueueClient(null);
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
  }

  async function saveRecord(event) {
    event.preventDefault();
    setMessage('');
    setError('');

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

  const shouldHideSavedRecords = false;

  return (
    <div className="workflow-layout" style={shouldHideSavedRecords ? { gridTemplateColumns: '1fr' } : {}}>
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
          <div className="cbs-form-actions" style={{ display: 'flex', gap: '8px' }}>
            <button type="button" className="secondary-btn" style={{ display: 'inline-flex', alignItems: 'center', gap: '6px' }} onClick={newRecord}>
              <RefreshCcw size={14} />
              Reset / Réinitialiser
            </button>
            <button 
              type="submit" 
              form="workflow-form" 
              className="primary-btn" 
              style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', background: '#2C7BE5', color: 'white', border: 0, borderRadius: '8px', padding: '10px 16px', fontWeight: '700', cursor: 'pointer' }}
            >
              <Save size={16} />
              Save Record / Enregistrer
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
            {isHivFollowUp ? (
              <WorkflowTabExplanation tabTitle={tab?.title} />
            ) : (
              <WorkflowGeneralExplanation workflowId={resolvedDefinition.id} tabTitle={tab?.title} />
            )}
            {/* OPD Adult & IMCI Button — visible on ARV Consultation tab for HIV Follow-up */}
            {tab.title === 'ARV Consultation' &&
              (definition.id === 'hiv-followup' || resolvedDefinition.id === 'adult-hiv-followup' || resolvedDefinition.id === 'pediatric-hiv-followup') &&
              selectedClient && (() => {
                const clientAge = Number(selectedClient.age ?? 0);
                const isImci    = clientAge < 5;
                const service   = isImci ? 7 : 1;
                const label     = isImci ? 'OPD IMCI (< 5 yrs)' : 'OPD Adult & IMCI';
                const pid       = selectedClient.patientId || selectedClient.code || selectedClient.id || '';
                const href      = `/hie/medisoft/vitals/triage-consult.php?service=${service}&patient_id=${encodeURIComponent(pid)}`;
                return (
                  <div style={{
                    display: 'flex', alignItems: 'center', gap: '12px',
                    marginBottom: '18px', padding: '12px 16px',
                    background: isImci
                      ? 'linear-gradient(135deg, rgba(15,118,110,0.08), rgba(15,118,110,0.04))'
                      : 'linear-gradient(135deg, rgba(161,98,7,0.09), rgba(161,98,7,0.04))',
                    border: `1px solid ${isImci ? 'rgba(15,118,110,0.25)' : 'rgba(161,98,7,0.25)'}`,
                    borderRadius: '10px'
                  }}>
                    <div style={{ flex: 1 }}>
                      <p style={{ margin: 0, fontSize: '12px', fontWeight: '700', color: isImci ? '#0f766e' : '#D97706', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                        {isImci ? '👶 IMCI Consultation' : '🏥 OPD Consultation'}
                      </p>
                      <p style={{ margin: '2px 0 0', fontSize: '11px', color: '#64748b' }}>
                        {isImci
                          ? `Refer to IMCI (Integrated Management of Childhood Illness) — age ${clientAge} yrs`
                          : `Refer to OPD Adult consultation — age ${clientAge} yrs`}
                      </p>
                    </div>
                    <a
                      id={`opd-imci-btn-${selectedClient.id}`}
                      href={href}
                      target="_blank"
                      rel="noreferrer"
                      onClick={async (e) => {
                        e.preventDefault();
                        try {
                          const bodyData = new FormData();
                          bodyData.append('client_id', pid);
                          bodyData.append('service_id', service);
                          bodyData.append('date', new Date().toISOString().slice(0, 10));

                          await fetch('/hie/medisoft/app/api/add_service.php', {
                            method: 'POST',
                            body: bodyData
                          });
                        } catch (err) {
                          console.error("Failed to automatically add client to Today's Patients list:", err);
                        }
                        window.open(href, '_blank');
                      }}
                      style={{
                        display: 'inline-flex', alignItems: 'center', gap: '7px',
                        padding: '9px 18px', borderRadius: '8px', fontSize: '13px',
                        fontWeight: '700', textDecoration: 'none', whiteSpace: 'nowrap',
                        background: isImci
                          ? 'linear-gradient(135deg, #0f766e, #0d9488)'
                          : 'linear-gradient(135deg, #D97706, #ca8a04)',
                        color: '#fff',
                        boxShadow: isImci
                          ? '0 4px 12px rgba(15,118,110,0.35)'
                          : '0 4px 12px rgba(161,98,7,0.35)',
                        transition: 'transform 0.15s, box-shadow 0.15s'
                      }}
                      onMouseEnter={e => { e.currentTarget.style.transform = 'translateY(-1px)'; e.currentTarget.style.boxShadow = isImci ? '0 6px 16px rgba(15,118,110,0.45)' : '0 6px 16px rgba(161,98,7,0.45)'; }}
                      onMouseLeave={e => { e.currentTarget.style.transform = 'none'; e.currentTarget.style.boxShadow = isImci ? '0 4px 12px rgba(15,118,110,0.35)' : '0 4px 12px rgba(161,98,7,0.35)'; }}
                    >
                      {isImci ? '👶' : '🏥'} {label}
                    </a>
                  </div>
                );
              })()
            }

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

            {(tab.fields || []).length > 0 && (
              <div className="form-grid">
                {(tab.fields || []).map((field) => {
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
                        />
                      </div>
                    );
                  }
                  return (
                    <label key={field.key} className={field.type === 'textarea' ? 'span-2' : ''}>
                      {field.label}
                      <FieldInput
                        field={field}
                        value={formData[field.key]}
                        onChange={(value) => updateValue(field.key, value)}
                        onAction={handleFieldAction}
                      />
                    </label>
                  );
                })}
              </div>
            )}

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
              return (
                <ChildTable
                  key={table.key}
                  table={table}
                  rows={formData[table.key] || []}
                  onRowsChange={(rows) => updateValue(table.key, rows)}
                />
              );
            })}
          </div>
        </form>
      </section>

      {!shouldHideSavedRecords && (
        <aside className="panel workflow-records">
          <div className="section-title">
            <h2>Saved Records</h2>
            <span>{records.length}</span>
          </div>
          <div className="record-list">
            {records.length === 0 && <p className="empty-state">No records yet.</p>}
            {records.map((record) => (
              <button
                type="button"
                key={record.id}
                className={editingId === record.id ? 'active' : ''}
                onClick={() => editRecord(record)}
              >
                <strong>{record.id}</strong>
                <span>{record.clientName || record.patientName || 'No client selected'}</span>
                <small>{record.recordDate} / {record.status}</small>
                <em>{record.summary}</em>
              </button>
            ))}
          </div>
        </aside>
      )}

      {modalConfig && (
        <ClinicalHistoryModal
          config={modalConfig}
          client={selectedClient}
          onClose={() => setModalConfig(null)}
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

