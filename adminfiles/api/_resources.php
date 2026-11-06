<?php
/**
 * Administrative files: the one definition of every resource (tables, fields, lists, permissions).
 *
 * The tables (adm_*), the API (res.php), the page (index.php) and the form/detail dialogs (module.js) are all
 * built from this file, so a field is defined exactly once. No side effects here: safe to include from the page.
 *
 * Resource keys:  t table, title, icon, top (own page in the sidebar), parent (child of another resource),
 *                 hr (staff-office data: only ADM_HR_ROLES), file (attachment allowed), order, filter (field
 *                 that gets a filter box), f fields, ranges [[from,to]] date pairs, no_edit, join/extra.
 * Field keys:     k column, l label, t text|textarea|date|time|number|select|user|staff|virtual,
 *                 o options, req required, list shown in the table, ro server-filled (not in the form), max.
 */

/* Who may do what. Everyone who reaches the tile can look at documents, meetings, assets and supplies. */
const ADM_EDIT_ROLES = ['admin', 'manager', 'titulaire', 'accountant', 'other'];
const ADM_HR_ROLES   = ['admin', 'manager', 'titulaire'];
const ADM_UPLOAD_EXT = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx', 'txt'];
const ADM_UPLOAD_MAX = 8 * 1024 * 1024;

function adm_can_edit($role) { return in_array($role, ADM_EDIT_ROLES, true); }
function adm_can_hr($role)   { return in_array($role, ADM_HR_ROLES, true); }

/* Night duty report, sections 3 and 4: for each row a number (<prefix>_<row>) and its remarks (<prefix>_<row>_rem) */
function adm_night_rows($f, $section, $prefix, array $rows) {
    $out = [];
    foreach ($rows as $k => $label) {
        $out[] = $f($prefix . '_' . $k, $label, 'count', $out ? [] : ['sec' => $section]);
        $out[] = $f($prefix . '_' . $k . '_rem', $label . ': remarks / details', 'text', ['max' => 255]);
    }
    return $out;
}
/* Night duty report, section 5: for each row a number of patients (fin_<row>_n) and an amount in RWF (fin_<row>_amt) */
function adm_night_money($f, array $rows) {
    $out = [];
    foreach ($rows as $k => $label) {
        $out[] = $f('fin_' . $k . '_n', $label . ': patients / transactions', 'count', $out ? [] : ['sec' => '5. Financial report']);
        $out[] = $f('fin_' . $k . '_amt', $label . ': amount (RWF)', 'number');
    }
    return $out;
}

