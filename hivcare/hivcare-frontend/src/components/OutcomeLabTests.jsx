import { useEffect, useMemo, useState } from 'react';
import { FlaskConical, X } from 'lucide-react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';

const LAB_RE = /laboratoire|laboratory/i;

// Appointment slots: [typeKey, testsKey, label]
const SLOTS = [
  ['nextAppointmentType', 'nextAppointmentLabTests', 'Appointment 1'],
  ['nextAppointmentType2', 'nextAppointmentLabTests2', 'Appointment 2'],
  ['nextAppointmentType3', 'nextAppointmentLabTests3', 'Appointment 3'],
  ['nextAppointmentType4', 'nextAppointmentLabTests4', 'Appointment 4'],
];

export default function OutcomeLabTests({ formData, onChange }) {
  const [exams, setExams] = useState(null);
  const [query, setQuery] = useState('');

  useEffect(() => {
    let alive = true;
    (async () => {
      try {
        const d = await axiosClient.get('', apiRoute('exams'));
        if (alive) setExams(Array.isArray(d?.labExams) ? d.labExams : []);
      } catch { if (alive) setExams([]); }
    })();
    return () => { alive = false; };
  }, []);

  // Only the slots whose appointment type is Laboratory Exams get a picker.
  const labSlots = useMemo(() => SLOTS.filter(([typeKey]) => LAB_RE.test(formData?.[typeKey] || '')), [formData]);

  const examList = exams || [];
  const q = query.trim().toLowerCase();
  const filtered = q ? examList.filter((ex) => String(ex.exam).toLowerCase().includes(q)) : examList;

  if (!labSlots.length) return null;

  function toggle(testsKey, name) {
    const cur = Array.isArray(formData[testsKey]) ? formData[testsKey] : [];
    onChange(testsKey, cur.includes(name) ? cur.filter((t) => t !== name) : [...cur, name]);
  }

  function remove(testsKey, name) {
    const cur = Array.isArray(formData[testsKey]) ? formData[testsKey] : [];
    onChange(testsKey, cur.filter((t) => t !== name));
  }

  return (
    <div className="panel" style={{ padding: '14px 16px', border: '1px solid #e2e8f0', borderRadius: '10px', marginTop: '10px' }}>
      <div style={{ display: 'flex', alignItems: 'center', gap: '7px', marginBottom: '10px' }}>
        <FlaskConical size={15} style={{ color: '#1d4ed8' }} />
        <b style={{ fontSize: '13.5px' }}>Lab tests / Examens de laboratoire</b>
        <span style={{ fontSize: '11.5px', color: '#64748b' }}>ordered with the laboratory appointment — sent to the lab queue</span>
      </div>
      <input
        type="text"
        value={query}
        onChange={(e) => setQuery(e.target.value)}
        placeholder="Search lab test…"
        style={{ width: '100%', maxWidth: '340px', marginBottom: '10px', padding: '6px 10px', fontSize: '12.5px', border: '1px solid #cbd5e1', borderRadius: '7px' }}
      />
      {labSlots.map(([typeKey, testsKey, label]) => {
        const picked = Array.isArray(formData[testsKey]) ? formData[testsKey] : [];
        return (
          <div key={testsKey} style={{ marginBottom: '10px' }}>
            {labSlots.length > 1 && (
              <div style={{ fontSize: '11px', fontWeight: 800, color: '#475569', textTransform: 'uppercase', letterSpacing: '.4px', marginBottom: '5px' }}>
                {label} — {formData[typeKey]}
              </div>
            )}
            {picked.length > 0 && (
              <div style={{ display: 'flex', flexWrap: 'wrap', gap: '5px', marginBottom: '7px' }}>
                {picked.map((t) => (
                  <span key={t} style={{ display: 'inline-flex', alignItems: 'center', gap: '4px', background: '#eff6ff', color: '#1d4ed8', fontSize: '11.5px', fontWeight: 700, padding: '3px 9px', borderRadius: '999px' }}>
                    {t}
                    <X size={11} style={{ cursor: 'pointer' }} onClick={() => remove(testsKey, t)} />
                  </span>
                ))}
              </div>
            )}
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill,minmax(220px,1fr))', gap: '3px 12px', maxHeight: '180px', overflow: 'auto', border: '1px solid #e2e8f0', borderRadius: '8px', padding: '8px 10px' }}>
              {filtered.map((ex) => (
                <label key={`${testsKey}-${ex.id || ex.exam}`} style={{ display: 'flex', alignItems: 'center', gap: '6px', fontSize: '12.5px', fontWeight: 500, cursor: 'pointer' }}>
                  <input type="checkbox" checked={picked.includes(ex.exam)} onChange={() => toggle(testsKey, ex.exam)} />
                  {ex.exam}
                </label>
              ))}
              {exams === null && <span style={{ color: '#94a3b8', fontSize: '12.5px' }}>Loading lab catalog…</span>}
              {exams !== null && !exams.length && <span style={{ color: '#b91c1c', fontSize: '12.5px' }}>Lab catalog unavailable — check the exams API.</span>}
              {!!examList.length && !filtered.length && <span style={{ color: '#94a3b8', fontSize: '12.5px' }}>No match for “{query}”.</span>}
            </div>
          </div>
        );
      })}
    </div>
  );
}
