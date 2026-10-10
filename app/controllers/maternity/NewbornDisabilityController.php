<?php
require_once __DIR__ . '/ChildRecordController.php';
require_once __DIR__ . '/../../models/maternity/NewbornDisabilityModel.php';

/**
 * NewbornDisabilityController — the child-record contract plus one extra read:
 *   GET ?newborn_id=N  -> {ok, data: row|null}
 * because the screen is one row per baby, so the view asks for it by baby, not by row id.
 * Phase 3, 6 Oct 2026.
 */
class NewbornDisabilityController extends ChildRecordController
{
    public function get(array $q): array
    {
        if (isset($q['newborn_id']) && $q['newborn_id'] !== '') {
            if (!ctype_digit((string) $q['newborn_id'])) return ['ok' => false, 'error' => 'Invalid newborn_id'];
            /** @var NewbornDisabilityModel $m */
            $m = $this->model;
            try { return ['ok' => true, 'data' => $m->findByNewborn((int) $q['newborn_id'])]; }
            catch (Throwable $e) { return ['ok' => false, 'error' => $e->getMessage()]; }
        }
        return parent::get($q);
    }
}
