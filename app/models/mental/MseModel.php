<?php
require_once __DIR__ . '/VisitModel.php';
require_once __DIR__ . '/MentalCatalogue.php';

/** mh_mse. One answer per visit and item. Codes, not labels. specify is kept only for Other. */
class MseModel extends MentalRecord
{
    private VisitModel $visits;

    public function __construct(PDO $db, ?VisitModel $visits = null)
    {
        parent::__construct($db);
        $this->visits = $visits ?: new VisitModel($db);
    }

    public function listFor(int $visitId): array
    {
        $s = $this->db->prepare('SELECT item_code, response, specify FROM mh_mse WHERE visit_id = ? ORDER BY id');
        $s->execute([$visitId]);
        $out = [];
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) $out[$r['item_code']] = ['response' => $r['response'], 'specify' => $r['specify']];
        return $out;
    }

    public function save(int $patientId, string $date, string $item, $response, $specify, int $userId): array
    {
        $visit = $this->visits->present($patientId, $date, $userId);
        $mse = MentalCatalogue::mse();
        if (!isset($mse[$item])) throw new InvalidArgumentException('Unknown mental state item');
        $vid = (int) $visit['id'];
        if ($this->blank($response)) {
            $this->db->prepare('DELETE FROM mh_mse WHERE visit_id = ? AND item_code = ?')->execute([$vid, $item]);
            return $this->listFor($vid);
        }
        if (!is_scalar($response) || !MentalCatalogue::mseResponseOk($item, (string) $response)) {
            throw new InvalidArgumentException('Invalid answer for ' . $item);
        }
        $response = (string) $response;
        $spec = null;
        if ($response === 'other' && !$this->blank($specify)) $spec = $this->text($specify, 255, 'specify');
        $this->db->prepare('INSERT INTO mh_mse (visit_id, item_code, response, specify) VALUES (?,?,?,?)
            ON DUPLICATE KEY UPDATE response = VALUES(response), specify = VALUES(specify)')
            ->execute([$vid, $item, $response, $spec]);
        return $this->listFor($vid);
    }
}
