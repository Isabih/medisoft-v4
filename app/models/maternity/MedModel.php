<?php
class MedModel
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function getMedications($patient_id, $date = "")
    {
        $sql = "
        SELECT  distinct
            o.order_id,
            o.item,
            o.quantity,
            o.date,
            pr.description AS drug_description,
            u.fullname AS practitioner_name,
            pos.posologie AS dosage,
            pos.duration AS duration
        FROM orders o
        INNER JOIN products pr ON pr.prod_id = o.item
        LEFT JOIN posologies pos 
            ON pos.prod_id = o.item 
            AND pos.client_id = o.client_id 
            AND DATE(pos.date) = DATE(o.date)
        LEFT JOIN users u ON u.id = o.user
        WHERE o.client_id = ?
          AND o.type = 'med'
          AND o.service = 5 AND o.deleted = 0
        ";

        if ($date !== '') {
            $sql .= " AND DATE(o.date) = ? ";
        }

        $sql .= " ORDER BY o.date DESC";

        $stmt = $this->conn->prepare($sql);

        if ($date !== '') {
            $stmt->execute([$patient_id, $date]);
        } else {
            $stmt->execute([$patient_id]);
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}