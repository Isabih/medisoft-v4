<?php
/**
 * PHQ-9 scoring. Severity is the sum of the nine raw scores.
 * The provisional-diagnosis rule is the published one, not eBuzima's stricter
 * "items 1–8 count only when the score is 3" variant.
 *
 * Kroenke K, Spitzer RL, Williams JBW. The PHQ-9: validity of a brief depression
 * severity measure. J Gen Intern Med. 2001;16(9):606-613.
 */
final class Phq9Rules
{
    const RULE_VERSION = 'kroenke2001';
    const CITATION = 'Kroenke, Spitzer & Williams 2001';

    /** Decision D4: the programme has not signed the sentence. Do not treat this as clinical advice. */
    const ITEM9_FLAG_APPROVED = false;
    const ITEM9_FLAG_TEXT = 'Item 9 is positive. The wording of this flag is pending clinical approval (decision D4).';

    /** @param array<int,int> $scores item number 1–9 => 0–3. All nine required. */
    public static function summarise(array $scores): ?array
    {
        for ($i = 1; $i <= 9; $i++) {
            if (!array_key_exists($i, $scores)) return null;
        }
        $total = 0;
        foreach ($scores as $n => $s) $total += (int) $s;
        $item9 = (int) $scores[9] >= 1;
        return [
            'total' => $total,
            'severity' => self::severity($total),
            'algorithm' => self::algorithm($scores),
            'item9_positive' => $item9 ? 1 : 0,
            'rule_version' => self::RULE_VERSION,
        ];
    }

    /** 1 minimal · 2 mild · 3 moderate · 4 moderately severe · 5 severe. */
    public static function severity(int $total): int
    {
        if ($total < 0 || $total > 27) throw new InvalidArgumentException('PHQ-9 total must be between 0 and 27');
        if ($total <= 4) return 1;
        if ($total <= 9) return 2;
        if ($total <= 14) return 3;
        if ($total <= 19) return 4;
        return 5;
    }

    /**
     * Items 1–8 count at a score of 2 or more. Item 9 counts at a score of 1 or more.
     * mdd_possible: 5 or more counted, including item 1 or item 2.
     * other_depressive: 2, 3 or 4 counted, including item 1 or item 2.
     * Otherwise none.
     *
     * @param array<int,int> $scores
     */
    public static function algorithm(array $scores): string
    {
        $counted = 0;
        for ($i = 1; $i <= 8; $i++) if ((int) ($scores[$i] ?? -1) >= 2) $counted++;
        if ((int) ($scores[9] ?? -1) >= 1) $counted++;
        $core = (int) ($scores[1] ?? -1) >= 2 || (int) ($scores[2] ?? -1) >= 2;
        if ($core && $counted >= 5) return 'mdd_possible';
        if ($core && $counted >= 2 && $counted <= 4) return 'other_depressive';
        return 'none';
    }
}
