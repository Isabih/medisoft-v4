<?php
require_once __DIR__ . '/../../models/maternity/SelftestModel.php';

/** SelftestController — renders the maternity selftest as JSON or plain text (28 Sep 2026). */
class SelftestController
{
    private SelftestModel $model;

    public function __construct(PDO $db, string $root)
    {
        $this->model = new SelftestModel($db, $root);
    }

    public function run(): array
    {
        try { return ['ok' => true] + $this->model->run(); }
        catch (Throwable $e) { return ['ok' => false, 'error' => $e->getMessage()]; }
    }

    public static function asText(array $r): string
    {
        if (empty($r['ok'])) return "SELFTEST ERROR: " . ($r['error'] ?? '?') . "\n";
        $t = "Maternity selftest — database {$r['database']} — " . date('Y-m-d H:i') . "\n";
        foreach ($r['lines'] as [$s, $m]) $t .= sprintf("%-4s %s\n", $s, $m);
        $t .= "\nPASS {$r['summary']['PASS']} · WARN {$r['summary']['WARN']} · FAIL {$r['summary']['FAIL']}\n";
        return $t;
    }
}
