<?php
require_once __DIR__ . '/ChildRecordModel.php';

/**
 * NewbornModel — one baby per row (`newborn_details`). Replaces the four flat endpoints
 * labour-guide/{fetch_newborns,get-newborn,save_newborn,delete_newborn}.php, whose column
 * list lived inside each file. Phase 3, 6 Oct 2026: + cord_cut_time and the four
 * birth-dose columns (migration 040).
 */
class NewbornModel extends ChildRecordModel
{
    const TABLE = 'newborn_details';
    const ORDER = 'date_time_delivery ASC, id ASC';   // first twin first

    const FIELDS = [
        // birth
        'date_time_delivery', 'cord_cut_time', 'names', 'patient_name', 'father_name', 'sex', 'state_newborn',
        'condition_birth', 'death_within_30', 'outcome_newborn',
        // apgar
        'apgar_1', 'apgar_5', 'apgar_10',
        // at birth
        'skin_after_birth', 'cry_birth', 'resuscitation_action', 'resuscitation_cry_5',
        // measurements
        'head_circumference', 'height', 'weight',
        // examination and care
        'congenital_malformation', 'specification_malformation', 'cleft_palate',
        'breast_fed_1hour', 'vit_k_delivery', 'observation_24',
        // birth doses and eye care (Phase 3)
        'bcg', 'polio', 'hep_b', 'eye_care',
    ];
    const NULL_IF_EMPTY = ['date_time_delivery', 'cord_cut_time'];

    /** 1 = Yes · 2 = No · 3 = not available, the host's own coding */
    const CODES = [
        'sex'            => ['1', '2'],
        'state_newborn'  => ['1', '2', '3'],
        'bcg'            => ['1', '2', '3'],
        'polio'          => ['1', '2', '3'],
        'hep_b'          => ['1', '2', '3'],
        'eye_care'       => ['1', '2', '3'],
    ];

    protected function normalise(array $data): array
    {
        foreach (self::CODES as $f => $ok) {
            if (isset($data[$f]) && !in_array((string) $data[$f], $ok, true)) throw new InvalidArgumentException("Invalid value for $f");
        }
        if (array_key_exists('date_time_delivery', $data) && $data['date_time_delivery'] === null) {
            throw new InvalidArgumentException('Date & time of delivery is required');
        }
        foreach (['apgar_1', 'apgar_5', 'apgar_10'] as $f) {
            if (isset($data[$f]) && (!is_numeric($data[$f]) || $data[$f] < 0 || $data[$f] > 10)) throw new InvalidArgumentException('Apgar is 0–10');
        }
        foreach (['head_circumference', 'height', 'weight'] as $f) {
            if (isset($data[$f]) && !is_numeric($data[$f])) throw new InvalidArgumentException("$f must be a number");
        }
        // a stillborn baby is not breastfed and gets no birth dose or eye prophylaxis
        if (isset($data['state_newborn']) && (string) $data['state_newborn'] === '2') {
            foreach (['breast_fed_1hour', 'bcg', 'polio', 'hep_b', 'eye_care'] as $f) if (array_key_exists($f, $data)) $data[$f] = null;
        }
        return $data;
    }

    /**
     * Deleting a baby deletes its disability screen with it. There is no FK cascade on
     * `newborn_disability` (the host's tables carry no foreign keys), so without this the
     * screen would survive its newborn and the selftest would start reporting orphans.
     * The screen table is created by migration 040 / the deployment page's repair; on a
     * site where it does not exist yet the baby must still delete — the unconditional
     * DELETE used to throw AFTER the newborn row was already gone, so the UI reported a
     * failure for a record that had in fact been deleted (and "Record not found" on retry).
     */
    public function delete(int $id, int $patientId): bool
    {
        $gone = parent::delete($id, $patientId);
        if ($gone && $this->tableExists('newborn_disability')) {
            $s = $this->db->prepare('DELETE FROM `newborn_disability` WHERE newborn_id = ?');
            $s->execute([$id]);
        }
        return $gone;
    }
}
