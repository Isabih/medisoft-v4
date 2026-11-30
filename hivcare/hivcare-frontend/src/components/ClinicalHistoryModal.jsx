import React, { useState, useEffect } from 'react';
import { X, User, ClipboardList, Activity, FlaskConical, HeartPulse } from 'lucide-react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';

/* Comprehensive client summary popup (HIV Follow-up "View Client History"):
   identity + identifiers + contacts + address, current clinical status
   (regimen / treatment line / DSDM group / WHO stage), regimen history,
   weight & height history, and laboratory exams with results and dates.
   Data: GET clinical-history (ClinicalHistoryController). */

const TONE = { bad: '#be123c', ok: '#047857', warn: '#92400e', info: '#334155' };

function resultTone(result) {
  const r = String(result || '').toLowerCase();
  if (!r) return 'info';
  if (r.includes('positif') || r.includes('positive') || r.includes('detected') || r.includes('échec')) return 'bad';
  if (r.includes('negatif') || r.includes('negative') || r.includes('undetectable') || r.includes('suppressed')) return 'ok';
  if (r.includes('pending') || r.includes('requested') || r.includes('attente') || r.includes('indeterminate')) return 'warn';
  return 'info';
}

function Row({ label, value, wide }) {
  if (value === undefined || value === null || String(value).trim() === '') return null;
  return (
    <div style={{ display: 'flex', flexDirection: 'column', gap: 1, minWidth: wide ? '100%' : 0, gridColumn: wide ? '1 / -1' : undefined }}>
      <span style={{ fontSize: 10, fontWeight: 800, textTransform: 'uppercase', letterSpacing: '.4px', color: '#64748b' }}>{label}</span>
      <span style={{ fontSize: 13, fontWeight: 600, color: '#0f172a' }}>{value}</span>
    </div>
  );
}

function Section({ icon: Icon, title, color, children }) {
  return (
    <section style={{ marginBottom: 18 }}>
      <div style={{ display: 'flex', alignItems: 'center', gap: 7, marginBottom: 8, borderBottom: '1px solid #e2e8f0', paddingBottom: 5 }}>
        <Icon size={15} style={{ color }} />
        <b style={{ fontSize: 13, color: '#0f172a' }}>{title}</b>
      </div>
      {children}
    </section>
  );
}

