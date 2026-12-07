const PHYS_EXAM_SYSTEMS = [
  { key: 'etatGeneral', label: 'Etat général / General state', options: [
    { k: 'normal', l: 'Normal' }, { k: 'anormal', l: 'Anormal', text: true }] },
  { key: 'peau', label: 'Peau / Skin', options: [
    { k: 'normal', l: 'Normal' }, { k: 'kaposi', l: 'Lésions compatibles avec Kaposi / Kaposi lesions' }, { k: 'eruption', l: 'Éruption / Rash', text: true }] },
  { key: 'airesGanglionnaires', label: 'Aires ganglionnaires / Lymph node areas', options: [
    { k: 'normales', l: 'Normales / Normal' }, { k: 'lymphadenopathie', l: 'Lymphadénopathie / Lymphadenopathy' }, { k: 'autre', l: 'Autre / Other', text: true }] },
  { key: 'extremites', label: 'Extrémités et phanères / Extremities & phaneres', options: [
    { k: 'normaux', l: 'Normaux / Normal' }, { k: 'oedeme', l: 'Œdème / Oedema' }, { k: 'gonflement', l: 'Gonflement / Swelling' }, { k: 'douleur', l: 'Douleur / Pain' }, { k: 'epanchement', l: 'Épanchement / Effusion' }, { k: 'autre', l: 'Autre / Other', text: true }] },
  { key: 'yeux', label: 'Yeux / Eyes', options: [
    { k: 'normaux', l: 'Normaux / Normal' }, { k: 'jaunisse', l: 'Jaunisse / Jaundice' }, { k: 'paleur', l: 'Pâleur / Paleness' }, { k: 'autre', l: 'Autre / Other', text: true }] },
  { key: 'oropharynx', label: 'Oropharynx', options: [
    { k: 'normal', l: 'Normal' }, { k: 'candidose', l: 'Candidose orale / Oral candidiasis' }, { k: 'ulcerations', l: 'Ulcérations buccales / Oral ulcers' }, { k: 'amygdalite', l: 'Amygdalite / Tonsillitis' }, { k: 'autre', l: 'Autre / Other', text: true }] },
  { key: 'oreilles', label: 'Oreilles / Ears', options: [
    { k: 'normaux', l: 'Normaux / Normal' }, { k: 'ecoulement', l: 'Écoulement / Discharge' }, { k: 'hypoacousie', l: 'Hypoacousie / Hearing loss' }, { k: 'autre', l: 'Autre / Other', text: true }] },
  { key: 'pulmonaire', label: 'Examen Pulmonaire / Lung Exam', options: [
    { k: 'normal', l: 'Normal' }, { k: 'crepitations', l: 'Crépitations / Crepitations' }, { k: 'matite', l: 'Matité / Dullness' }, { k: 'mv', l: 'Diminution/abolition des MV / Decreased breath sounds' }, { k: 'sonorite', l: 'Sonorité / Resonance' }, { k: 'autre', l: 'Autre / Other', text: true }] },
  { key: 'cardio', label: 'Examen Cardio-vasculaire / Cardiovascular', options: [
    { k: 'normal', l: 'Normal' }, { k: 'souffle', l: 'Souffle / Murmur', text: true }, { k: 'autre', l: 'Autre / Other', text: true }] },
  { key: 'abdominal', label: 'Examen Abdominal / Abdomen', options: [
    { k: 'normal', l: 'Normal' }, { k: 'ascite', l: 'Ascite / Ascites' }, { k: 'hepatomegalie', l: 'Hépatomégalie / Hepatomegaly' }, { k: 'splenomegalie', l: 'Splénomégalie / Splenomegaly' }, { k: 'douleur', l: 'Douleur / Pain' }, { k: 'sonorite', l: 'Sonorité / Resonance' }, { k: 'matite', l: 'Matité / Dullness' }, { k: 'autre', l: 'Autre / Other', text: true }] },
  { key: 'neurologique', label: 'Examen Neurologique / Neurological', options: [
    { k: 'normal', l: 'Normal' }, { k: 'hypoesthesie', l: 'Hypoesthésie / Hypoesthesia' }, { k: 'hyperesthesie', l: 'Hyperesthésie / Hyperesthesia' }, { k: 'areflexie', l: 'Aréflexie / Areflexia' }, { k: 'hyperflexie', l: 'Hyperflexie / Hyperreflexia' }, { k: 'hypotonie', l: 'Hypotonie / Hypotonia' }, { k: 'hypertonie', l: 'Hypertonie / Hypertonia' }, { k: 'autre', l: 'Autre / Other', text: true }] },
  { key: 'urogenital', label: 'Examen Urogénital / Urogenital', options: [
    { k: 'normal', l: 'Normal' }, { k: 'ecoulement', l: 'Écoulement / Discharge' }, { k: 'ulcerations', l: 'Ulcérations / Ulcers' }, { k: 'verrues', l: 'Verrues / Warts' }, { k: 'adenopathies', l: 'Adénopathies / Adenopathies' }, { k: 'tumeur', l: 'Formation tumorale / Tumour' }, { k: 'douleurLocalisee', l: 'Douleur localisée / Localized pain' }, { k: 'nonFait', l: 'Non fait / Not done' }, { k: 'autre', l: 'Autre / Other', text: true }] }
];

