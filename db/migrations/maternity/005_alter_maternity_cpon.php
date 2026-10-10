<?php
// Migration 005 — maternity_cpon: every column save-cpon.php reads/writes (25 Sep 2026).
return [
    'name'   => 'alter_maternity_cpon_cpon_columns',
    'tables' => ['maternity_cpon'],
    'verify' => function (PDO $db, MigrationModel $m) {
        foreach (['row_index', 'cpon1', 'cpon4', 'overall_comment_cpon1', 'overall_comment_cpon4', 'next_consultation', 'user_id'] as $c)
            if (!$m->columnExists('maternity_cpon', $c)) return false;
        return true;
    },
    'up' => function (PDO $db, MigrationModel $m) {
        if (!$m->tableExists('maternity_cpon')) {
            $m->exec("CREATE TABLE maternity_cpon (id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, patient_id INT NOT NULL, section VARCHAR(120) NOT NULL, complaint VARCHAR(160) NOT NULL, created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        $cols = ['patient_id' => 'INT NOT NULL', 'section' => 'VARCHAR(120) NOT NULL', 'complaint' => 'VARCHAR(160) NOT NULL',
            'row_index' => 'INT NOT NULL DEFAULT 0', 'cpon1' => 'VARCHAR(255) NULL', 'cpon2' => 'VARCHAR(255) NULL', 'cpon3' => 'VARCHAR(255) NULL', 'cpon4' => 'VARCHAR(255) NULL',
            'overall_comment_cpon1' => 'TEXT NULL', 'overall_comment_cpon2' => 'TEXT NULL', 'overall_comment_cpon3' => 'TEXT NULL', 'overall_comment_cpon4' => 'TEXT NULL',
            'next_consultation' => 'DATE NULL', 'user_id' => 'INT NULL'];
        foreach ($cols as $c => $def) if (!$m->columnExists('maternity_cpon', $c)) $m->exec("ALTER TABLE maternity_cpon ADD COLUMN `$c` $def");
        if (!$m->indexExists('maternity_cpon', 'ix_maternity_cpon_key')) $m->exec("CREATE INDEX ix_maternity_cpon_key ON maternity_cpon (patient_id, section, complaint, row_index)");
    },
];
