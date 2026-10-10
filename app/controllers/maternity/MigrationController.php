<?php
require_once __DIR__ . '/../../models/maternity/MigrationModel.php';

/**
 * MigrationController — status / adopt / up for the maternity schema (28 Sep 2026).
 * Every action is wrapped so the API always gets a JSON-able array, never a fatal.
 */
class MigrationController
{
    private MigrationModel $model;

    public function __construct(PDO $db)
    {
        $this->model = new MigrationModel($db);
    }

    public function status(): array
    {
        try { return ['ok' => true] + $this->model->status(); }
        catch (Throwable $e) { return ['ok' => false, 'error' => $e->getMessage()]; }
    }

    public function adopt(string $by): array
    {
        try { $done = $this->model->adopt($by); return ['ok' => true, 'adopted' => $done] + $this->model->status(); }
        catch (Throwable $e) { return ['ok' => false, 'error' => $e->getMessage()]; }
    }

    public function up(string $by): array
    {
        try { $r = $this->model->up($by); return $r + $this->model->status(); }
        catch (Throwable $e) { return ['ok' => false, 'error' => $e->getMessage()]; }
    }
}
