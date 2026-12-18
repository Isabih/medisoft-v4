<?php
/**
 * DentalController — the dental endpoints' logic (app/api/dental/*.php are thin wrappers).
 * Envelope as the maternity module: {ok:true, ...} | {ok:false, error, code?}. HTTP status is
 * returned in 'http' and set by the endpoint.
 *
 * Invariants enforced here (spec §6 phase 2):
 *  - every write needs a clinical role (DentalAccess), checked on the server;
 *  - a visit needs an existing patient and a service-9 queue row on that date;
 *  - teeth / notes need a LIVE dental act line of that patient on that date, read through the host
 *    model (HostActLines); the host order is never written; count <= the line's live quantity.
 */
require_once __DIR__ . '/../../models/dental/DentalRules.php';
require_once __DIR__ . '/../../models/dental/DentalAccess.php';
require_once __DIR__ . '/../../models/dental/DentalVisitModel.php';
require_once __DIR__ . '/../../models/dental/ToothModel.php';
require_once __DIR__ . '/../../models/dental/PresumptiveModel.php';
require_once __DIR__ . '/../../models/dental/HostActLines.php';

class DentalController
{
    private PDO $db;
    private int $userId;
    private string $role;
    private DentalVisitModel $visits;
    private ToothModel $teeth;
    private PresumptiveModel $presumptive;
    private HostActLines $lines;

    public function __construct(PDO $db, int $userId, string $role, ?HostActLines $lines = null)
    {
        $this->db = $db;
        $this->userId = $userId;
        $this->role = strtolower($role);
        $this->visits = new DentalVisitModel($db);
        $this->teeth = new ToothModel($db);
        $this->presumptive = new PresumptiveModel($db);
        $this->lines = $lines ?: new HostActLines($db);
    }

    /* ---------------- helpers ---------------- */

    private static function fail(string $msg, int $http = 400, string $code = 'invalid'): array
    {
        return ['ok' => false, 'error' => $msg, 'code' => $code, 'http' => $http];
    }

    /** [patient_id, date] from a request, or a failure array. */
    private function key(array $in)
    {
        $pid = $in['patient_id'] ?? null;
        $date = $in['date'] ?? null;
        if (!is_scalar($pid) || !ctype_digit((string) $pid) || (int) $pid <= 0) return self::fail('patient_id is required');
        if (!DentalVisitModel::validDate($date)) return self::fail('date must be YYYY-MM-DD');
        return [(int) $pid, (string) $date];
    }

    private function guardWrite(): ?array
    {
        return DentalAccess::canWrite($this->role) ? null : self::fail('Your role (' . ($this->role ?: 'none') . ') may not record dental data', 403, 'forbidden');
    }

    private function run(callable $fn): array
    {
        /* 18 Dec 2026: when the dental (dn_) or shared care (care_) tables are missing, install them by themselves
           (ModuleAutoInstall: the modules' own migrations, CREATE / ADD only, backup first, as Settings > Database
           Migrations) and run the request once more, instead of locking the Dental Records. Works on Windows and Ubuntu. */
        for ($attempt = 0; ; $attempt++) {
            try { return $fn(); }
            catch (InvalidArgumentException $e) { return self::fail($e->getMessage()); }
            catch (DomainException $e) { return self::fail($e->getMessage(), 409, 'state'); }
            catch (Throwable $e) {
                require_once __DIR__ . '/../../models/care/ModuleAutoInstall.php';
                $missing = ModuleAutoInstall::isMissingTable($e);
                if ($missing && $attempt === 0 && ModuleAutoInstall::ensure($this->db, ['care', 'dental'], 'auto-install (dental screen, user ' . $this->userId . ')')) {
                    continue;   // tables installed: run the same request again
                }
                error_log('[dental] ' . $e->getMessage());
                return self::fail($missing
                    ? 'The dental tables could not be installed automatically. Open Settings > Database Migrations and run Dental (details are in the PHP error log)'
                    : 'Server error: nothing was saved', 500, 'server');
            }
        }
    }

    /* ---------------- visit ---------------- */

    public function visitGet(array $q): array
    {
        $k = $this->key($q); if (isset($k['ok'])) return $k;
        [$pid, $date] = $k;
        return $this->run(function () use ($pid, $date) {
            $v = $this->visits->find($pid, $date);
            $prev = $this->visits->previousVisitDate($pid, $date);
            return ['ok' => true, 'visit' => $v, 'return_visit' => $prev !== null, 'previous_visit' => $prev,
                    'rdv_state' => $v ? DentalVisitModel::rdvState($v['next_rdv'], date('Y-m-d')) : null,
                    'presumptive' => $v ? $this->presumptive->forVisit((int) $v['id']) : [],
                    'queued' => $this->visits->queued($pid, $date), 'can_write' => DentalAccess::canWrite($this->role)];
        });
    }

