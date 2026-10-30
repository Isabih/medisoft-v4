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

function adm_resources() {
    static $R = null;
    if ($R !== null) return $R;
    $f = function ($k, $l, $t = 'text', $more = []) { return array_merge(['k' => $k, 'l' => $l, 't' => $t], $more); };

    $R = [
        'documents' => [
            't' => 'adm_documents', 'title' => 'Documents register', 'single' => 'document', 'icon' => 'file', 'top' => true, 'file' => true,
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
    return $R;
}

/* SQL type of a field */
function adm_sql_type($t) {
    switch ($t) {
        case 'textarea': return 'TEXT NULL';
        case 'date':     return 'DATE NULL';
        case 'time':     return 'TIME NULL';
        case 'number':   return 'DECIMAL(14,2) NULL';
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
            if ($x['t'] === 'virtual') continue;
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
