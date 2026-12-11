import React from 'react';

/* ─── helpers ─────────────────────────────────────────────────────────────── */
const S = {
  /* EMR badge in top-left of each section */
  emr: {
    display: 'inline-block', background: '#1e293b', color: '#fff',
    fontSize: '10px', fontWeight: 800, padding: '1px 5px',
    borderRadius: '3px', marginRight: '6px', letterSpacing: '0.5px',
  },
  sectionHead: {
    background: '#e2e8f0', borderBottom: '1px solid #94a3b8',
    padding: '5px 10px', display: 'flex', alignItems: 'center',
    fontWeight: 700, fontSize: '12px', color: '#0f172a', textTransform: 'uppercase',
  },
  cell: {
    border: '1px solid #94a3b8', padding: '6px 8px',
    verticalAlign: 'top', fontSize: '12px',
  },
  label: { fontSize: '11px', color: '#475569', display: 'block', marginBottom: '3px', fontWeight: 600 },
  input: {
    border: '1px solid #94a3b8', borderRadius: '3px', padding: '3px 6px',
    fontSize: '12px', width: '100%', boxSizing: 'border-box',
  },
  checkRow: { display: 'flex', alignItems: 'center', gap: '10px', marginTop: '3px' },
  checkLabel: { display: 'flex', alignItems: 'center', gap: '4px', fontSize: '12px', cursor: 'pointer', fontWeight: 500 },
  highlight: {
    background: '#fefce8', border: '1px solid #fbbf24', borderRadius: '5px',
    padding: '8px 12px', marginTop: '10px', fontSize: '11.5px', color: '#78350f', fontStyle: 'italic',
  },
};

function DateInput({ value, onChange }) {
  return <input type="date" style={S.input} value={value || ''} onChange={e => onChange(e.target.value)} />;
}

function PosNeg({ value, onChange }) {
  return (
    <div style={S.checkRow}>
      {['Positif', 'Négatif'].map(opt => (
        <label key={opt} style={S.checkLabel}>
          <input type="checkbox" checked={value === opt} onChange={() => onChange(value === opt ? '' : opt)} />
          {opt}
        </label>
      ))}
    </div>
  );
}

function TextInput({ value, onChange, placeholder }) {
  return (
    <input
      type="text" style={S.input} value={value || ''}
      placeholder={placeholder || ''} onChange={e => onChange(e.target.value)}
    />
  );
}

/* One screening row (PCR N°1 / Sérologie 1 / 2 / 3)
   Layout mirrors the paper:
   [ ☐ ] | Date | Résultat | PCR Conf: Date | Résultat | PCR Conf: Date | Résultat | (conditional: ARV date | TracNet) | (conditional: Résultat final)
*/
function ScreeningRow({ rowKey, label, fd, set }) {
  const done        = fd[`${rowKey}_done`] === true;
  const result      = fd[`${rowKey}_result`]       || '';
  const confDate    = fd[`${rowKey}_conf_date`]    || '';
  const confResult  = fd[`${rowKey}_conf_result`]  || '';
  const conf2Date   = fd[`${rowKey}_conf2_date`]   || '';
  const conf2Result = fd[`${rowKey}_conf2_result`] || '';
  const arvDate     = fd[`${rowKey}_arv_date`]     || '';
  const tracnet     = fd[`${rowKey}_tracnet`]      || '';
  const isPos       = confResult === 'Positif' || conf2Result === 'Positif';

  return (
    <tr>
      {/* Checkbox + label */}
      <td style={{ ...S.cell, minWidth: '130px' }}>
        <label style={{ display: 'flex', alignItems: 'flex-start', gap: '6px', cursor: 'pointer', fontWeight: 600, fontSize: '12px' }}>
          <input type="checkbox" style={{ marginTop: '2px' }}
            checked={done} onChange={e => set(`${rowKey}_done`, e.target.checked)} />
          {label}
        </label>
      </td>

      {/* Date */}
      <td style={S.cell}>
        <span style={S.label}>Date</span>
        <DateInput value={fd[`${rowKey}_date`]} onChange={v => set(`${rowKey}_date`, v)} />
      </td>

      {/* Résultat */}
      <td style={S.cell}>
        <span style={S.label}>Résultat</span>
        <PosNeg value={result} onChange={v => set(`${rowKey}_result`, v)} />
      </td>

      {/* PCR de Confirmation — Date */}
      <td style={S.cell}>
        <span style={S.label}>PCR de Confirmation<br />Date</span>
        <DateInput value={confDate} onChange={v => set(`${rowKey}_conf_date`, v)} />
      </td>

      {/* PCR de Confirmation — Résultat */}
      <td style={S.cell}>
        <span style={S.label}>Résultat</span>
        <PosNeg value={confResult} onChange={v => set(`${rowKey}_conf_result`, v)} />
      </td>

      {/* PCR de Confirmation 2 — Date */}
      <td style={S.cell}>
        <span style={S.label}>PCR de Confirmation<br />Date</span>
        <DateInput value={conf2Date} onChange={v => set(`${rowKey}_conf2_date`, v)} />
      </td>

      {/* PCR de Confirmation 2 — Résultat */}
      <td style={S.cell}>
        <span style={S.label}>Résultat</span>
        <PosNeg value={conf2Result} onChange={v => set(`${rowKey}_conf2_result`, v)} />
      </td>

      {/* Si PCR Confirmation POSITIF → ARV start + TracNet */}
      <td style={{ ...S.cell, background: isPos ? '#fefce8' : undefined }}>
        {isPos ? (
          <>
            <span style={{ ...S.label, color: '#b45309' }}>Si PCR de Confirmation POSITIF:<br />Date début ARV</span>
            <DateInput value={arvDate} onChange={v => set(`${rowKey}_arv_date`, v)} />
            <span style={{ ...S.label, color: '#b45309', marginTop: '6px' }}>TRACnet</span>
            <TextInput value={tracnet} onChange={v => set(`${rowKey}_tracnet`, v)} placeholder="N° TRACnet" />
          </>
        ) : (
          <span style={{ color: '#94a3b8', fontSize: '11px' }}>—</span>
        )}
      </td>
    </tr>
  );
}