    public function visitSave(array $in): array
    {
        if ($f = $this->guardWrite()) return $f;
        $k = $this->key($in); if (isset($k['ok'])) return $k;
        [$pid, $date] = $k;
        $field = $in['field'] ?? null;
        if (!is_string($field) || !array_key_exists('value', $in)) return self::fail('field and value are required');
        return $this->run(fn() => ['ok' => true, 'visit' => $this->visits->saveField($pid, $date, $field, $in['value'], $this->userId)]);
    }

    /* ---------------- teeth ---------------- */

    /** Every live dental act line of the visit with its teeth and note, plus lines that left the bill (struck through). */
    public function teethGet(array $q): array
    {
        $k = $this->key($q); if (isset($k['ok'])) return $k;
        [$pid, $date] = $k;
        return $this->run(function () use ($pid, $date) {
            $live = $this->lines->dentalLines($pid, $date);
            $v = $this->visits->find($pid, $date);
            $stored = $v ? $this->teeth->forVisit((int) $v['id']) : [];
            $out = [];
            foreach ($live as $oid => $line) {
                $s = $stored[$oid] ?? ['items' => [], 'note' => null];
                $out[] = $line + ['items' => $s['items'], 'note' => $s['note'], 'label' => ToothModel::label($s['items']), 'live' => true,
                                  'over' => count($s['items']) > (int) $line['quantity']];
            }
            $gone = array_diff_key($stored, $live);
            if ($gone) {
                $acts = $this->lines->acts(array_column($gone, 'act_id'));
                foreach ($gone as $oid => $s) {
                    $name = $acts[(int) $s['act_id']]['act'] ?? 'act #' . $s['act_id'];
                    $out[] = HostActLines::shape((int) $oid, (int) $s['act_id'], (string) $name, null)
                           + ['items' => $s['items'], 'note' => $s['note'], 'label' => ToothModel::label($s['items']), 'live' => false, 'over' => false];
                }
            }
            return ['ok' => true, 'lines' => $out, 'visit_id' => $v ? (int) $v['id'] : null, 'can_write' => DentalAccess::canWrite($this->role)];
        });
    }

    public function teethSave(array $in): array
    {
        if ($f = $this->guardWrite()) return $f;
        $k = $this->key($in); if (isset($k['ok'])) return $k;
        [$pid, $date] = $k;
        $oid = $in['order_id'] ?? null;
        if (!is_scalar($oid) || !ctype_digit((string) $oid)) return self::fail('order_id is required');
        $items = $in['items'] ?? null;
        if (!is_array($items) || array_values($items) !== $items) return self::fail('items must be a list');
        return $this->run(function () use ($pid, $date, $oid, $items) {
            $line = $this->lines->line($pid, $date, (int) $oid);
            if (!$line) throw new DomainException('Order ' . $oid . ' is not a live dental act of this patient on ' . $date);
            $rows = DentalRules::validateSet($line['act'], (int) $line['quantity'], $items, $this->teeth->storedKeys((int) $oid, $line['unit']));
            $vid = $this->visits->ensure($pid, $date, $this->userId);
            $saved = $this->teeth->replace($vid, (int) $oid, (int) $line['act_id'], $rows, $this->userId);
            return ['ok' => true, 'order_id' => (int) $oid, 'items' => $saved, 'label' => ToothModel::label($saved),
                    'quantity' => (int) $line['quantity'], 'over' => count($saved) > (int) $line['quantity']];
        });
    }

    public function noteSave(array $in): array
    {
        if ($f = $this->guardWrite()) return $f;
        $k = $this->key($in); if (isset($k['ok'])) return $k;
        [$pid, $date] = $k;
        $oid = $in['order_id'] ?? null;
        if (!is_scalar($oid) || !ctype_digit((string) $oid)) return self::fail('order_id is required');
        $note = $in['note'] ?? null;
        if ($note !== null && !is_string($note)) return self::fail('note must be text');
        return $this->run(function () use ($pid, $date, $oid, $note) {
            if (!$this->lines->line($pid, $date, (int) $oid)) throw new DomainException('Order ' . $oid . ' is not a live dental act of this patient on ' . $date);
            $vid = $this->visits->ensure($pid, $date, $this->userId);
            return ['ok' => true, 'order_id' => (int) $oid, 'note' => $this->teeth->setNote($vid, (int) $oid, $note, $this->userId)];
        });
    }

    /* ---------------- presumptive diagnosis ---------------- */

    public function presumptiveSave(array $in, string $action): array
    {
        if ($f = $this->guardWrite()) return $f;
        $k = $this->key($in); if (isset($k['ok'])) return $k;
        [$pid, $date] = $k;
        $did = $in['diag_id'] ?? null;
        if (!is_scalar($did) || !ctype_digit((string) $did) || (int) $did <= 0) return self::fail('diag_id is required');
        if (!in_array($action, ['add', 'remove'], true)) return self::fail('unknown action');
        return $this->run(function () use ($pid, $date, $did, $action) {
            $vid = $this->visits->ensure($pid, $date, $this->userId);
            $list = $action === 'add' ? $this->presumptive->add($vid, (int) $did, $this->userId) : $this->presumptive->remove($vid, (int) $did);
            return ['ok' => true, 'presumptive' => $list];
        });
    }
}
