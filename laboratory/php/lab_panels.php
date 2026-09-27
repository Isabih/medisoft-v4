<?php
/**
 * lab_panels.php - structured-entry panels for examinations that need more
 * than one value (FBC, urinalysis, LFT ...).
 *
 * The result page turns a matching exam row into labelled fields; everything
 * typed is composed into ONE string and saved in lab_results.comment
 * (varchar 250) through the unchanged process.php. Nothing here touches SQL.
 *
 * Matching: by acts.rhic code (exact, preferred) or by a regex on acts.act.
 * Field: key (short label written into the comment), label, unit, low/high
 * (adult reference range -> H/L flag), type number|select|text, options.
 * Keep keys short - the composed string must stay under 250 characters.
 *
 * Add a panel = add an array entry. No other file needs to change.
 */
return [

  'fbc' => [
    'label' => 'Full blood count',
    'rhic'  => ['RLTC-HEMA-095'],
    'match' => '/full blood count|\bfbc\b|\bnfs\b|hemogram|h[ée]mogramme|complete blood count|\bcbc\b/i',
    'fields' => [
      ['key' => 'WBC',   'label' => 'White cells',   'unit' => '×10³/µL', 'low' => 4.0,  'high' => 10.0],
      ['key' => 'RBC',   'label' => 'Red cells',     'unit' => '×10⁶/µL', 'low' => 4.0,  'high' => 5.5],
      ['key' => 'Hb',    'label' => 'Haemoglobin',   'unit' => 'g/dL',    'low' => 12.0, 'high' => 17.0],
      ['key' => 'Hct',   'label' => 'Haematocrit',   'unit' => '%',       'low' => 36,   'high' => 50],
      ['key' => 'MCV',   'label' => 'MCV',           'unit' => 'fL',      'low' => 80,   'high' => 100],
      ['key' => 'MCH',   'label' => 'MCH',           'unit' => 'pg',      'low' => 27,   'high' => 33],
      ['key' => 'MCHC',  'label' => 'MCHC',          'unit' => 'g/dL',    'low' => 32,   'high' => 36],
      ['key' => 'Plt',   'label' => 'Platelets',     'unit' => '×10³/µL', 'low' => 150,  'high' => 400],
      ['key' => 'Neut',  'label' => 'Neutrophils',   'unit' => '%',       'low' => 40,   'high' => 75],
      ['key' => 'Lymph', 'label' => 'Lymphocytes',   'unit' => '%',       'low' => 20,   'high' => 45],
      ['key' => 'Mono',  'label' => 'Monocytes',     'unit' => '%',       'low' => 2,    'high' => 10],
      ['key' => 'Eos',   'label' => 'Eosinophils',   'unit' => '%',       'low' => 1,    'high' => 6],
      ['key' => 'Baso',  'label' => 'Basophils',     'unit' => '%',       'low' => 0,    'high' => 1],
    ],
  ],

  'hb' => [
    'label' => 'Haemoglobin',
    'rhic'  => ['RLTC-HEMA-090'],
    'match' => '/^(hemoglobin|haemoglobin|h[ée]moglobine|\bhb\b)/i',
    'fields' => [
      ['key' => 'Hb', 'label' => 'Haemoglobin', 'unit' => 'g/dL', 'low' => 12.0, 'high' => 17.0],
    ],
  ],

  'urine' => [
    'label' => 'Urinalysis',
    'rhic'  => ['RLTC-BACT-022'],
    'match' => '/urinalysis|urine|urinaire|\becbu\b/i',
    'fields' => [
      ['key' => 'App',   'label' => 'Appearance',      'type' => 'select', 'options' => ['Clear', 'Slightly turbid', 'Turbid', 'Cloudy']],
      ['key' => 'Col',   'label' => 'Colour',          'type' => 'select', 'options' => ['Pale yellow', 'Yellow', 'Dark yellow', 'Amber', 'Red', 'Brown']],
      ['key' => 'pH',    'label' => 'pH',              'unit' => '',       'low' => 5.0, 'high' => 8.0, 'step' => 0.5],
      ['key' => 'Prot',  'label' => 'Protein',         'type' => 'select', 'options' => ['Neg', 'Trace', '+', '++', '+++', '++++']],
      ['key' => 'Glu',   'label' => 'Glucose',         'type' => 'select', 'options' => ['Neg', 'Trace', '+', '++', '+++', '++++']],
      ['key' => 'Ket',   'label' => 'Ketones',         'type' => 'select', 'options' => ['Neg', 'Trace', '+', '++', '+++']],
      ['key' => 'Bld',   'label' => 'Blood',           'type' => 'select', 'options' => ['Neg', 'Trace', '+', '++', '+++']],
      ['key' => 'Nit',   'label' => 'Nitrite',         'type' => 'select', 'options' => ['Neg', 'Pos']],
      ['key' => 'Leu',   'label' => 'Leukocytes',      'type' => 'select', 'options' => ['Neg', 'Trace', '+', '++', '+++']],
      ['key' => 'Bil',   'label' => 'Bilirubin',       'type' => 'select', 'options' => ['Neg', '+', '++', '+++']],
      ['key' => 'Uro',   'label' => 'Urobilinogen',    'type' => 'select', 'options' => ['Normal', '+', '++', '+++']],
      ['key' => 'Pus',   'label' => 'Pus cells',       'unit' => '/hpf',   'low' => 0, 'high' => 5],
      ['key' => 'RBC',   'label' => 'Red cells',       'unit' => '/hpf',   'low' => 0, 'high' => 3],
      ['key' => 'Epith', 'label' => 'Epithelial cells','type' => 'select', 'options' => ['None', 'Few', 'Moderate', 'Many']],
      ['key' => 'Cryst', 'label' => 'Crystals',        'type' => 'text'],
      ['key' => 'Casts', 'label' => 'Casts',           'type' => 'text'],
      ['key' => 'Other', 'label' => 'Other findings',  'type' => 'text'],
    ],
  ],

  'stool' => [
    'label' => 'Stool examination',
    'match' => '/stool|selles|\bkps\b|f[èe]ces/i',
    'fields' => [
      ['key' => 'Cons',  'label' => 'Consistency',     'type' => 'select', 'options' => ['Formed', 'Soft', 'Loose', 'Watery']],
      ['key' => 'Col',   'label' => 'Colour',          'type' => 'select', 'options' => ['Brown', 'Yellow', 'Green', 'Black', 'Pale', 'Red']],
      ['key' => 'Mucus', 'label' => 'Mucus / blood',   'type' => 'select', 'options' => ['None', 'Mucus', 'Blood', 'Mucus + blood']],
      ['key' => 'Para',  'label' => 'Parasites / ova', 'type' => 'text', 'placeholder' => 'e.g. Giardia cysts, Ascaris ova, none seen'],
      ['key' => 'Pus',   'label' => 'Pus cells',       'unit' => '/hpf', 'low' => 0, 'high' => 5],
      ['key' => 'RBC',   'label' => 'Red cells',       'unit' => '/hpf', 'low' => 0, 'high' => 2],
      ['key' => 'Yeast', 'label' => 'Yeasts',          'type' => 'select', 'options' => ['None', 'Few', 'Moderate', 'Many']],
      ['key' => 'Other', 'label' => 'Other findings',  'type' => 'text'],
    ],
  ],

  'film' => [
    'label' => 'Blood film / malaria',
    'rhic'  => ['RLTC-HEMA-010'],
    'match' => '/thin smear|thick smear|blood film|malaria|goutte|\bge\b|frottis/i',
    'fields' => [
      /* Added so a negative smear can be recorded in one field, without also
         having to fill in Species/Density/etc. Leave 'Result' blank and just
         fill the fields below for a positive smear that needs the detail.
         'blocksOthersWhen' (read generically by lab.js's openPanel(), not
         special-cased to this panel) disables and clears every other field
         the moment Result is set to that value, since a negative smear has
         nothing else to record - re-enabled, still blank, if Result changes
         away again. */
      ['key' => 'Result',  'label' => 'Result',         'type' => 'select', 'options' => ['Negatif', 'Positif'], 'blocksOthersWhen' => 'Negatif'],
      ['key' => 'Species', 'label' => 'Parasite',       'type' => 'select', 'options' => ['None seen', 'P. falciparum', 'P. vivax', 'P. ovale', 'P. malariae', 'Mixed']],
      ['key' => 'Dens',    'label' => 'Density',        'type' => 'select', 'options' => ['', '+', '++', '+++', '++++']],
      ['key' => 'Par/µL',  'label' => 'Parasites/µL',   'unit' => '/µL', 'type' => 'number'],
      ['key' => 'Gam',     'label' => 'Gametocytes',    'type' => 'select', 'options' => ['Absent', 'Present']],
      ['key' => 'Morph',   'label' => 'Cell morphology','type' => 'text', 'placeholder' => 'e.g. microcytic hypochromic'],
    ],
  ],

  'bloodgroup' => [
    /* Added 2026-09-26: this exam previously fell through to the generic
       pos_neg() Positif/Negatif/Others select (the "std" default in
       manage_laboratory.php's normal_input()), which makes no sense for a
       blood type. The older groupe()/$isBloodGroup path in that same file
       (item_id 14/241 only) is left untouched - it may serve a different,
       older blood-group act elsewhere and its save behaviour was not
       re-verified here. This panel reaches the ABO/Rh exam purely by its
       own rhic code, independent of that legacy path. */
    'label' => 'ABO / Rh blood group',
    'rhic'  => ['RLTC-HEMA-009'],
    'match' => '/abo.*rh|rh.*abo|blood group|groupe sanguin|blood typ/i',
    'fields' => [
      ['key' => 'Group', 'label' => 'Blood group', 'type' => 'select', 'options' => ['A-', 'A+', 'B-', 'B+', 'AB-', 'AB+', 'O-', 'O+']],
    ],
  ],

  'lft' => [
    'label' => 'Liver function',
    'match' => '/liver|hepat|\balat\b|\basat\b|sgot|sgpt|transaminase|bilirubin|bilirubine|alk\.? ?phos|phosphatase/i',
    'fields' => [
      ['key' => 'ALAT',  'label' => 'ALAT (SGPT)',      'unit' => 'U/L',   'low' => 0,   'high' => 41],
      ['key' => 'ASAT',  'label' => 'ASAT (SGOT)',      'unit' => 'U/L',   'low' => 0,   'high' => 40],
      ['key' => 'TBil',  'label' => 'Total bilirubin',  'unit' => 'mg/dL', 'low' => 0.2, 'high' => 1.2],
      ['key' => 'DBil',  'label' => 'Direct bilirubin', 'unit' => 'mg/dL', 'low' => 0,   'high' => 0.3],
      ['key' => 'ALP',   'label' => 'Alk. phosphatase', 'unit' => 'U/L',   'low' => 40,  'high' => 130],
      ['key' => 'TP',    'label' => 'Total protein',    'unit' => 'g/dL',  'low' => 6.4, 'high' => 8.3],
      ['key' => 'Alb',   'label' => 'Albumin',          'unit' => 'g/dL',  'low' => 3.5, 'high' => 5.2],
    ],
  ],

  'renal' => [
    'label' => 'Renal function',
    'match' => '/renal|kidney|creatinin|ur[ée]e?\b|uric acid|acide urique/i',
    'fields' => [
      ['key' => 'Creat', 'label' => 'Creatinine', 'unit' => 'mg/dL', 'low' => 0.6, 'high' => 1.2, 'step' => 0.01],
      ['key' => 'Urea',  'label' => 'Urea',       'unit' => 'mg/dL', 'low' => 15,  'high' => 45],
      ['key' => 'UA',    'label' => 'Uric acid',  'unit' => 'mg/dL', 'low' => 3.5, 'high' => 7.2],
    ],
  ],

  'lipid' => [
    'label' => 'Lipid profile',
    'match' => '/lipid|cholest|triglyc/i',
    'fields' => [
      ['key' => 'TC',  'label' => 'Total cholesterol', 'unit' => 'mg/dL', 'high' => 200],
      ['key' => 'HDL', 'label' => 'HDL',               'unit' => 'mg/dL', 'low' => 40],
      ['key' => 'LDL', 'label' => 'LDL',               'unit' => 'mg/dL', 'high' => 130],
      ['key' => 'TG',  'label' => 'Triglycerides',     'unit' => 'mg/dL', 'high' => 150],
    ],
  ],

  'glucose' => [
    'label' => 'Blood glucose',
    'match' => '/glucose|glyc[ée]mie|blood sugar|\brbs\b|\bfbs\b/i',
    'fields' => [
      ['key' => 'Glu',  'label' => 'Glucose', 'unit' => 'mg/dL', 'low' => 70, 'high' => 110],
      ['key' => 'When', 'label' => 'Sample',  'type' => 'select', 'options' => ['Fasting', 'Random', 'Post-prandial', 'OGTT 2 h']],
    ],
  ],

  'hba1c' => [
    'label' => 'HbA1c',
    'match' => '/hb ?a1c|glycated|glyqu[ée]e/i',
    'fields' => [['key' => 'HbA1c', 'label' => 'HbA1c', 'unit' => '%', 'low' => 4.0, 'high' => 5.6, 'step' => 0.1]],
  ],

  'lytes' => [
    'label' => 'Electrolytes',
    'match' => '/electrolyt|ionogram|sodium|potassium|natr|kali/i',
    'fields' => [
      ['key' => 'Na', 'label' => 'Sodium',    'unit' => 'mmol/L', 'low' => 135, 'high' => 145],
      ['key' => 'K',  'label' => 'Potassium', 'unit' => 'mmol/L', 'low' => 3.5, 'high' => 5.0, 'step' => 0.1],
      ['key' => 'Cl', 'label' => 'Chloride',  'unit' => 'mmol/L', 'low' => 98,  'high' => 107],
    ],
  ],

  'widal' => [
    'label' => 'Widal',
    'match' => '/widal|typhoid|typho/i',
    'fields' => [
      ['key' => 'TO', 'label' => 'S. typhi O',      'type' => 'select', 'options' => ['Neg', '1/40', '1/80', '1/160', '1/320', '1/640']],
      ['key' => 'TH', 'label' => 'S. typhi H',      'type' => 'select', 'options' => ['Neg', '1/40', '1/80', '1/160', '1/320', '1/640']],
      ['key' => 'AH', 'label' => 'S. paratyphi A H', 'type' => 'select', 'options' => ['Neg', '1/40', '1/80', '1/160', '1/320', '1/640']],
      ['key' => 'BH', 'label' => 'S. paratyphi B H', 'type' => 'select', 'options' => ['Neg', '1/40', '1/80', '1/160', '1/320', '1/640']],
    ],
  ],

  'esr' => [
    'label' => 'ESR',
    'match' => '/\besr\b|sedimentation|vitesse de s[ée]dimentation|\bvs\b/i',
    'fields' => [['key' => 'ESR', 'label' => 'ESR 1 h', 'unit' => 'mm/h', 'low' => 0, 'high' => 20]],
  ],

  'cd4' => [
    'label' => 'CD4 count',
    'match' => '/\bcd4\b/i',
    'fields' => [['key' => 'CD4', 'label' => 'CD4', 'unit' => 'cells/µL', 'low' => 500, 'high' => 1500]],
  ],

  'vl' => [
    'label' => 'Viral load',
    'match' => '/viral load|charge virale|\bvl\b/i',
    'fields' => [
      ['key' => 'VL',     'label' => 'Viral load', 'unit' => 'copies/mL', 'type' => 'number'],
      ['key' => 'Status', 'label' => 'Status',     'type' => 'select', 'options' => ['Undetectable', 'Detectable < 1000', 'Detectable ≥ 1000']],
    ],
  ],

  'rbc' => [
    'label' => 'Red cell count',
    'rhic'  => ['RLTC-HEMA-094'],
    'match' => '/^red blood cell/i',
    'fields' => [['key' => 'RBC', 'label' => 'Red cells', 'unit' => '×10⁶/µL', 'low' => 4.0, 'high' => 5.5]],
  ],

  'wbc' => [
    'label' => 'White cell count',
    'rhic'  => ['RLTC-HEMA-092'],
    'match' => '/^white blood cell/i',
    'fields' => [['key' => 'WBC', 'label' => 'White cells', 'unit' => '×10³/µL', 'low' => 4.0, 'high' => 10.0]],
  ],
];
