const fs = require('fs');
const s = fs.readFileSync('assets/index-NFAXUxAs.js', 'utf8');
const body = fs.readFileSync('_defs_body.txt', 'utf8');

function matchBracket(str, openIdx, open, close) {
  let d = 0, inS = null, esc = false;
  for (let i = openIdx; i < str.length; i++) {
    const c = str[i];
    if (esc) { esc = false; continue; }
    if (inS) { if (c === '\\') esc = true; else if (c === inS) inS = null; continue; }
    if (c === '`' || c === '"' || c === "'") { inS = c; continue; }
    if (c === open) d++;
    else if (c === close) { d--; if (d === 0) return i + 1; }
  }
  return -1;
}

const start = s.indexOf('Yi={');
const before = s.slice(0, start);
const decls = {};
for (const name of ['Ji', 'Gi']) {
  const idx = before.lastIndexOf(name + '=[');
  const end = matchBracket(s, idx + name.length + 1, '[', ']');
  decls[name] = s.slice(idx + name.length + 1, end);
}

// qi fallback array (DSDM defaults) — extract from the var qi=...:[ ... ] tail
const qiIdx = before.lastIndexOf('var qi=');
const qiArrIdx = s.indexOf(':[', qiIdx) + 1;
const qiEnd = matchBracket(s, qiArrIdx, '[', ']');
const dsdmDefaults = s.slice(qiArrIdx, qiEnd);
console.log('dsdm defaults len', dsdmDefaults.length);

const header = `// HIV workflow definitions - Medisoft-style forms.
// Reconstructed from the production bundle.

// DSDM models come from System Administration settings when configured,
// otherwise the standard MoH DSDM group list applies.
const _sysSettings = (() => {
  try { return JSON.parse(localStorage.getItem('medisoft.hiv.systemSettings') || '{}'); }
  catch { return {}; }
})();
const DSDM_GROUP_OPTIONS = _sysSettings.dsdmModels
  ? _sysSettings.dsdmModels.filter((m) => m.enabled !== false).map((m) => m.name)
  : ${dsdmDefaults};

const WHO_STAGE_OPTIONS = ${decls.Ji};

const ART_REGIMEN_OPTIONS = ${decls.Gi};

export const workflowDefinitions = ${body};

export const workspaceCards = [];
`;

fs.writeFileSync('hivcare-frontend/src/workflows/medisoftWorkflows.js', header);
console.log('written', header.length, 'bytes');
