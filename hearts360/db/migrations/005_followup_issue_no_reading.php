<?php
/**
 * 005 - follow-up issue types for the one-rule-set vocabulary (2026-09-30):
 * 'no_reading' (under care, enrolled > 3 months, no BP/glucose in 3 months) joins
 * ltfu / missed. The enum never held 'dropout' - the old nightly job's dropout
 * inserts failed silently; the value is added so historical rows can be relabelled.
 */
declare(strict_types=1);

return [
    'name' => 'followup_issue_no_reading',
    'owns' => [],
    'up' => function (array $ctx): ?string {
        /** @var PDO $pdo */
        $pdo = $ctx['pdo'];
        $col = $pdo->query("SELECT column_type FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'ncd_followup_events' AND column_name = 'issue_type'")->fetchColumn();
        if ($col === false) { return 'ncd_followup_events.issue_type not found - nothing to do'; }
        if (stripos((string) $col, "'no_reading'") !== false) { return 'already present'; }
        $sql = "ALTER TABLE `ncd_followup_events` MODIFY `issue_type` ENUM('ltfu','missed','no_reading','uncontrolled','transfer','other','dropout') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL";
        if (($why = guard_statement($sql, $ctx['reserved'])) !== null) { throw new RuntimeException('GUARD refused: ' . $why); }
        $pdo->exec($sql);
        return "issue_type now accepts no_reading (was: $col)";
    },
    'verify' => fn(PDO $pdo) => stripos((string) $pdo->query("SELECT column_type FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'ncd_followup_events' AND column_name = 'issue_type'")->fetchColumn(), "'no_reading'") !== false,
];
