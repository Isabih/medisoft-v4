<?php
/**
 * app/api/reception_guard.php - reception cannot delete what the consultation ordered (12 Nov 2026).
 *
 * Included first by order_consults, order_exams, order_drugs, order_act_medicals, order_hospitalized and order_ambulance:
 * those endpoints delete an order with PUT (or DELETE). When the signed-in user's post is "reception" such a request
 * is refused with 403 and nothing is touched. Everyone else, and every other method (GET / POST), goes on as before.
 * Consumables (order_consums.php) are not covered: reception adds those itself (for example the FICHE).
 * The invoice also hides the X buttons for reception (app/views/manage_invoice_details.php); this file is the real
 * protection, since a hidden button can be called by hand.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/user_privileges.php';   // 9 Dec 2026: the rule is now the privilege "Delete items ordered by the consultation"
$rg_method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? ''));                    // (role default: everyone except reception, as before)
if (($rg_method === 'PUT' || $rg_method === 'DELETE') && !ms_can('consult_delete_items')) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'code' => 'forbidden', 'message' => 'Your account cannot delete items ordered in the consultation (User Control -> User Privileges).']);
    exit;
}
