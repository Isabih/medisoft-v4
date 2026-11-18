<?php
/** Room and bed register. A bed with an open admission cannot be retired. */
class BedModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function rooms(bool $activeOnly = false): array
    {
        $sql = 'SELECT r.*, (SELECT COUNT(*) FROM ipd_bed b WHERE b.room_id = r.id AND b.active = 1) AS beds,
                (SELECT COUNT(*) FROM ipd_admission a WHERE a.room_id = r.id AND a.status = 1) AS occupied
                FROM ipd_room r';
        if ($activeOnly) $sql .= ' WHERE r.active = 1';
        $sql .= ' ORDER BY r.name, r.id';
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function beds(bool $activeOnly = false): array
    {
        $sql = 'SELECT b.*, r.name AS room_name, r.service_id, a.id AS admission_id, a.patient_id
                FROM ipd_bed b JOIN ipd_room r ON r.id = b.room_id
                LEFT JOIN ipd_admission a ON a.bed_id = b.id AND a.status = 1';
        if ($activeOnly) $sql .= ' WHERE b.active = 1 AND r.active = 1';
        $sql .= ' ORDER BY r.name, b.label, b.id';
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveRoom(?int $id, string $name, ?int $serviceId, int $active): array
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 80) throw new InvalidArgumentException('Enter a room name');
        if (!in_array($active, [0, 1], true)) throw new InvalidArgumentException('Room status is not valid');
        if ($serviceId !== null && $serviceId > 0) {
            $s = $this->db->prepare('SELECT 1 FROM services WHERE id = ?');
            $s->execute([$serviceId]);
            if (!$s->fetchColumn()) throw new InvalidArgumentException('Unknown service');
        } else $serviceId = null;
        if ($id) {
            if ($active === 0) $this->guardRetireRoom($id);
            $this->db->prepare('UPDATE ipd_room SET name = ?, service_id = ?, active = ? WHERE id = ?')->execute([$name, $serviceId, $active, $id]);
        } else {
            $this->db->prepare('INSERT INTO ipd_room (name, service_id, active) VALUES (?,?,?)')->execute([$name, $serviceId, $active]);
            $id = (int) $this->db->lastInsertId();
        }
        $s = $this->db->prepare('SELECT * FROM ipd_room WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch(PDO::FETCH_ASSOC);
    }

    public function saveBed(?int $id, int $roomId, string $label, int $active): array
    {
        $label = trim($label);
        if ($label === '' || mb_strlen($label) > 40) throw new InvalidArgumentException('Enter a bed label');
        if (!in_array($active, [0, 1], true)) throw new InvalidArgumentException('Bed status is not valid');
        $room = $this->db->prepare('SELECT id, active FROM ipd_room WHERE id = ?');
        $room->execute([$roomId]);
        $r = $room->fetch(PDO::FETCH_ASSOC);
        if (!$r) throw new InvalidArgumentException('Unknown room');
        if ($active === 1 && (int) $r['active'] !== 1) throw new InvalidArgumentException('Activate the room before its beds');
        if ($id && $active === 0) {
            $occ = $this->db->prepare('SELECT 1 FROM ipd_admission WHERE bed_id = ? AND status = 1');
            $occ->execute([$id]);
            if ($occ->fetchColumn()) throw new DomainException('A patient is in that bed');
        }
        try {
            if ($id) $this->db->prepare('UPDATE ipd_bed SET room_id = ?, label = ?, active = ? WHERE id = ?')->execute([$roomId, $label, $active, $id]);
            else {
                $this->db->prepare('INSERT INTO ipd_bed (room_id, label, active) VALUES (?,?,?)')->execute([$roomId, $label, $active]);
                $id = (int) $this->db->lastInsertId();
            }
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) throw new DomainException('That room already has a bed with this label');
            throw $e;
        }
        $s = $this->db->prepare('SELECT * FROM ipd_bed WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch(PDO::FETCH_ASSOC);
    }

    private function guardRetireRoom(int $id): void
    {
        $s = $this->db->prepare('SELECT 1 FROM ipd_admission WHERE room_id = ? AND status = 1');
        $s->execute([$id]);
        if ($s->fetchColumn()) throw new DomainException('A patient is still in that room');
    }
}