function adm_resources() {
    static $R = null;
    if ($R !== null) return $R;
    $f = function ($k, $l, $t = 'text', $more = []) { return array_merge(['k' => $k, 'l' => $l, 't' => $t], $more); };

    $R = [
        'documents' => [
            't' => 'adm_documents', 'title' => 'Documents register', 'single' => 'document', 'icon' => 'file', 'file' => true,   /* no sidebar page since Night duty took its place; the table and API stay */
            'order' => 't.doc_date DESC, t.id DESC', 'filter' => 'status',
            'hint' => 'Incoming and outgoing letters, memos and files, with a reference number and a scan.',
            'f' => [
                $f('direction', 'Type', 'select', ['o' => ['Incoming', 'Outgoing', 'Internal'], 'req' => 1, 'list' => 1]),
                $f('ref_no', 'Reference', 'text', ['list' => 1, 'max' => 60, 'help' => 'Leave empty to number it automatically (IN-2026-0001)']),
                $f('doc_date', 'Date', 'date', ['req' => 1, 'list' => 1]),
                $f('party', 'From / To', 'text', ['list' => 1, 'max' => 150]),
                $f('subject', 'Subject', 'text', ['req' => 1, 'list' => 1, 'max' => 255]),
                $f('category', 'Category', 'select', ['o' => ['Letter', 'Memo', 'Report', 'Contract', 'Invoice', 'Circular', 'Request', 'Other']]),
                $f('status', 'Status', 'select', ['o' => ['Open', 'In progress', 'Closed'], 'req' => 1, 'list' => 1, 'def' => 'Open']),
                $f('assigned_to', 'Handled by', 'text', ['max' => 100]),
                $f('due_date', 'Reply due', 'date', ['list' => 1]),
                $f('notes', 'Notes', 'textarea', ['max' => 1000]),
            ],
        ],
        'night_duty' => [
            't' => 'adm_night_duty', 'title' => 'Night duty', 'single' => 'duty', 'icon' => 'clipboard', 'top' => true, 'steps' => true,   /* the form runs step by step, one section per step */
            'order' => 't.report_date DESC, t.id DESC', 'filter' => 'status',
            'hint' => 'Night duty report of the nurse in charge: staff, patient activity, OPD, maternity, finance, incidents and handover.',
            'f' => array_merge([
                $f('report_date', 'Date of night duty', 'date', ['req' => 1, 'list' => 1, 'sec' => '1. Staff on duty and shift information']),
                $f('shift_from', 'Night shift from', 'time', ['req' => 1]),
                $f('shift_to', 'Night shift to', 'time', ['req' => 1]),
                $f('ward', 'Ward / Unit', 'text', ['list' => 1, 'max' => 120]),
                $f('nurse_name', 'Name of night duty nurse', 'text', ['req' => 1, 'list' => 1, 'max' => 150, 'suggest' => 1]),
                $f('nurse_contact', 'Reporting nurse contact (optional)', 'text', ['max' => 60]),
                $f('other_staff', 'Other staff on duty (name / cadre)', 'textarea', ['max' => 1000]),
                $f('handover_from', 'Day-shift handover received from', 'text', ['max' => 150, 'suggest' => 1]),
                $f('handover_time', 'Time handover received', 'time'),
                $f('handover_to', 'Night-shift handover given to', 'text', ['max' => 150, 'suggest' => 1]),

                $f('opd_start_pts', 'OPD: patients present at start of shift (search by patient code or name)', 'patients', ['kind' => 'opd_start', 'count_to' => 'opd_start', 'sec' => '2. Patient activity summary']),
                $f('opd_start', 'OPD: patients present at start of shift', 'count'),
                $f('opd_new_pts', 'OPD: new patients received (search by patient code or name)', 'patients', ['kind' => 'opd_new', 'count_to' => 'opd_new']),
                $f('opd_new', 'OPD: new patients received', 'count', ['list' => 1]),
                $f('opd_total', 'OPD: total managed during shift', 'count', ['calc' => ['opd_start', 'opd_new'], 'help' => 'Worked out: present at start of shift + new patients received']),
                $f('opd_end', 'OPD: patients remaining at end of shift', 'count'),
                $f('mat_start_pts', 'Maternity: patients present at start of shift (search by patient code or name)', 'patients', ['kind' => 'mat_start', 'count_to' => 'mat_start']),
                $f('mat_start', 'Maternity: patients present at start of shift', 'count'),
                $f('mat_new_pts', 'Maternity: new patients received (search by patient code or name)', 'patients', ['kind' => 'mat_new', 'count_to' => 'mat_new']),
                $f('mat_new', 'Maternity: new patients received', 'count', ['list' => 1]),
                $f('mat_total', 'Maternity: total managed during shift', 'count', ['calc' => ['mat_start', 'mat_new'], 'help' => 'Worked out: present at start of shift + new patients received']),
                $f('mat_end', 'Maternity: patients remaining at end of shift', 'count'),
            ],
            /* sections 3 and 4: a number and a remark per row */
            adm_night_rows($f, '3. Outpatient department (OPD)', 'opd', [
                'treated' => 'Treated and discharged', 'referred' => 'Referred / transferred to another facility',
                'observation' => 'Still under observation / awaiting disposition', 'other' => 'Other outcome (specify in remarks)']),
            [$f('opd_total_new', 'Total new OPD patients received during the night', 'count')],
            adm_night_rows($f, '4. Maternity services', 'mat', [
                'received' => 'Mothers received during the night', 'delivered' => 'Mothers who delivered during the night',
                'observation' => 'Mothers still under observation at end of shift', 'transferred' => 'Mothers transferred / referred',
                'discharged' => 'Mothers discharged', 'newborns' => 'Newborns delivered (live births / stillbirths)']),
            [
                $f('live_births', 'Delivery details: live births', 'count'),
                $f('stillbirths', 'Stillbirths', 'count'),
                $f('multiple_births', 'Multiple births', 'count'),
            ],
            /* section 5: a number of patients and an amount per row */
            adm_night_money($f, [
                'patients' => 'Total patients received during the night (all services)', 'paying' => 'Patients who made payments',
                'cash' => 'Cash collected', 'other' => 'Other payments collected (specify method)',
                'insurance' => 'Insurance-covered patients / claims (not cash collected)', 'exempt' => 'Exempted / unpaid patients']),
            [
                $f('total_collected', 'Total amount collected (RWF)', 'number', ['list' => 1]),
                $f('amount_handed', 'Amount handed over (RWF)', 'number'),
                $f('difference', 'Difference / balance (RWF)', 'number', ['ro' => 1, 'help' => 'Worked out on save: collected minus handed over']),
                $f('receipt_ref', 'Receipt book / transaction reference', 'text', ['max' => 150]),
                $f('pay_cash', 'Payment details: cash', 'text', ['max' => 255]),
                $f('pay_other', 'Payment details: mobile money / bank / other', 'text', ['max' => 255]),
                $f('pay_notes', 'Insurance or exemption notes', 'text', ['max' => 255]),
                $f('pay_explain', 'Explanation of any difference', 'textarea', ['max' => 1000]),

                $f('handover_summary', 'Key information handed over to incoming staff / recommendations', 'textarea', ['max' => 3000, 'sec' => '9. Handover summary and recommendations']),

                $f('prepared_name', 'Prepared by (night duty nurse)', 'text', ['max' => 150, 'sec' => '10. Declaration', 'suggest' => 1]),
                $f('prepared_at', 'Prepared on', 'date'),
                $f('received_name', 'Received by (incoming nurse / supervisor)', 'text', ['max' => 150, 'suggest' => 1]),
                $f('received_at', 'Received on', 'date'),
                $f('status', 'Status', 'select', ['o' => ['Submitted', 'Received'], 'req' => 1, 'list' => 1, 'def' => 'Submitted']),
            ]),
            'children' => ['night_incidents', 'night_supplies', 'night_followups'],
        ],
        /* the patients picked in the Night duty form (kind = which list), by Medisoft patient id */
        'night_patients' => [
            't' => 'adm_night_patients', 'title' => 'Night duty patients', 'single' => 'patient', 'parent' => 'night_duty', 'order' => 't.id',
            'f' => [
                $f('kind', 'List', 'select', ['o' => ['opd_start', 'opd_new', 'mat_start', 'mat_new'], 'req' => 1]),
                $f('patient_id', 'Patient id', 'count', ['req' => 1]),
            ],
        ],
        'night_incidents' => [
            't' => 'adm_night_incidents', 'title' => '6. Special occurrences, incidents and actions taken', 'single' => 'occurrence', 'parent' => 'night_duty',
            'order' => 't.id',
            'f' => [
                $f('occ_time', 'Time', 'time', ['list' => 1]),
                $f('incident', 'Occurrence / incident', 'textarea', ['req' => 1, 'list' => 1, 'max' => 1000, 'help' => 'Emergencies, deaths, critical cases, complaints, adverse events, equipment or utility failures, security issues, stock-outs']),
                $f('action_taken', 'Action taken and person notified', 'textarea', ['list' => 1, 'max' => 1000]),
                $f('outcome', 'Outcome / follow-up required', 'textarea', ['list' => 1, 'max' => 1000]),
            ],
        ],
        'night_supplies' => [
            't' => 'adm_night_supplies', 'title' => '7. Supplies, equipment and operational issues', 'single' => 'issue', 'parent' => 'night_duty',
            'order' => 't.id',
            'f' => [
                $f('item', 'Issue / item', 'text', ['req' => 1, 'list' => 1, 'max' => 255, 'help' => 'Medicines, supplies, equipment, water, electricity']),
                $f('details', 'Details / quantity', 'text', ['list' => 1, 'max' => 500]),
                $f('action_taken', 'Action taken / follow-up required', 'textarea', ['list' => 1, 'max' => 1000]),
            ],
        ],
        'night_followups' => [
            't' => 'adm_night_followups', 'title' => '8. Patients requiring follow-up / pending tasks', 'single' => 'follow-up', 'parent' => 'night_duty',
            'order' => 't.id',
            'f' => [
                $f('patient_ref', 'Patient identifier', 'text', ['req' => 1, 'list' => 1, 'max' => 100, 'help' => 'Use the approved code; avoid unnecessary personal details']),
                $f('clinical_status', 'Clinical status / pending task', 'textarea', ['list' => 1, 'max' => 1000]),
                $f('responsible', 'Responsible staff / action required', 'textarea', ['list' => 1, 'max' => 1000]),
            ],
        ],
        'staff' => [
            't' => 'adm_staff', 'title' => 'Staff files', 'single' => 'staff member', 'icon' => 'users', 'top' => true, 'hr' => true,
            'order' => 't.full_name', 'filter' => 'status',
            'hint' => 'Staff directory, contracts and their documents (ID, diplomas, contract copies).',
            'f' => [
                $f('full_name', 'Full name', 'text', ['req' => 1, 'list' => 1, 'max' => 150]),
                $f('position', 'Position', 'text', ['list' => 1, 'max' => 100]),
                $f('department', 'Department', 'text', ['list' => 1, 'max' => 100]),
                $f('phone', 'Phone', 'text', ['list' => 1, 'max' => 40]),
                $f('email', 'Email', 'text', ['max' => 120]),
                $f('national_id', 'National ID', 'text', ['max' => 40]),
                $f('hire_date', 'Hired on', 'date'),
                $f('contract_type', 'Contract', 'select', ['o' => ['Permanent', 'Fixed-term', 'Casual', 'Intern', 'Volunteer'], 'list' => 1]),
                $f('contract_start', 'Contract start', 'date'),
                $f('contract_end', 'Contract end', 'date', ['list' => 1]),
                $f('status', 'Status', 'select', ['o' => ['Active', 'On leave', 'Left'], 'req' => 1, 'list' => 1, 'def' => 'Active']),
                $f('user_id', 'Medisoft user', 'user', ['help' => 'Optional: links this person to their Medisoft login']),
                $f('notes', 'Notes', 'textarea', ['max' => 1000]),
            ],
            'ranges' => [['contract_start', 'contract_end']],
            'children' => ['staff_files'],
        ],
        'staff_files' => [
            't' => 'adm_staff_files', 'title' => 'Staff documents', 'single' => 'document', 'parent' => 'staff', 'hr' => true, 'file' => true,
            'order' => 't.id DESC',
            'f' => [
                $f('label', 'Document', 'text', ['req' => 1, 'list' => 1, 'max' => 150, 'help' => 'For example: contract 2026, diploma, ID copy']),
                $f('notes', 'Notes', 'textarea', ['list' => 1, 'max' => 500]),
            ],
        ],
        'leave' => [
            't' => 'adm_leave', 'title' => 'Leave requests', 'single' => 'leave request', 'icon' => 'calendar', 'top' => true, 'hr' => true,
            'order' => 't.date_from DESC, t.id DESC', 'filter' => 'status',
            'join' => 'JOIN adm_staff s ON s.id = t.staff_id AND s.deleted = 0', 'extra' => ['staff_name' => 's.full_name'],
            'hint' => 'Leave requests per staff member, with approval.',
            'f' => [
                $f('staff_id', 'Staff member', 'staff', ['req' => 1]),
                $f('staff_name', 'Staff member', 'virtual', ['list' => 1]),
                $f('type', 'Type', 'select', ['o' => ['Annual', 'Sick', 'Maternity', 'Paternity', 'Compassionate', 'Unpaid', 'Other'], 'req' => 1, 'list' => 1]),
                $f('date_from', 'From', 'date', ['req' => 1, 'list' => 1]),
                $f('date_to', 'To', 'date', ['req' => 1, 'list' => 1]),
                $f('days', 'Days', 'number', ['ro' => 1, 'list' => 1]),
                $f('reason', 'Reason', 'textarea', ['max' => 500]),
                $f('status', 'Decision', 'select', ['o' => ['Pending', 'Approved', 'Rejected'], 'req' => 1, 'list' => 1, 'def' => 'Pending']),
            ],
            'ranges' => [['date_from', 'date_to']],
        ],
        'meetings' => [
            't' => 'adm_meetings', 'title' => 'Meetings and minutes', 'single' => 'meeting', 'icon' => 'clipboard', 'top' => true,
            'order' => 't.meeting_date DESC, t.id DESC', 'filter' => 'status',
            'hint' => 'Meeting schedule, attendees, minutes and the action points that follow.',
            'f' => [
                $f('title', 'Meeting', 'text', ['req' => 1, 'list' => 1, 'max' => 200]),
                $f('meeting_date', 'Date', 'date', ['req' => 1, 'list' => 1]),
                $f('start_time', 'Time', 'time', ['list' => 1]),
                $f('location', 'Place', 'text', ['list' => 1, 'max' => 120]),
                $f('chair', 'Chaired by', 'text', ['max' => 100]),
                $f('status', 'Status', 'select', ['o' => ['Scheduled', 'Held', 'Cancelled'], 'req' => 1, 'list' => 1, 'def' => 'Scheduled']),
                $f('attendees', 'Attendees', 'textarea', ['max' => 1000]),
                $f('agenda', 'Agenda', 'textarea', ['max' => 2000]),
                $f('minutes', 'Minutes', 'textarea', ['max' => 5000]),
            ],
            'children' => ['meeting_actions'],
        ],
        'meeting_actions' => [
            't' => 'adm_meeting_actions', 'title' => 'Action points', 'single' => 'action point', 'parent' => 'meetings',
            'order' => 't.due_date IS NULL, t.due_date, t.id',
            'f' => [
                $f('task', 'Action', 'text', ['req' => 1, 'list' => 1, 'max' => 255]),
                $f('owner', 'Owner', 'text', ['list' => 1, 'max' => 100]),
                $f('due_date', 'Due', 'date', ['list' => 1]),
                $f('status', 'Status', 'select', ['o' => ['Open', 'Done'], 'req' => 1, 'list' => 1, 'def' => 'Open']),
            ],
        ],
        'assets' => [
            't' => 'adm_assets', 'title' => 'Assets and equipment', 'single' => 'asset', 'icon' => 'stock', 'top' => true,
            'order' => 't.name, t.id', 'filter' => 'status',
            'hint' => 'Furniture, IT, medical equipment and vehicles with their location, condition and maintenance.',
            'f' => [
                $f('tag', 'Asset code', 'text', ['req' => 1, 'list' => 1, 'max' => 60]),
                $f('name', 'Name', 'text', ['req' => 1, 'list' => 1, 'max' => 150]),
                $f('category', 'Category', 'select', ['o' => ['Furniture', 'IT equipment', 'Medical equipment', 'Office equipment', 'Vehicle', 'Building / other'], 'list' => 1]),
                $f('location', 'Location', 'text', ['list' => 1, 'max' => 120]),
                $f('assigned_to', 'Assigned to', 'text', ['max' => 100]),
                $f('purchase_date', 'Bought on', 'date'),
                $f('cost', 'Cost (RWF)', 'number'),
                $f('condition_status', 'Condition', 'select', ['o' => ['Good', 'Fair', 'Needs repair', 'Out of service'], 'req' => 1, 'list' => 1, 'def' => 'Good']),
                $f('status', 'Status', 'select', ['o' => ['In use', 'In store', 'Disposed'], 'req' => 1, 'list' => 1, 'def' => 'In use']),
                $f('notes', 'Notes', 'textarea', ['max' => 1000]),
            ],
            'children' => ['maintenance'],
        ],
        'maintenance' => [
            't' => 'adm_maintenance', 'title' => 'Maintenance log', 'single' => 'maintenance entry', 'parent' => 'assets',
            'order' => 't.service_date DESC, t.id DESC',
            'f' => [
                $f('service_date', 'Date', 'date', ['req' => 1, 'list' => 1]),
                $f('description', 'Work done', 'text', ['req' => 1, 'list' => 1, 'max' => 255]),
                $f('cost', 'Cost (RWF)', 'number', ['list' => 1]),
                $f('done_by', 'Done by', 'text', ['list' => 1, 'max' => 100]),
            ],
        ],
        'supplies' => [
            't' => 'adm_supplies', 'title' => 'Office supplies', 'single' => 'supply item', 'icon' => 'inbox', 'top' => true,
            'order' => 't.item', 'filter' => null,
            'hint' => 'Paper, cleaning products and other office stock. Record what comes in and what is used, and see what is running low.',
            'f' => [
                $f('item', 'Item', 'text', ['req' => 1, 'list' => 1, 'max' => 150]),
                $f('unit', 'Unit', 'text', ['list' => 1, 'max' => 30, 'help' => 'box, ream, bottle...']),
                $f('qty', 'In stock', 'number', ['list' => 1, 'ro' => 1]),
                $f('min_qty', 'Alert at or below', 'number', ['list' => 1]),
                $f('notes', 'Notes', 'textarea', ['max' => 500]),
            ],
            'children' => ['supply_moves'],
        ],
        'supply_moves' => [
            't' => 'adm_supply_moves', 'title' => 'Stock movements', 'single' => 'movement', 'parent' => 'supplies', 'no_edit' => true,
            'order' => 't.move_date DESC, t.id DESC',
            'f' => [
                $f('move_date', 'Date', 'date', ['req' => 1, 'list' => 1]),
                $f('kind', 'Movement', 'select', ['o' => ['Received', 'Used'], 'req' => 1, 'list' => 1]),
                $f('quantity', 'Quantity', 'number', ['req' => 1, 'list' => 1]),
                $f('note', 'Note', 'text', ['list' => 1, 'max' => 200]),
            ],
        ],
    ];
    /* the patient activity step shows Maternity in a left column and OPD in a right column: col = "L:title" / "R:title" */
    foreach ($R['night_duty']['f'] as &$x) {
        foreach (['mat' => 'L:Maternity', 'opd' => 'R:OPD'] as $p => $c)
            if (in_array($x['k'], [$p . '_start_pts', $p . '_start', $p . '_new_pts', $p . '_new', $p . '_total', $p . '_end'], true)) $x['col'] = $c;
    }
    unset($x);
    return $R;
}

