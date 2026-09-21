<?php //include(__DIR__ . '/head.php'); 
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <title>Medical Services - Medisoft HCIS</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <script src="bootstrap/js/jquery.min.js"></script>
    <script src="bootstrap/js/bootstrap.min.js"></script>
    <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link href="dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
    <link href="dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="css/sidenav-home.css">
    <link rel="stylesheet" href="css/sidemenu.css">
    <link rel="stylesheet" href="css/dashboard.css">
<?php //include(__DIR__ . '/navbar.php'); ?>
<?php include(__DIR__ . '/lib/library.php'); ?>
<link rel="stylesheet" href="css/application.css">
<div class="modern-services-container">
    <div class="container-fluid">
        <div class="services-header text-center">
        <?php
			require __DIR__ . "/php/reports-header.php";
			createHeaderApp('home', 'Medical Services', 'Access into the medical services');
			?>
        </div>

        <div class="services-grid">
            <?php
            /**
             * ==========================
             * DATABASE CONNECTION (PDO)
             * ==========================
             */
            require_once __DIR__ . '/link2.php';

            $db  = new Database(); // Medisoft standard
            $pdo = $db->connect(); // PDO instance

            if (!$pdo) {
                die('Database connection failed');
            }

            /**
             * ==========================
             * HELPERS
             * ==========================
             */
            function extract_service_id(string $link): ?int
            {
                $query = parse_url($link, PHP_URL_QUERY);
                parse_str($query ?? '', $params);
                return isset($params['service']) ? (int)$params['service'] : null;
            }

            function get_waiting_patients_count(?int $serviceId): int
            {
                if (!$serviceId) {
                    return 0;
                }

                global $pdo;

                $sql = "SELECT COUNT(*) 
                    FROM clientts
                    WHERE service_id = :service_id
                    AND `date` = CURDATE()
                    AND token_end IS NULL
                ";

                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':service_id' => $serviceId
                ]);

                return (int) $stmt->fetchColumn();
            }

            function get_service_icon_class(string $title): string
            {
                $icons = [
                    'OPD ADULTS'       => 'user-doctor',
                    'OPHTHALMOLOGY'    => 'eye',
                    'CPN'              => 'baby',
                    'MATERNITY'        => 'person-pregnant',
                    'PCIME KIDS'       => 'child',
                    'ARV'              => 'pills',
                    'PF'               => 'heart',
                    'FAMILY PLANNING'  => 'venus',
                    'SURGERY'          => 'scalpel',
                    'DENTISTRY'        => 'tooth',
                    'NCDs'             => 'heartbeat',
                    'MENTAL HEALTH'    => 'brain',
                    'EMERGENCY'        => 'truck-medical',
                    'ULTRA-SOUND'      => 'wave-square',
                    'PHYSIOTHERAPY'    => 'dumbbell',
                    'INTER-TRANSFER'   => 'right-left',
                    'TRANSFERS'        => 'exchange-alt',
                    'HIE UPLOADS'      => 'cloud-upload-alt'
                ];

                return $icons[$title] ?? 'stethoscope';
            }

            function get_service_description(string $title): string
            {
                $descriptions = [
                    'OPD ADULTS'     => 'Outpatient services for adults',
                    'OPHTHALMOLOGY'  => 'Eye care and vision services',
                    'CPN'            => 'Prenatal care services',
                    'MATERNITY'      => 'Maternity and delivery care',
                    'PCIME KIDS'     => 'Pediatric care for children',
                    'ARV'            => 'Antiretroviral therapy',
                    'PF'             => 'Family planning services',
                    'FAMILY PLANNING' => 'FP consultations, worklists and stock',
                    'SURGERY'        => 'Surgical procedures',
                    'DENTISTRY'      => 'Dental care services',
                    'NCDs'           => 'Non-communicable diseases',
                    'MENTAL HEALTH'  => 'Mental health services',
                    'EMERGENCY'      => 'Emergency medical care',
                    'ULTRA-SOUND'    => 'Ultrasound imaging',
                    'PHYSIOTHERAPY'  => 'Physical therapy services',
                    'INTER-TRANSFER' => 'Internal patient transfers',
                    'TRANSFERS'      => 'View and analyze RHIE transfers',
                    'HIE UPLOADS'    => 'Track and manage RHIE transfer uploads'
                ];

                return $descriptions[$title] ?? 'Medical service';
            }

            function modern_service_card(string $title, string $icon, string $link, string $description = ''): void
            {
                if (!$title || $link === '#') {
                    return;
                }

                $serviceId    = extract_service_id($link);
                $waitingCount = get_waiting_patients_count($serviceId);

                echo '<a href="' . htmlspecialchars($link) . '" class="modern-service-card">';
                echo '  <div class="service-icon">';
                echo '      <i class="fas fa-' . get_service_icon_class($title) . '"></i>';

                if ($waitingCount > 0) {
                    echo '<span class="notification-badge">' . $waitingCount . '</span>';
                }

                echo '  </div>';
                echo '  <div class="service-title">' . htmlspecialchars($title) . '</div>';
                echo '  <div class="service-description">' .
                        htmlspecialchars($description ?: get_service_description($title)) .
                     '</div>';
                echo '</a>';
            }

            /**
             * ==========================
             * SERVICE CARDS
             * ==========================
             */
            modern_service_card('OPD ADULTS', 'img/opdd.png', 'vitals/triage-consult.php?service=1');
            modern_service_card('OPHTHALMOLOGY', 'img/eyes.jpg', 'vitals/triage-consult.php?service=3');
            modern_service_card('CPN', 'img/cpn.jpg', 'vitals/triage-consult.php?service=2');
            modern_service_card('MATERNITY', 'img/maternity.jpg', 'vitals/triage-consult.php?service=5');
            modern_service_card('PCIME KIDS', 'img/opdd.png', 'vitals/triage-consult.php?service=7');
            modern_service_card('ARV', 'img/arv.jpg', 'vitals/triage-consult.php?service=6');
            // PF triage card hidden 2026-09-05 — the FAMILY PLANNING tile below is the entry point.
            // modern_service_card('PF', 'img/pf.png', 'vitals/triage-consult.php?service=4');
            modern_service_card('FAMILY PLANNING', 'img/fp.png', 'fp/index.html');
            modern_service_card('SURGERY', 'img/surgery.jpg', 'vitals/triage-consult.php?service=8');
            modern_service_card('DENTISTRY', 'img/dent.png', 'vitals/triage-consult.php?service=9');
            modern_service_card('NCDs', 'img/ncds.png', 'vitals/triage-consult.php?service=10');
            modern_service_card('MENTAL HEALTH', 'img/mh.jpg', 'vitals/triage-consult.php?service=11');
            modern_service_card('EMERGENCY', 'img/emergency.jpg', 'vitals/triage-consult.php?service=13');
            modern_service_card('ULTRA-SOUND', 'img/ultra.jpg', 'vitals/triage-consult.php?service=14');
            modern_service_card('PHYSIOTHERAPY', 'img/physiot.png', 'vitals/triage-consult.php?service=15');
            modern_service_card('INTER-TRANSFER', 'img/it.png', 'vitals/triage-consult.php?service=18');
            modern_service_card('TRANSFERS', 'img/it.png', 'transfert/transfers_dashboard.php', 'View and analyze RHIE transfers');
            modern_service_card('HIE UPLOADS', 'img/it.png', 'rhie-local/upload-manager.php', 'Track and manage RHIE transfer uploads');
            ?>
        </div>
    </div>
</div>


<?php include(__DIR__ . '/foot.php'); ?>