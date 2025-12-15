<?php
class MaternityExamModel
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function getExams($patient_id, $date = "")
    {
        $sql = "
        SELECT 
            o.order_id,
            a.act_id,
            a.act AS act_name,
            a.code AS act_code,
            o.date,
            l.pos_neg_result,
            l.comment
        FROM orders o
        INNER JOIN acts a ON a.act_id = o.item
        LEFT JOIN lab_results l 
            ON l.exam_id = o.item 
            AND l.client_id = o.client_id
        WHERE 
            o.client_id = ?
            AND o.service = 5
<<<<<<< HEAD
            AND o.type = 'laboratoire'
=======
            AND o.type = 'laboratoire' AND o.deleted = 0
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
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

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$r) {
            if (isset($r['pos_neg_result'])) {
                switch ((int)$r['pos_neg_result']) {
                    case 1:
                        $r['result_text'] = "Positive";
                        break;
                    case 2:
                        $r['result_text'] = $r['comment'] ?: "Positive (no comment)";
                        break;
                    case 3:
                        $r['result_text'] = "Negative";
                        break;
                    case 4:
                        $r['result_text'] = "Not Done";
                        break;
                    default:
                        $r['result_text'] = "Unknown";
                }
            } else {
                // Not yet in lab_results
                $r['result_text'] = "Pending";
            }
        }

        return $rows;
    }
}