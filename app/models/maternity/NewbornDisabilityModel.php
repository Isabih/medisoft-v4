<?php
require_once __DIR__ . '/ChildRecordModel.php';

/**
 * NewbornDisabilityModel — the newborn disability screen, ONE ROW PER BABY
 * (`newborn_disability`, migration 040). Phase 3 of the gap plan: eBuzima has this screen,
 * Medisoft had nothing for it (0 % of that block).
 *
 * Coding is the host's own: 1 = Yes · 2 = No · 3 = not assessed. The question carries the
 * meaning, not the code — "reflex_suck = 2" is "Suck reflex present? No" (abnormal) while
 * "cleft_lip = 2" is "Cleft lip? No" (normal). Nothing here infers normality, and no figure
 * is repeated from `newborn_details` (Apgar and weight are shown read-only in the modal).
 */
class NewbornDisabilityModel extends ChildRecordModel
{
    const TABLE = 'newborn_disability';
    const ORDER = 'id DESC';

    const FIELDS = [
        'newborn_id', 'screen_date',
        'place_of_birth', 'preterm_weeks', 'birth_weight_under_1500',
        'eye_cataract', 'eye_corneal_opacity', 'eye_squint', 'eye_nystagmus', 'eye_other', 'eyes_comment',
        'hearing_response', 'hearing_comment',
        'head_size', 'head_comment',
        'limb_upper', 'limb_lower', 'polydactyly', 'club_foot', 'limbs_comment',
        'spina_bifida', 'meningocele', 'sacral_dimple', 'scoliosis', 'spine_comment',
        'cleft_lip', 'cleft_palate', 'micrognathia', 'face_comment',
        'swallowing_difficulty', 'swallowing_comment',
        'reflex_moro', 'reflex_suck', 'reflex_grasp', 'reflex_rooting', 'reflexes_comment',
        'albinism', 'down_features', 'genital_abnormality', 'other_abnormality', 'other_comment',
        'conclusion', 'referred_to', 'notes',
    ];
    const NULL_IF_EMPTY = ['screen_date'];

    /** every yes/no/not-assessed item */
    const YN = ['birth_weight_under_1500', 'eye_cataract', 'eye_corneal_opacity', 'eye_squint', 'eye_nystagmus',
        'eye_other', 'hearing_response', 'limb_upper', 'limb_lower', 'polydactyly', 'club_foot',
        'spina_bifida', 'meningocele', 'sacral_dimple', 'scoliosis', 'cleft_lip', 'cleft_palate',
        'micrognathia', 'swallowing_difficulty', 'reflex_moro', 'reflex_suck', 'reflex_grasp',
        'reflex_rooting', 'albinism', 'down_features', 'genital_abnormality', 'other_abnormality'];

    protected function normalise(array $data): array
    {
        foreach (self::YN as $f) {
            if (isset($data[$f]) && !in_array((string) $data[$f], ['1', '2', '3'], true)) throw new InvalidArgumentException("Invalid value for $f");
        }
        foreach (['place_of_birth' => ['1', '2', '3', '4'], 'head_size' => ['1', '2', '3'], 'conclusion' => ['1', '2', '3']] as $f => $ok) {
            if (isset($data[$f]) && !in_array((string) $data[$f], $ok, true)) throw new InvalidArgumentException("Invalid value for $f");
        }
        if (isset($data['conclusion']) && (string) $data['conclusion'] === '3' && empty($data['referred_to'])) {
            throw new InvalidArgumentException('Say where the baby was referred');
        }
        return $data;
    }

    public function findByNewborn(int $newbornId): ?array
    {
        $s = $this->db->prepare("SELECT * FROM `" . self::TABLE . "` WHERE newborn_id = ? LIMIT 1");
        $s->execute([$newbornId]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    /** One screen per baby: an existing row for this newborn_id is updated, never duplicated. */
    public function save(int $patientId, array $data, ?int $id, int $userId): array
    {
        $nb = isset($data['newborn_id']) ? (int) $data['newborn_id'] : 0;
        if (!$nb) throw new InvalidArgumentException('Missing newborn_id');
        if (!$id) { $existing = $this->findByNewborn($nb); if ($existing) $id = (int) $existing['id']; }
        return parent::save($patientId, $data, $id, $userId);
    }
}
