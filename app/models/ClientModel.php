<?php
// C:\xampp\htdocs\hie\medisoft\app\models\ClientModel.php
include(__DIR__ . '/../../link2.php');

class ClientModel {

    // Get patient info by client_id
    public static function getPatient($clientId) {
        global $link;
        $stmt = $link->prepare("
            SELECT DISTINCT patient_id, insurance_id, insurance_code, beneficiary
            FROM patients
            WHERE patient_id=?
        ");
        $stmt->bind_param("i", $clientId);
        $stmt->execute();
        $result = $stmt->get_result();
        $patients = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $patients;
    }

    // Get orders for a patient
    public static function getOrders($patientId) {
        global $link;
        $stmt = $link->prepare("
            SELECT orders.*, 
                   (SELECT dc.user FROM diag_client dc WHERE dc.client_id = orders.client_id LIMIT 1) AS username
            FROM orders
            WHERE orders.client_id=?
            ORDER BY orders.time DESC
        ");
        $stmt->bind_param("i", $patientId);
        $stmt->execute();
        $ordersRes = $stmt->get_result();
        $orders = [];

        while ($order = $ordersRes->fetch_assoc()) {
            $details = [];
            if ($order['type'] == 'consommable') {
                $sql = "SELECT c.name_consommable AS designation, o.quantity, o.unityp, o.date, o.time
                        FROM orders o
                        JOIN consommables c ON o.item=c.id
                        WHERE o.order_id=?";
            } elseif ($order['type'] == 'med') {
                $sql = "SELECT p.description AS designation, o.quantity, o.unityp, o.date, o.time
                        FROM orders o
                        JOIN products p ON o.item=p.prod_id
                        WHERE o.order_id=?";
            } elseif (in_array($order['type'], ['soins','ambulance','consultation','laboratoire','hospitalisation'])) {
                $sql = "SELECT a.act AS designation, o.quantity, o.unityp, o.date, o.time
                        FROM orders o
                        JOIN acts a ON o.item=a.act_id
                        WHERE o.order_id=?";
            } else {
                $sql = "SELECT o.item AS designation, o.quantity, o.unityp, o.date, o.time
                        FROM orders o
                        WHERE o.order_id=?";
            }

            $stmt2 = $link->prepare($sql);
            $stmt2->bind_param("i", $order['order_id']);
            $stmt2->execute();
            $res = $stmt2->get_result();
            while ($row = $res->fetch_assoc()) {
                $details[] = $row;
            }
            $stmt2->close();

            $order['details'] = $details;
            $orders[] = $order;
        }

        $stmt->close();
        return $orders;
    }
}
?>