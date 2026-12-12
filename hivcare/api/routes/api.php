<?php
require_once __DIR__ . '/../common.php';

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../workflow_definitions.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/ClientController.php';
require_once __DIR__ . '/../controllers/EnrollmentController.php';
require_once __DIR__ . '/../controllers/ConsultationController.php';
require_once __DIR__ . '/../controllers/LabController.php';
require_once __DIR__ . '/../controllers/SharedLabController.php';
require_once __DIR__ . '/../controllers/ViralLoadController.php';
require_once __DIR__ . '/../controllers/DrugRefillController.php';
require_once __DIR__ . '/../controllers/ArvRequisitionController.php';
require_once __DIR__ . '/../controllers/AppointmentController.php';
require_once __DIR__ . '/../controllers/ExitController.php';
require_once __DIR__ . '/../controllers/DashboardController.php';
require_once __DIR__ . '/../controllers/AuditController.php';
require_once __DIR__ . '/../controllers/ReportController.php';
require_once __DIR__ . '/../controllers/PrepReportController.php';
require_once __DIR__ . '/../controllers/PmtctController.php';
require_once __DIR__ . '/../controllers/WorkflowController.php';
require_once __DIR__ . '/../controllers/SettingsController.php';
require_once __DIR__ . '/../controllers/ClinicalHistoryController.php';
require_once __DIR__ . '/../controllers/OpenMRSController.php';
require_once __DIR__ . '/../controllers/SqlImportController.php';
require_once __DIR__ . '/../controllers/LocationController.php';
require_once __DIR__ . '/../controllers/WorklistController.php';

