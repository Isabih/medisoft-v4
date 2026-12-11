<?php
require_once __DIR__ . '/ChildRecordModel.php';

/**
 * SurveillanceModel — one labour observation per row (`surveillance`), the data behind
 * the WHO Labour Care Guide. Replaces labour-guide/{get,save,delete}-surveillance.php.
 * Phase 1, 28 Sep 2026: + the 16 LCG columns of migration 010.
 */
class SurveillanceModel extends ChildRecordModel
{
    const TABLE = 'surveillance';
    const ORDER = 'done_on DESC, id DESC';

    const FIELDS = [
        'done_on', 'labour_stage', 'pushing_started',
        // supportive care
        'companion', 'pain_relief', 'oral_fluid', 'posture',
        // baby
        'fhr', 'fhr_deceleration', 'state_membrane', 'date_time_membrane', 'quanttity_amniotic', 'color_amniotic', 'meconium_grade', 'odor_amniotic',
        'fetal_position', 'caput', 'molding',
        // woman
        'heart_rate', 'bp_systolic', 'bp_diastolic', 'temperature', 'respirations', 'urine_protein_acetone', 'urine_protein', 'urine_acetone', 'urine_volume_ml_hr',
        // labour progress
        'duration_min', 'duration_sec', 'cervical_duratation', 'head_descent',
        // medication
        'oxytocin', 'medicine', 'iv_fluids',
        // notes
        'observation', 'assessment', 'plan', 'provider_initials',
    ];
    const NULL_IF_EMPTY = ['done_on', 'date_time_membrane'];

    /** coded values the form may send (anything else is refused, so the guide can map them) */
    const CODES = [
        'labour_stage'          => ['1', '2'],
        'pushing_started'       => ['Y', 'N'],
        'companion'             => ['Y', 'N', 'D'],
        'pain_relief'           => ['Y', 'N', 'D'],
        'oral_fluid'            => ['Y', 'N', 'D'],
        'posture'               => ['SP', 'MO'],
        'fhr_deceleration'      => ['N', 'E', 'L', 'V'],
        'state_membrane'        => ['1', '2', '3'],                 // 1 ruptured · 2 intact · 3 ruptured, time unknown
        'color_amniotic'        => ['1', '2', '3', '4'],       // clear · meconium · blood · absent
        'meconium_grade'        => ['+', '++', '+++'],
        'quanttity_amniotic'    => ['1', '2', '3'],
        'fetal_position'        => ['OA', 'OP', 'OT'],
        'caput'                 => ['0', '+', '++', '+++'],
        'molding'               => ['0', '1', '2', '3'],
        'urine_protein'         => ['-', 'T', '+', '++', '+++', '++++'],
        'urine_acetone'         => ['-', 'T', '+', '++', '+++', '++++'],
        'urine_protein_acetone' => ['-', 'P+', 'A+', 'P+A+'],
    ];

    protected function normalise(array $data): array
    {
        foreach (self::CODES as $f => $ok) {
            if (isset($data[$f]) && !in_array((string) $data[$f], $ok, true)) throw new InvalidArgumentException("Invalid value for $f");
        }
        // membranes intact: no rupture details. '3' = ruptured with unknown time, so the
        // fluid findings stay but the rupture date must stay empty.
        if (array_key_exists('state_membrane', $data)) {
            $mem = (string) $data['state_membrane'];
            if ($mem === '2') {
                foreach (['date_time_membrane', 'quanttity_amniotic', 'odor_amniotic'] as $f) $data[$f] = null;
                if (isset($data['color_amniotic']) && $data['color_amniotic'] !== '4') $data['color_amniotic'] = null;
            } elseif ($mem === '3') {
                $data['date_time_membrane'] = null;
            }
        }
        if (isset($data['color_amniotic']) && (string) $data['color_amniotic'] !== '2') $data['meconium_grade'] = null;
        if ((array_key_exists('urine_protein', $data) && $data['urine_protein'] !== null) || (array_key_exists('urine_acetone', $data) && $data['urine_acetone'] !== null)) {
            $data['urine_protein_acetone'] = null;
        }
        foreach (['fhr', 'heart_rate', 'bp_systolic', 'bp_diastolic', 'temperature', 'respirations', 'duration_min', 'duration_sec', 'cervical_duratation', 'head_descent'] as $f) {
            if (isset($data[$f]) && !is_numeric($data[$f])) throw new InvalidArgumentException("$f must be a number");
        }
        if (isset($data['cervical_duratation']) && ($data['cervical_duratation'] < 0 || $data['cervical_duratation'] > 10)) throw new InvalidArgumentException('Dilatation is 0–10 cm');
        if (isset($data['head_descent']) && ($data['head_descent'] < 0 || $data['head_descent'] > 5)) throw new InvalidArgumentException('Head descent is 0–5');
        return $data;
    }
}
