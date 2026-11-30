<?php
if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
    session_start();
}

function cbhi_current_role()
{
    foreach (['post', 'role'] as $key) {
        $role = trim((string) ($_SESSION[$key] ?? ''));
        if ($role !== '') {
            return $role;
        }
    }

    return '';
}

function cbhi_role_token($role)
{
    return preg_replace('/[^a-z0-9]+/', '', strtolower(trim((string) $role)));
}

function cbhi_has_access()
{
    return !empty($_SESSION['valid_user']);
}

function cbhi_is_cbhi_officer()
{
    $cbhiOfficerToken = cbhi_role_token('CBHI Officer');
    $currentRole = cbhi_current_role();

    if ($currentRole !== '') {
        return cbhi_role_token($currentRole) === $cbhiOfficerToken;
    }

    return cbhi_role_token($_SESSION['cbhi_off'] ?? '') === $cbhiOfficerToken;
}

function cbhi_is_verification_officer()
{
    // users whose post is "Verification" verify claims — like CBHI officers they
    // work on the bill, never on the clinical record
    return cbhi_role_token(cbhi_current_role()) === cbhi_role_token('Verification');
}

function cbhi_can_edit_clinical_details()
{
    return cbhi_has_access() && !cbhi_is_cbhi_officer() && !cbhi_is_verification_officer();
}

function cbhi_officer_allowed_pages()
{
    return [
        'cbhi_access.php',
        'cbhi_verify.php',
        'cbhi_verify_ajax.php',
        'approvebill.html',
        'approvebill.php',
        'cbhi_invoice.php',
        'cbhi_invoice_data.php'
    ];
}

function cbhi_officer_allowed_menu_pages()
{
    return [
        'verification' => 'cbhi_verify.php',
        'invoice' => 'cbhi_invoice.php'
    ];
}

function cbhi_current_script_name()
{
    return basename((string) ($_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? ''));
}

function cbhi_is_officer_page_allowed($page = null)
{
    $page = $page ?: cbhi_current_script_name();
    return in_array($page, cbhi_officer_allowed_pages(), true);
}

function cbhi_module_url($page = 'cbhi_dash.php')
{
    require_once dirname(__DIR__) . '/config/app_paths.php';
    return app_href('cbhi/' . ltrim($page, '/'));
}

function cbhi_require_access($loginPath = '../login.php')
{
    if (empty($_SESSION['valid_user'])) {
        header("Location: $loginPath");
        exit;
    }

    if (cbhi_is_cbhi_officer() && !cbhi_is_officer_page_allowed()) {
        header('Location: ' . cbhi_module_url('cbhi_verify.php'));
        exit;
    }
}

function cbhi_restrict_medisoft_access($redirectPath = null)
{
    if (cbhi_is_cbhi_officer()) {
        $redirectPath = $redirectPath ?: cbhi_module_url();
        header("Location: $redirectPath");
        exit;
    }
}

function cbhi_nav_links($active = '')
{
    $links = [
        'dashboard' => ['href' => 'cbhi_dash.php', 'icon' => 'fas fa-chart-line', 'label' => 'Dashboard'],
        'verification' => ['href' => 'cbhi_verify.php', 'icon' => 'fas fa-check-double', 'label' => 'Verification'],
        'errors' => ['href' => 'cbhi_errors.php', 'icon' => 'fas fa-exclamation-circle', 'label' => 'Error Panel'],
        'reports' => ['href' => 'cbhi_reports.php', 'icon' => 'fas fa-chart-bar', 'label' => 'Reports'],
        'invoice' => ['href' => 'cbhi_invoice.php', 'icon' => 'fas fa-file-invoice-dollar', 'label' => 'Invoice'],
        'other' => ['href' => 'other_insurance.php', 'icon' => 'fas fa-shield-halved', 'label' => 'Other Insurance']
    ];

    if (cbhi_is_cbhi_officer()) {
        $allowed = cbhi_officer_allowed_menu_pages();
        $links = array_intersect_key($links, $allowed);
    }

    $html = '';
    foreach ($links as $key => $link) {
        $class = 'nav-link' . ($key === $active ? ' active' : '');
        $html .= '<a href="' . htmlspecialchars($link['href'], ENT_QUOTES, 'UTF-8') . '" class="' . $class . '"><i class="' . htmlspecialchars($link['icon'], ENT_QUOTES, 'UTF-8') . '"></i> ' . htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8') . '</a>' . "\n";
    }
    return $html;
}
