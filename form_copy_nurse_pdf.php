<?php

ob_start();


error_reporting(E_ALL);
ini_set('display_errors', 0); // Set to 0 in production

session_start();

// Include database connection
require_once __DIR__ . '/link2.php';
require_once __DIR__ . '/vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

class MusaPDFController {
    private $model;
    
    public function __construct($db) {
        $this->model = new MusaDataModel($db);
    }
    
    public function generatePDF() {
        try {
            // Validate input
            $clientId = $_GET['client_id'] ?? null;
            $date = $_GET['date'] ?? null;
            
            if (!$clientId || !$date) {
                throw new Exception("Missing required parameters: client_id and date");
            }
            
            // Validate date format
            if (!$this->isValidDate($date)) {
                throw new Exception("Invalid date format. Use YYYY-MM-DD");
            }
            
            // Fetch all data
            $data = $this->model->getAllMusaData($clientId, $date);
            
            if (!$data['patient']) {
                throw new Exception("Patient not found");
            }
            
            // Generate PDF
            $pdfGenerator = new MusaPDFGenerator();
            $pdfGenerator->generate($data, $clientId, $date);
            
        } catch (Exception $e) {
            // Clear any output
            ob_end_clean();
            
            // Return error as JSON in development, or redirect in production
            header('Content-Type: application/json');
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
            exit;
        }
    }
    
    private function isValidDate($date) {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
}

class MusaDataModel {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db->connect();
    }
    
    public function getAllMusaData($clientId, $date) {
        return [
            'patient' => $this->getPatientInfo($clientId),
            'address' => $this->getAddressInfo(),
            'orders' => $this->getOrderInfo($clientId, $date),
            'diagnoses' => $this->getDiagnoses($clientId, $date),
            'diagnoses_secondary' => $this->getSecondaryDiagnoses($clientId, $date),
            'consultation' => $this->getConsultation($clientId, $date),
            'laboratory' => $this->getLaboratory($clientId, $date),
            'hospitalization' => $this->getHospitalization($clientId, $date),
            'procedures' => $this->getProcedures($clientId, $date),
            'medicines' => $this->getMedicines($clientId, $date),
            'ambulance' => $this->getAmbulance($clientId, $date),
            'referral' => $this->getReferral($clientId, $date),
            'signature' => $this->getSignature($clientId, $date),
            'nurse_info' => $this->getNurseInfo($clientId, $date),
            'receptionist' => $this->getReceptionist($clientId, $date)
        ];
    }
    
