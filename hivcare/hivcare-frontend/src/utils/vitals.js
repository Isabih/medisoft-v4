/*
 * 13 Dec 2026 - reading of vital signs for the clinical forms: says under the box whether the value is normal.
 * assessVital(key, value, ageYears) -> null (nothing to say) or { level: 'ok' | 'warn' | 'danger', text }.
 * Adult cut-offs: WHO / AHA blood pressure categories, WHO BMI classes, usual adult ranges.
 * Children: age bands for heart and breathing rate (PALS / WHO IMCI style); blood pressure and BMI of a
 * child need percentile / z-score tables, so only clearly low values are flagged and the user is told so.
 * It informs only: nothing is blocked and the value is saved as typed.
 */
const num = (v) => {
  const m = String(v ?? '').replace(',', '.').match(/-?\d+(\.\d+)?/);
  return m ? parseFloat(m[0]) : NaN;
};

function band(age) {
  if (!Number.isFinite(age) || age >= 13) return 'adult';
  if (age < 1) return 'infant';
  if (age < 3) return 'toddler';
  if (age < 6) return 'preschool';
  return 'school';
}

const HR = { infant: [100, 160], toddler: [90, 150], preschool: [80, 140], school: [70, 120], adult: [60, 100] };
const RR = { infant: [30, 60], toddler: [24, 40], preschool: [22, 34], school: [18, 30], adult: [12, 20] };
const AGE_TXT = { infant: 'for an infant', toddler: 'for a child of 1-2 years', preschool: 'for a child of 3-5 years', school: 'for a child of 6-12 years', adult: 'for an adult' };

export function assessVital(key, value, ageYears) {
  const raw = String(value ?? '').trim();
  if (!raw) return null;
  const age = Number(ageYears);
  const b = band(age);

  switch (key) {
    case 'temperature': {
      const t = num(raw);
      if (!Number.isFinite(t)) return { level: 'warn', text: 'Enter the temperature in °C, e.g. 36.8' };
      if (t < 30 || t > 43) return { level: 'warn', text: 'Unusual value - check the reading (°C)' };
      if (t < 35) return { level: 'danger', text: 'Hypothermia (< 35 °C)' };
      if (t < 36) return { level: 'warn', text: 'Low temperature (35-35.9 °C)' };
      if (t < 37.5) return { level: 'ok', text: 'Normal (36-37.4 °C)' };
      if (t < 38) return { level: 'warn', text: 'Low-grade fever (37.5-37.9 °C)' };
      if (t < 39.5) return { level: 'danger', text: 'Fever (≥ 38 °C)' };
      return { level: 'danger', text: 'High fever (≥ 39.5 °C)' };
    }

    case 'bloodPressure':
    case 'followupBP': {
      const m = raw.match(/(\d{2,3})\s*[/\\-]\s*(\d{2,3})/);
      if (!m) return { level: 'warn', text: 'Enter as systolic/diastolic, e.g. 120/80' };
      const s = +m[1], d = +m[2];
      if (s <= d || s < 50 || s > 260 || d < 30 || d > 160) return { level: 'warn', text: 'Unusual value - check the reading (mmHg)' };
      if (b !== 'adult') {
        const minSys = Number.isFinite(age) && age >= 1 ? 70 + 2 * Math.min(age, 10) : 60;
        if (s < minSys) return { level: 'danger', text: `Low for this age (systolic < ${minSys}) - hypotension` };
        return { level: 'ok', text: 'Child: compare with the BP-for-age percentile table' };
      }
      if (s >= 180 || d >= 120) return { level: 'danger', text: 'Hypertensive crisis (≥ 180/120)' };
      if (s < 90 || d < 60) return { level: 'danger', text: 'Low blood pressure (< 90/60)' };
      if (s >= 140 || d >= 90) return { level: 'danger', text: 'Hypertension stage 2 (≥ 140/90)' };
      if (s >= 130 || d >= 80) return { level: 'warn', text: 'Hypertension stage 1 (130-139 / 80-89)' };
      if (s >= 120) return { level: 'warn', text: 'Elevated (120-129 / < 80)' };
      return { level: 'ok', text: 'Normal (< 120/80)' };
    }

    case 'heartRate': {
      const v = num(raw);
      if (!Number.isFinite(v)) return { level: 'warn', text: 'Enter beats per minute, e.g. 72' };
      if (v < 20 || v > 250) return { level: 'warn', text: 'Unusual value - check the reading (bpm)' };
      const [lo, hi] = HR[b];
      if (v < lo) return { level: v < lo * 0.75 ? 'danger' : 'warn', text: `Bradycardia - below ${lo}-${hi} bpm ${AGE_TXT[b]}` };
      if (v > hi) return { level: v > hi * 1.3 ? 'danger' : 'warn', text: `Tachycardia - above ${lo}-${hi} bpm ${AGE_TXT[b]}` };
      return { level: 'ok', text: `Normal (${lo}-${hi} bpm ${AGE_TXT[b]})` };
    }

    case 'respiratoryRate': {
      const v = num(raw);
      if (!Number.isFinite(v)) return { level: 'warn', text: 'Enter breaths per minute, e.g. 16' };
      const maxRR = b === 'infant' ? 100 : b === 'adult' ? 60 : 80;   // above that it is almost surely a typing error
      if (v < 4 || v > maxRR) return { level: 'danger', text: `Very unusual (${v}/min) - check the reading` };
      const [lo, hi] = RR[b];
      if (v < lo) return { level: v < lo * 0.7 ? 'danger' : 'warn', text: `Slow breathing - below ${lo}-${hi}/min ${AGE_TXT[b]}` };
      if (v > hi) return { level: v > hi * 1.25 ? 'danger' : 'warn', text: `Fast breathing - above ${lo}-${hi}/min ${AGE_TXT[b]}` };
      return { level: 'ok', text: `Normal (${lo}-${hi}/min ${AGE_TXT[b]})` };
    }

    case 'oxygenSaturation': {
      const v = num(raw);
      if (!Number.isFinite(v)) return { level: 'warn', text: 'Enter SpO₂ in %, e.g. 98' };
      if (v > 100 || v < 50) return { level: 'warn', text: 'Unusual value - check the reading (%)' };
      if (v < 90) return { level: 'danger', text: 'Severe hypoxaemia (< 90 %) - urgent' };
      if (v < 94) return { level: 'danger', text: 'Low oxygen saturation (90-93 %)' };
      if (v < 95) return { level: 'warn', text: 'Borderline (94 %)' };
      return { level: 'ok', text: 'Normal (≥ 95 %)' };
    }

    case 'bmi': {
      const v = num(raw);
      if (!Number.isFinite(v)) return null;
      if (b !== 'adult' || (Number.isFinite(age) && age < 18)) {
        return { level: 'ok', text: 'Under 18: use BMI-for-age (z-score), not the adult classes' };
      }
      if (v < 16) return { level: 'danger', text: 'Severe thinness (< 16)' };
      if (v < 18.5) return { level: 'warn', text: 'Underweight (< 18.5)' };
      if (v < 25) return { level: 'ok', text: 'Normal (18.5-24.9)' };
      if (v < 30) return { level: 'warn', text: 'Overweight (25-29.9)' };
      if (v < 35) return { level: 'danger', text: 'Obesity class I (30-34.9)' };
      return { level: 'danger', text: 'Obesity class II+ (≥ 35)' };
    }

    default:
      return null;
  }
}

export const VITAL_KEYS = ['temperature', 'bloodPressure', 'followupBP', 'heartRate', 'respiratoryRate', 'oxygenSaturation', 'bmi'];
