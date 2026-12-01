<?php
// Test stub. $GLOBALS['stub_no_visits'] = true simulates a month whose queries all failed (OutpatientCaseVisits returns zeros).
final class OutpatientCaseVisits
{
    public static function breakdown(PDO $db, ?string $month, string $type): array
    {
        if (!empty($GLOBALS['stub_no_visits'])) return ['u5_m' => 0, 'u5_f' => 0, 'o5_m' => 0, 'o5_f' => 0, 'total' => 0];
        $o = $type === 'nc' ? ['u5_m' => 3, 'u5_f' => 4, 'o5_m' => 607, 'o5_f' => 1287] : ['u5_m' => 1, 'u5_f' => 2, 'o5_m' => 27, 'o5_f' => 224];
        $o['total'] = array_sum($o);
        return $o;
    }
}
