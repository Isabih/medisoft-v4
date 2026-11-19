import { useState, useEffect } from 'react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';
import { ART_REGIMEN_OPTIONS, WHO_STAGE_OPTIONS } from '../workflows/medisoftWorkflows.js';
import ClientSearchInput from '../components/ClientSearchInput.jsx';
import { Save, ClipboardList, RefreshCcw, Activity } from 'lucide-react';

function hexToRgba(hex, alpha = 0.08) {
  const r = parseInt(hex.slice(1, 3), 16);
  const g = parseInt(hex.slice(3, 5), 16);
  const b = parseInt(hex.slice(5, 7), 16);
  return `rgba(${r}, ${g}, ${b}, ${alpha})`;
}

export default function EnrollClient({ clients = [], onSaved }) {
  let dynamicDsdmOptions = [];
  try {
    const localSettings = JSON.parse(localStorage.getItem('medisoft.hiv.systemSettings') || '{}');
    if (localSettings.dsdmModels) {
      dynamicDsdmOptions = localSettings.dsdmModels.filter(m => m.enabled !== false).map(m => m.name);
    }
  } catch (e) {}

  if (!dynamicDsdmOptions.length) {
    dynamicDsdmOptions = [
      'Stable / Stable',
      'Instable / Unstable',
      'Nouveau TAR (initié récemment) / New ART (newly initiated)',
      'Enceinte ou allaitante / Pregnant or breastfeeding',
      'Enfant / Adolescent / Child / adolescent',
      'Maladie avancée du VIH / Advanced HIV disease',
      'Charge virale non supprimée / Unsuppressed viral load',
      'TAR de troisième ligne / Third-line ART',
      'PTME / PMTCT',
      'Population clé / Key population',
      'Groupe communautaire TAR / Community ART group',
      'Autre / Other'
    ];
  }

  const [clientId, setClientId] = useState('');
  const [creatinine, setCreatinine] = useState('');
  const [creatinineUnit, setCreatinineUnit] = useState('mg/dL');
  const [weight, setWeight] = useState('');
  const [age, setAge] = useState('');
  const [sex, setSex] = useState('Male');
  const [saving, setSaving] = useState(false);

  const selectedClient = clients.find(c => c.id === clientId);

  // Auto-populate demographic data when client changes
  useEffect(() => {
    if (selectedClient) {
      if (selectedClient.age) setAge(selectedClient.age);
      if (selectedClient.sex) {
        const s = selectedClient.sex.toLowerCase();
        if (s.startsWith('f')) setSex('Female');
        else setSex('Male');
      }
      if (selectedClient.weight) {
        setWeight(selectedClient.weight);
      } else {
        setWeight('60'); // default adult weight
      }
    }
  }, [selectedClient, clientId]);

  // Cockcroft-Gault Creatinine Clearance calculation
  let crCl = null;
  let interpretation = '';
  let badgeColor = '';
  let badgeBg = '';

  const creatVal = parseFloat(creatinine);
  const weightVal = parseFloat(weight);
  const ageVal = parseInt(age);

  if (creatVal > 0 && weightVal > 0 && ageVal > 0) {
    let creatMgDl = creatVal;
    if (creatinineUnit === 'µmol/L') {
      creatMgDl = creatVal / 88.4;
    }
    
    if (creatMgDl > 0) {
      const base = ((140 - ageVal) * weightVal) / (72 * creatMgDl);
      crCl = sex === 'Female' ? base * 0.85 : base;
      crCl = Math.round(crCl * 10) / 10; // 1 decimal place

      if (crCl >= 90) {
        interpretation = 'Normal kidney function / Fonction rénale normale';
        badgeColor = '#16a34a';
        badgeBg = 'rgba(22, 163, 74, 0.08)';
      } else if (crCl >= 60) {
        interpretation = 'Mild renal impairment / Insuffisance rénale légère';
        badgeColor = '#ca8a04';
        badgeBg = 'rgba(202, 138, 4, 0.08)';
      } else if (crCl >= 30) {
        interpretation = 'Moderate renal impairment / Insuffisance rénale modérée';
        badgeColor = '#ea580c';
        badgeBg = 'rgba(234, 88, 12, 0.08)';
      } else if (crCl >= 15) {
        interpretation = 'Severe renal impairment / Insuffisance rénale sévère';
        badgeColor = '#e11d48';
        badgeBg = 'rgba(225, 29, 72, 0.08)';
      } else {
        interpretation = 'Kidney failure / Insuffisance rénale terminale (Anurie)';
        badgeColor = '#991b1b';
        badgeBg = 'rgba(153, 27, 27, 0.08)';
      }
    }
  }

  function resetForm() {
    setClientId('');
    setCreatinine('');
    setWeight('');
    setAge('');
    setSex('Male');
  }

  async function submit(event) {
    event.preventDefault();
    if (!clientId) {
      alert('Veuillez sélectionner un client / Please select a client.');
      return;
    }
    setSaving(true);
    try {
      const formElement = event.currentTarget;
      const formData = new FormData(formElement);
      const payload = Object.fromEntries(formData.entries());
      
      // Enrich payload with calculated renal metrics
      payload.serumCreatinine = creatinine;
      payload.creatinineUnit = creatinineUnit;
      payload.calculatedCrCl = crCl ? String(crCl) : '';
      payload.renalInterpretation = interpretation;
      payload.weight = weight;
      payload.age = age;
      payload.sex = sex;

      await axiosClient.post('', payload, apiRoute('enrollments'));
      onSaved?.();
      alert('ART Initiation enregistrée avec succès / ART Initiation successfully saved.');
    } catch (e) {
      console.error(e);
      alert('Erreur lors du sauvegarde / Save error.');
    } finally {
      setSaving(false);
    }
  }

  return (
    <div style={{ padding: '2px', display: 'flex', flexDirection: 'column', gap: '16px' }}>
      
      {/* Dynamic explanatory banner for ART Initiation */}
      <div style={{
        background: `linear-gradient(135deg, ${hexToRgba('#0284c7', 0.08)}, ${hexToRgba('#0284c7', 0.03)})`,
        border: '1.5px solid rgba(2, 132, 199, 0.35)',
        borderLeft: '6px solid #0284c7',
        borderRadius: '12px',
        padding: '18px 24px',
        marginBottom: '4px',
        boxShadow: '0 4px 12px rgba(0,0,0,0.02)',
        fontFamily: 'Inter, system-ui, -apple-system, sans-serif'
      }}>
        <div style={{ display: 'flex', gap: '14px', alignItems: 'flex-start' }}>
          <div style={{
            background: 'rgba(2, 132, 199, 0.15)',
            color: '#0284c7',
            width: '38px',
            height: '38px',
            borderRadius: '8px',
            display: 'grid',
            placeItems: 'center',
            flexShrink: 0
          }}>
            <ClipboardList size={20} />
          </div>
          
          <div style={{ flex: 1 }}>
            <h4 style={{
              margin: 0,
              fontSize: '13.5px',
              fontWeight: '900',
              color: '#0284c7',
              textTransform: 'uppercase',
              letterSpacing: '0.75px',
              display: 'flex',
              alignItems: 'center',
              gap: '8px'
            }}>
              ART Initiation Tracking — Guide Clinique / Clinical Guide
            </h4>
            
            <div style={{ marginTop: '8px', display: 'flex', flexDirection: 'column', gap: '6px' }}>
              <p style={{ margin: 0, fontSize: '12.5px', color: '#1e293b', fontWeight: '600', lineHeight: '1.45' }}>
                🇫🇷 Suivi d&apos;initiation du traitement antirétroviral (TAR) et calcul de la clairance de la créatinine (Formule Cockcroft-Gault) pour surveiller la fonction rénale et adapter la posologie du Ténofovir (TDF).
              </p>
              <p style={{ margin: 0, fontSize: '12.5px', color: '#6B7280', fontWeight: '500', lineHeight: '1.45', fontStyle: 'italic' }}>
                🇬🇧 Track baseline Antiretroviral Therapy (ART) initiation parameters and calculate Creatinine Clearance (CrCl) via the Cockcroft-Gault formula to evaluate renal function and guide Tenofovir (TDF) safety monitoring.
              </p>
            </div>

            <div style={{
              marginTop: '14px',
              borderTop: '1px dashed rgba(2, 132, 199, 0.2)',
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
                Abreviations et Definitions / Abbreviations and Definitions
              </span>
              <div style={{
                display: 'grid',
                gridTemplateColumns: 'repeat(auto-fit, minmax(280px, 1fr))',
                gap: '8px 16px'
              }}>
                <div style={{ display: 'flex', gap: '8px', fontSize: '11.5px', color: '#334155' }}>
                  <strong style={{ color: '#0284c7', flexShrink: 0, minWidth: '70px' }}>ART / TAR:</strong>
                  <span>Thérapie Antirétrovirale / Antiretroviral Therapy</span>
                </div>
                <div style={{ display: 'flex', gap: '8px', fontSize: '11.5px', color: '#334155' }}>
                  <strong style={{ color: '#0284c7', flexShrink: 0, minWidth: '70px' }}>CrCl / ClCr:</strong>
                  <span>Clairance de la Créatinine / Creatinine Clearance (Cockcroft-Gault)</span>
                </div>
                <div style={{ display: 'flex', gap: '8px', fontSize: '11.5px', color: '#334155' }}>
                  <strong style={{ color: '#0284c7', flexShrink: 0, minWidth: '70px' }}>TDF:</strong>
                  <span>Ténofovir Disoproxil Fumarate (Néphrotoxicité potentielle) / Tenofovir Disoproxil Fumarate</span>
                </div>
                <div style={{ display: 'flex', gap: '8px', fontSize: '11.5px', color: '#334155' }}>
                  <strong style={{ color: '#0284c7', flexShrink: 0, minWidth: '70px' }}>DSDM:</strong>
                  <span>Modèles de Prestation de Services Différenciés / Differentiated Service Delivery Models</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <form className="panel form-grid" onSubmit={submit} style={{ display: 'flex', flexDirection: 'column', gap: '20px' }}>
        
        {/* Section Header styled like Case-Based Surveillance */}
        <div style={{ 
          display: 'flex', 
          justifyContent: 'space-between', 
          alignItems: 'center', 
          borderBottom: '1px solid #E4E7EC', 
          paddingBottom: '12px', 
          marginBottom: '4px',
          flexWrap: 'wrap',
          gap: '12px'
        }}>
          <div>
            <h2 style={{ fontSize: '18px', fontWeight: '800', color: '#0f172a', margin: 0 }}>
              ART Initiation & Baseline Monitoring
            </h2>
            <span style={{ fontSize: '12.5px', color: '#64748b', fontWeight: 'normal' }}>
              Enregistrement de l&apos;initiation du traitement ARV et bilan rénal (Référence Directives Nationales).
            </span>
          </div>
          <div className="cbs-form-actions" style={{ display: 'flex', gap: '8px' }}>
            <button type="button" className="secondary-btn" style={{ display: 'inline-flex', alignItems: 'center', gap: '6px' }} onClick={resetForm}>
              <RefreshCcw size={14} />
              Reset / Réinitialiser
            </button>
            <button type="submit" className="primary-btn" disabled={saving} style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', background: '#2C7BE5', color: 'white', border: 0, borderRadius: '8px', padding: '10px 16px', fontWeight: '700', cursor: 'pointer' }}>
              <Save size={16} />
              {saving ? 'Saving...' : 'Save ART Initiation / Enregistrer'}
            </button>
          </div>
        </div>

        <div className="initiation-grid" style={{ display: 'grid', gridTemplateColumns: '1.2fr 0.8fr', gap: '20px' }}>
          
          {/* Left panel: ART Form Fields */}
          <div style={{ display: 'grid', gap: '14px' }}>
            
            <label style={{ display: 'flex', flexDirection: 'column', gap: '6px', fontWeight: '700', color: '#334155' }}>
              Patient / Client *
              <ClientSearchInput clients={clients} value={clientId} onChange={setClientId} />
              <input type="hidden" name="clientId" value={clientId} />
            </label>

            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: '12px' }}>
              <label style={{ display: 'flex', flexDirection: 'column', gap: '6px', fontWeight: '700', color: '#334155' }}>
                ART start date / Date de début TAR *
                <input name="artStartDate" type="date" required defaultValue={new Date().toISOString().split('T')[0]} />
              </label>
              
              <label style={{ display: 'flex', flexDirection: 'column', gap: '6px', fontWeight: '700', color: '#334155' }}>
                WHO Staging / Stade OMS *
                <select name="whoStage" defaultValue="WHO Stage I">
                  {WHO_STAGE_OPTIONS.map((item) => <option key={item} value={item}>{item}</option>)}
                </select>
              </label>
            </div>

            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: '12px' }}>
              <label style={{ display: 'flex', flexDirection: 'column', gap: '6px', fontWeight: '700', color: '#334155' }}>
                Current ARV Regimen / Schéma ARV *
                <select name="regimen" defaultValue="TDF/3TC/DTG">
                  {ART_REGIMEN_OPTIONS.map((item) => <option key={item} value={item}>{item}</option>)}
                </select>
              </label>
              
              <label style={{ display: 'flex', flexDirection: 'column', gap: '6px', fontWeight: '700', color: '#334155' }}>
                Regimen line / Ligne thérapeutique *
                <select name="regimenLine" defaultValue="First line">
                  <option value="First line">First line / Première ligne</option>
                  <option value="Second line">Second line / Deuxième ligne</option>
                  <option value="Third line">Third line / Troisième ligne</option>
                </select>
              </label>
            </div>

            <label style={{ display: 'flex', flexDirection: 'column', gap: '6px', fontWeight: '700', color: '#334155' }}>
              DSDM model/group / Modèle DSDM *
              <select name="dsdmGroup" defaultValue="New ART / newly initiated">
                {dynamicDsdmOptions.map((item) => <option key={item} value={item}>{item}</option>)}
              </select>
            </label>

            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: '12px' }}>
              <label style={{ display: 'flex', flexDirection: 'column', gap: '6px', fontWeight: '700', color: '#334155' }}>
                TB Screening / Dépistage Tuberculose
                <select name="tbStatus" defaultValue="No active TB signs">
                  <option value="No active TB signs">Pas de signes de tuberculose active / No signs</option>
                  <option value="On TB Treatment">Sous traitement antituberculeux / On TB treatment</option>
                  <option value="TB Suspect">Cas suspect de tuberculose / TB suspect</option>
                  <option value="Initiated on TPT">Initié sous TPT (Ténotofovir préventif) / TPT initiated</option>
                </select>
              </label>
              
              <label style={{ display: 'flex', flexDirection: 'column', gap: '6px', fontWeight: '700', color: '#334155' }}>
                Pregnancy status / Statut grossesse
                <select name="pregnancyStatus" defaultValue="Not Applicable">
                  <option value="Not Applicable">Non Applicable (Homme/Enfant) / N/A</option>
                  <option value="No">Non enceinte / No</option>
                  <option value="Pregnant">Enceinte / Pregnant (PMTCT)</option>
                  <option value="Breastfeeding">Allaitement maternel / Breastfeeding</option>
                </select>
              </label>
            </div>
          </div>
          
          {/* Right panel: Creatinine Clearance Calculator (Cockcroft-Gault) */}
          <div style={{ 
            background: '#f8fafc', 
            border: '1.5px dashed #cbd5e1', 
            borderRadius: '12px', 
            padding: '16px',
            display: 'flex',
            flexDirection: 'column',
            gap: '12px'
          }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: '8px', borderBottom: '1px solid #e2e8f0', paddingBottom: '8px', marginBottom: '4px' }}>
              <Activity size={18} style={{ color: '#0284c7' }} />
              <h3 style={{ margin: 0, fontSize: '14px', fontWeight: '800', color: '#1e293b' }}>
                Calculateur rénal Cockcroft-Gault
              </h3>
            </div>
            
            <p style={{ margin: 0, fontSize: '11.5px', color: '#64748b', lineHeight: '1.4' }}>
              Entrez la créatinine pour calculer la clairance selon les directives de référence.
            </p>

            <div style={{ display: 'grid', gridTemplateColumns: '1.2fr 0.8fr', gap: '8px' }}>
              <label style={{ display: 'flex', flexDirection: 'column', gap: '4px', fontSize: '11.5px', fontWeight: '700', color: '#6B7280' }}>
                Serum Creatinine *
                <input 
                  type="number" 
                  step="0.01" 
                  value={creatinine} 
                  onChange={e => setCreatinine(e.target.value)} 
                  placeholder="0.00"
                  style={{ padding: '8px 10px', fontSize: '12.5px' }}
                />
              </label>
              <label style={{ display: 'flex', flexDirection: 'column', gap: '4px', fontSize: '11.5px', fontWeight: '700', color: '#6B7280' }}>
                Unit / Unité *
                <select 
                  value={creatinineUnit} 
                  onChange={e => setCreatinineUnit(e.target.value)}
                  style={{ padding: '8px', fontSize: '12.5px' }}
                >
                  <option value="mg/dL">mg/dL</option>
                  <option value="µmol/L">µmol/L</option>
                </select>
              </label>
            </div>

            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: '8px' }}>
              <label style={{ display: 'flex', flexDirection: 'column', gap: '4px', fontSize: '11.5px', fontWeight: '700', color: '#6B7280' }}>
                Weight / Poids *
                <input 
                  type="number" 
                  value={weight} 
                  onChange={e => setWeight(e.target.value)}
                  style={{ padding: '8px 10px', fontSize: '12.5px' }}
                />
              </label>
              
              <label style={{ display: 'flex', flexDirection: 'column', gap: '4px', fontSize: '11.5px', fontWeight: '700', color: '#6B7280' }}>
                Age *
                <input 
                  type="number" 
                  value={age} 
                  onChange={e => setAge(e.target.value)}
                  style={{ padding: '8px 10px', fontSize: '12.5px' }}
                />
              </label>

              <label style={{ display: 'flex', flexDirection: 'column', gap: '4px', fontSize: '11.5px', fontWeight: '700', color: '#6B7280' }}>
                Sex / Sexe *
                <select 
                  value={sex} 
                  onChange={e => setSex(e.target.value)}
                  style={{ padding: '8px', fontSize: '12.5px' }}
                >
                  <option value="Male">Male / Homme</option>
                  <option value="Female">Female / Femme</option>
                </select>
              </label>
            </div>

            {/* Live Calculation Results Card */}
            {crCl !== null ? (
              <div style={{
                background: badgeBg,
                border: `1.5px solid ${badgeColor}`,
                borderRadius: '8px',
                padding: '12px 14px',
                marginTop: '6px',
                display: 'flex',
                flexDirection: 'column',
                gap: '4px'
              }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                  <span style={{ fontSize: '11px', fontWeight: '800', color: '#6B7280', textTransform: 'uppercase' }}>Clairance Rénale Estimée:</span>
                  <span style={{ fontSize: '15px', fontWeight: '900', color: badgeColor }}>{crCl} mL/min</span>
                </div>
                <div style={{ fontSize: '12px', fontWeight: '700', color: badgeColor }}>
                  {interpretation}
                </div>
                <div style={{ 
                  marginTop: '6px', 
                  borderTop: `1px dashed ${hexToRgba(badgeColor, 0.25)}`, 
                  paddingTop: '6px', 
                  fontSize: '10.5px', 
                  color: '#6B7280',
                  lineHeight: '1.3' 
                }}>
                  <strong>Dosing Rule (Reference Guidelines):</strong> {
                    crCl < 30 
                      ? '⚠️ Insuffisance sévère (CrCl < 30). TDF contre-indiqué! Envisager l\'Abacavir (ABC) ou adapter la posologie.' 
                      : crCl < 50 
                        ? '⚠️ Fonction modérée (CrCl 30-49). Ajuster la dose de TDF (par ex. 300 mg toutes les 48 heures) ou changer de traitement.'
                        : '✅ Fonction adéquate (CrCl ≥ 50). Dose standard de TDF prescrite en toute sécurité.'
                  }
                </div>
              </div>
            ) : (
              <div style={{
                background: '#f1f5f9',
                border: '1px solid #e2e8f0',
                borderRadius: '8px',
                padding: '14px',
                textAlign: 'center',
                color: '#64748b',
                fontSize: '12px',
                marginTop: '6px'
              }}>
                Remplissez les champs de créatinine pour lancer le calcul automatique. / Fill fields to view renal staging.
              </div>
            )}

            {/* RBC Staging Guide Box */}
            <div style={{ 
              background: 'white', 
              border: '1px solid #e2e8f0', 
              borderRadius: '8px', 
              padding: '10px 12px', 
              fontSize: '11px',
              marginTop: '4px' 
            }}>
              <strong style={{ display: 'block', marginBottom: '4px', color: '#1e293b' }}>Seuils de Staging (CrCl mL/min - Référence):</strong>
              <div style={{ display: 'flex', flexDirection: 'column', gap: '3px' }}>
                <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                  <span style={{ color: '#16a34a', fontWeight: '700' }}>≥ 90 Normal</span>
                  <span style={{ color: '#64748b' }}>Every 6–12 months</span>
                </div>
                <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                  <span style={{ color: '#ca8a04', fontWeight: '700' }}>60–89 Mild / Léger</span>
                  <span style={{ color: '#64748b' }}>Every 6 months</span>
                </div>
                <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                  <span style={{ color: '#ea580c', fontWeight: '700' }}>30–59 Moderate / Modéré</span>
                  <span style={{ color: '#64748b' }}>Every 3 months</span>
                </div>
                <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                  <span style={{ color: '#e11d48', fontWeight: '700' }}>15–29 Severe / Sévère</span>
                  <span style={{ color: '#64748b' }}>Every 1–3 months</span>
                </div>
                <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                  <span style={{ color: '#991b1b', fontWeight: '700' }}>&lt; 15 Failure / Défaillance</span>
                  <span style={{ color: '#64748b' }}>Specialist care</span>
                </div>
              </div>
            </div>

          </div>

        </div>

      </form>
    </div>
  );
}