/* SQL type of a field */
function adm_sql_type($t) {
    switch ($t) {
        case 'textarea': return 'TEXT NULL';
        case 'date':     return 'DATE NULL';
        case 'time':     return 'TIME NULL';
        case 'number':   return 'DECIMAL(14,2) NULL';
        case 'count':    return 'INT UNSIGNED NULL';
        case 'user': case 'staff': return 'INT NULL';
        default:         return 'VARCHAR(255) NULL';
    }
}

/* CREATE TABLE IF NOT EXISTS for every resource. Only adm_ objects, no foreign key into any host table. */
function adm_schema_sql() {
    $out = [];
    foreach (adm_resources() as $key => $r) {
        $cols = ['id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY'];
        if (!empty($r['parent'])) $cols[] = 'parent_id INT UNSIGNED NOT NULL';
        foreach ($r['f'] as $x) {
            if ($x['t'] === 'virtual' || $x['t'] === 'patients') continue;
            $cols[] = '`' . $x['k'] . '` ' . adm_sql_type($x['t']);
        }
        if (!empty($r['file'])) { $cols[] = 'file_name VARCHAR(255) NULL'; $cols[] = 'file_path VARCHAR(255) NULL'; }
        $cols[] = 'created_by INT NULL'; $cols[] = 'updated_by INT NULL';
        $cols[] = 'created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP';
        $cols[] = 'updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP';
        $cols[] = 'deleted TINYINT(1) NOT NULL DEFAULT 0';
        $idx = !empty($r['parent']) ? ', KEY adm_idx_' . $key . '_parent (parent_id, deleted)' : '';
        $out[$r['t']] = 'CREATE TABLE IF NOT EXISTS ' . $r['t'] . ' (' . implode(', ', $cols) . $idx . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    }
    return $out;
}

/* Idempotent: safe to run on every page load (the tables are only created when missing). */
function adm_ensure_schema(PDO $pdo) {
    $have = [];
    foreach ($pdo->query("SELECT TABLE_NAME AS n FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name LIKE 'adm\\_%'")->fetchAll() as $x) $have[strtolower($x['n'])] = 1;
    foreach (adm_schema_sql() as $table => $sql) if (!isset($have[$table])) $pdo->exec($sql);
}
