<?php
require_once __DIR__ . '/ChildRecordModel.php';

/**
 * GynecologyModel — one vaginal / gynecological examination per row (`gynecology`).
 * Replaces labour-guide/{get,save,delete}-gynecology.php (same columns, same codes:
 * state_mebrane 1 intact · 2 ruptured — note the legacy column spelling is kept).
 * Phase 1, 28 Sep 2026.
 */
class GynecologyModel extends ChildRecordModel
{
    const TABLE = 'gynecology';
    const ORDER = 'created_at DESC, id DESC';

    const FIELDS = [
        'sfh', 'fhr', 'contraction_sec', 'contraction_min',
        'state_mebrane', 'date_time_membrane', 'quantity_amniotic', 'colour_amniotic', 'odor_amniotic',
        'inspection', 'sub_public_angle', 'cervical_position', 'head_descent', 'cervical_consistancy', 'cervical_dilatation',
        'feotus_presentation', 'specify_feotus_presentation', 'molding', 'sacral_promontary', 'Coccygeal_mobility',
    ];
    const NULL_IF_EMPTY = ['date_time_membrane'];

    protected function normalise(array $data): array
    {
        if (array_key_exists('state_mebrane', $data) && (string) $data['state_mebrane'] !== '2') {
            foreach (['date_time_membrane', 'quantity_amniotic', 'colour_amniotic', 'odor_amniotic'] as $f) $data[$f] = null;
        }
        foreach (['sfh', 'fhr', 'contraction_sec', 'contraction_min', 'cervical_dilatation', 'head_descent'] as $f) {
            if (isset($data[$f]) && !is_numeric($data[$f])) throw new InvalidArgumentException("$f must be a number");
        }
        return $data;
    }
}