export default function PhysicalExamForm({ formData, onChange }) {
  const raw = formData.physicalExams;
  const exam = (raw && !Array.isArray(raw) && typeof raw === 'object') ? raw : {};

  function row(sys) {
    const cur = exam[sys.key] || {};
    return { findings: cur.findings || {}, texts: cur.texts || {} };
  }

  function update(sys, findings, texts) {
    onChange('physicalExams', { ...exam, [sys.key]: { findings, texts } });
  }

  function toggle(sys, opt) {
    const { findings, texts } = row(sys);
    const next = { ...findings, [opt.k]: !findings[opt.k] };
    if (!next[opt.k]) {
      const t = { ...texts };
      delete t[opt.k];
      update(sys, next, t);
    } else {
      update(sys, next, texts);
    }
  }

  function setText(sys, opt, value) {
    const { findings, texts } = row(sys);
    update(sys, findings, { ...texts, [opt.k]: value });
  }

  const chk = { width: '15px', height: '15px', cursor: 'pointer', flexShrink: 0 };
  const txtInp = {
    border: 'none', borderBottom: '1.5px solid #94a3b8', borderRadius: 0,
    padding: '1px 4px', fontSize: '12px', fontWeight: 600, minWidth: '90px',
    flex: 1, maxWidth: '180px', background: 'transparent', outline: 'none', color: '#1e293b'
  };

  return (
    <section className="physical-exam-form panel" style={{
      border: '2px solid #6B7280', borderRadius: '8px', padding: '16px',
      background: '#ffffff', marginTop: '16px', boxShadow: '0 4px 12px rgba(0,0,0,0.04)',
      gridColumn: '1 / -1', fontFamily: 'Inter, system-ui, -apple-system, sans-serif'
    }}>
      <div style={{ borderBottom: '2.5px solid #1e293b', paddingBottom: '8px' }}>
        <h3 style={{ margin: 0, fontSize: '15px', fontWeight: 900, color: '#1e293b', letterSpacing: '0.5px', textTransform: 'uppercase' }}>
          Examen physique systématique / Systematic Physical Examination
        </h3>
      </div>
      <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '12.5px' }}>
        <tbody>
          {PHYS_EXAM_SYSTEMS.map((sys) => {
            const { findings, texts } = row(sys);
            return (
              <tr key={sys.key} style={{ borderBottom: '1.5px solid #e2e8f0' }}>
                <td style={{
                  width: '220px', background: '#f1f5f9', padding: '8px 10px',
                  fontWeight: 700, color: '#1e293b', borderRight: '1.5px solid #e2e8f0',
                  verticalAlign: 'middle', fontSize: '12.5px'
                }}>
                  {sys.label}
                </td>
                <td style={{ padding: '6px 10px' }}>
                  <div style={{ display: 'flex', flexWrap: 'wrap', gap: '6px 18px', alignItems: 'center' }}>
                    {sys.options.map((opt) => (
                      <label key={opt.k} style={{ display: 'flex', alignItems: 'center', gap: '6px', cursor: 'pointer', fontWeight: 600, color: '#334155', fontSize: '12px' }}>
                        <input type="checkbox" checked={!!findings[opt.k]} onChange={() => toggle(sys, opt)} style={chk} />
                        {opt.l}
                        {opt.text && findings[opt.k] && (
                          <input
                            type="text"
                            placeholder="..."
                            value={texts[opt.k] || ''}
                            onChange={(e) => setText(sys, opt, e.target.value)}
                            onClick={(e) => e.stopPropagation()}
                            style={txtInp}
                          />
                        )}
                      </label>
                    ))}
                  </div>
                </td>
              </tr>
            );
          })}
        </tbody>
      </table>
    </section>
  );
}
