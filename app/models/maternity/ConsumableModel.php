<?php
class ConsumableModel
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function getConsumables($patient_id)
    {
        $sql = "
            SELECT  
                o.order_id,
                o.item,
                o.quantity,
                o.date,
                c.name_consommable,
                o.service
            FROM orders o
            INNER JOIN consommables c ON c.id = o.item
            WHERE o.client_id = ?
              AND o.type = 'consommable'
              AND o.service = 5 AND o.deleted = 0
            ORDER BY o.date DESC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$patient_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}