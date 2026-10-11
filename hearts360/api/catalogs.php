<?php
require __DIR__ . '/../includes/bootstrap.php';

require_method(['GET']);
safe_endpoint(function (): void {
    $type = query_param('type', 'all');
    $data = [];
    if ($type === 'all' || $type === 'conditions') $data['conditions'] = run_select('SELECT id, code, icd11_code, name AS display_name, control_target, default_followup_days, is_active FROM ncd_condition_catalog WHERE is_active = 1 ORDER BY name');
    if ($type === 'all' || $type === 'medications') $data['medications'] = run_select('SELECT id, name AS medication_name, default_dose, pack_size, is_active FROM ncd_medication_catalog WHERE is_active = 1 ORDER BY name');
    if ($type === 'all' || $type === 'lab-tests') {
        $hasActId = column_exists('ncd_lab_test_catalog', 'act_id');
        $hasMap = column_exists('ncd_lab_test_catalog', 'medisoft_mapping');
        $hasRhic = column_exists('ncd_lab_test_catalog', 'rhic_code');
        $hasSpecimen = column_exists('ncd_lab_test_catalog', 'specimen');
        $hasSpecimenId = column_exists('ncd_lab_test_catalog', 'specimen_id');
        $hasSpecimenTypeTable = table_exists('ncd_specimen_type');

        $cols = [
            'c.id',
            'c.code',
            'c.name AS display_name',
            'c.unit',
            'c.is_active'
        ];
        if ($hasSpecimen) {
            $cols[] = 'c.specimen AS sample_type';
        } elseif ($hasSpecimenId && $hasSpecimenTypeTable) {
            $cols[] = 'sp.name AS sample_type';
        } else {
            $cols[] = 'NULL AS sample_type';
        }
        $cols[] = $hasActId ? 'c.act_id AS medisoft_act_id' : 'NULL AS medisoft_act_id';
        $cols[] = $hasActId ? 'CASE WHEN c.act_id IS NOT NULL THEN 1 ELSE 0 END AS is_mapped' : '0 AS is_mapped';
        if ($hasMap) { $cols[] = 'c.medisoft_mapping'; }
        if ($hasRhic) { $cols[] = 'c.rhic_code'; }

        $orderBy = $hasActId ? ' ORDER BY (c.act_id IS NULL), c.name' : ' ORDER BY c.name';
        $from = ' FROM ncd_lab_test_catalog c';
        if ($hasSpecimenId && $hasSpecimenTypeTable) {
            $from .= ' LEFT JOIN ncd_specimen_type sp ON sp.id = c.specimen_id';
        }
        $data['lab_tests'] = run_select('SELECT ' . implode(', ', $cols) . $from . ' WHERE c.is_active = 1' . $orderBy);
    }
    json_response(['ok' => true, 'data' => $data]);
}, 'catalogs');