function hiv_route()
{
    $method = $_SERVER['REQUEST_METHOD'];
    $route = trim((string) ($_GET['route'] ?? $_GET['r'] ?? ''), '/');

    if ($route === '') {
        $pathInfo = trim((string) ($_SERVER['PATH_INFO'] ?? ''), '/');
        $route = $pathInfo !== '' ? $pathInfo : 'dashboard';
    }

    $route = strtolower($route);

    // New endpoint to get current user from Medisoft session
    if ($method === 'GET' && $route === 'auth/session-user') {
        define('HIV_PUBLIC_ENDPOINT', true);
        session_name('PHPSESSID');
        session_start();
        
        // Try to get user from Medisoft users table if session user_id exists
        $userId = $_SESSION['user_id'] ?? null;
        $userName = $_SESSION['valid_user'] ?? '';
        $name = $_SESSION['name'] ?? '';
        $post = $_SESSION['post'] ?? '';
        $levels = $_SESSION['levels'] ?? '';
        $percentage = $_SESSION['percentage'] ?? '';

        // If session has user_id, try to fetch from Medisoft database
        if ($userId) {
            try {
                $pdo = HivDatabase::pdo();
                $stmt = $pdo->prepare("SELECT id, username, fullname, post, role, education_level, levels FROM users WHERE id = ? LIMIT 1");
                $stmt->execute([$userId]);
                $userRow = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($userRow) {
                    $userName = $userRow['username'] ?? $userName;
                    $name = $userRow['fullname'] ?? $name;
                    $post = $userRow['post'] ?? $post;
                    $levels = $userRow['levels'] ?? $levels;
                }
            } catch (Exception $e) {
                // Use session values if query fails
            }
        }
        
        $user = [
            'id' => $userId,
            'username' => $userName,
            'name' => $name,
            'post' => $post,
            'levels' => $levels,
            'percentage' => $percentage
        ];
        
        HivDatabase::json(['ok' => true, 'data' => $user]);
    }

    if ($method === 'POST' && $route === 'auth/login') return (new AuthController())->login();
    if ($method === 'POST' && $route === 'auth/logout') return (new AuthController())->logout();
    if ($method === 'GET' && $route === 'auth/me') return (new AuthController())->me();
    if ($method === 'GET' && $route === 'auth/users') return (new AuthController())->getUsers();
    if ($method === 'GET' && $route === 'auth/logged-in-users') return (new AuthController())->getLoggedInUsers();
    if ($method === 'POST' && $route === 'auth/users/update') return (new AuthController())->updateUser();
    if ($method === 'POST' && $route === 'auth/users/create') return (new AuthController())->createUser();
    // Skip auth for GET bootstrap/dashboard since accessed through Medisoft SSO
    if ($method === 'GET' && $route === 'bootstrap') {
        define('HIV_PUBLIC_ENDPOINT', true);
        return (new DashboardController())->bootstrap();
    }
    if ($method === 'GET' && $route === 'dashboard') {
        define('HIV_PUBLIC_ENDPOINT', true);
        return (new DashboardController())->index();
    }
    if ($method === 'GET' && $route === 'reports') {
        define('HIV_PUBLIC_ENDPOINT', true);
        return (new ReportController())->index();
    }
    if ($method === 'GET' && $route === 'prep-report') return (new PrepReportController())->index();
    if ($method === 'GET' && $route === 'prep-report/export') return (new PrepReportController())->export();
    if ($method === 'POST' && $route === 'reports/save') return (new ReportController())->save();
    if ($method === 'GET' && $route === 'pmtct') return (new PmtctController())->index();
    if ($method === 'POST' && $route === 'pmtct') return (new PmtctController())->store();
    if ($method === 'GET' && $route === 'worklist') return (new WorklistController())->index();
    if ($method === 'POST' && $route === 'worklist/serve') return (new WorklistController())->serve();
    if ($method === 'GET' && $route === 'services') return (new WorklistController())->services();
    if ($method === 'POST' && $route === 'orient-client') return (new WorklistController())->orient();
    if ($method === 'GET' && $route === 'workflows') return (new WorkflowController())->index();
    if ($method === 'POST' && $route === 'workflows') return (new WorkflowController())->store();
    // Skip auth for GET clients endpoint since it's accessed through Medisoft SSO
    if ($method === 'GET' && $route === 'clients') {
        define('HIV_PUBLIC_ENDPOINT', true);
        return (new ClientController())->index();
    }
    if ($method === 'GET' && $route === 'clients/show') return (new ClientController())->show();
    if ($method === 'POST' && $route === 'clients') return (new ClientController())->store();
    if ($method === 'POST' && $route === 'clients/delete') return (new ClientController())->delete();
    if ($method === 'GET' && $route === 'clients/duplicates') return (new ClientController())->duplicates();
    if ($method === 'GET' && $route === 'clients/exists') return (new ClientController())->exists();   /* 12 Dec 2026 */
    if ($method === 'POST' && $route === 'clients/merge') return (new ClientController())->merge();
    if ($method === 'POST' && $route === 'enrollments') return (new EnrollmentController())->store();
    if ($method === 'GET' && $route === 'enrollments') return (new EnrollmentController())->index();
    if ($method === 'POST' && $route === 'consultations') return (new ConsultationController())->store();
    if ($method === 'POST' && in_array($route, ['labs', 'labs/update', 'labs/bulk'], true)) LabController::clearQueueCache();   /* 12 Dec 2026: a saved result shows at once */
    if ($method === 'POST' && $route === 'labs') return (new LabController())->store();
    if ($method === 'GET' && $route === 'labs') return (new LabController())->index();
    if ($method === 'POST' && $route === 'labs/update') return (new LabController())->update();
    if ($method === 'POST' && $route === 'labs/bulk') return (new LabController())->bulkStore();
    if ($method === 'GET' && $route === 'lab-inventory') return (new LabController())->getInventory();
    if ($method === 'POST' && $route === 'lab-inventory') return (new LabController())->storeInventory();
    if ($method === 'GET' && $route === 'lab-equipment') return (new LabController())->getEquipment();
    if ($method === 'POST' && $route === 'lab-equipment') return (new LabController())->storeEquipment();
    // Shared Medisoft laboratory queue - same logic as the PrEP module lab routes
    if ($method === 'GET' && $route === 'lab-acts') return (new SharedLabController())->acts();
    if ($method === 'GET' && $route === 'lab-orders') return (new SharedLabController())->orders();
    if ($method === 'GET' && $route === 'lab-latest') return (new SharedLabController())->latest();
    if ($method === 'POST' && $route === 'lab-orders') return (new SharedLabController())->order();
    if ($method === 'POST' && $route === 'lab-result') return (new SharedLabController())->result();
    if ($method === 'GET' && $route === 'viral-loads') return (new ViralLoadController())->index();
    if ($method === 'POST' && $route === 'viral-loads') return (new ViralLoadController())->store();
    if ($method === 'GET' && $route === 'viral-load-settings') return (new ViralLoadController())->settings();
    if ($method === 'POST' && $route === 'viral-load-settings') return (new ViralLoadController())->updateSettings();
    if ($method === 'GET' && $route === 'drug-refills') return (new DrugRefillController())->index();
    if ($method === 'POST' && $route === 'drug-refills') return (new DrugRefillController())->store();
    if ($method === 'POST' && $route === 'arv-stock-receipts') return (new DrugRefillController())->receiveStock();
    if ($method === 'POST' && $route === 'arv-refill-actions') return (new DrugRefillController())->saveRefillAction();
    if ($route === 'arv-requisitions') return (new ArvRequisitionController())->handle();
    if ($method === 'GET' && $route === 'appointments') return (new AppointmentController())->index();
    if ($method === 'POST' && $route === 'appointments') return (new AppointmentController())->store();
    if ($method === 'GET' && $route === 'exits') {
        define('HIV_PUBLIC_ENDPOINT', true);
        return (new ExitController())->index();
    }
    if ($method === 'POST' && $route === 'exits') return (new ExitController())->store();
    if ($method === 'GET' && $route === 'audits') return (new AuditController())->index();
    if ($method === 'POST' && $route === 'audits') return (new AuditController())->store();
    if ($method === 'GET' && $route === 'system-settings') return (new SettingsController())->index();
    if ($method === 'POST' && $route === 'system-settings') return (new SettingsController())->store();
    if ($method === 'GET' && $route === 'clinical-history') return (new ClinicalHistoryController())->show();
    if ($method === 'GET' && $route === 'exams') return (new WorkflowController())->getExams();
    if ($method === 'POST' && $route === 'openmrs/import') return (new OpenMRSController())->import();
    if ($method === 'POST' && $route === 'openmrs/import-sql') return (new SqlImportController())->import();
    // Location endpoints for district/sector/cell/village dropdowns
    if ($method === 'GET' && $route === 'locations/districts') return (new LocationController())->districts();
    if ($method === 'GET' && $route === 'locations/sectors') return (new LocationController())->sectors();
    if ($method === 'GET' && $route === 'locations/cells') return (new LocationController())->cells();
    if ($method === 'GET' && $route === 'locations/villages') return (new LocationController())->villages();

    HivDatabase::fail('Route not found: ' . $method . ' ' . $route, 404);
}

hiv_route();
