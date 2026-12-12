import React, { useEffect, useMemo, useState } from 'react';

/*
 * 12 Dec 2026: the address of a clinical form (HIV Enrollment...) as linked lists that can be changed:
 * Province -> District -> Sector -> Cell -> Village, from the Medisoft address lists
 * (hearts360/api/locations.php, the same lists as Client Registration).
 * The form keeps storing NAMES (Kigali / Gasabo / Remera ...), as before. Choosing a place empties the
 * levels under it. A saved name that is not in the list stays shown, so nothing is lost.
 * The province of a district is the first digit of its code (1 East, 2 Kigali, 3 North, 4 South, 5 West).
 */
const PROVINCES = [
  { id: '2', name: 'Kigali' },
  { id: '1', name: 'East' },
  { id: '3', name: 'North' },
  { id: '4', name: 'South' },
  { id: '5', name: 'West' }
];

const cache = {};
function loadLevel(level, parentKey, parentId) {
  const key = `${level}:${parentId || ''}`;
  if (!cache[key]) {
    const url = new URL('../hearts360/api/locations.php', window.location.href);
    url.searchParams.set('level', level);
    if (parentKey) url.searchParams.set(parentKey, parentId);
    cache[key] = fetch(url.toString(), { credentials: 'same-origin' })
      .then((r) => r.json())
      .then((j) => (Array.isArray(j) ? j : Array.isArray(j?.data) ? j.data : []).map((row) => ({ id: String(row.id), name: String(row.name) })))
      .catch(() => { delete cache[key]; return []; });
  }
  return cache[key];
}

const same = (a, b) => String(a || '').trim().toLowerCase() === String(b || '').trim().toLowerCase();

export default function AddressSelects({ fields = [], formData = {}, onChange, missingKeys = [] }) {
  const keys = fields.map((f) => f.key);
  const labelOf = (k, fallback) => fields.find((f) => f.key === k)?.label || fallback;
  const [districts, setDistricts] = useState([]);
  const [sectors, setSectors] = useState([]);
  const [cells, setCells] = useState([]);
  const [villages, setVillages] = useState([]);

  useEffect(() => { loadLevel('districts').then(setDistricts); }, []);

  const district = useMemo(() => districts.find((d) => same(d.name, formData.district) || d.id === String(formData.district || '')), [districts, formData.district]);
  const provinceId = district ? district.id.charAt(0) : (PROVINCES.find((p) => same(p.name, formData.province))?.id || '');

  useEffect(() => {
    if (!district) { setSectors([]); return; }
    loadLevel('sectors', 'district_id', district.id).then(setSectors);
  }, [district?.id]);
  const sector = useMemo(() => sectors.find((s) => same(s.name, formData.sector) || s.id === String(formData.sector || '')), [sectors, formData.sector]);

  useEffect(() => {
    if (!sector) { setCells([]); return; }
    loadLevel('cells', 'sector_id', sector.id).then(setCells);
  }, [sector?.id]);
  const cell = useMemo(() => cells.find((c) => same(c.name, formData.cell) || c.id === String(formData.cell || '')), [cells, formData.cell]);

  useEffect(() => {
    if (!cell) { setVillages([]); return; }
    loadLevel('villages', 'cell_id', cell.id).then(setVillages);
  }, [cell?.id]);

  const set = (k, v) => { if (keys.includes(k)) onChange(k, v); };

  function pickProvince(id) {
    const p = PROVINCES.find((x) => x.id === id);
    set('province', p ? p.name : '');
    if (!district || district.id.charAt(0) !== id) { set('district', ''); set('sector', ''); set('cell', ''); set('village', ''); }
  }
  function pickDistrict(id) {
    const d = districts.find((x) => x.id === id);
    set('district', d ? d.name : '');
    if (d) set('province', PROVINCES.find((p) => p.id === d.id.charAt(0))?.name || formData.province || '');
    set('sector', ''); set('cell', ''); set('village', '');
  }
  function pickSector(id) {
    const s = sectors.find((x) => x.id === id);
    set('sector', s ? s.name : ''); set('cell', ''); set('village', '');
  }
  function pickCell(id) {
    const c = cells.find((x) => x.id === id);
    set('cell', c ? c.name : ''); set('village', '');
  }
  function pickVillage(id) {
    const v = villages.find((x) => x.id === id);
    set('village', v ? v.name : '');
  }

  const districtOptions = provinceId ? districts.filter((d) => d.id.charAt(0) === provinceId) : districts;
  /* a saved value that is not in the list (old spelling, free text) is kept as an extra option */
  const keep = (list, value) => (value && !list.some((x) => same(x.name, value)) ? [{ id: `__saved__${value}`, name: value }, ...list] : list);
  const idOf = (list, value) => (list.find((x) => same(x.name, value) || x.id === String(value || ''))?.id || (value ? `__saved__${value}` : ''));

  const box = (k, label, list, value, onPick, disabled, placeholder) => {
    if (!keys.includes(k)) return null;
    const opts = keep(list, value);
    return (
      <label key={k} data-field={k} className={missingKeys.includes(k) ? 'field-missing' : ''}>
        {label}
        <select value={idOf(opts, value)} disabled={disabled} onChange={(e) => {
          const id = e.target.value;
          if (id.startsWith('__saved__')) return;
          onPick(id);
        }}>
          <option value="">{placeholder}</option>
          {opts.map((o) => <option key={o.id} value={o.id}>{o.name}</option>)}
        </select>
      </label>
    );
  };

  return (
    <>
      {box('province', labelOf('province', 'Province / Province'), PROVINCES, formData.province, pickProvince, false, '-- Province --')}
      {box('district', labelOf('district', 'District / District'), districtOptions, formData.district, pickDistrict, districts.length === 0, '-- District --')}
      {box('sector', labelOf('sector', 'Secteur / Sector'), sectors, formData.sector, pickSector, !district, district ? '-- Sector --' : 'Choose a district first')}
      {box('cell', labelOf('cell', 'Cellule / Cell'), cells, formData.cell, pickCell, !sector, sector ? '-- Cell --' : 'Choose a sector first')}
      {box('village', labelOf('village', 'Village / Village'), villages, formData.village, pickVillage, !cell, cell ? '-- Village --' : 'Choose a cell first')}
    </>
  );
}