function DataTable({ head, rows, emptyText }) {
  if (!rows.length) return <p className="empty-state" style={{ padding: '6px 0', fontSize: 12.5 }}>{emptyText}</p>;
  return (
    <div className="table-scroll" style={{ maxHeight: 220, overflow: 'auto', border: '1px solid #e2e8f0', borderRadius: 8 }}>
      <table style={{ width: '100%', fontSize: 12.5, borderCollapse: 'collapse' }}>
        <thead>
          <tr>{head.map((h) => <th key={h} style={{ position: 'sticky', top: 0, background: '#f8fafc', textAlign: 'left', padding: '6px 10px', fontSize: 11, textTransform: 'uppercase', letterSpacing: '.3px', color: '#475569', borderBottom: '1px solid #e2e8f0' }}>{h}</th>)}</tr>
        </thead>
        <tbody>
          {rows.map((r, i) => (
            <tr key={i} style={{ borderBottom: '1px solid #f1f5f9' }}>
              {r.map((cell, j) => <td key={j} style={{ padding: '5px 10px' }}>{cell}</td>)}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}

export default function ClinicalHistoryModal({ config, client, onClose }) {
  const [loading, setLoading] = useState(false);
  const [warning, setWarning] = useState('');
  const [data, setData] = useState(null);

  useEffect(() => {
    if (!client?.id) return;
    setLoading(true);
    setWarning('');
    axiosClient.get('', apiRoute('clinical-history', { clientId: client.id }))
      .then((d) => setData(d))
      .catch((err) => {
        console.error('Clinical history fetch failed:', err.message);
        setWarning('Could not load data from server: ' + err.message);
      })
      .finally(() => setLoading(false));
  }, [client?.id]);

  const s = data?.summary || {};
  const age = s.dateOfBirth ? Math.floor((Date.now() - new Date(s.dateOfBirth).getTime()) / (365.25 * 24 * 3600 * 1000)) : null;

  const regimenRows = (data?.regimenHistory || []).map((r) => [r.date || '-', r.regimen || '-', r.line || '-', r.dsdm || '-', r.source || '']);
  const vitalsRows = (data?.vitalsHistory || []).map((v) => [v.date || '-', v.weight ? `${v.weight} kg` : '-', v.height ? `${v.height} cm` : '-', v.bmi || '-']);
  const labRows = (data?.labs || []).map((l) => [
    l.date || '-',
    l.test || '-',
    <b style={{ color: TONE[resultTone(l.result)] }}>{l.result || '-'}</b>,
  ]);

  return (
    <div className="modal-overlay" onClick={onClose}>
      <div className="modal-dialog" onClick={(e) => e.stopPropagation()} style={{ width: '880px', maxWidth: '96vw' }}>
        <header className="modal-header">
          <div>
            <h2>{config?.title || 'Client History'} / Historique du client</h2>
            {client && <span>{s.fullName || client.fullName || client.patientId}{s.patientCode ? ` — ${s.patientCode}` : ''}</span>}
          </div>
          <button type="button" className="icon-btn" onClick={onClose} aria-label="Close modal">
            <X size={20} />
          </button>
        </header>

        <div className="modal-body" style={{ minHeight: 350, maxHeight: '76vh', overflow: 'auto' }}>
          {loading && <div className="empty-state">Loading client summary...</div>}
          {warning && (
            <div style={{ background: '#fef9c3', border: '1px solid #fde047', borderRadius: 6, padding: '8px 14px', marginBottom: 12, fontSize: 13, color: '#854d0e' }}>
              {warning}
            </div>
          )}

          {!loading && data && (
            <>
              {/* ---- Identity, identifiers, contacts, address ---- */}
              <Section icon={User} title="Identity & identifiers / Identité et identifiants" color="#0284c7">
                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(170px, 1fr))', gap: '10px 18px', background: '#f8fafc', border: '1px solid #e2e8f0', borderRadius: 10, padding: '12px 14px' }}>
                  <Row label="Names / Noms" value={s.fullName} />
                  <Row label="Sex / Sexe" value={s.sex ? `${s.sex}${age !== null ? `, ${age}y` : ''}` : (age !== null ? `${age}y` : '')} />
                  <Row label="Date of birth / Naissance" value={s.dateOfBirth} />
                  <Row label="UPID" value={s.upid} />
                  <Row label="TRACnet" value={s.tracnet} />
                  <Row label="NIDA" value={s.nationalId} />
                  <Row label="Medisoft ID" value={s.medisoftId} />
                  <Row label="Patient code" value={s.patientCode} />
                  <Row label="Telephone / Téléphone" value={s.phone} />
                  <Row label="Other phone" value={s.secondaryPhone} />
                  <Row label="Relative" value={s.relativeName ? `${s.relativeName}${s.relativePhone ? ' — ' + s.relativePhone : ''}` : ''} />
                  <Row label="CHW / ASC" value={s.chw} />
                  <Row label="Treatment supporter" value={s.treatmentSupporter} />
                  <Row label="Address / Adresse" value={s.address} wide />
                </div>
              </Section>

              {/* ---- Current clinical status ---- */}
              <Section icon={ClipboardList} title="Current clinical status / Statut clinique actuel" color="#0f766e">
                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(170px, 1fr))', gap: '10px 18px', background: '#f0fdfa', border: '1px solid #99f6e4', borderRadius: 10, padding: '12px 14px' }}>
                  <Row label="Regimen / Régime" value={s.regimen} />
                  <Row label="Treatment line / Ligne" value={s.regimenLine} />
                  <Row label="DSDM Group / Modèle" value={s.dsdmGroup} />
                  <Row label="WHO stage / Stade OMS" value={s.whoStage} />
                  <Row label="ART start / Début TAR" value={s.artStartDate} />
                  <Row label="Enrollment / Enrôlement" value={s.enrollmentDate} />
                  <Row label="Last viral load" value={s.lastViralLoad ? `${s.lastViralLoad}${s.lastViralLoadDate ? ` (${s.lastViralLoadDate})` : ''}` : ''} />
                </div>
              </Section>

              {/* ---- Regimen / line / DSDM history ---- */}
              <Section icon={Activity} title="Regimen & treatment history / Historique du régime et du traitement" color="#7c3aed">
                <DataTable
                  head={['Date', 'Regimen / Régime', 'Line / Ligne', 'DSDM Group', 'Source']}
                  rows={regimenRows}
                  emptyText="No regimen history recorded yet."
                />
              </Section>

              {/* ---- Weight / height history ---- */}
              <Section icon={HeartPulse} title="Weight & height history / Historique du poids et de la taille" color="#ea580c">
                <DataTable
                  head={['Date', 'Weight / Poids', 'Height / Taille', 'BMI / IMC']}
                  rows={vitalsRows}
                  emptyText="No weight or height recorded yet."
                />
              </Section>

              {/* ---- Laboratory exams with results ---- */}
              <Section icon={FlaskConical} title="Laboratory exams / Examens de laboratoire" color="#1d4ed8">
                <DataTable
                  head={['Date', 'Exam / Examen', 'Result / Résultat']}
                  rows={labRows}
                  emptyText="No laboratory exams found for this client."
                />
              </Section>
            </>
          )}
        </div>

        <footer className="modal-footer">
          <button type="button" className="secondary-btn" onClick={onClose}>Close</button>
        </footer>
      </div>
    </div>
  );
}
