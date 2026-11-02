<?php
require_once __DIR__ . '/SurgeryCatalogue.php';

/**
 * The surgical record's rules, with no database (PLANS/12-surgery §3, §4). ProcedureModel calls these;
 * tests/surgery/rules_test.php tests them directly.
 *
 *   normalise()  one field's value → what is stored (NULL for blank), or InvalidArgumentException
 *   check()      the cross-field rules a single save must respect, given the row after the save
 *   clears()     the dependent fields a save empties (consent No → consent_by, …)
 *   missing()    what still stops Complete: required fields, consent = Yes, every checklist item, the † items = Yes
 */
final class SurgeryRules
{
    /** field => [type, list-or-max] */
    const FIELDS = [
        'procedure_name'       => ['short', 255],
        'indication'           => ['text', 4000],
        'urgency'              => ['code', 'urgency'],
        'site'                 => ['short', 150],
        'laterality'           => ['code', 'laterality'],
        'asa_class'            => ['code', 'asa_class'],
        'consent'              => ['code', 'yes_no'],
        'consent_by'           => ['code', 'consent_by'],
        'anaesthesia_type'     => ['code', 'anaesthesia_type'],
        'anaesthesia_agent'    => ['short', 255],
        'performed_by'         => ['short', 150],
        'assistant'            => ['short', 150],
        'started_at'           => ['time', null],
        'ended_at'             => ['time', null],
        'findings'             => ['text', 4000],
        'procedure_note'       => ['text', 4000],
        'wound_class'          => ['code', 'wound_class'],
        'closure'              => ['code', 'closure'],
        'blood_loss_ml'        => ['int', 5000],
        'specimen'             => ['code', 'yes_no'],
        'specimen_detail'      => ['short', 255],
        'complication'         => ['code', 'yes_no'],
        'complication_detail'  => ['text', 4000],
        'condition_end'        => ['code', 'condition_end'],
        'post_op_instructions' => ['text', 4000],
        'follow_up'            => ['code', 'yes_no'],
        'follow_up_reason'     => ['code', 'follow_up_reason'],
        'follow_up_date'       => ['date', null],
    ];

    /** A dependent field may hold a value only while its parent has this value; otherwise it is emptied. */
    const DEPENDS = [
        'consent_by'          => ['consent', 1, 'Record who gave consent only when consent = Yes'],
        'specimen_detail'     => ['specimen', 1, 'Describe the specimen only when Specimen sent = Yes'],
        'complication_detail' => ['complication', 1, 'Describe the complication only when Complication = Yes'],
        'follow_up_reason'    => ['follow_up', 1, 'Record the follow-up only when Follow-up needed = Yes'],
        'follow_up_date'      => ['follow_up', 1, 'Record the follow-up only when Follow-up needed = Yes'],
    ];

    /** Required to Complete, with the sentence shown when missing. */
    const REQUIRED = [
        'procedure_name'   => 'Procedure',
        'indication'       => 'Indication',
        'urgency'          => 'Urgency',
        'site'             => 'Anatomical site',
        'laterality'       => 'Laterality',
        'consent'          => 'Consent obtained',
        'anaesthesia_type' => 'Anaesthesia',
        'performed_by'     => 'Performed by',
        'started_at'       => 'Start time',
        'ended_at'         => 'End time',
        'procedure_note'   => 'Procedure description',
        'wound_class'      => 'Wound class',
        'closure'          => 'Closure',
        'specimen'         => 'Specimen sent',
        'complication'     => 'Intra-operative complication',
        'condition_end'    => 'Condition at end of procedure',
        'follow_up'        => 'Follow-up needed',
    ];