    private function getPatientInfo($clientId) {
        $stmt = $this->conn->prepare("
            SELECT p.patient_id, p.insurance_code, i.insurance, ip.categorie, 
                   p.famille, p.chef, p.beneficiary, p.serie, p.adherent, 
                   p.sex, p.department_aff, p.age, p.prisoner, p.tel
            FROM patients p
            LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
            LEFT JOIN insurances i ON ip.insu_id = i.id
            WHERE p.patient_id = ?
        ");
        $stmt->execute([$clientId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function getAddressInfo() {
        $stmt = $this->conn->prepare("SELECT * FROM address LIMIT 1");
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function getOrderInfo($clientId, $date) {
        $stmt = $this->conn->prepare("
            SELECT date, voucher_rssb, service, cases
            FROM orders 
            WHERE client_id = ? AND date = ? AND deleted = 0
            ORDER BY time ASC 
            LIMIT 1
        ");
        $stmt->execute([$clientId, $date]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function getDiagnoses($clientId, $date) {
        $stmt = $this->conn->prepare("
            SELECT dc.user AS nurse, d.english
            FROM diag_client dc
            INNER JOIN diags d ON dc.diag_id = d.id
            WHERE dc.client_id = ? AND dc.date = ? AND dc.deleted = 0
        ");
        $stmt->execute([$clientId, $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function getSecondaryDiagnoses($clientId, $date) {
        $stmt = $this->conn->prepare("
            SELECT dc.user AS nurse, d.diagnostic
            FROM diag_client_s dc
            INNER JOIN diagnostic d ON dc.diag_id = d.id
            WHERE dc.client_id = ? AND dc.date = ?
        ");
        $stmt->execute([$clientId, $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function getConsultation($clientId, $date) {
        $stmt = $this->conn->prepare("
            SELECT o.user, o.unityp, o.quantity, a.act, o.service
            FROM orders o
            INNER JOIN acts a ON o.item = a.act_id
            WHERE o.client_id = ? AND o.type = 'consultation' 
                  AND o.date = ? AND o.deleted = 0
        ");
        $stmt->execute([$clientId, $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function getLaboratory($clientId, $date) {
        $stmt = $this->conn->prepare("
            SELECT o.unityp, o.quantity, o.item, a.act_id, o.insured, a.act
            FROM orders o
            INNER JOIN acts a ON o.item = a.act_id
            WHERE o.client_id = ? AND o.type = 'laboratoire' 
                  AND o.date = ? AND o.deleted = 0
        ");
        $stmt->execute([$clientId, $date]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get lab results for each test
        foreach ($results as &$lab) {
            $stmt2 = $this->conn->prepare("
                SELECT pos_neg_result, comment
                FROM lab_results
                WHERE exam_id = ? AND client_id = ? AND date = ?
            ");
            $stmt2->execute([$lab['item'], $clientId, $date]);
            $lab['result'] = $stmt2->fetch(PDO::FETCH_ASSOC);
        }
        
        return $results;
    }
    
    private function getHospitalization($clientId, $date) {
        $stmt = $this->conn->prepare("
            SELECT o.unityp, o.quantity, a.act, o.insured, 
                   h.entry_date, h.exit_date
            FROM orders o
            JOIN acts a ON o.item = a.act_id
            JOIN hospitals h ON o.client_id = h.client_id AND o.order_id = h.order_id
            WHERE o.client_id = ? AND o.type = 'hospitalisation' 
                  AND o.date = ? AND o.deleted = 0
        ");
        $stmt->execute([$clientId, $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function getProcedures($clientId, $date) {
        $stmt = $this->conn->prepare("
            SELECT o.item, o.type, o.unityp, o.quantity, o.insured
            FROM orders o
            WHERE o.client_id = ? 
                  AND (o.type = 'consommable' OR o.type = 'soins')
                  AND o.date = ? AND o.deleted = 0
        ");
        $stmt->execute([$clientId, $date]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get item names
        foreach ($results as &$proc) {
            if ($proc['type'] == 'soins') {
                $stmt2 = $this->conn->prepare("SELECT act FROM acts WHERE act_id = ?");
                $stmt2->execute([$proc['item']]);
                $proc['name'] = $stmt2->fetchColumn();
            } else {
                $stmt2 = $this->conn->prepare("SELECT name_consommable FROM consommables WHERE id = ?");
                $stmt2->execute([$proc['item']]);
                $proc['name'] = $stmt2->fetchColumn();
            }
        }
        
        return $results;
    }
    
    private function getMedicines($clientId, $date) {
        $stmt = $this->conn->prepare("
            SELECT o.order_id, o.unityp, o.quantity, p.description, o.insured
            FROM orders o
            JOIN products p ON o.item = p.prod_id
            WHERE o.client_id = ? AND o.type = 'med' 
                  AND o.date = ? AND o.insured = 1 AND o.deleted = 0
        ");
        $stmt->execute([$clientId, $date]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get posologie for each medicine
        foreach ($results as &$med) {
            $stmt2 = $this->conn->prepare("
                SELECT posologie 
                FROM posologies 
                WHERE order_id = ? AND deleted = 0 
                LIMIT 1
            ");
            $stmt2->execute([$med['order_id']]);
            $med['posologie'] = $stmt2->fetchColumn() ?: '';
        }
        
        return $results;
    }
    
    private function getAmbulance($clientId, $date) {
        $stmt = $this->conn->prepare("
            SELECT o.unityp, o.quantity, a.act, o.insured
            FROM orders o
            JOIN acts a ON o.item = a.act_id
            WHERE o.client_id = ? AND o.type = 'ambulance' 
                  AND o.date = ? AND o.deleted = 0
        ");
        $stmt->execute([$clientId, $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function getReferral($clientId, $date) {
        $stmt = $this->conn->prepare("
            SELECT ref
            FROM diag_client
            WHERE client_id = ? AND date = ? 
                  AND ref <> '' AND LOWER(TRIM(ref)) <> 'none' 
                  AND deleted = 0
        ");
        $stmt->execute([$clientId, $date]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    private function getSignature($clientId, $date) {
        $stmt = $this->conn->prepare("
            SELECT signature
            FROM signatures
            WHERE client_id = ? AND date = ?
        ");
        $stmt->execute([$clientId, $date]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function getNurseInfo($clientId, $date) {
        $stmt = $this->conn->prepare("
            SELECT DISTINCT user
            FROM diag_client
            WHERE client_id = ? AND date = ? AND deleted = 0
        ");
        $stmt->execute([$clientId, $date]);
        $nurses = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Get signature of the last nurse
        $nurseSignature = null;
        if (!empty($nurses)) {
            $lastNurse = end($nurses);
            $stmt2 = $this->conn->prepare("
                SELECT fullname, signature
                FROM users
                WHERE fullname = ?
            ");
            $stmt2->execute([$lastNurse]);
            $nurseSignature = $stmt2->fetch(PDO::FETCH_ASSOC);
        }
        
        return [
            'nurses' => $nurses,
            'signature' => $nurseSignature
        ];
    }
    
    private function getReceptionist($clientId, $date) {
        $stmt = $this->conn->prepare("
            SELECT u.fullname
            FROM orders o
            JOIN users u ON o.user = u.id
            WHERE o.client_id = ? AND o.date = ? 
                  AND o.insured = 0 
            LIMIT 1
        ");
        $stmt->execute([$clientId, $date]);
        return $stmt->fetchColumn();
    }
    
    public function getTicketModerateur($clientId, $date) {
        $stmt = $this->conn->prepare("
            SELECT unityp
            FROM orders
            WHERE client_id = ? AND type = 'TM' 
                  AND date = ? AND deleted = 0
        ");
        $stmt->execute([$clientId, $date]);
        return $stmt->fetchColumn() ?: 0;
    }
    
    public function countInsuredOrders($clientId, $date) {
        $stmt = $this->conn->prepare("
            SELECT COUNT(*) 
            FROM orders 
            WHERE client_id = ? AND insured = 1 
                  AND date = ? AND deleted = 0
        ");
        $stmt->execute([$clientId, $date]);
        return $stmt->fetchColumn();
    }
}

// ============================================================================
// PDF GENERATOR: Template and Generation
// ============================================================================

class MusaPDFGenerator {
    
    public function generate($data, $clientId, $date) {
        $html = $this->buildHTML($data, $clientId, $date);
        
        // Create font cache directory if it doesn't exist
        $fontCacheDir = __DIR__ . '/storage/fonts';
        if (!file_exists($fontCacheDir)) {
            @mkdir($fontCacheDir, 0755, true);
        }
        
        // Configure Dompdf with all settings in one place
        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isFontSubsettingEnabled', false);
        $options->set('defaultFont', 'helvetica');
        
        // Set font directories
        $options->set('fontDir', $fontCacheDir);
        $options->set('fontCache', $fontCacheDir);
        $options->set('tempDir', sys_get_temp_dir());
        $options->set('chroot', __DIR__);
        
        // Enable debugging in development
        $options->set('debugPng', false);
        $options->set('debugKeepTemp', false);
        $options->set('debugCss', false);
        $options->set('debugLayout', false);
        $options->set('debugLayoutLines', false);
        $options->set('debugLayoutBlocks', false);
        $options->set('debugLayoutInline', false);
        $options->set('debugLayoutPaddingBox', false);
        
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        
        // Stream PDF
        $filename = "fiche_musa_{$clientId}_{$date}.pdf";
        $dompdf->stream($filename, ['Attachment' => false]);
        exit;
    }
    
    private function buildHTML($data, $clientId, $date) {
        $p = $data['patient'];
        $addr = $data['address'];
        $order = $data['orders'];
        
        // Calculate totals
        $totals = $this->calculateTotals($data);
        
        // Determine font size based on order count
        $orderCount = count($data['medicines']) + count($data['laboratory']) + 
                      count($data['procedures']) + count($data['hospitalization']);
        
        $fontSize = '10px';
        if ($orderCount >= 20 && $orderCount <= 23) $fontSize = '8.5px';
        elseif ($orderCount >= 24 && $orderCount <= 28) $fontSize = '7.5px';
        elseif ($orderCount >= 29) $fontSize = '7px';
        
        ob_start();
        ?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        @page { size: A4; margin: 25mm 20mm; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: <?php echo $fontSize; ?>; color: #000; }
        table { border-collapse: collapse; width: 100%; }
        th, td { padding: 4px; text-align: left; }
        .border { border: 1px solid #000; }
        .border-2 { border: 2px solid #000; }
        .bg-gray { background-color: #CCC; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .checkbox { width: 20px; height: 15px; border: 1px solid #000; display: inline-block; text-align: center; }
        .checked { font-weight: bold; }
    </style>
</head>
<body>
    <!-- HEADER -->
    <table style="margin-bottom: 10px;">
        <tr>
            <th colspan="8">RWANDA SOCIAL SECURITY BOARD (RSSB)</th>
        </tr>
        <tr>
            <th colspan="8">Community Based Health Insurance (CBHI)</th>
        </tr>
        <tr>
            <th colspan="2">Tel: 4044</th>
            <th colspan="6"></th>
        </tr>
        <tr>
            <th colspan="8">
                HEALTH CARE INVOICE/FACTURE POUR SOINS DE SANTE 
                Nº<u style="color:#07B029; font-size:20px;"><b><?php echo htmlspecialchars($order['voucher_rssb'] ?? 'N/A'); ?></b></u>
                <i style="color:blue;"> CODE:<?php echo htmlspecialchars($clientId); ?></i>
            </th>
        </tr>
    </table>

    <!-- I. HEALTH FACILITY INFORMATION -->
    <table class="border-2" style="margin-bottom: 10px;">
        <tr class="bg-gray">
            <th colspan="12">I. HEALTH FACILITY INFORMATION/INFORMATION SUR LA FORMATION</th>
        </tr>
        <tr>
            <th colspan="5">Health facility name: </th>
            <th colspan="5"><?php echo strtoupper(htmlspecialchars($addr['hc'] ?? '')); ?> HC</th>
            <th colspan="2"></th>
        </tr>
        <tr>
            <th colspan="3">District name: <?php echo strtoupper(htmlspecialchars($addr['district'] ?? '')); ?></th>
            <th colspan="5"></th>
            <th colspan="2">ID Number:</th>
            <th colspan="2">Receptionist: <?php echo htmlspecialchars($data['receptionist'] ?? ''); ?></th>
        </tr>
        <tr>
            <th colspan="5">Type of health facility:</th>
            <th>HC/CS</th>
            <th><span class="checkbox checked">✓</span></th>
            <th>HP/PS</th>
            <th><span class="checkbox"></span></th>
            <th colspan="3"></th>
        </tr>
    </table>

    <!-- II. PATIENT INFORMATION -->
    <table class="border-2" style="margin-bottom: 10px;">
        <tr class="bg-gray">
            <th colspan="8">II. PATIENT INFORMATION/INFORMATION SUR LE PATIENT</th>
        </tr>
        <tr>
            <th colspan="3">Name Head of Household: <u><b><?php echo strtoupper(htmlspecialchars($p['chef'] ?? '')); ?></b></u></th>
            <th>ID Number:</th>
            <th colspan="4"><?php echo htmlspecialchars($p['insurance_code'] ?? ''); ?></th>
        </tr>
        <tr>
            <th colspan="3"></th>
            <th colspan="2">Application Number:</th>
            <th colspan="3"></th>
        </tr>
        <tr>
            <th colspan="3">Beneficiary name: <b><u><?php echo strtoupper(htmlspecialchars($p['beneficiary'] ?? '')); ?></u></b></th>
            <th>ID Number:</th>
            <th colspan="4"><?php echo htmlspecialchars($p['famille'] ?? ''); ?></th>
        </tr>
        <tr>
            <th>Catchment area: Z</th>
            <th><span class="checkbox <?php echo ($p['department_aff'] == 'Z') ? 'checked' : ''; ?>"><?php echo ($p['department_aff'] == 'Z') ? '✓' : ''; ?></span></th>
            <th>HZ</th>
            <th><span class="checkbox <?php echo ($p['department_aff'] == 'HZ') ? 'checked' : ''; ?>"><?php echo ($p['department_aff'] == 'HZ') ? '✓' : ''; ?></span></th>
            <th>HD</th>
            <th><span class="checkbox <?php echo ($p['department_aff'] == 'HD') ? 'checked' : ''; ?>"><?php echo ($p['department_aff'] == 'HD') ? '✓' : ''; ?></span></th>
            <th colspan="2">Telephone: <?php echo htmlspecialchars($p['tel'] ?? ''); ?></th>
        </tr>
        <tr>
            <th>Sex:</th>
            <th>Female</th>
            <th><span class="checkbox <?php echo ($p['sex'] == 2) ? 'checked' : ''; ?>"><?php echo ($p['sex'] == 2) ? '✓' : ''; ?></span></th>
            <th>Male</th>
            <th><span class="checkbox <?php echo ($p['sex'] == 1) ? 'checked' : ''; ?>"><?php echo ($p['sex'] == 1) ? '✓' : ''; ?></span></th>
            <th colspan="2">Ubudehe category:</th>
            <th><?php echo htmlspecialchars($p['categorie'] ?? ''); ?></th>
        </tr>
        <tr>
            <th colspan="3">Age: <b><?php echo htmlspecialchars($p['age'] ?? ''); ?></b></th>
            <th>Prisoner:</th>
            <th>Yes</th>
            <th><span class="checkbox <?php echo ($p['prisoner'] == 'Oui') ? 'checked' : ''; ?>"><?php echo ($p['prisoner'] == 'Oui') ? '✓' : ''; ?></span></th>
            <th>No</th>
            <th><span class="checkbox <?php echo ($p['prisoner'] != 'Oui') ? 'checked' : ''; ?>"><?php echo ($p['prisoner'] != 'Oui') ? '✓' : ''; ?></span></th>
        </tr>
    </table>

    <!-- III. DETAILS OF MEDICAL CARE -->
    <table class="border-2" style="margin-bottom: 10px;">
        <tr class="bg-gray">
            <th colspan="8">III. DETAILS OF MEDICAL CARE RECEIVED/DETAILS DES SOINS RECUS</th>
        </tr>
        <tr>
            <th colspan="2">Type of medical visit:</th>
            <th>Outpatient</th>
            <th><span class="checkbox <?php echo empty($data['hospitalization']) ? 'checked' : ''; ?>"><?php echo empty($data['hospitalization']) ? '✓' : ''; ?></span></th>
            <th>Inpatient</th>
            <th><span class="checkbox <?php echo !empty($data['hospitalization']) ? 'checked' : ''; ?>"><?php echo !empty($data['hospitalization']) ? '✓' : ''; ?></span></th>
            <th colspan="2"></th>
        </tr>
        <tr>
            <th>Disease episode:</th>
            <th>New case</th>
            <th><span class="checkbox <?php echo ($order['cases'] == 0) ? 'checked' : ''; ?>"><?php echo ($order['cases'] == 0) ? '✓' : ''; ?></span></th>
            <th>Old case</th>
            <th><span class="checkbox <?php echo ($order['cases'] == 1) ? 'checked' : ''; ?>"><?php echo ($order['cases'] == 1) ? '✓' : ''; ?></span></th>
            <th colspan="3"></th>
        </tr>
    </table>

    <!-- DIAGNOSIS AND SERVICES -->
    <div class="border" style="min-height: 437px; padding: 5px; margin-bottom: 10px;">
        <div class="bg-gray"><strong>DIAGNOSIS/DIAGNOSTIC</strong></div>
        
        <?php if (!empty($data['diagnoses'])): ?>
            <b><i>First</i></b>
            <?php foreach ($data['diagnoses'] as $diag): ?>
                <i><b>- <span style="color:blue;"><?php echo htmlspecialchars($diag['english']); ?></span></b></i>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <?php if (!empty($data['diagnoses_secondary'])): ?>
            <br><b><i>Second</i></b>
            <?php foreach ($data['diagnoses_secondary'] as $diag): ?>
                <i><b>- <span style="color:blue;"><?php echo htmlspecialchars($diag['diagnostic']); ?></span></b></i>
            <?php endforeach; ?>
        <?php endif; ?>

        <table class="border" style="margin-top: 10px;">
            <tr>
                <th colspan="2">Description</th>
                <th>Quantity/Days</th>
                <th>Unit cost</th>
                <th>Total cost</th>
            </tr>

            <!-- CONSULTATION -->
            <tr>
                <th>Consultation</th>
                <th>
                    <?php foreach ($data['consultation'] as $cons): ?>
                        <b><?php echo htmlspecialchars($cons['act']); ?></b><br>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['consultation'] as $cons): ?>
                        <?php echo htmlspecialchars($cons['quantity']); ?><br>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['consultation'] as $cons): ?>
                        <?php echo htmlspecialchars($cons['unityp']); ?> Frw<br>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php 
                    $consTotal = 0;
                    foreach ($data['consultation'] as $cons): 
                        $total = $cons['unityp'] * $cons['quantity'];
                        $consTotal += $total;
                        echo $total . ' Frw<br>';
                    endforeach; 
                    ?>
                    <hr style="border-top: 1px solid #000;">
                    <b><?php echo $consTotal; ?> Frw</b>
                </th>
            </tr>

            <!-- LABORATORY -->
            <tr>
                <th>Laboratory tests</th>
                <th>
                    <?php 
                    $i = 0;
                    foreach ($data['laboratory'] as $lab): 
                        $i++;
                        echo '<b>' . $i . '- ' . htmlspecialchars($lab['act']) . '</b>';
                        
                        if ($lab['result']) {
                            $result = $lab['result'];
                            if ($result['pos_neg_result'] == 1) echo ' <b>(<span style="color:red;">Positive</span>)</b>';
                            elseif ($result['pos_neg_result'] == 3) echo ' <b>(<span style="color:green;">Negative</span>)</b>';
                            elseif ($result['pos_neg_result'] == 4) echo ' <b>(<span style="color:red;">Not Done</span>)</b>';
                            elseif ($result['pos_neg_result'] == 2) echo ' <b>(<span style="color:blue;">' . htmlspecialchars($result['comment']) . '</span>)</b>';
                        }
                        echo '<br>';
                    endforeach; 
                    ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['laboratory'] as $lab): ?>
                        <?php echo htmlspecialchars($lab['quantity']); ?><br>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['laboratory'] as $lab): ?>
                        <?php echo ($lab['result']) ? htmlspecialchars($lab['unityp']) . ' Frw' : '0 Frw'; ?><br>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php 
                    $labTotal = 0;
                    foreach ($data['laboratory'] as $lab): 
                        if ($lab['result']) {
                            $total = $lab['unityp'] * $lab['quantity'];
                            $labTotal += $total;
                            echo $total . ' Frw<br>';
                        } else {
                            echo '0 Frw<br>';
                        }
                    endforeach; 
                    ?>
                    <hr style="border-top: 1px solid #000;">
                    <b><?php echo $labTotal; ?> Frw</b>
                </th>
            </tr>

            <!-- HOSPITALIZATION -->
            <?php if (!empty($data['hospitalization'])): ?>
            <tr>
                <th>
                    Hospitalization<br>
                    From: <?php echo $data['hospitalization'][0]['entry_date'] ?? '...........'; ?><br>
                    To: <?php echo $data['hospitalization'][0]['exit_date'] ?? '...........'; ?>
                </th>
                <th>
                    <?php 
                    $i = 0;
                    foreach ($data['hospitalization'] as $hosp): 
                        if ($hosp['insured'] == 1) {
                            $i++;
                            echo '<b>' . $i . '- ' . htmlspecialchars($hosp['act']) . '</b><br>';
                        }
                    endforeach; 
                    ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['hospitalization'] as $hosp): ?>
                        <?php if ($hosp['insured'] == 1) echo htmlspecialchars($hosp['quantity']) . '<br>'; ?>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['hospitalization'] as $hosp): ?>
                        <?php if ($hosp['insured'] == 1) echo htmlspecialchars($hosp['unityp']) . ' Frw<br>'; ?>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php 
                    $hospTotal = 0;
                    foreach ($data['hospitalization'] as $hosp): 
                        if ($hosp['insured'] == 1) {
                            $total = $hosp['unityp'] * $hosp['quantity'];
                            $hospTotal += $total;
                            echo $total . ' Frw<br>';
                        }
                    endforeach; 
                    ?>
                    <hr style="border-top: 1px solid #000;">
                    <b><?php echo $hospTotal; ?> Frw</b>
                </th>
            </tr>
            <?php endif; ?>

            <!-- PROCEDURES -->
            <tr>
                <th>Medical procedures & consumables</th>
                <th>
                    <?php 
                    $i = 0;
                    foreach ($data['procedures'] as $proc): 
                        if ($proc['insured'] == 1) {
                            $i++;
                            echo '<b>' . $i . '- ' . htmlspecialchars($proc['name']) . '</b><br>';
                        }
                    endforeach; 
                    ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['procedures'] as $proc): ?>
                        <?php if ($proc['insured'] == 1) echo htmlspecialchars($proc['quantity']) . '<br>'; ?>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['procedures'] as $proc): ?>
                        <?php if ($proc['insured'] == 1) echo htmlspecialchars($proc['unityp']) . ' Frw<br>'; ?>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php 
                    $procTotal = 0;
                    foreach ($data['procedures'] as $proc): 
                        if ($proc['insured'] == 1) {
                            $total = $proc['unityp'] * $proc['quantity'];
                            $procTotal += $total;
                            echo $total . ' Frw<br>';
                        }
                    endforeach; 
                    ?>
                    <hr style="border-top: 1px solid #000;">
                    <b><?php echo $procTotal; ?> Frw</b>
                </th>
            </tr>

            <!-- MEDICINES -->
            <tr>
                <th>Medicines</th>
                <th>
                    <?php 
                    $i = 0;
                    foreach ($data['medicines'] as $med): 
                        $i++;
                        echo '<b>' . $i . '- ' . htmlspecialchars($med['description']) . '</b>';
                        echo '<b>(<span style="color:green;">' . htmlspecialchars($med['posologie']) . '</span>)</b><br>';
                    endforeach; 
                    ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['medicines'] as $med): ?>
                        <?php echo htmlspecialchars($med['quantity']); ?><br>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['medicines'] as $med): ?>
                        <?php echo htmlspecialchars($med['unityp']); ?> Frw<br>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php 
                    $medTotal = 0;
                    foreach ($data['medicines'] as $med): 
                        $total = $med['unityp'] * $med['quantity'];
                        $medTotal += $total;
                        echo $total . ' Frw<br>';
                    endforeach; 
                    ?>
                    <hr style="border-top: 1px solid #000;">
                    <b><?php echo $medTotal; ?> Frw</b>
                </th>
            </tr>

            <!-- AMBULANCE -->
            <?php if (!empty($data['ambulance'])): ?>
            <tr>
                <th>Ambulance</th>
                <th>
                    <?php 
                    $i = 0;
                    foreach ($data['ambulance'] as $amb): 
                        if ($amb['insured'] == 1) {
                            $i++;
                            echo '<b>' . $i . '- ' . htmlspecialchars($amb['act']) . '</b><br>';
                        }
                    endforeach; 
                    ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['ambulance'] as $amb): ?>
                        <?php if ($amb['insured'] == 1) echo htmlspecialchars($amb['quantity']) . ' KM<br>'; ?>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php foreach ($data['ambulance'] as $amb): ?>
                        <?php if ($amb['insured'] == 1) echo htmlspecialchars($amb['unityp']) . ' Frw<br>'; ?>
                    <?php endforeach; ?>
                </th>
                <th class="text-center">
                    <?php 
                    $ambTotal = 0;
                    foreach ($data['ambulance'] as $amb): 
                        if ($amb['insured'] == 1) {
                            $total = $amb['unityp'] * $amb['quantity'];
                            $ambTotal += $total;
                            echo $total . ' Frw';
                        }
                    endforeach; 
                    ?>
                </th>
            </tr>
            <?php endif; ?>

            <!-- REFERRAL -->
            <tr>
                <th>Other/Autre</th>
                <th colspan="4">
                    <?php foreach ($data['referral'] as $ref): ?>
                        <i>- <?php echo htmlspecialchars($ref); ?></i><br>
                    <?php endforeach; ?>
                </th>
            </tr>

            <!-- TOTALS -->
            <tr>
                <th colspan="4">Total amount billed (100%)</th>
                <th class="text-center"><b><?php echo $totals['grand_total']; ?> Rwf</b></th>
            </tr>
            <tr>
                <th colspan="4">Patient contribution (Ticket modérateur)</th>
                <th class="text-center"><b><?php echo $totals['ticket_moderateur']; ?> Rwf</b></th>
            </tr>
            <tr>
                <th colspan="4">Amount to be paid by RSSB-CBHI</th>
                <th class="text-center"><b><?php echo $totals['rssb_amount']; ?> Rwf</b></th>
            </tr>
        </table>
    </div>

    <table style="margin-top: 20px;">
        <tr>
            <th colspan="4">
                Beneficiary name & signature: <u><b><?php echo strtoupper(htmlspecialchars($p['beneficiary'] ?? '')); ?></b></u>
                <?php if ($data['signature']): ?>
                    <span style="color:blue;">Signed</span>
                    <img src="<?php echo htmlspecialchars($data['signature']['signature']); ?>" style="width:120px; height:45px;">
                <?php else: ?>
                    <span style="color:red;">No Signature</span>
                <?php endif; ?>
            </th>
        </tr>
        <tr>
            <th colspan="2">
                Treated By: <u><b><?php echo strtoupper(implode(', ', $data['nurse_info']['nurses'])); ?></b></u>
            </th>
            <th colspan="2">
                <?php if ($data['nurse_info']['signature']): 
                    preg_match('/=(.*?)(&|$)/', $data['nurse_info']['signature']['signature'], $matches);
                    $imageSrc = $matches[1] ?? '';
                    if ($imageSrc):
                ?>
                    <img src="<?php echo htmlspecialchars($imageSrc); ?>" style="width:120px; height:49px;">
                <?php endif; endif; ?>
            </th>
        </tr>
        <tr>
            <th colspan="2">Health facility stamp</th>
            <th colspan="2">Approval of CBHI Verification agent / CBHI stamp</th>
        </tr>
    </table>

    <p style="margin-top: 20px; text-align: center;">Date: <u><b><?php echo date('d/m/Y', strtotime($date)); ?></b></u></p>
</body>
</html>
        <?php
        return ob_get_clean();
    }
    
    private function calculateTotals($data) {
        $cons = 0;
        foreach ($data['consultation'] as $c) {
            $cons += $c['unityp'] * $c['quantity'];
        }
        
        $lab = 0;
        foreach ($data['laboratory'] as $l) {
            if ($l['result']) $lab += $l['unityp'] * $l['quantity'];
        }
        
        $hosp = 0;
        foreach ($data['hospitalization'] as $h) {
            if ($h['insured'] == 1) $hosp += $h['unityp'] * $h['quantity'];
        }
        
        $proc = 0;
        foreach ($data['procedures'] as $p) {
            if ($p['insured'] == 1) $proc += $p['unityp'] * $p['quantity'];
        }
        
        $med = 0;
        foreach ($data['medicines'] as $m) {
            $med += $m['unityp'] * $m['quantity'];
        }
        
        $amb = 0;
        foreach ($data['ambulance'] as $a) {
            if ($a['insured'] == 1) $amb += $a['unityp'] * $a['quantity'];
        }
        
        $grandTotal = $cons + $lab + $hosp + $proc + $med + $amb;
     
        $percentage = $_SESSION['percentage'] ?? 0;
        if ($percentage == 1) {
            $tm = $grandTotal * 0.1;
        } else {
          
            $database = new Database();
            $model = new MusaDataModel($database);
            $tm = $model->getTicketModerateur($data['patient']['patient_id'], $data['orders']['date']);
        }
        
        return [
            'consultation' => $cons,
            'laboratory' => $lab,
            'hospitalization' => $hosp,
            'procedures' => $proc,
            'medicines' => $med,
            'ambulance' => $amb,
            'grand_total' => $grandTotal,
            'ticket_moderateur' => $tm,
            'rssb_amount' => $grandTotal - $tm
        ];
    }
}


$database = new Database();

$controller = new MusaPDFController($database);

$controller->generatePDF();
?>