<?php

/**
 * Time from EMR referral save → HIE FULL_E_TRANSFER upload.
 */
final class RhieUploadDuration
{
    /**
     * @return array{minutes: ?int, label: string, state: string}
     */
    public static function fromTimestamps(?string $startedAt, ?string $uploadedAt, bool $isUploaded): array
    {
        $startTs = self::toTs($startedAt);
        if ($startTs === null) {
            return ['minutes' => null, 'label' => '—', 'state' => 'unknown'];
        }

        if ($isUploaded) {
            $endTs = self::toTs($uploadedAt);
            if ($endTs === null) {
                return ['minutes' => null, 'label' => '—', 'state' => 'uploaded'];
            }
            $minutes = (int) max(0, (int) floor(($endTs - $startTs) / 60));

            return [
                'minutes' => $minutes,
                'label' => self::formatMinutes($minutes),
                'state' => 'uploaded',
            ];
        }

        $minutes = (int) max(0, (int) floor((time() - $startTs) / 60));

        return [
            'minutes' => $minutes,
            'label' => self::formatMinutes($minutes) . ' waiting',
            'state' => 'waiting',
        ];
    }

    public static function formatMinutes(?int $minutes): string
    {
        if ($minutes === null) {
            return '—';
        }
        $minutes = max(0, $minutes);
        if ($minutes < 60) {
            return $minutes . ' min';
        }
        $hours = intdiv($minutes, 60);
        $rem = $minutes % 60;
        if ($rem === 0) {
            return $hours . 'h';
        }

        return $hours . 'h ' . $rem . 'm';
    }

    /**
     * @param array{avg:?float,min:?int,max:?int,sample:int} $stats
     * @return array{avg_minutes:?int,min_minutes:?int,max_minutes:?int,sample:int,avg_label:string,min_label:string,max_label:string}
     */
    public static function summarizeStats(array $stats): array
    {
        $sample = (int) ($stats['sample'] ?? 0);
        $avg = isset($stats['avg']) && $stats['avg'] !== null ? (int) round((float) $stats['avg']) : null;
        $min = isset($stats['min']) && $stats['min'] !== null ? (int) $stats['min'] : null;
        $max = isset($stats['max']) && $stats['max'] !== null ? (int) $stats['max'] : null;

        return [
            'avg_minutes' => $avg,
            'min_minutes' => $min,
            'max_minutes' => $max,
            'sample' => $sample,
            'avg_label' => $sample > 0 ? self::formatMinutes($avg) : '—',
            'min_label' => $sample > 0 ? self::formatMinutes($min) : '—',
            'max_label' => $sample > 0 ? self::formatMinutes($max) : '—',
        ];
    }

    private static function toTs(?string $value): ?int
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        $ts = strtotime($value);

        return $ts === false ? null : $ts;
    }
}