    public static function normalise(string $field, $value, string $visitDate)
    {
        if (!isset(self::FIELDS[$field])) throw new InvalidArgumentException("Unknown field '$field'");
        if ($value === null || (is_string($value) && trim($value) === '')) {
            if ($field === 'procedure_name') throw new InvalidArgumentException('The procedure name cannot be empty');
            return null;
        }
        if (!is_scalar($value)) throw new InvalidArgumentException("Invalid value for $field");
        [$type, $arg] = self::FIELDS[$field];
        $v = trim((string) $value);
        switch ($type) {
            case 'code':
                if (!SurgeryCatalogue::has($arg, $v)) throw new InvalidArgumentException("Invalid value for $field");
                return (int) $v;
            case 'short':
            case 'text':
                if (mb_strlen($v) > $arg) throw new InvalidArgumentException("$field is longer than $arg characters");
                return $v;
            case 'int':
                if (!preg_match('/^\d{1,5}$/', $v) || (int) $v > $arg) throw new InvalidArgumentException("$field must be a whole number from 0 to $arg");
                return (int) $v;
            case 'time':
                if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)(:[0-5]\d)?$/', $v)) throw new InvalidArgumentException("$field must be a time HH:MM");
                return substr($v, 0, 5);
            case 'date':
                if (!self::validDate($v)) throw new InvalidArgumentException("$field must be a date YYYY-MM-DD");
                if ($field === 'follow_up_date' && $v < $visitDate) throw new InvalidArgumentException('The follow-up date cannot be before the procedure date');
                return $v;
        }
        throw new InvalidArgumentException("Invalid value for $field");
    }

    /** Fields emptied when $field is saved with $v. */
    public static function clears(string $field, $v): array
    {
        $out = [];
        foreach (self::DEPENDS as $child => [$parent, $want]) {
            if ($parent === $field && $v !== $want) $out[] = $child;
        }
        if ($field === 'anaesthesia_type' && $v === 1) $out[] = 'anaesthesia_agent';
        return $out;
    }

    /** Cross-field checks for one save. $row is the stored row, $v the new value. */
    public static function check(array $row, string $field, $v): void
    {
        if ($v === null) return;
        if (isset(self::DEPENDS[$field])) {
            [$parent, $want, $msg] = self::DEPENDS[$field];
            if ((int) ($row[$parent] ?? 0) !== $want) throw new InvalidArgumentException($msg);
        }
        if ($field === 'anaesthesia_agent' && (int) ($row['anaesthesia_type'] ?? 0) === 1) {
            throw new InvalidArgumentException('No agent is recorded when Anaesthesia = None');
        }
        $start = $field === 'started_at' ? $v : self::hm($row['started_at'] ?? null);
        $end = $field === 'ended_at' ? $v : self::hm($row['ended_at'] ?? null);
        if (($field === 'started_at' || $field === 'ended_at') && $start !== null && $end !== null && $end < $start) {
            throw new InvalidArgumentException('The end time cannot be before the start time');
        }
    }

    /** One checklist answer: 1 yes · 2 no · 3 n/a (only on items that allow it). NULL clears. */
    public static function checklistResponse(string $code, $response): ?int
    {
        $items = SurgeryCatalogue::checklistItems();
        if (!isset($items[$code])) throw new InvalidArgumentException('Unknown checklist item');
        if ($response === null || $response === '') return null;
        if (!is_scalar($response) || !in_array((string) $response, ['1', '2', '3'], true)) throw new InvalidArgumentException('A checklist answer is Yes, No or N/A');
        if ((int) $response === 3 && !$items[$code]['na']) throw new InvalidArgumentException('"' . $items[$code]['label'] . '" cannot be N/A');
        return (int) $response;
    }

    /** Sentences for everything that stops Complete. Empty = complete-able. $checklist: code => response. */
    public static function missing(array $row, array $checklist): array
    {
        $out = [];
        $blank = fn($k) => !isset($row[$k]) || $row[$k] === null || $row[$k] === '';
        foreach (self::REQUIRED as $k => $label) if ($blank($k)) $out[] = $label;
        if (!$blank('consent') && (int) $row['consent'] !== 1) $out[] = 'Consent must be Yes to record the procedure as done';
        if ((int) ($row['consent'] ?? 0) === 1 && $blank('consent_by')) $out[] = 'Consent given by';
        if (!$blank('anaesthesia_type') && (int) $row['anaesthesia_type'] !== 1 && $blank('anaesthesia_agent')) $out[] = 'Anaesthetic agent, concentration and volume';
        if ((int) ($row['specimen'] ?? 0) === 1 && $blank('specimen_detail')) $out[] = 'Which specimen was sent';
        if ((int) ($row['complication'] ?? 0) === 1 && $blank('complication_detail')) $out[] = 'Description of the complication';
        if ((int) ($row['follow_up'] ?? 0) === 1) {
            if ($blank('follow_up_reason')) $out[] = 'Follow-up for';
            if ($blank('follow_up_date')) $out[] = 'Follow-up date';
        }
        $s = self::hm($row['started_at'] ?? null); $e = self::hm($row['ended_at'] ?? null);
        if ($s !== null && $e !== null && $e < $s) $out[] = 'The end time is before the start time';
        foreach (SurgeryCatalogue::checklistItems() as $code => $it) {
            $r = isset($checklist[$code]) ? (int) $checklist[$code] : 0;
            if ($r === 0) $out[] = 'Checklist (' . $it['phase'] . '): ' . $it['label'];
            elseif ($it['must_yes'] && $r !== 1) $out[] = 'Checklist (' . $it['phase'] . '): "' . $it['label'] . '" must be Yes';
        }
        return $out;
    }

    public static function validDate($d): bool
    {
        if (!is_string($d) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) return false;
        [$y, $m, $dd] = array_map('intval', explode('-', $d));
        return checkdate($m, $dd, $y) && $y > 1970;
    }

    private static function hm($t): ?string
    {
        return is_string($t) && preg_match('/^\d{2}:\d{2}/', $t) ? substr($t, 0, 5) : null;
    }
}
