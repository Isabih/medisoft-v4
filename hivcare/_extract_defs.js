const fs = require('fs');
const s = fs.readFileSync('assets/index-NFAXUxAs.js', 'utf8');

function matchObj(str, openIdx) {
  let d = 0, inS = null, esc = false;
  for (let i = openIdx; i < str.length; i++) {
    const c = str[i];
    if (esc) { esc = false; continue; }
    if (inS) { if (c === '\\') esc = true; else if (c === inS) inS = null; continue; }
    if (c === '`' || c === '"' || c === "'") { inS = c; continue; }
    if (c === '{') d++;
    else if (c === '}') { d--; if (d === 0) return i + 1; }
  }
  return -1;
}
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
const objStart = start + 3;
const end = matchObj(s, objStart);
console.log('defs object at', objStart, 'ends', end, 'len', end - objStart);
const body = s.slice(objStart, end);

// identifiers used inside that may be outer consts (arrays/options)
const before = s.slice(0, start);
const used = new Set();
for (const m of body.matchAll(/\b([A-Za-z_$][A-Za-z0-9_$]{0,3})\b/g)) {
  const name = m[1];
  if (/^(id|key|type|tabs|data|rows|seeds|label|title|fields|tables|options|columns|summary|true|false|null|get|set|in|of|if|new|map|for)$/.test(name)) continue;
  used.add(name);
}
// find const declarations NAME=... in the text before Yi
const consts = [];
for (const name of used) {
  const re = new RegExp('[,;{ ]' + name + '=([^;,]+)');
  const m = before.match(re);
  if (m) consts.push({ name, decl: name + '=' + m[1] });
}
console.log('used consts:', consts.map(c => c.name).join(', '));
fs.writeFileSync('_defs_body.txt', body);
console.log('body written');
