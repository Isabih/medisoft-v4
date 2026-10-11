<?php
/**
 * care/api/lib/respond.php — the one way a care/ API answers (7 Oct 2026, code quality pass phase 1).
 *
 * Every endpoint under care/api/ emits JSON with the same two shapes:
 *   success  { "status": "success", ...payload }
 *   error    { "status": "error", "message": "plain sentence" }   with an HTTP status code
 * Before this file, hz_fail() was copied into lab_suggest, report_diag, report_hmis_opd, report_register
 * and anc_followup (as fu_fail). The copies were identical; this is the single definition.
 *
 * Called by: every care/api/*.php endpoint (require_once __DIR__ . '/lib/respond.php').
 * Reads/writes: nothing — output only.
 */
declare(strict_types=1);

if (!function_exists('hz_json')) {
    /** Print an array as JSON and stop. Unicode is left readable (names with accents). */
    function hz_json(array $payload, int $httpCode = 200): void
    {
        if (!headers_sent()) {
            http_response_code($httpCode);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if (!function_exists('hz_ok')) {
    /** Success envelope: {"status":"success", ...$payload}. */
    function hz_ok(array $payload = []): void
    {
        hz_json(['status' => 'success'] + $payload);
    }
}

if (!function_exists('hz_fail')) {
    /** Error envelope: {"status":"error","message":...} with the given HTTP code (400 by default). */
    function hz_fail(string $msg, int $code = 400): void
    {
        hz_json(['status' => 'error', 'message' => $msg], $code);
    }
}

if (!function_exists('hz_body')) {
    /** The request body as an array: JSON when the client sent JSON, else the form fields. */
    function hz_body(): array
    {
        $raw = file_get_contents('php://input');
        $json = json_decode((string) $raw, true);
        return is_array($json) ? $json : $_POST;
    }
}
