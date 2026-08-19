<?php
/**
 * ANC — JSON API front controller.
 *
 * Every request under /ANC/api/ lands here. Routes are declared in one table
 * below; each handler returns a plain array which is encoded as JSON.
 *
 * Endpoints
 *   GET  /api/health                          service + database check
 *   GET  /api/bootstrap                       everything the app needs at load
 *   GET  /api/patients                        the register only
 *   GET  /api/patients/{id}                   one woman
 *   GET  /api/followups                       action log + open CHW assignments
 *   POST /api/followups                       log an action
 *   POST /api/chw-assignments                 assign a CHW
 *   POST /api/chw-assignments/{id}/close      close the open assignment
 *   POST /api/sms                             queue a message
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use ANC\Config;
use ANC\Database;
use ANC\Http\ApiException;
use ANC\Http\Request;
use ANC\Http\Response;
use ANC\Http\Router;
use ANC\Repository\AppointmentRepository;
use ANC\Repository\FacilityRepository;
use ANC\Repository\FollowupRepository;
use ANC\Repository\RegisterRepository;
use ANC\Repository\UserRepository;
use ANC\Schema;

$router = new Router();

/* -------------------------------------------------------------------------
 *  Service
 * ---------------------------------------------------------------------- */

$router->get('/', static fn (): array => [
    'service'   => 'ANC API',
    'endpoints' => [
        'GET  /api/health',
        'GET  /api/bootstrap',
        'GET  /api/patients',
        'GET  /api/patients/{id}',
        'GET  /api/followups',
        'POST /api/followups',
        'POST /api/chw-assignments',
        'POST /api/chw-assignments/{patientId}/close',
        'POST /api/sms',
    ],
]);

$router->get('/health', static function (): array {
    $row = Database::one('SELECT COUNT(*) AS n FROM anc_patients');

    return [
        'ok'       => true,
        'database' => Config::get('db.name'),
        'facility' => FacilityRepository::currentName(),
        'patients' => (int) ($row['n'] ?? 0),
        'php'      => PHP_VERSION,
        'time'     => date('c'),
    ];
});

/* -------------------------------------------------------------------------
 *  Register
 * ---------------------------------------------------------------------- */

/**
 * One call, everything the browser needs to render. Deliberately a single
 * round trip: the app is offline-tolerant and the register is small enough
 * to send whole, exactly as the old data.js did.
 */
$router->get('/bootstrap', static fn (): array => [
    'facility'       => FacilityRepository::currentName(),
    'facilities'     => FacilityRepository::activeNames(),
    'patients'       => RegisterRepository::allPatients(),
    'followups'      => FollowupRepository::logByPatient(),
    'chwAssignments' => FollowupRepository::openAssignments(),
    'user'           => [
        'name' => UserRepository::currentName(),
        'role' => UserRepository::currentRole(),
    ],
    'generatedAt'    => date('c'),
]);

$router->get('/patients', static fn (): array => ['patients' => RegisterRepository::allPatients()]);

$router->get('/patients/{id}', static function (Request $request, array $args): array {
    foreach (RegisterRepository::allPatients() as $patient) {
        if ($patient['id'] === $args['id']) {
            return ['patient' => $patient];
        }
    }

    throw ApiException::notFound('No patient with ANC ID "' . $args['id'] . '".');
});

/* -------------------------------------------------------------------------
 *  Follow-up
 * ---------------------------------------------------------------------- */

$router->get('/followups', static fn (): array => [
    'followups'      => FollowupRepository::logByPatient(),
    'chwAssignments' => FollowupRepository::openAssignments(),
]);

$router->post('/followups', static function (Request $request): array {
    $action = FollowupRepository::addAction(
        $request->required('patientId'),
        $request->enum('type', ['call', 'chw', 'sms', 'home', 'ref']),
        $request->required('outcome'),
        $request->optional('note')
    );

    return ['action' => $action];
});

$router->post('/chw-assignments', static function (Request $request): array {
    return FollowupRepository::assignChw(
        $request->required('patientId'),
        $request->required('chw'),
        $request->optional('note')
    );
});

$router->post('/chw-assignments/{patientId}/close', static function (Request $request, array $args): array {
    return ['action' => FollowupRepository::closeChw($args['patientId'])];
});

$router->post('/appointments', static function (Request $request): array {
    return AppointmentRepository::reschedule(
        $request->required('patientId'),
        $request->required('date')
    );
});

$router->post('/sms', static function (Request $request): array {
    return FollowupRepository::queueSms(
        $request->required('patientId'),
        $request->optional('to', 'patient'),
        $request->optional('phone'),
        $request->required('text')
    );
});

/* -------------------------------------------------------------------------
 *  Dispatch
 * ---------------------------------------------------------------------- */

try {
    Response::json($router->dispatch(Request::fromGlobals()));
} catch (ApiException $e) {
    // A 404 here usually means the rewrite handed PHP a path it did not expect.
    // While debugging, return what the path was built from.
    Response::error(
        $e->getMessage(),
        $e->status(),
        ($e->status() === 404 && Config::get('debug', false)) ? ['resolved' => Request::diagnostics()] : []
    );
} catch (Throwable $e) {
    error_log('[ANC API] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());

    // A missing or half-built schema otherwise surfaces as a raw SQL error
    // ("Unknown column …"), which says nothing about what to do next.
    $schemaProblem = Schema::diagnose();
    if ($schemaProblem !== null) {
        Response::error($schemaProblem, 503);
    } elseif (Config::get('debug', false)) {
        Response::error($e->getMessage(), 500, [
            'type'  => $e::class,
            'where' => $e->getFile() . ':' . $e->getLine(),
        ]);
    } else {
        Response::error('The server hit an unexpected error. Check the PHP error log.', 500);
    }
}
