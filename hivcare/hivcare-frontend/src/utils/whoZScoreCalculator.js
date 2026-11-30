import whoData from './whoData.json';

// Calculate exact Z-score using LMS method
function calculateZScore(measure, l, m, s) {
    if (!l || !m || !s || measure === undefined || measure === null) return null;
    if (l === 0) {
        return Math.log(measure / m) / s;
    }
    return (Math.pow(measure / m, l) - 1) / (l * s);
}

// Convert dob and measureDate to months (approximate)
export function getMonthsAge(dob, measureDate) {
    if (!dob || !measureDate) return null;
    const d1 = new Date(dob);
    const d2 = new Date(measureDate);
    if (isNaN(d1.getTime()) || isNaN(d2.getTime())) return null;
    
    // WHO tables are typically by whole month. Let's calculate total days and divide by 30.4375
    const diffTime = Math.abs(d2 - d1);
    const diffDays = diffTime / (1000 * 60 * 60 * 24);
    return Math.floor(diffDays / 30.4375);
}

// Ensure the age doesn't exceed the tables (228 months = 19 years)
export function getLMSForAge(category, sex, monthsAge) {
    if (monthsAge === null || monthsAge === undefined) return null;
    if (monthsAge > 228) monthsAge = 228; // Max age in WHO tables is 19 years (228 months)

    const sexKey = sex && sex.toLowerCase().startsWith('f') ? 'girls' : 'boys';
    
    // Some tables might jump months or stop earlier. Find exact or nearest below.
    const table = whoData[category] && whoData[category][sexKey];
    if (!table) return null;

    if (table[monthsAge]) return table[monthsAge];
    
    // Fallback to closest available
    let closestMonth = 0;
    for (const key of Object.keys(table)) {
        const m = parseInt(key, 10);
        if (m <= monthsAge && m > closestMonth) {
            closestMonth = m;
        }
    }
    return table[closestMonth] || null;
}

export function getLMSForLength(sex, lengthCm) {
    if (lengthCm === null || lengthCm === undefined) return null;
    const sexKey = sex && sex.toLowerCase().startsWith('f') ? 'girls' : 'boys';
    
    const table = whoData.weightForHeight && whoData.weightForHeight[sexKey];
    if (!table) return null;

    // WHO tables typically have lengths in 0.5 cm increments, e.g., "45.5"
    // Let's round to nearest 0.5
    let rounded = Math.round(Number(lengthCm) * 2) / 2;
    if (table[rounded]) return table[rounded];

    // Fallback exact matching or nearest below
    let closest = 45; // lowest typical
    for (const key of Object.keys(table)) {
        const l = parseFloat(key);
        if (l <= lengthCm && l > closest) {
            closest = l;
        }
    }
    return table[closest] || null;
}

export function calculateBMIForAgeZScore(dob, measureDate, sex, bmi) {
    const months = getMonthsAge(dob, measureDate);
    const lms = getLMSForAge('bmiForAge', sex, months);
    if (!lms) return null;
    return calculateZScore(Number(bmi), lms.l, lms.m, lms.s);
}

export function calculateHeightForAgeZScore(dob, measureDate, sex, height) {
    const months = getMonthsAge(dob, measureDate);
    const lms = getLMSForAge('heightForAge', sex, months);
    if (!lms) return null;
    return calculateZScore(Number(height), lms.l, lms.m, lms.s);
}

export function calculateWeightForAgeZScore(dob, measureDate, sex, weight) {
    const months = getMonthsAge(dob, measureDate);
    // Weight for age is only up to 120 months (10 years) in WHO tables typically
    if (months > 120) return null;
    
    const lms = getLMSForAge('weightForAge', sex, months);
    if (!lms) return null;
    return calculateZScore(Number(weight), lms.l, lms.m, lms.s);
}

export function calculateWeightForHeightZScore(sex, weight, height) {
    if (!weight || !height) return null;
    const lms = getLMSForLength(sex, height);
    if (!lms) return null;
    return calculateZScore(Number(weight), lms.l, lms.m, lms.s);
}
