<?php

declare(strict_types=1);

header('Vary: Origin');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, irembopay-signature');
header('Access-Control-Max-Age: 86400');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allow = ['http://localhost', 'http://127.0.0.1', 'https://remera.medisoft.rw', 'https://callback.medisoft.rw'];
header('Access-Control-Allow-Origin: ' . (in_array($origin, $allow, true) ? $origin : '*'));
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
  http_response_code(204);
  exit;
}

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../config/irembo_settings.php';   // local_irembo_settings (replaces the hard-coded Irembo credentials)

/* ---------------- Helpers ---------------- */
function envv(string $key, ?string $default = null): ?string
{
  $v = getenv($key);
  return ($v === false || $v === '') ? $default : $v;
}
function json_response(array $data, int $status = 200): void
{
  http_response_code($status);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($data, JSON_UNESCAPED_SLASHES);
  exit;
}

/** Verify Irembo webhook signature using LIVE secret. Header: "t=<ms>,s=<hex_hmac>" */
function verifyIremboHardcoded(string $rawBody, string $header, int $toleranceSec = 300, ?PDO $db = null): bool
{
  $secret = ($db ? irembo_settings_secret(irembo_local_settings($db)) : '') ?: (string) envv('IREMBO_SECRET', '');   // from local_irembo_settings
  // $secret = envv('IREMBO_SECRET', 'sk_live_0710330e90d14fd3b66b2aacdf51148c');
  if ($secret === '' || $header === '') return false;

  $t = $s = null;
  foreach (explode(',', $header) as $part) {
    [$k, $v] = array_map('trim', explode('=', $part, 2));
    if ($k === 't') $t = $v;
    if ($k === 's') $s = $v;
  }
  if (!$t || !$s) return false;

  $signed   = $t . '#' . $rawBody;
  $expected = hash_hmac('sha256', $signed, $secret);
  if (!hash_equals(strtolower($expected), strtolower($s))) return false;

  $nowMs = (int) round(microtime(true) * 1000);
  if ($toleranceSec > 0 && abs($nowMs - (int)$t) > $toleranceSec * 1000) return false;

  return true;
}

/* ---------------- Main class ---------------- */
class Complete
{
  private PDO $db;

  public function __construct()
  {
    $database = new Database(true);
    $this->db = $database->connect();
    $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $this->db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
  }

  private function logIrembo(string $line): void
  {
    $dir = __DIR__ . '/../../storage/logs';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    @file_put_contents($dir . '/irembo.log', '[' . date('c') . '] ' . $line . PHP_EOL, FILE_APPEND);
  }

  private function columnExists(string $table, string $column): bool
  {
    $schema = $this->db->query("SELECT DATABASE()")->fetchColumn();
    if (!$schema) return false;
    $sql = "SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = :table AND COLUMN_NAME = :column";
    $st = $this->db->prepare($sql);
    $st->execute([':schema' => $schema, ':table' => $table, ':column' => $column]);
    return (bool)$st->fetchColumn();
  }

  private function makeLocalInvoiceNo(int $receiptNo): string
  {
    return 'LOC-' . date('Ymd') . '-' . $receiptNo;
  }

  /** Normalize Rwanda phone to 07xxxxxxxx; throw on invalid */
  private function normalizeRwPhone(string $msisdn): string
  {
    $d = preg_replace('~\D~', '', $msisdn ?? '');
    // 2507xxxxxxxx -> 07xxxxxxxx
    if (strpos($d, '2507') === 0 && strlen($d) === 12) $d = substr($d, 2);
    if (strpos($d, '07') !== 0 || strlen($d) !== 10) {
      throw new RuntimeException('Phone must be 10 digits like 07xxxxxxxx');
    }
    $pfx = substr($d, 0, 3);
    if (!in_array($pfx, ['072', '073', '078', '079'], true)) {
      throw new RuntimeException('Use MTN (078/079) or Airtel (072/073) numbers');
    }
    return $d;
  }

  /** Infer provider from 07x prefix */
  private function guessProviderFromPhone(string $msisdn07): ?string
  {
    $p = substr($msisdn07, 0, 3);
    if ($p === '078' || $p === '079') return 'MTN';
    if ($p === '072' || $p === '073') return 'AIRTEL';
    return null;
  }

