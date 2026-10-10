<?php
// app/api/cashier/analysis/calculatePatientDebt.php
//
// Returns the outstanding balance for a patient (identified by patient code or internal ID),
// mirroring the debt logic used in analysis1x.php but packaged as a JSON API.

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    exit(0);
}

require_once __DIR__ . "/../../../../link2.php";

class PatientDebtService
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    /**
     * Load a patient by patient_id (code) or the internal numeric id.
     */
    public function findPatient(string $identifier): ?array
    {
        $sql = "
            SELECT 
                p.patient_id,
                p.beneficiary,
                ip.categorie,
                i.insurance
            FROM patients p
            LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
            LEFT JOIN insurances i ON ip.insu_id = i.id
            WHERE p.patient_id = :patient_code
        ";

        $params = [":patient_code" => $identifier];

        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return [
            "patient_id" => $row["patient_id"],
            "beneficiary" => $row["beneficiary"],
            "categorie" => $row["categorie"] !== null ? (float) $row["categorie"] : null,
            "insurance" => $row["insurance"] ?? "UNKNOWN"
        ];
    }

    /**
     * Fetch unpaid, not-deleted orders for the patient. Optional date filter matches analysis1x.php.
     */
    public function fetchUnpaidOrders(string $patientCode, ?string $date = null): array
    {
        $sql = "
            SELECT 
                o.order_id,
                o.date,
                o.item,
                o.type,
                o.quantity,
                o.unityp,
                o.insured,
                o.user,
                CASE 
                    WHEN LOWER(o.type) = 'consommable' THEN c.name_consommable
                    WHEN LOWER(o.type) = 'med' THEN pr.description
                    WHEN LOWER(o.type) = 'tm' THEN o.item
                    ELSE a.act
                END AS item_name
            FROM orders o
            LEFT JOIN acts a ON a.act_id = o.item
            LEFT JOIN consommables c ON c.id = o.item
            LEFT JOIN products pr ON pr.prod_id = o.item
            WHERE o.client_id = :patient_code
              AND o.status != 1
              AND o.deleted = 0
        ";

        $params = [":patient_code" => $patientCode];

        if (!empty($date)) {
            $sql .= " AND o.date = :order_date";
            $params[":order_date"] = $date;
        }

        $sql .= " ORDER BY o.date DESC, o.order_id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Apply the same debt calculation rules as analysis1x.php.
     */
    public function calculateDebt(array $orders, string $insurance, ?float $category): array
    {
        $tot = 0.0;
        $totInsured = 0.0;
        $totNotInsured = 0.0;
        $totTm = 0.0;

        $category = $category ?? 0.0;
        $insurance = trim($insurance);

        $items = [];

        foreach ($orders as $order) {
            $type = strtolower($order["type"] ?? "");
            $insuredFlag = (int) ($order["insured"] ?? 0);

            $quantity = (float) ($order["quantity"] ?? 0);
            $unitPrice = (float) ($order["unityp"] ?? 0);
            $lineTotal = $quantity * $unitPrice;

            $tot += $lineTotal;

            if ($insuredFlag === 1 && $insurance !== "MUSA" && $insurance !== "PRIVE") {
                $totInsured += $lineTotal;
            }

            if ($insuredFlag === 1 && $type === "ambulance" && $category == 1) {
                $totInsured = 0;
            } elseif ($insuredFlag === 1 && $type === "ambulance" && $category > 1 && $insurance === "MUSA") {
                $totInsured += $lineTotal / 10;
            } elseif ($insuredFlag === 1 && $type === "ambulance") {
                $totInsured += $lineTotal;
            } elseif ($insuredFlag === 0) {
                $totNotInsured += $lineTotal;
            } elseif ($type === "tm") {
                $totTm += $lineTotal;
            }

            $items[] = [
                "order_id" => (int) $order["order_id"],
                "date" => $order["date"],
                "item_id" => $order["item"],
                "item_name" => $order["item_name"] ?? $order["item"],
                "type" => $order["type"],
                "quantity" => $quantity,
                "unit_price" => $unitPrice,
                "insured" => (bool) $insuredFlag,
                "line_total" => $lineTotal
            ];
        }

        // Match the settlement logic from analysis1x.php
        if ($insurance === "MUSA") {
            $due = ($category == 1) ? $totNotInsured : ($totNotInsured + $totInsured);
        } elseif (in_array($insurance, ["PRIVE", "RSSB", "MMI"], true)) {
            $due = $tot;
        } elseif (in_array($insurance, ["ALIGHT/UNHCR", "PRISONER", "UR", "UBF", "GBV", "INDIGENT"], true)) {
            $due = $totNotInsured;
        } else {
            $ticket = $totInsured * ($category / 100);
            $due = $ticket + $totNotInsured;
        }

        return [
            "items" => $items,
            "totals" => [
                "total" => $tot,
                "insured_portion" => $totInsured,
                "not_insured_portion" => $totNotInsured,
                "ticket_moderateur" => $totTm,
                "due" => $due
            ]
        ];
    }
}

// --------- Request handling ----------
$payload = json_decode(file_get_contents("php://input"), true) ?? [];

$patientIdentifier =
    $payload["patientCode"] ??
    $payload["patient_id"] ??
    $payload["patientId"] ??
    $_GET["patientCode"] ??
    $_GET["patient_id"] ??
    $_GET["patientId"] ??
    $_GET["code"] ??
    null;

$dateFilter = $payload["date"] ?? ($_GET["date"] ?? null);

if (!$patientIdentifier) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "patientCode (or patient_id / patientId) is required"
    ]);
    exit;
}

try {
    $db = (new Database())->connect();
    $service = new PatientDebtService($db);

    $patient = $service->findPatient(trim((string) $patientIdentifier));
    if (!$patient) {
        http_response_code(404);
        echo json_encode([
            "status" => "error",
            "message" => "Patient not found for the provided identifier"
        ]);
        exit;
    }

    $orders = $service->fetchUnpaidOrders($patient["patient_id"], $dateFilter);
    $calculation = $service->calculateDebt($orders, $patient["insurance"], $patient["categorie"]);

    $totalQuantity = 0.0;
    foreach ($calculation["items"] as $it) {
        $totalQuantity += (float) ($it["quantity"] ?? 0);
    }

    echo json_encode([
        "status" => "success",
        "patient" => $patient,
        "filters" => [
            "identifier" => $patientIdentifier,
            "date" => $dateFilter
        ],
        "totals" => $calculation["totals"],
        "summary" => [
            "order_count" => count($calculation["items"]),
            "total_quantity" => $totalQuantity,
            "total_amount_all_items" => $calculation["totals"]["total"],
            "total_debt_due" => $calculation["totals"]["due"]
        ],
        "items" => $calculation["items"]
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Failed to calculate patient debt",
        "detail" => $e->getMessage()
    ]);
}
