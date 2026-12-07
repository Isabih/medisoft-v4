# -*- coding: utf-8 -*-
import io
p = 'WorkflowPage.jsx'
s = io.open(p, encoding='utf-8').read()

start = s.find('function ChildTable(')
end = s.find('function StiScreeningForm(')
assert start > 0 and end > start
seg = s[start:end]

# 1. insert helpers before "return ("
anchor = "  function removeRow(index) {\n    onRowsChange((rows || []).filter((_, rowIndex) => rowIndex !== index));\n  }\n\n  return ("
assert anchor in seg
seg = seg.replace(anchor, anchor.replace('\n\n  return (', '''

  const colVisible = (column, row) => !column.condition || column.condition(row || {});
  const headerColumns = (table.columns || []).filter(
    (column) => !column.condition || column.condition(draft) || (rows || []).some((row) => column.condition(row))
  );

  return ('''), 1)

# 2. header
seg = seg.replace('{table.columns.map((column) => <th key={column.key}>{column.label}</th>)}',
                  '{headerColumns.map((column) => <th key={column.key}>{column.label}</th>)}', 1)

# 3. body row cells
old_body = '''{table.columns.map((column) => (
                  <td key={column.key}>
                    <FieldInput
                      field={column}
                      value={row[column.key]}
                      onChange={(value) => updateRow(index, column, value)}
                    />
                  </td>
                ))}'''
new_body = '''{headerColumns.map((column) => (
                  <td key={column.key}>
                    {colVisible(column, row) ? (
                      <FieldInput
                        field={column}
                        value={row[column.key]}
                        onChange={(value) => updateRow(index, column, value)}
                      />
                    ) : '—'}
                  </td>
                ))}'''
assert old_body in seg
seg = seg.replace(old_body, new_body, 1)

# 4. draft row cells
old_draft = '''{table.columns.map((column) => (
                <td key={column.key}>
                  <FieldInput
                    field={column}
                    value={draft[column.key] || ''}
                    onChange={(value) => setDraftValue(column, value)}
                  />
                </td>
              ))}'''
new_draft = '''{headerColumns.map((column) => (
                <td key={column.key}>
                  {colVisible(column, draft) ? (
                    <FieldInput
                      field={column}
                      value={draft[column.key] || ''}
                      onChange={(value) => setDraftValue(column, value)}
                    />
                  ) : ''}
                </td>
              ))}'''
assert old_draft in seg
seg = seg.replace(old_draft, new_draft, 1)

s = s[:start] + seg + s[end:]
io.open(p, 'w', encoding='utf-8').write(s)
print('ChildTable patched')

# ---------- workflow definition: familySerology columns ----------
w = 'workflows/medisoftWorkflows.js'
t = io.open(w, encoding='utf-8').read()
old_cols = ('columns:[{key:`relationship`,label:`Relation / Relationship`},'
            '{key:`age`,label:`Âge / Age`,type:`number`},'
            '{key:`hivStatus`,label:`Statut VIH / HIV Status`,type:`select`,options:[`Positif / Positive`,`Négatif / Negative`,`Inconnu / Unknown`,`Non testé / Not tested`]},'
            '{key:`onArt`,label:`Sous TAR (ARV) / On ART`,type:`select`,options:[`Oui / Yes`,`Non / No`,`N/A`]}]')
new_cols = ('columns:[{key:`name`,label:`Nom / Name`},'
            '{key:`relationship`,label:`Relation / Relationship`,type:`select`,options:[`Partenaire / Partner`,`Enfant / Child`,`Autre / Other`]},'
            '{key:`age`,label:`Âge / Age`,type:`number`},'
            '{key:`testedHiv`,label:`Testé pour le VIH / Tested for HIV`,type:`select`,options:[`Oui / Yes`,`Non / No`]},'
            '{key:`hivStatus`,label:`Statut VIH / HIV Status`,type:`select`,options:[`Positif / Positive`,`Négatif / Negative`,`Inconnu / Unknown`,`Non testé / Not tested`],condition:r=>r.testedHiv===`Oui / Yes`||r.testedHiv===`Yes`},'
            '{key:`onArt`,label:`Sous TAR (ARV) / On ART`,type:`select`,options:[`Oui / Yes`,`Non / No`,`N/A`],condition:r=>r.hivStatus===`Positif / Positive`}]')
assert t.count(old_cols) == 1, 'cols count=' + str(t.count(old_cols))
t = t.replace(old_cols, new_cols, 1)
io.open(w, 'w', encoding='utf-8').write(t)
print('familySerology columns updated')
print('DONE')