  /** Build LIVE (production) config */
  public function buildIremboConfigFromRequest(?string $forceEnv = null): array
  {
    $API_BASE      = envv('IREMBO_API_BASE',      'https://api.irembopay.com/payments');
    $CHECKOUT_BASE = envv('IREMBO_CHECKOUT_BASE', 'https://checkout.irembopay.com');

    $ls       = irembo_local_settings($this->db);   // local_irembo_settings, id = 1 (is_enabled is not checked)
    $secret   = irembo_settings_secret($ls) ?: (string) envv('IREMBO_SECRET', '');
    // $secret   = envv('IREMBO_SECRET', 'sk_live_0710330e90d14fd3b66b2aacdf51148c');
    $pai      = ((string) ($ls['payment_account_identifier'] ?? '')) ?: (string) envv('IREMBO_PAI', '');
    // $pai      = envv('IREMBO_PAI',    'ZAZAHC_RWF');

    // 👇 NEW: allow overriding the callback via env; default to the URL you tested
    $callback = envv(
      'IREMBO_CALLBACK_URL',
      'https://api.medisoft.rw/api/irembo/webhook/6cc8034f-64ed-44b1-922a-a40cab2fa84e'
    );

    $itemCode = isset($_POST['irembo_item_code']) && $_POST['irembo_item_code'] !== ''
      ? trim((string)$_POST['irembo_item_code'])
      : (((string) ($ls['item_code'] ?? '')) ?: (string) envv('IREMBO_ITEM_CODE', ''));
      // : envv('IREMBO_ITEM_CODE', 'PC-87d7bff8d4');

    $this->logIrembo(sprintf(
      'CFG env=PRODUCTION sandbox=no api=%s pai=%s item=%s secret_set=%s callback=%s',
      $API_BASE,
      $pai ?: '<empty>',
      $itemCode,
      $secret !== '' ? 'yes' : 'no',
      $callback
    ));

    return [
      'USE_SANDBOX'   => false,
      'ENV'           => 'live',
      'API_BASE'      => $API_BASE,       // ends with /payments
      'CHECKOUT_BASE' => $CHECKOUT_BASE,  // https://checkout.irembopay.com
      'SECRET'        => $secret,
      'API_VERSION'   => '2',
      'ACCOUNT_LABEL' => 'RWF',
      'PAYMENT_ACCOUNT_IDENTIFIER' => $pai,
      'ITEM_CODE'     => $itemCode,
      'ENV_LABEL'     => 'PRODUCTION',
      // 👇 expose it to invoice payload
      'CALLBACK_URL'  => $callback,
    ];
  }

  /** Generic HTTP to Irembo, supports GET (no body) and POST (json body) */
  private function iremboRequest(string $method, string $path, ?array $body, array $cfg): array
  {
    $base = rtrim($cfg['API_BASE'], '/'); // e.g. .../payments
    $path = '/' . ltrim($path, '/');     // normalize leading slash

    // If base already ends with /payments and caller passed /payments/... strip the duplicate
    if (substr($base, -9) === '/payments' && strpos($path, '/payments/') === 0) {
      $path = substr($path, 9); // remove leading '/payments'
    }
    $url  = $base . $path;

    if (strtoupper($method) === 'GET') {
      $this->logIrembo("REQ GET {$url}");
    } else {
      $this->logIrembo("REQ {$method} {$url} | BODY=" . json_encode($body, JSON_UNESCAPED_SLASHES));
    }

    $ch = curl_init($url);
    $headers = [
      'Accept: application/json',
      'X-API-Version: ' . ($cfg['API_VERSION'] ?? '2'),
      'irembopay-secretKey: ' . ($cfg['SECRET'] ?? ''),
    ];
    if (strtoupper($method) !== 'GET') {
      $headers[] = 'Content-Type: application/json';
    }

    $opts = [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_CUSTOMREQUEST  => strtoupper($method),
      CURLOPT_HTTPHEADER     => $headers,
      CURLOPT_TIMEOUT        => 45,
    ];
    if ($body !== null && strtoupper($method) !== 'GET') {
      $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_SLASHES);
    }
    curl_setopt_array($ch, $opts);

    $res = curl_exec($ch);
    if ($res === false) {
      $err = curl_error($ch);
      curl_close($ch);
      $this->logIrembo("ERR CURL {$err}");
      throw new RuntimeException('Curl error: ' . $err);
    }
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $this->logIrembo("RES {$code} {$res}");
    $data = json_decode($res, true);

