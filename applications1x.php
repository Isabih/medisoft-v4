<?php //include(__DIR__ . '/head.php'); 
error_reporting(E_ALL);
ini_set('display_errors', 1);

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

<style>
    body {
        margin: 0;
        padding: 0;
        background-image: url("img/31.jpg");
        background-size: cover;
        background-attachment: fixed;
        font-family: "Arial", sans-serif;
    }
    .modern-services-container {
        background: white;
        min-height: 100vh;
        padding: 25px;
        margin-left: 25px;
        margin-right: 25px;
        border-radius: 2px;
    }

    .services-header {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border-radius: 20px;
        padding: 2rem;
        margin-bottom: 2rem;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    }

    .services-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .modern-service-card {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border-radius: 16px;
        padding: 1.5rem;
        text-decoration: none;
        color: inherit;
        transition: all 0.3s ease;
        border: 1px solid rgba(255, 255, 255, 0.2);
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
        position: relative;
        overflow: hidden;
    }

    .modern-service-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.15);
        text-decoration: none;
        color: inherit;
    }

    .modern-service-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #4CAF50, #2196F3);
    }

    .service-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: linear-gradient(135deg, #4CAF50, #2196F3);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 1rem;
        color: white;
        font-size: 1.5rem;
        position: relative;
    }

    .notification-badge {
        position: absolute;
        top: -8px;
        right: -8px;
        background: #ff4757;
        color: white;
        border-radius: 50%;
        width: 24px;
        height: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.75rem;
        font-weight: bold;
        box-shadow: 0 2px 8px rgba(255, 71, 87, 0.3);
        animation: pulse 2s infinite;
    }

    @keyframes pulse {
        0% {
            transform: scale(1);
        }

        50% {
            transform: scale(1.1);
        }

        100% {
            transform: scale(1);
        }
    }

    .service-title {
        font-size: 1.1rem;
        font-weight: 600;
        color: #2d3748;
        margin-bottom: 0.5rem;
    }

    .service-description {
        font-size: 0.9rem;
        color: #718096;
        line-height: 1.4;
    }

    @media (max-width: 768px) {
        .services-grid {
            grid-template-columns: 1fr;
        }

        .modern-services-container {
            padding: 25px 15px;
        }
    }

    @media (min-width: 769px) and (max-width: 1024px) {
        .services-grid {
            grid-template-columns: repeat(4, 1fr);
        }
    }
</style>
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

            $db  = new Database();          // Medisoft standard
            $pdo = $db->connect();    // PDO instance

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

                $sql = "
                    SELECT COUNT(*) 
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
                    'SURGERY'          => 'scalpel',
                    'DENTISTRY'        => 'tooth',
                    'NCDs'             => 'heartbeat',
                    'MENTAL HEALTH'    => 'brain',
                    'EMERGENCY'        => 'truck-medical',
                    'ULTRA-SOUND'      => 'wave-square',
                    'PHYSIOTHERAPY'    => 'dumbbell',
                    'INTER-TRANSFER'   => 'right-left'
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
                    'SURGERY'        => 'Surgical procedures',
                    'DENTISTRY'      => 'Dental care services',
                    'NCDs'           => 'Non-communicable diseases',
                    'MENTAL HEALTH'  => 'Mental health services',
                    'EMERGENCY'      => 'Emergency medical care',
                    'ULTRA-SOUND'    => 'Ultrasound imaging',
                    'PHYSIOTHERAPY'  => 'Physical therapy services',
                    'INTER-TRANSFER' => 'Internal patient transfers'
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
            modern_service_card('OPD ADULTS', 'img/opdd.png', 'opd/opd-adult.php?service=1');
            modern_service_card('OPHTHALMOLOGY', 'img/eyes.jpg', 'opd/opd-adult.php?service=3');
            modern_service_card('CPN', 'img/cpn.jpg', 'vitals/triage-consult.php?service=2');
            modern_service_card('MATERNITY', 'img/maternity.jpg', 'maternity/maternity.php?service=5');
            modern_service_card('PCIME KIDS', 'img/opdd.png', 'pcmi/pcmi.php?service=7');
            modern_service_card('ARV', 'img/arv.jpg', 'consultation/consultation.php?service=6');
            modern_service_card('PF', 'img/pf.png', 'consultation/consultation.php?service=4');
            modern_service_card('SURGERY', 'img/surgery.jpg', 'consultation/consultation.php?service=8');
            modern_service_card('DENTISTRY', 'img/dent.png', 'opd/opd-adult.php?service=9');
            modern_service_card('NCDs', 'img/ncds.png', 'ncds/ncds.php?service=10');
            modern_service_card('MENTAL HEALTH', 'img/mh.jpg', 'opd/opd-adult.php?service=11');
            modern_service_card('EMERGENCY', 'img/emergency.jpg', 'opd/opd-adult.php?service=13');
            modern_service_card('ULTRA-SOUND', 'img/ultra.jpg', 'consultation/consultation.php?service=14');
            modern_service_card('PHYSIOTHERAPY', 'img/physiot.png', 'opd/opd-adult.php?service=15');
            modern_service_card('INTER-TRANSFER', 'img/it.png', 'opd/opd-adult.php?service=18');
            ?>
        </div>
    </div>
</div>


<?php include(__DIR__ . '/foot.php'); ?>