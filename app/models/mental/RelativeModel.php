<?php
require_once __DIR__ . '/MentalRecord.php';
require_once __DIR__ . '/MentalCatalogue.php';
require_once __DIR__ . '/EnrolmentModel.php';

/** mh_relative. One table for the eight genogram relations. parent_relative_id stays inside the episode. */
class RelativeModel extends MentalRecord
{
    /** Child relation => the partner relation it must point at. */
    const CHILD_OF = [3 => 2, 7 => 5, 8 => 6];
    const PARTNERS = [2, 5, 6];

    private EnrolmentModel $enrolments;

    public function __construct(PDO $db, ?EnrolmentModel $enrolments = null)
    {
        parent::__construct($db);
        $this->enrolments = $enrolments ?: new EnrolmentModel($db);
    }

    public function listFor(int $enrolmentId): array
    {
        $s = $this->db->prepare('SELECT * FROM mh_relative WHERE enrolment_id = ? ORDER BY relation, seq, id');
        $s->execute([$enrolmentId]);
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    public function save(int $patientId, array $in): array
    {
        $ep = $this->enrolments->open($patientId);
        if (!$ep) throw new DomainException('No open mental health episode');
        $relation = $this->code($in['relation'] ?? null, 'relation', 'relation');
        $parent = $this->blank($in['parent_relative_id'] ?? null) ? null : (int) $in['parent_relative_id'];
        if (isset(self::CHILD_OF[$relation])) {
            if (!$parent) throw new InvalidArgumentException('This relative must be linked to a partner');
            $p = $this->owned((int) $ep['id'], $parent);
            if ((int) $p['relation'] !== self::CHILD_OF[$relation]) throw new InvalidArgumentException('The linked relative is not the matching partner');
        } else {
            $parent = null;
        }
        $sex = $this->optionalCode($in, 'sex', 'sex');
        $alive = $this->optionalCode($in, 'alive', 'yes_no');
        $death = $this->optionalDate($in, 'death_date');
        if ($alive !== 2) $death = null;
        $age = null;
        if ($relation === 4 && !$this->blank($in['age'] ?? null)) {
            if (!preg_match('/^\d{1,3}$/', (string) $in['age'])) throw new InvalidArgumentException('Invalid value for age');
            $age = (int) $in['age'];
        }
        $together = in_array($relation, self::PARTNERS, true) ? $this->optionalCode($in, 'still_together', 'yes_no') : null;
        $has = in_array($relation, self::PARTNERS, true) ? $this->optionalCode($in, 'has_children_with', 'yes_no') : null;
        $count = null;
        if ($has === 1 && !$this->blank($in['children_count'] ?? null)) {
            if (!preg_match('/^\d{1,2}$/', (string) $in['children_count'])) throw new InvalidArgumentException('Invalid value for children_count');
            $count = (int) $in['children_count'];
        }
        $id = $this->blank($in['id'] ?? null) ? 0 : (int) $in['id'];
        if ($id) {
            $this->owned((int) $ep['id'], $id);
            $this->db->prepare('UPDATE mh_relative SET relation = ?, parent_relative_id = ?, sex = ?, alive = ?, death_date = ?, age = ?, still_together = ?, has_children_with = ?, children_count = ? WHERE id = ? AND enrolment_id = ?')
                ->execute([$relation, $parent, $sex, $alive, $death, $age, $together, $has, $count, $id, (int) $ep['id']]);
        } else {
            $seq = $this->nextSeq((int) $ep['id'], $relation, $parent);
            $this->db->prepare('INSERT INTO mh_relative (enrolment_id, relation, parent_relative_id, seq, sex, alive, death_date, age, still_together, has_children_with, children_count) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([(int) $ep['id'], $relation, $parent, $seq, $sex, $alive, $death, $age, $together, $has, $count]);
            $id = (int) $this->db->lastInsertId();
        }
        $s = $this->db->prepare('SELECT * FROM mh_relative WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch(PDO::FETCH_ASSOC);
    }

    public function delete(int $patientId, int $id): void
    {
        $ep = $this->enrolments->open($patientId);
        if (!$ep) throw new DomainException('No open mental health episode');
        $this->owned((int) $ep['id'], $id);
        $s = $this->db->prepare('SELECT COUNT(*) FROM mh_relative WHERE enrolment_id = ? AND parent_relative_id = ?');
        $s->execute([(int) $ep['id'], $id]);
        if ((int) $s->fetchColumn() > 0) throw new DomainException('Remove the children linked to this relative first');
        $this->db->prepare('DELETE FROM mh_relative WHERE id = ? AND enrolment_id = ?')->execute([$id, (int) $ep['id']]);
    }

    private function owned(int $enrolmentId, int $id): array
    {
        $s = $this->db->prepare('SELECT * FROM mh_relative WHERE id = ? AND enrolment_id = ?');
        $s->execute([$id, $enrolmentId]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        if (!$r) throw new DomainException('That relative is not part of this episode');
        return $r;
    }

    private function nextSeq(int $enrolmentId, int $relation, ?int $parent): int
    {
        $s = $this->db->prepare('SELECT COALESCE(MAX(seq), 0) + 1 FROM mh_relative WHERE enrolment_id = ? AND relation = ? AND (parent_relative_id <=> ?)');
        $s->execute([$enrolmentId, $relation, $parent]);
        return (int) $s->fetchColumn();
    }

    private function optionalCode(array $in, string $field, string $list): ?int
    {
        if ($this->blank($in[$field] ?? null)) return null;
        return $this->code($in[$field], $list, $field);
    }

    private function optionalDate(array $in, string $field): ?string
    {
        if ($this->blank($in[$field] ?? null)) return null;
        $v = (string) $in[$field];
        if (!self::validDate($v)) throw new InvalidArgumentException("Invalid date for $field");
        if ($v > date('Y-m-d')) throw new InvalidArgumentException("$field cannot be in the future");
        return $v;
    }
}
