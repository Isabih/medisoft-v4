<?php
// app/models/cashier/CashierToolsReportModel.php
class CashierToolsReportModel
{

    public function __construct(private PDO $db) {}
    public function getAddress()
    {

        $query = "SELECT district,hc FROM address";

        $st = $this->db->prepare($query);
        $st->execute();
        return $st->fetch(PDO::FETCH_ASSOC) ?: [];
    }


    public function getCalendarData($start, $end)
    {

        $sql = "
                        SELECT 
                DATE(o.date) AS order_date,

                CASE
                    WHEN o.type IN ('soins','consultation','laboratoire','hospitalisation','ambulance') THEN a.rhic
                    WHEN o.type = 'med' THEN pr.description
                    WHEN o.type IN ('consommable','consommables') THEN co.name_consommable
                    ELSE CAST(o.item AS CHAR)
                END AS item_name,

                SUM(o.quantity * o.unityp) AS total_amount

            FROM orders o

            LEFT JOIN acts a
                ON a.act_id = o.item
            AND o.type IN ('soins','consultation','laboratoire','hospitalisation','ambulance')

            LEFT JOIN products pr
                ON pr.prod_id = o.item
            AND o.type = 'med'

            LEFT JOIN consommables co
                ON co.id = o.item
            AND o.type IN ('consommable','consommables')

            WHERE o.status = 1
            AND DATE(o.date) BETWEEN :start AND :end

            GROUP BY item_name, DATE(o.date)

            ORDER BY item_name, DATE(o.date)
                    ";

        $st = $this->db->prepare($sql);
        $st->bindParam(':start', $start);
        $st->bindParam(':end', $end);
        $st->execute();
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }
}