    if ($code >= 400) {
      $msg = is_array($data) ? ($data['message'] ?? $res) : $res;
      throw new RuntimeException("Irembo error {$code}: {$msg}");
    }
    if (!is_array($data)) throw new RuntimeException('Bad JSON from Irembo');
    return $data;
  }

  /** Create LIVE invoice */
  private function createIremboInvoice(
    int $amountRwf,
    int $clientId,
    string $pname,
    string $pphone,
    string $pemail
  ): array {
    $cfg = $this->buildIremboConfigFromRequest();

    if ($cfg['SECRET'] === '') {
      return ['ok' => false, 'error' => 'Missing secretKey (live)'];
    }
    if ($cfg['PAYMENT_ACCOUNT_IDENTIFIER'] === '') {
      return ['ok' => false, 'error' => 'Missing Payment Account Identifier (PAI)'];
    }

    // Normalize phone for the invoice customer field (not strictly required, but cleaner)
    try {
      $pphone = $this->normalizeRwPhone($pphone);
    } catch (\Throwable $e) {
      // Fallback to a safe default if provided phone is malformed
      $pphone = '0780000000';
    }

    $txId = isset($_POST['transactionId']) && $_POST['transactionId'] !== ''
      ? preg_replace('~[^A-Za-z0-9\-_]~', '', (string)$_POST['transactionId'])
      : ('PRD-' . $clientId . '-' . time());

    $payload = [
      "transactionId"            => $txId,
      "paymentAccountIdentifier" => $cfg['PAYMENT_ACCOUNT_IDENTIFIER'],
      "customer" => [
        "email"       => $pemail !== '' ? $pemail : 'user@email.com',
        "phoneNumber" => $pphone !== '' ? $pphone : '0780000000',
        "name"        => $pname  !== '' ? $pname  : ('Client #' . $clientId),
      ],
      "paymentItems" => [[
        "unitAmount" => $amountRwf,
        "quantity"   => 1,
        "code"       => $cfg['ITEM_CODE'],
      ]],
      "description" => "co-payment",
      "expiryAt"    => date('c', strtotime('+2 days')),
      "language"    => "EN",

      //  IMPORTANT: tell Irembo where to POST the payment notification
      "callbackUrl" => $cfg['CALLBACK_URL'],
    ];

    $resp = $this->iremboRequest('POST', '/invoices', $payload, $cfg);

    $invoiceNumber  = $resp['data']['invoiceNumber']  ?? null;
    $paymentLinkUrl = $resp['data']['paymentLinkUrl'] ?? null;
    $paymentStatus  = $resp['data']['paymentStatus']  ?? 'NEW';

    if (!$paymentLinkUrl && $invoiceNumber) {
      $paymentLinkUrl = rtrim($cfg['CHECKOUT_BASE'], '/') . '/' . $invoiceNumber;
    }

    if ($invoiceNumber) {
      return [
        'ok'             => true,
        'checkout_url'   => $paymentLinkUrl,
        'invoiceNumber'  => $invoiceNumber,
        'paymentLinkUrl' => $paymentLinkUrl,
        'paymentStatus'  => $paymentStatus,
        'amount'         => (int)($resp['data']['amount'] ?? $payload['paymentItems'][0]['unitAmount']),
        'transactionId'  => $resp['data']['transactionId'] ?? $payload['transactionId'],
        'env'            => 'PRODUCTION',
      ];
    }

    return ['ok' => false, 'error' => 'Unexpected response from Irembo (no invoiceNumber)'];
  }

  /** GET /invoices/{ref} */
  public function getInvoiceStatus(): array
  {
    $ref = $_GET['ref'] ?? $_POST['ref'] ?? '';
    if ($ref === '') return ['status' => 'error', 'message' => 'Missing ref'];
    $cfg = $this->buildIremboConfigFromRequest();
    $resp = $this->iremboRequest('GET', '/invoices/' . rawurlencode($ref), null, $cfg);
    return ['status' => 'success', 'data' => $resp['data'] ?? $resp];
  }

  /** POST /transactions/initiate (server-side MoMo push) */
  public function initiatePush(): array
  {
    $invoice = $_POST['invoiceNumber'] ?? '';
    $phone   = $_POST['phone'] ?? '';
    $provIn  = $_POST['provider'] ?? '';

    if (!$invoice || !$phone) {
      return ['status' => 'error', 'message' => 'invoiceNumber and phone are required'];
    }

    // Normalize and infer provider if needed
    try {
      $msisdn = $this->normalizeRwPhone($phone);
    } catch (\Throwable $e) {
      return ['status' => 'error', 'message' => $e->getMessage()];
    }

    $provider = strtoupper(trim($provIn));
    if ($provider === '' || $provider === 'AUTO') {
      $g = $this->guessProviderFromPhone($msisdn);
      if (!$g) return ['status' => 'error', 'message' => 'Cannot infer provider from phone'];
      $provider = $g;
    }

    if (!in_array($provider, ['MTN', 'AIRTEL'], true)) {
      return ['status' => 'error', 'message' => 'Provider must be MTN or AIRTEL'];
    }

    $cfg = $this->buildIremboConfigFromRequest();
    $body = [
      'accountIdentifier' => $msisdn,
      'paymentProvider'   => $provider,
      'invoiceNumber'     => $invoice,
    ];

    try {
      $this->logIrembo("PUSH attempt invoice={$invoice} provider={$provider} msisdn={$msisdn}");
      $res = $this->iremboRequest('POST', '/transactions/initiate', $body, $cfg);
      return ['status' => 'success', 'data' => $res['data'] ?? $res];
    } catch (\Throwable $e) {
      // Return the real reason (maps to Irembo error codes)
      return ['status' => 'error', 'message' => $e->getMessage()];
    }
  }

  /* ---------------- Core flow ---------------- */
  public function insertTmAndReceipt(): array
  {
    $this->db->beginTransaction();


    try {
      $client_id  = isset($_POST['client_id']) ? (int)$_POST['client_id'] : null;
      $voucher_no = isset($_POST['voucher_no']) ? (int)$_POST['voucher_no'] : 0;
      $service    = $_POST['service'] ?? null;

      $date       = $_POST['date'] ?? date('Y-m-d');
      $period     = date('F-Y', strtotime($date));

      $user       = $_POST['user'] ?? '';
      $item       = $_POST['tm_item'] ?? ('TM-' . ($_POST['insu'] ?? 'UNKNOWN'));
      $type       = $_POST['tm_type'] ?? ($_POST['type'] ?? 'TM');

      $unityp     = isset($_POST['unityp']) ? (int)$_POST['unityp'] : 200;
      $tmAmb      = isset($_POST['ambulance']) ? (int)$_POST['ambulance'] : 0;
      $total_due  = isset($_POST['total_due']) ? (int)$_POST['total_due'] : null;
      $amountRwf  = ($total_due !== null && $total_due > 0) ? $total_due : ($unityp + $tmAmb);
      if ($amountRwf < 0) $amountRwf = 0;

      $custName   = $_POST['customer_name']  ?? ('Client #' . $client_id);
      $custPhone  = $_POST['customer_phone'] ?? '0780000000';
      $custEmail  = $_POST['customer_email'] ?? 'user@email.com';

      $insured    = 0;
      $quantity   = (int)($_POST['quantity'] ?? 1);
      $status     = 'finished';

      $missing = [];
      if (!$client_id) $missing[] = 'client_id';
      if (!$date)      $missing[] = 'date';
      if (!$service)   $missing[] = 'service';
      if (!$user)      $missing[] = 'user';

      if (!empty($missing)) {
        throw new Exception("Missing required fields: " . implode(', ', $missing));
      }
      // $paymentType = $_POST['payment_type'] ?? 'IREMBO';
      $paymentType = strtoupper(trim($_POST['payment_type'] ?? ''));

      // If nothing selected, treat as CASH
      if ($paymentType === '') {
        $paymentType = 'CASH';
      } elseif (!in_array($paymentType, ['IREMBO', 'CASH'], true)) {
        throw new Exception("Invalid payment_type. Must be IREMBO or CASH");
      }


      $iremboNormalized = null;
      $iremboError = null;

      if ($paymentType === 'IREMBO' && $amountRwf > 0) {
        $ires = $this->createIremboInvoice($amountRwf, $client_id, $custName, $custPhone, $custEmail);

        if (!empty($ires['ok'])) {
          $iremboNormalized = [
            'checkout_url'   => $ires['checkout_url'],
            'invoiceNumber'  => $ires['invoiceNumber'] ?? null,
            'paymentLinkUrl' => $ires['paymentLinkUrl'] ?? $ires['checkout_url'],
            'paymentStatus'  => $ires['paymentStatus'] ?? 'NEW',
            'env'            => $ires['env'] ?? null,
            'transactionId'  => $ires['transactionId'] ?? null,
          ];
        } else {
          $iremboError = ['status' => 0, 'error' => $ires['error'] ?? 'Unknown error'];
        }
      } elseif ($paymentType === 'IREMBO') {
        $iremboError = ['status' => 0, 'error' => 'Amount is 0 RWF; not calling Irembo'];
      }
      // If Irembo was requested but failed, we stop here and return the error (no receipt created)
      // If Irembo requested but invoice creation failed
      if ($paymentType === 'IREMBO' && !$iremboNormalized) {

        throw new Exception(
          $iremboError['error'] ?? 'Failed to create Irembo invoice.'
        );
      }

      // Insert/ensure orders
      $checkSql = "SELECT order_id, unityp, status
        FROM orders
        WHERE client_id = :client_id AND item = :item AND date = :date AND deleted = 0 LIMIT 1  ";

      $checkStmt = $this->db->prepare($checkSql);

      $checkStmt->execute([
        ':client_id' => $client_id,
        ':item'      => $item,
        ':date'      => $date
      ]);

      $existingTM = $checkStmt->fetch(PDO::FETCH_ASSOC);

      $existingOrderId = null;
      $isNewTM = false;

      if ($existingTM) {

        $existingOrderId = $existingTM['order_id'];

        /*
    |--------------------------------------------------------------------------
    | TM EXISTS BUT NOT PAID YET
    |--------------------------------------------------------------------------
    */

        if (
          $existingTM['status'] === 'finished' &&
          (float)$existingTM['unityp'] != (float)$unityp
        ) {

          $updateTM = $this->db->prepare("
            UPDATE orders
            SET unityp = :unityp,
                quantity = :quantity,
                service = :service,
                user = :user
            WHERE order_id = :order_id
        ");

          $updateTM->execute([
            ':unityp'   => $unityp,
            ':quantity' => $quantity,
            ':service'  => $service,
            ':user'     => $user,
            ':order_id' => $existingOrderId
          ]);
        }
      } else {

        /*
    |--------------------------------------------------------------------------
    | INSERT NEW TM
    |--------------------------------------------------------------------------
    */

        $insertSql = "INSERT INTO orders (client_id,voucher_no,item,type,unityp,quantity,service,period,
        date,status,insured, user)
    VALUES
    (:client_id,:voucher_no,:item,:type,:unityp,:quantity,:service,:period,:date,:status,:insured,:user )";

        $insertStmt = $this->db->prepare($insertSql);

        $insertStmt->execute([
          ':client_id' => $client_id,
          ':voucher_no' => $voucher_no,
          ':item'      => $item,
          ':type'      => $type,
          ':unityp'    => $unityp,
          ':quantity'  => $quantity,
          ':service'   => $service,
          ':period'    => $period,
          ':date'      => $date,
          ':status'    => $status,
          ':insured'   => $insured,
          ':user'      => $user
        ]);

        $existingOrderId = $this->db->lastInsertId();
        $isNewTM = true;
      }

      if ($tmAmb > 0) {

        $ambCheck = $this->db->prepare("SELECT order_id, unityp, status
        FROM orders
        WHERE client_id = :client_id AND item = 'TM-AMB' AND date = :date AND deleted = 0 LIMIT 1 ");

        $ambCheck->execute([
          ':client_id' => $client_id,
          ':date'      => $date
        ]);

        $existingAmb = $ambCheck->fetch(PDO::FETCH_ASSOC);

        if ($existingAmb) {

          if (
            $existingAmb['status'] === 'finished'
            && (float)$existingAmb['unityp'] != (float)$tmAmb
          ) {

            $updateAmb = $this->db->prepare("
                UPDATE orders
                SET unityp = :unityp
                WHERE order_id = :order_id
            ");

            $updateAmb->execute([
              ':unityp'   => $tmAmb,
              ':order_id' => $existingAmb['order_id']
            ]);
          }
        } else {

          $insertAmbStmt = $this->db->prepare("INSERT INTO orders(client_id,voucher_no,item,type,unityp,quantity,
                service,period,date,status,insured,user)
            VALUES
            (:client_id,:voucher_no,'TM-AMB',:type,:unityp,1,:service,:period,:date,:status,:insured,:user)
        ");

          $insertAmbStmt->execute([
            ':client_id' => $client_id,
            ':voucher_no' => $voucher_no,
            ':type'      => $type,
            ':unityp'    => $tmAmb,
            ':service'   => $service,
            ':period'    => $period,
            ':date'      => $date,
            ':status'    => $status,
            ':insured'   => $insured,
            ':user'      => $user
          ]);
        }
      }
      // Irembo: orders have been created, wait for payment confirmation
      if ($paymentType === 'IREMBO') {

        $this->db->commit();

        return [
          "status"  => "success",
          "message" => $isNewTM
            ? "TM inserted. Awaiting Irembo payment."
            : "TM updated/existing. Awaiting Irembo payment.",

          "irembo"  => [
            'checkout_url'   => $iremboNormalized['checkout_url'],
            'invoiceNumber'  => $iremboNormalized['invoiceNumber'] ?? null,
            'paymentLinkUrl' => $iremboNormalized['paymentLinkUrl']
              ?? $iremboNormalized['checkout_url'],
          ]
        ];
      }

      // ✅ CASH = immediately paid
      // If NOT IREMBO → mark as paid immediately
      if (strtoupper($paymentType) !== 'IREMBO') {

        $stmt = $this->db->query("SELECT MAX(receipt_id) AS last_id FROM receipts");
        $last = $stmt->fetch(PDO::FETCH_ASSOC);
        $new_receipt_id = ($last && $last['last_id']) ? ((int)$last['last_id'] + 1) : 1;

        $orders = $this->db->prepare("
        SELECT order_id
        FROM orders
        WHERE client_id = :client_id
          AND date = :date
          AND status = 'finished'
          AND deleted = 0
        ");

        $orders->execute([
          ':client_id' => $client_id,
          ':date'      => $date
        ]);

        $orderList = $orders->fetchAll(PDO::FETCH_COLUMN);

        if (empty($orderList)) {
          throw new Exception("No finished orders found for receipt.");
        }

        $insertReceipt = $this->db->prepare("
        INSERT INTO receipts
        (receipt_id, client_id, order_id, receipt_date)
        VALUES
        (:receipt_id, :client_id, :order_id, :receipt_date)
       ");

        foreach ($orderList as $order_id) {
          $insertReceipt->execute([
            ':receipt_id'  => $new_receipt_id,
            ':client_id'   => $client_id,
            ':order_id'    => (int)$order_id,
            ':receipt_date' => $date
          ]);
        }

        if ($this->columnExists('receipts', 'irembo_status')) {
          $this->db->prepare("
            UPDATE receipts
            SET irembo_status = 0
            WHERE receipt_id = :rid
        ")->execute([
            ':rid' => $new_receipt_id
          ]);
        }

        $this->db->prepare("UPDATE orders  SET status = 1 WHERE client_id = :cid  AND date = :date AND status = 'finished' ")->execute([
          ':cid'  => $client_id,
          ':date' => $date
        ]);
        $this->db->commit();

        return [
          "status"      => "success",
          "message"     => $existingOrderId
            ? "TM already existed, skipped insert. Receipt created."
            : "TM inserted and receipt created.",
          "receipt_id"  => $new_receipt_id,
          "total_items" => count($orderList),
          "irembo"      => null,
        ];
      }

      // Mark orders as processed
      // $update = $this->db->prepare("UPDATE orders SET status = 1
      //   WHERE client_id=:client_id AND date=:date AND status='finished'");
      // $update->execute([':client_id' => $client_id, ':date' => $date]);



      $this->db->commit();
      return [
        "status"  => "success",
        "message" => $existingOrderId
          ? "TM already existed, skipped insert. Awaiting Irembo payment."
          : "TM inserted. Awaiting Irembo payment.",
        "irembo"  => $iremboNormalized,
      ];
    } catch (Exception $e) {
      $this->db->rollBack();
      return ['status' => 'error', 'message' => $e->getMessage()];
    }
  }

  /* ---------------- Webhook endpoint ---------------- */
  public function handleIremboNotify(): void
  {
    $hdr = $_SERVER['HTTP_IREMBOPAY_SIGNATURE'] ?? '';
    $raw = file_get_contents('php://input') ?: '';

    if (!verifyIremboHardcoded($raw, $hdr, 300, $this->db)) {
      $this->logIrembo('WEBHOOK invalid signature or stale timestamp');
      json_response(['status' => 'error', 'message' => 'invalid signature'], 401);
    }

    $json = json_decode($raw, true);
    if (!is_array($json)) json_response(['status' => 'error', 'message' => 'bad json'], 400);

    $data   = $json['data'] ?? [];
    $inv    = $data['invoiceNumber']   ?? null;
    $status = $data['paymentStatus']   ?? null;
    $txid   = $data['transactionId']   ?? null;
    $amount = $data['amount']          ?? null;
    $curr   = $data['currency']        ?? null;
    $paidAt = $data['paidAt']          ?? null;
    // ✅ Mark orders as PAID only when Irembo confirms payment
    if ($status === 'PAID') {
      $this->db->prepare("
    UPDATE orders o
    JOIN receipts r ON r.order_id = o.order_id
    SET o.status = 1
    WHERE r.irembo_invoice = :inv
  ")->execute([':inv' => $inv]);
    }


    if (!$inv) json_response(['status' => 'error', 'message' => 'missing invoiceNumber'], 400);

    $sets = [];
    $params = [':inv' => $inv];

    if ($this->columnExists('receipts', 'irembo_status') && $status !== null) {
      $sets[] = "irembo_status = :st";
      $params[':st'] = $status;
    }
    if ($this->columnExists('receipts', 'irembo_txid') && $txid !== null) {
      $sets[] = "irembo_txid = :tx";
      $params[':tx'] = $txid;
    }
    if ($this->columnExists('receipts', 'paid_amount') && $amount !== null) {
      $sets[] = "paid_amount = :amt";
      $params[':amt'] = (int)$amount;
    }
    if ($this->columnExists('receipts', 'currency') && $curr !== null) {
      $sets[] = "currency = :cur";
      $params[':cur'] = $curr;
    }
    if ($this->columnExists('receipts', 'paid_at') && $paidAt !== null) {
      $ts = strtotime($paidAt);
      $sets[] = "paid_at = :pt";
      $params[':pt'] = $ts ? date('Y-m-d H:i:s', $ts) : date('Y-m-d H:i:s');
    }

    if (!empty($sets)) {
      $sql = "UPDATE receipts SET " . implode(', ', $sets) . " WHERE irembo_invoice = :inv";
      $st  = $this->db->prepare($sql);
      $st->execute($params);
    }

    $this->logIrembo("WEBHOOK OK invoice={$inv} status={$status} tx={$txid}");
    http_response_code(204);
    exit;
  }
}

/* ---------------- Router ---------------- */
/* Skipped when another endpoint (app/api/pay_visit.php) defines IREMBO_API_AS_LIBRARY and only wants the Complete class. */
if (!defined('IREMBO_API_AS_LIBRARY')) {
$ctype = $_SERVER['CONTENT_TYPE'] ?? '';
$raw = '';
$payload = [];
if (stripos($ctype, 'application/json') !== false) {
  $raw = file_get_contents('php://input') ?: '';
  $json = json_decode($raw, true);
  if (json_last_error() === JSON_ERROR_NONE && is_array($json)) $payload = $json;
} else {
  $payload = $_POST ?: [];
  if (!$payload && !empty($_GET)) $payload = $_GET;
}

$action = isset($payload['action']) ? trim(strtolower((string)$payload['action'])) : 'insert_tm_and_receipt';

try {
  $complete = new Complete();

  switch ($action) {
    case 'insert_tm_and_receipt':
      $resp = $complete->insertTmAndReceipt();
      if (!isset($resp['irembo']) && isset($resp['invoiceNumber'])) {
        $resp['irembo'] = [
          'checkout_url'   => $resp['paymentLinkUrl'] ?? ($resp['invoiceNumber'] ? $resp['invoiceNumber'] : null),
          'invoiceNumber'  => $resp['invoiceNumber'] ?? null,
          'paymentLinkUrl' => $resp['paymentLinkUrl'] ?? null
        ];
      }
      json_response($resp, ($resp['status'] ?? '') === 'success' ? 200 : 422);

    case 'get_invoice_status':
      $resp = $complete->getInvoiceStatus();
      json_response($resp, ($resp['status'] ?? '') === 'success' ? 200 : 422);

    case 'initiate_push':
      $resp = $complete->initiatePush();
      json_response($resp, ($resp['status'] ?? '') === 'success' ? 201 : 400);

    case 'irembo_notify':
      $complete->handleIremboNotify();
      break;

    default:
      json_response(['status' => 'error', 'message' => 'Unknown action'], 400);
  }
} catch (Throwable $e) {
  json_response(['status' => 'error', 'message' => $e->getMessage()], 500);
}
}
