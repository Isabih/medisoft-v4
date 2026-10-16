const fs = require('fs');
const path = require('path');
const xlsx = require('xlsx');

const whoDir = path.join(__dirname, 'node_modules', 'who-growth', 'resources', 'WHODocuments');

// Helper to read and extract L, M, S by a key column
function extractLMS(filePath, keyColumnName) {
    if (!fs.existsSync(filePath)) {
        console.warn('Missing file:', filePath);
        return {};
    }
    const workbook = xlsx.readFile(filePath);
    const sheetName = workbook.SheetNames[0];
    const data = xlsx.utils.sheet_to_json(workbook.Sheets[sheetName]);
    
    const result = {};
    for (const row of data) {
        let key = row[keyColumnName];
        if (key !== undefined && row.L !== undefined && row.M !== undefined && row.S !== undefined) {
            // Keep exactly 4 decimals
            result[key] = {
                l: Number(Number(row.L).toFixed(4)),
                m: Number(Number(row.M).toFixed(4)),
                s: Number(Number(row.S).toFixed(4))
            };
        }
    }
    return result;
}

const db = {
    bmiForAge: { boys: {}, girls: {} },
    heightForAge: { boys: {}, girls: {} },
    weightForAge: { boys: {}, girls: {} },
    weightForHeight: { boys: {}, girls: {} }
};

// --- BMI For Age ---
Object.assign(db.bmiForAge.boys, 
    extractLMS(path.join(whoDir, 'bmiForAge/bmi_boys_0-to-2-years_zcores.xlsx'), 'Month'),
    extractLMS(path.join(whoDir, 'bmiForAge/bmi_boys_2-to-5-years_zscores.xlsx'), 'Month'),
    extractLMS(path.join(whoDir, 'bmiForAge/bmi-boys-z-who-2007-exp.xlsx'), 'Month')
);
Object.assign(db.bmiForAge.girls, 
    extractLMS(path.join(whoDir, 'bmiForAge/bmi_girls_0-to-2-years_zscores.xlsx'), 'Month'),
    extractLMS(path.join(whoDir, 'bmiForAge/bmi_girls_2-to-5-years_zscores.xlsx'), 'Month'),
    extractLMS(path.join(whoDir, 'bmiForAge/bmi-girls-z-who-2007-exp.xlsx'), 'Month')
);

// --- Height For Age ---
Object.assign(db.heightForAge.boys, 
    extractLMS(path.join(whoDir, 'heightForAge/lhfa_boys_0-to-2-years_zscores.xlsx'), 'Month'),
    extractLMS(path.join(whoDir, 'heightForAge/lhfa_boys_2-to-5-years_zscores.xlsx'), 'Month'),
    extractLMS(path.join(whoDir, 'heightForAge/hfa-boys-z-who-2007-exp.xlsx'), 'Month')
);
Object.assign(db.heightForAge.girls, 
    extractLMS(path.join(whoDir, 'heightForAge/lhfa_girls_0-to-2-years_zscores.xlsx'), 'Month'),
    extractLMS(path.join(whoDir, 'heightForAge/lhfa_girls_2-to-5-years_zscores.xlsx'), 'Month'),
    extractLMS(path.join(whoDir, 'heightForAge/hfa-girls-z-who-2007-exp.xlsx'), 'Month')
);

// --- Weight For Age ---
Object.assign(db.weightForAge.boys, 
    extractLMS(path.join(whoDir, 'weightForAge/wfa_boys_0-to-5-years_zscores.xlsx'), 'Month'),
    extractLMS(path.join(whoDir, 'weightForAge/hfa-boys-z-who-2007-exp_0ff9c43c-8cc0-4c23-9fc6-81290675e08b.xlsx'), 'Month')
);
Object.assign(db.weightForAge.girls, 
    extractLMS(path.join(whoDir, 'weightForAge/wfa_girls_0-to-5-years_zscores.xlsx'), 'Month'),
    extractLMS(path.join(whoDir, 'weightForAge/hfa-girls-z-who-2007-exp_7ea58763-36a2-436d-bef0-7fcfbadd2820.xlsx'), 'Month')
);

// --- Weight For Height/Length ---
// Note: Key for these is Length (for 0-2) or Height (for 2-5)
Object.assign(db.weightForHeight.boys, 
    extractLMS(path.join(whoDir, 'weightForHeight/wfl_boys_0-to-2-years_zscores.xlsx'), 'Length'),
    extractLMS(path.join(whoDir, 'weightForHeight/wfh_boys_2-to-5-years_zscores.xlsx'), 'Height')
);
Object.assign(db.weightForHeight.girls, 
    extractLMS(path.join(whoDir, 'weightForHeight/wfl_girls_0-to-2-years_zscores.xlsx'), 'Length'),
    extractLMS(path.join(whoDir, 'weightForHeight/wfh_girls_2-to-5-years_zscores.xlsx'), 'Height')
);

const outPath = path.join(__dirname, 'src', 'utils', 'whoData.json');
fs.writeFileSync(outPath, JSON.stringify(db));
console.log('Successfully wrote whoData.json to src/utils/whoData.json! Size:', fs.statSync(outPath).size, 'bytes');
