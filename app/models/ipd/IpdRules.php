<?php
/**
 * Pure inpatient calculations. Slot clocks come only from the catalogue.
 * A posology that is not listed is not assigned a time.
 */
final class IpdRules
{
    /** Nights between two calendar dates at midnight. The same date is 1, matching the host hospitalisation order. */
    public static function nights(string $entry, string $exit): int
    {
        $a = self::day($entry, 'admission');
        $b = self::day($exit, 'discharge');
        if ($b < $a) throw new InvalidArgumentException('Discharge is before admission');
        return max($a->diff($b)->days, 1);
    }

    /** Exact hours between two datetimes, two decimal places. */
    public static function oxygenHours(string $start, string $end): float
    {
        $a = self::stamp($start, 'oxygen start');
        $b = self::stamp($end, 'oxygen end');
        if ($b <= $a) throw new InvalidArgumentException('Oxygen end time must be after the start');
        return round(($b->getTimestamp() - $a->getTimestamp()) / 3600, 2);
    }

    /**
     * orders.quantity is a whole number. The nearest hour is what can be sent as a quantity.
     * Under half an hour still bills 1, because a started hour was given. Exact hours stay on the oxygen row.
     */
    public static function billableWholeHours(float $exactHours): int
    {
        if ($exactHours <= 0) throw new InvalidArgumentException('There are no oxygen hours to bill');
        return max(1, (int) round($exactHours));
    }

    /**
     * @param array<string,array{times:list<string>,dose?:string}> $patterns
     * @return array{ok:bool,reason?:string,pattern?:string,dose?:string,slots?:list<string>,schedule_status?:string}
     */
    public static function marSlots(string $posologie, string $duration, string $startDate, array $patterns, int $maxDays, ?string $notBefore = null, string $scheduleStatus = 'proposed'): array
    {
        $key = self::patternKey($posologie);
        if ($key === null || !isset($patterns[$key]['times']) || !$patterns[$key]['times']) {
            return ['ok' => false, 'reason' => 'This posology has no administration times in the schedule catalogue'];
        }
        if (!preg_match('/^\d+/', trim($duration), $m)) {
            return ['ok' => false, 'reason' => 'The prescription duration is not a number of days'];
        }
        $days = (int) $m[0];
        if ($days < 1 || $days > $maxDays) {
            return ['ok' => false, 'reason' => 'The prescription duration is outside 1 to ' . $maxDays . ' days'];
        }
        try { $start = self::day($startDate, 'prescription'); }
        catch (InvalidArgumentException $e) { return ['ok' => false, 'reason' => $e->getMessage()]; }
        $rule = $patterns[$key];
        $dose = $rule['dose'] ?? self::xDose($key, $posologie);
        $cut = $notBefore ? self::stamp($notBefore, 'start') : null;
        $slots = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $start->modify('+' . $i . ' days')->format('Y-m-d');
            foreach ($rule['times'] as $clock) {
                if (!preg_match('/^\d{2}:\d{2}$/', $clock)) {
                    return ['ok' => false, 'reason' => 'A catalogue clock is not HH:MM'];
                }
                $at = $day . ' ' . $clock . ':00';
                if ($cut && $at < $cut->format('Y-m-d H:i:s')) continue;
                $slots[] = $at;
            }
        }
        if (!$slots) return ['ok' => false, 'reason' => 'Every generated time falls before the prescription started'];
        return ['ok' => true, 'pattern' => $key, 'dose' => $dose, 'slots' => $slots, 'schedule_status' => $scheduleStatus];
    }

    /** Future pending slots that are no longer in the new schedule. Recorded slots are never returned. */
    public static function pendingIdsToDrop(array $existing, array $desired, string $now): array
    {
        $keep = array_fill_keys($desired, true);
        $ids = [];
        foreach ($existing as $row) {
            $status = (int) ($row['status'] ?? 0);
            $at = (string) ($row['scheduled_at'] ?? '');
            if ($status === 1 && $at > $now && !isset($keep[$at])) $ids[] = (int) $row['id'];
        }
        return $ids;
    }

    public static function patternKey(string $posologie): ?string
    {
        $raw = strtolower(trim($posologie));
        $raw = preg_replace('/\s+/', '', $raw) ?? '';
        if (preg_match('/^(\d)-(\d)-(\d)(?:-(\d))?$/', $raw, $m)) {
            return $m[1] . '-' . $m[2] . '-' . $m[3] . (isset($m[4]) && $m[4] !== '' ? '-' . $m[4] : '');
        }
        if (preg_match('/^(\d+)x(\d+)$/', $raw, $m)) return 'x' . $m[2];
        return null;
    }

    private static function xDose(string $key, string $posologie): string
    {
        if (preg_match('/^x\d+$/', $key) && preg_match('/^(\d+)\s*x\s*\d+$/i', trim($posologie), $m)) return $m[1];
        return '1';
    }

    private static function day(string $value, string $label): DateTimeImmutable
    {
        $d = substr(trim($value), 0, 10);
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $d);
        $err = DateTimeImmutable::getLastErrors();
        if (!$dt || ($err && ($err['warning_count'] || $err['error_count']))) {
            throw new InvalidArgumentException('Invalid ' . $label . ' date');
        }
        return $dt;
    }

    private static function stamp(string $value, string $label): DateTimeImmutable
    {
        $v = trim(str_replace('T', ' ', $value));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) $v .= ' 00:00:00';
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $v)) $v .= ':00';
        $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $v);
        $err = DateTimeImmutable::getLastErrors();
        if (!$dt || ($err && ($err['warning_count'] || $err['error_count']))) {
            throw new InvalidArgumentException('Invalid ' . $label . ' time');
        }
        return $dt;
    }
}
