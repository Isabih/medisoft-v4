// Builds hmis_mapping.json for developers from the pulled HMIS metadata.
const fs = require('fs');
const [, , D, OUT] = process.argv;
const o = JSON.parse(fs.readFileSync(D + '/matched.json'));
const im = JSON.parse(fs.readFileSync(D + '/imci.json'));

const CODES = {
  Qx2g5JtPbJP: 'opd', Pufth0G8E2U: 'imci', bJ4j4VX9jah: 'malaria', Hw7dH152CGc: 'ncd_injuries',
  tDXSm2SYx1t: 'hosp', WJRCQkiAg86: 'surgery', tYlcT8nm9w6: 'obstetric', aqglo1tZj7e: 'pnc_vaccination',
  ubFDcR1wsoI: 'nutrition_fp', sew4R5V6yYC: 'lab', d8kBFbdt3km: 'finance', Eb94c0LrXWN: 'staffing'
};
const PERIOD = { Eb94c0LrXWN: 'Quarterly' };
const NOTE = {
  WJRCQkiAg86: 'Medicalized health centres only. Not assigned to standard health centres.',
  Eb94c0LrXWN: 'Quarterly. Period format YYYYQn, e.g. 2026Q4.',
  d8kBFbdt3km: 'Medisoft finance section does not match this dataset yet; fields listed for completeness.',
  Pufth0G8E2U: 'Age bands only (no sex). Replaces the report\'s under-5 disease columns.',
  Qx2g5JtPbJP: 'Disease rows take >= 5 years only; under-5 diagnoses go to imci.'
};
const VAX = /vaccin|bcg|polio|opv|ipv|dtp|pneumo|rota|measles|\bmr\b|mr1|mr2|hpv|hepatitis b ped|bed nets|tetanus|\btd\d|\btd\b|fathers/i;

const slug = s => (s || '').toLowerCase()
  .replace(/≥|>=/g, ' ge ').replace(/≤|<=/g, ' le ').replace(/</g, ' lt ').replace(/>/g, ' gt ').replace(/\+/g, ' plus ')
  .normalize('NFD').replace(/[̀-ͯ]/g, '')
  .replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '').replace(/_+/g, '_');

const datasets = {};
const ensure = (id, name, periodType) => {
  if (!datasets[id]) datasets[id] = { code: CODES[id], id, name, periodType: periodType || PERIOD[id] || 'Monthly', note: NOTE[id] || null, fields: [] };
  return datasets[id];
};
const used = new Set();
const uniqueKey = k => { let key = k, n = 2; while (used.has(key)) key = `${k}_${n++}`; used.add(key); return key; };

let offForm = 0;
for (const x of o) {
  if (!x.onForm) { offForm++; continue; }
  const ds = ensure(x.ds, x.dsName);
  let section = x.section;
  if (x.ds === 'aqglo1tZj7e') section = (VAX.test(x.deName) || VAX.test(x.label)) ? 'IX' : 'VIII';
  const de = slug(x.deName).replace(new RegExp('^' + ds.code + '_'), '');
  const coc = x.col === 'default' ? '' : '.' + slug(x.col);
  ds.fields.push({
    key: uniqueKey(`${ds.code}.${de}${coc}`),
    reportSection: section,
    formLabel: x.label,
    column: x.col,
    dataElement: x.deId,
    dataElementName: x.deName,
    categoryOptionCombo: x.cocId,
    valueType: x.vt,
    inMedisoftReport: x.score >= 0.8 ? 'yes' : x.score >= 0.5 ? 'check' : 'no',
    medisoftSource: null
  });
}
const ageName = { A5zXWHy1oOj: '<7 days', k0LpITlBbAS: '7 days - <2 months', SjOe3qHPF8h: '≥2-59 months' };
const imds = ensure(im.dataset.id, im.dataset.name, 'Monthly');
for (const r of im.rows) for (const coc of r[4]) {
  imds.fields.push({
    key: uniqueKey(`imci.${slug(r[1])}.${slug(ageName[coc])}`),
    reportSection: 'II (under 5)',
    formLabel: `${r[0]} ${r[1]}`,
    column: ageName[coc],
    dataElement: r[2],
    dataElementName: r[1],
    categoryOptionCombo: coc,
    valueType: r[3],
    inMedisoftReport: { Direct: 'yes', Partial: 'check', 'Not in report': 'no' }[r[7]],
    medisoftSource: r[6] || null,
    howToCompute: r[8]
  });
}

const order = ['opd', 'imci', 'malaria', 'ncd_injuries', 'hosp', 'surgery', 'obstetric', 'pnc_vaccination', 'nutrition_fp', 'lab', 'finance', 'staffing'];
const list = Object.values(datasets).sort((a, b) => order.indexOf(a.code) - order.indexOf(b.code));
const doc = {
  $comment: 'Medisoft HMIS report -> Rwanda HMIS (DHIS2) mapping. One entry per cell on the HMIS data entry form. Send value under dataValues[{dataElement, categoryOptionCombo, value}] in the payload for its dataset. Fields not on the HMIS form are excluded on purpose.',
  source: { server: 'https://aggregate.moh.gov.rw', dhis2Version: '2.41.10.1', metadataReadOn: '2026-11-25', referenceFacility: 'Kinyinya CS (XaZQokuZaTR)' },
  defaults: { attributeOptionCombo: 'BNTdWBe0N1F', categoryOptionComboDefault: 'BNTdWBe0N1F' },
  periodFormats: { Monthly: 'YYYYMM e.g. 202610', Quarterly: 'YYYYQn e.g. 2026Q4' },
  keyFormat: '<dataset code>.<data element>[.<column>] - stable identifier Medisoft uses for each computed value',
  inMedisoftReport: { yes: 'row found in the current Medisoft report', check: 'related row exists; verify meaning/filter', no: 'Medisoft does not produce this yet - do not send' },
  stats: { datasets: list.length, fields: list.reduce((n, d) => n + d.fields.length, 0), excludedOffFormCells: offForm },
  datasets: list
};
fs.writeFileSync(OUT, JSON.stringify(doc, null, 2));
console.log(JSON.stringify(doc.stats), list.map(d => d.code + ':' + d.fields.length).join(' '));