/* ─── Main component ───────────────────────────────────────────────────────── */
export default function InvestigationHeiForm({ formData = {}, onChange }) {
  function set(key, value) {
    onChange(key, value);
  }

  /* ARV Trithérapie section visibility: shown when PCR N°1 confirmation is Positif */
  const pcr1ConfPos = formData.pcr1_conf_result === 'Positif' || formData.pcr1_result === 'Positif';

  const arvCombo    = formData.arv_combo     || '';
  const arvStart    = formData.arv_start     || '';
  const arvConf1D   = formData.arv_conf1_d   || '';
  const arvConf1R   = formData.arv_conf1_r   || '';
  const arvConf2D   = formData.arv_conf2_d   || '';
  const arvConf2R   = formData.arv_conf2_r   || '';
  const arvStop     = formData.arv_stop      || '';

  const arvNegConf  = arvConf1R === 'Négatif' || arvConf2R === 'Négatif';

  return (
    <div style={{
      gridColumn: '1 / -1',
      fontFamily: 'Inter, system-ui, Arial, sans-serif',
      fontSize: '12px',
      border: '2px solid #334155',
      borderRadius: '6px',
      overflow: 'hidden',
      boxShadow: '0 2px 8px rgba(0,0,0,0.07)',
    }}>

      {/* ── SUIVI BIOLOGIQUE header ── */}
      <div style={S.sectionHead}>
        <span style={S.emr}>EMR</span>
        SUIVI BIOLOGIQUE / BIOLOGICAL MONITORING
      </div>

      {/* ── Screening rows table ── */}
      <div style={{ overflowX: 'auto' }}>
        <table style={{ width: '100%', borderCollapse: 'collapse', background: '#fff' }}>
          <colgroup>
            <col style={{ width: '140px' }} />
            <col style={{ width: '130px' }} />
            <col style={{ width: '130px' }} />
            <col style={{ width: '130px' }} />
            <col style={{ width: '130px' }} />
            <col style={{ width: '130px' }} />
            <col style={{ width: '130px' }} />
            <col style={{ width: '200px' }} />
          </colgroup>
          <thead>
            <tr style={{ background: '#f1f5f9' }}>
              <th style={{ ...S.cell, fontSize: '11px', textAlign: 'left' }}> </th>
              <th style={{ ...S.cell, fontSize: '11px', textAlign: 'center' }}>Date</th>
              <th style={{ ...S.cell, fontSize: '11px', textAlign: 'center' }}>Résultat</th>
              <th style={{ ...S.cell, fontSize: '11px', textAlign: 'center' }}>PCR de Confirmation<br />Date</th>
              <th style={{ ...S.cell, fontSize: '11px', textAlign: 'center' }}>Résultat</th>
              <th style={{ ...S.cell, fontSize: '11px', textAlign: 'center' }}>PCR de Confirmation<br />Date</th>
              <th style={{ ...S.cell, fontSize: '11px', textAlign: 'center' }}>Résultat</th>
              <th style={{ ...S.cell, fontSize: '11px', textAlign: 'center', background: '#fefce8' }}>Si PCR Confirmation POSITIF</th>
            </tr>
          </thead>
          <tbody>
            <ScreeningRow rowKey="pcr1"  label="PCR N°1 (6 semaines)"    fd={formData} set={set} />
            <ScreeningRow rowKey="sero1" label="Sérologie 1 (9 mois)"    fd={formData} set={set} />
            <ScreeningRow rowKey="sero2" label="Sérologie 2 (18 mois)"   fd={formData} set={set} />
            <ScreeningRow rowKey="sero3" label="Sérologie 3 (24 mois)"   fd={formData} set={set} />
          </tbody>
        </table>
      </div>

      {/* ── ARV TRITHÉRAPIE section ── */}
      <div style={{ ...S.sectionHead, marginTop: 0 }}>
        <span style={S.emr}>EMR</span>
        ARV TRITHÉRAPIE (si PCR à 6 semaines est positif) / ARV TRIPLE THERAPY (if PCR at 6 weeks is positive)
        {!pcr1ConfPos && (
          <span style={{ marginLeft: '10px', fontSize: '10px', color: '#64748b', fontWeight: 400, fontStyle: 'italic' }}>
            — affiché quand PCR N°1 est Positif / shown when PCR N°1 is Positive
          </span>
        )}
      </div>

      <div style={{ background: pcr1ConfPos ? '#fff' : '#f8fafc', padding: '12px 16px', opacity: pcr1ConfPos ? 1 : 0.85 }}>
        <div style={{ overflowX: 'auto' }}>
          <table style={{ width: '100%', borderCollapse: 'collapse' }}>
            <tbody>
              <tr>
                {/* Combinaison ARV + date début */}
                <td style={{ ...S.cell, minWidth: '200px', verticalAlign: 'top' }}>
                  <span style={S.label}>Combinaison ARV donnée</span>
                  <TextInput value={arvCombo} onChange={v => set('arv_combo', v)} placeholder="ex: AZT + NVP" />
                  <span style={{ ...S.label, marginTop: '8px' }}>Date de début / Start Date</span>
                  <DateInput value={arvStart} onChange={v => set('arv_start', v)} />
                  <div style={{ marginTop: '8px', fontSize: '10.5px', color: '#64748b', lineHeight: '1.4' }}>
                    NB: garder le suivi de l'enfant en PMTCT en attendant la confirmation
                  </div>
                </td>

                {/* PCR de Confirmation 1 */}
                <td style={{ ...S.cell, minWidth: '150px', verticalAlign: 'top' }}>
                  <span style={S.label}>PCR de Confirmation 1<br />Date</span>
                  <DateInput value={arvConf1D} onChange={v => set('arv_conf1_d', v)} />
                  <span style={{ ...S.label, marginTop: '8px' }}>Résultat</span>
                  <PosNeg value={arvConf1R} onChange={v => set('arv_conf1_r', v)} />
                </td>

                {/* PCR de Confirmation 2 */}
                <td style={{ ...S.cell, minWidth: '150px', verticalAlign: 'top' }}>
                  <span style={S.label}>PCR de Confirmation 2<br />Date</span>
                  <DateInput value={arvConf2D} onChange={v => set('arv_conf2_d', v)} />
                  <span style={{ ...S.label, marginTop: '8px' }}>Résultat</span>
                  <PosNeg value={arvConf2R} onChange={v => set('arv_conf2_r', v)} />
                </td>

                {/* Si PCR de confirmation est négative */}
                <td style={{ ...S.cell, minWidth: '200px', verticalAlign: 'top', background: arvNegConf ? '#fef2f2' : undefined }}>
                  <span style={{ ...S.label, color: '#b91c1c' }}>
                    Si PCR de confirmation est négative:<br />Date d'arrêt des ARV
                  </span>
                  <DateInput value={arvStop} onChange={v => set('arv_stop', v)} />
                  <div style={{ marginTop: '8px', fontSize: '10.5px', color: '#7f1d1d', lineHeight: '1.4', fontStyle: 'italic' }}>
                    NB: Garder l'enfant en PMTCT
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  );
}
