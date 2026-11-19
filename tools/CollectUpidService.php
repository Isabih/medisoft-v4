<?php

require_once __DIR__ . '/../rhie/config/upid_filter.php';

class CollectUpidService
{
  private PDO $db;
  private string $hieUrl;
  private string $hieUser;
  private string $hiePass;
  private string $fosaid;

  public function __construct(PDO $db, array $hieCreds)
  {
    $this->db = $db;
    $this->hieUrl = rtrim($hieCreds['url'] ?? '', '/');
    $this->hieUser = $hieCreds['username'] ?? '';
    $this->hiePass = $hieCreds['password'] ?? '';
    $this->fosaid = $this->loadFosaid();
  }

  private function loadFosaid(): string
  {
    $stmt = $this->db->query('SELECT fosaid FROM address WHERE address_id = 1 LIMIT 1');
    $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;

    return str_pad((string) ($row['fosaid'] ?? '0'), 4, '0', STR_PAD_LEFT);
  }

  public function findInvalidUpids(int $limit = 500, int $offset = 0): array
  {
    $sql = "SELECT
              up.upid_id,
              up.upid,
              up.document_type,
              up.document_number,
              up.patient_id,
              up.client_id,
              up.status,
              up.created_at,
              up.updated_at,
              p.beneficiary,
              p.nida AS patient_nida
            FROM upid_patients up
            LEFT JOIN patients p ON p.patient_id = up.patient_id
            WHERE up.upid LIKE 'UP%'
               OR up.upid REGEXP '[[:space:]]'
               OR up.upid != TRIM(up.upid)
            ORDER BY up.upid_id ASC
            LIMIT :limit OFFSET :offset";

    $stmt = $this->db->prepare($sql);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$row) {
      $row['issues'] = $this->classifyIssues($row['upid']);
      $row['sanitized_upid'] = rhieSanitizeUpid($row['upid']);
      $row['collect_plan'] = $this->describeCollectPlan($row);
    }
    unset($row);

    return $rows;
  }

  public function countInvalidUpids(): int
  {
    $sql = "SELECT COUNT(*) FROM upid_patients up
            WHERE up.upid LIKE 'UP%'
               OR up.upid REGEXP '[[:space:]]'
               OR up.upid != TRIM(up.upid)";

    return (int) $this->db->query($sql)->fetchColumn();
  }

  public function classifyIssues(?string $upid): array
  {
    $issues = [];
    $raw = (string) ($upid ?? '');

    if ($raw === '') {
      $issues[] = 'empty';
      return $issues;
    }

    if (stripos($raw, 'UP') === 0) {
      $issues[] = 'system_temp';
    }

    if (preg_match('/\s/u', $raw)) {
      $issues[] = 'has_spaces';
    }

    if ($raw !== trim($raw)) {
      $issues[] = 'needs_trim';
    }

    $clean = rhieSanitizeUpid($raw);
    if ($clean !== null && $clean !== $raw && !in_array('has_spaces', $issues, true)) {
      $issues[] = 'invalid_chars';
    }

    return $issues;
  }

  private function describeCollectPlan(array $row): string
  {
    $docType = $this->normalizeDocType($row['document_type'] ?? '');
    $docNumber = trim((string) ($row['document_number'] ?? ''));
    $nida = preg_replace('/\D+/', '', (string) ($row['patient_nida'] ?? ''));

    if ($docType !== '' && $docNumber !== '') {
      return "HIE lookup via {$docType}";
    }

    if (strlen($nida) === 16) {
      return 'HIE lookup via NID (from patient record)';
    }

    return 'HIE lookup via new TEMPID (unknown patient)';
  }

  private function normalizeDocType(?string $type): string
  {
    $t = strtoupper(trim((string) $type));

    return match ($t) {
      'NID', 'NIDA' => 'NID',
      'UPI', 'UPID' => 'UPI',
      'TEMPID' => 'TEMPID',
      default => $t,
    };
  }

  public function collectUpid(int $upidId): array
  {
    $stmt = $this->db->prepare(
      "SELECT up.upid_id, up.upid, up.document_type, up.document_number,
              up.patient_id, up.client_id, up.status,
              p.beneficiary, p.nida AS patient_nida
       FROM upid_patients up
       LEFT JOIN patients p ON p.patient_id = up.patient_id
       WHERE up.upid_id = ?
       LIMIT 1"
    );
    $stmt->execute([$upidId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
      return [
        'success' => false,
        'upid_id' => $upidId,
        'message' => 'Record not found.',
      ];
    }

    $before = [
      'upid' => $row['upid'],
      'document_type' => $row['document_type'],
      'document_number' => $row['document_number'],
      'status' => $row['status'],
      'issues' => $this->classifyIssues($row['upid']),
    ];

    $sanitized = rhieSanitizeUpid($row['upid']);
    if (
      $sanitized !== null
      && $sanitized !== $row['upid']
      && !rhieUpidIsExcluded($sanitized)
      && stripos($row['upid'], 'UP') !== 0
    ) {
      return $this->applyLocalFix($row, $before, $sanitized, 'Sanitized whitespace/invalid characters locally.');
    }

    if (!rhieUpidIsExcluded($row['upid']) && !preg_match('/\s/u', $row['upid']) && $row['upid'] === trim($row['upid'])) {
      return [
        'success' => false,
        'upid_id' => $upidId,
        'before' => $before,
        'message' => 'UPID does not need HIE collection.',
      ];
    }

    [$docType, $docNumber, $docSource] = $this->resolveDocument($row);

    if ($docType === 'UPI') {
      $hieResult = $this->fetchFromClientRegistry($docNumber);
    } else {
      $hieResult = $this->fetchFromGetCitizen($docType, $docNumber);
    }

    if (!$hieResult['success']) {
      return [
        'success' => false,
        'upid_id' => $upidId,
        'before' => $before,
        'document_used' => ['type' => $docType, 'number' => $docNumber, 'source' => $docSource],
        'message' => $hieResult['message'],
      ];
    }

    $newUpid = rhieSanitizeUpid($hieResult['upid']);
    if ($newUpid === null || rhieUpidIsExcluded($newUpid)) {
      return [
        'success' => false,
        'upid_id' => $upidId,
        'before' => $before,
        'document_used' => ['type' => $docType, 'number' => $docNumber, 'source' => $docSource],
        'message' => 'HIE returned another temporary or invalid UPID. Try again when HIE is online.',
      ];
    }

    if ($this->upidExistsForOtherPatient($newUpid, (int) $row['upid_id'])) {
      return [
        'success' => false,
        'upid_id' => $upidId,
        'before' => $before,
        'message' => "UPID {$newUpid} already belongs to another patient.",
      ];
    }

    $newDocType = $hieResult['document_type'] ?? $docType;
    $newDocNumber = $hieResult['document_number'] ?? $docNumber;

    return $this->applyUpdate(
      $row,
      $before,
      $newUpid,
      $newDocType,
      $newDocNumber,
      'Collected from HIE (' . ($hieResult['source'] ?? 'HIE') . ", via {$docSource})."
    );
  }

  private function resolveDocument(array $row): array
  {
    $docType = $this->normalizeDocType($row['document_type'] ?? '');
    $docNumber = trim((string) ($row['document_number'] ?? ''));

    if ($docType !== '' && $docNumber !== '' && $docNumber !== '0') {
      return [$docType, $docNumber, 'upid_patients'];
    }

    $nida = preg_replace('/\D+/', '', (string) ($row['patient_nida'] ?? ''));
    if (strlen($nida) === 16) {
      return ['NID', $nida, 'patients.nida'];
    }

    $patientId = (int) ($row['patient_id'] ?: $row['client_id']);
    $random = random_int(1000, 9999);
    $idPart = str_pad((string) max($patientId, 1), 4, '0', STR_PAD_LEFT);
    $tempId = "TP-{$idPart}-{$this->fosaid}-{$random}";

    return ['TEMPID', $tempId, 'generated_tempid'];
  }

  private function fetchFromGetCitizen(string $documentType, string $documentNumber): array
  {
    if ($this->hieUrl === '') {
      return ['success' => false, 'message' => 'HIE URL is not configured.'];
    }

    $payload = json_encode([
      'documentType' => $documentType,
      'documentNumber' => $documentNumber,
      'fosaid' => $this->fosaid,
    ]);

    $ch = curl_init($this->hieUrl . '/api/v1/citizens/getCitizen');
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_POST => true,
      CURLOPT_POSTFIELDS => $payload,
      CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
      CURLOPT_USERPWD => $this->hieUser . ':' . $this->hiePass,
      CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($payload),
      ],
      CURLOPT_CONNECTTIMEOUT => 10,
      CURLOPT_TIMEOUT => 30,
      CURLOPT_SSL_VERIFYPEER => false,
      CURLOPT_SSL_VERIFYHOST => false,
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false || $httpCode === 0) {
      return ['success' => false, 'message' => 'HIE unreachable: ' . ($curlError ?: 'connection failed')];
    }

    $decoded = json_decode($response, true);
    if ($httpCode !== 200 || ($decoded['status'] ?? '') !== 'ok') {
      return [
        'success' => false,
        'message' => $decoded['message'] ?? "HIE error (HTTP {$httpCode})",
      ];
    }

    $upi = $decoded['data']['upi'] ?? null;
    if (!$upi) {
      return ['success' => false, 'message' => 'HIE response did not include a UPID.'];
    }

    return [
      'success' => true,
      'upid' => $upi,
      'source' => 'getCitizen',
      'document_type' => $documentType,
      'document_number' => $documentNumber,
    ];
  }

  private function fetchFromClientRegistry(string $upid): array
  {
    if ($this->hieUrl === '') {
      return ['success' => false, 'message' => 'HIE URL is not configured.'];
    }

    $url = $this->hieUrl . '/clientregistry/Patient?identifier=' . urlencode($upid);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_HTTPHEADER => [
        'Authorization: Basic ' . base64_encode($this->hieUser . ':' . $this->hiePass),
        'Accept: application/json',
      ],
      CURLOPT_CONNECTTIMEOUT => 10,
      CURLOPT_TIMEOUT => 30,
      CURLOPT_SSL_VERIFYPEER => false,
      CURLOPT_SSL_VERIFYHOST => false,
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
      return ['success' => false, 'message' => "Client Registry error (HTTP {$httpCode})"];
    }

    $decoded = json_decode($response, true);
    $resource = $decoded['entry'][0]['resource'] ?? null;
    if (!$resource) {
      return ['success' => false, 'message' => 'Patient not found in Client Registry.'];
    }

    $identifier = $resource['id'] ?? null;
    if (!$identifier) {
      return ['success' => false, 'message' => 'Client Registry response missing UPID.'];
    }

    return [
      'success' => true,
      'upid' => $identifier,
      'source' => 'CLIENT_REGISTRY',
      'document_type' => 'UPI',
      'document_number' => $upid,
    ];
  }

  private function upidExistsForOtherPatient(string $upid, int $currentUpidId): bool
  {
    $stmt = $this->db->prepare(
      'SELECT COUNT(*) FROM upid_patients WHERE upid = ? AND upid_id != ?'
    );
    $stmt->execute([$upid, $currentUpidId]);

    return (int) $stmt->fetchColumn() > 0;
  }

  private function applyLocalFix(array $row, array $before, string $newUpid, string $message): array
  {
    return $this->applyUpdate(
      $row,
      $before,
      $newUpid,
      $row['document_type'],
      $row['document_number'],
      $message
    );
  }

  private function applyUpdate(
    array $row,
    array $before,
    string $newUpid,
    ?string $docType,
    ?string $docNumber,
    string $message
  ): array {
    $oldUpid = $row['upid'];
    $clientId = (int) $row['client_id'];
    $upidId = (int) $row['upid_id'];

    try {
      $this->db->beginTransaction();

      $stmt = $this->db->prepare(
        'UPDATE upid_patients
         SET upid = ?, document_type = ?, document_number = ?, status = 1, updated_at = NOW()
         WHERE upid_id = ?'
      );
      $stmt->execute([$newUpid, $docType, $docNumber, $upidId]);

      $this->propagateUpid($oldUpid, $newUpid, $clientId);

      $this->db->commit();

      return [
        'success' => true,
        'upid_id' => $upidId,
        'before' => $before,
        'after' => [
          'upid' => $newUpid,
          'document_type' => $docType,
          'document_number' => $docNumber,
          'status' => 1,
        ],
        'message' => $message,
      ];
    } catch (Throwable $e) {
      if ($this->db->inTransaction()) {
        $this->db->rollBack();
      }

      return [
        'success' => false,
        'upid_id' => $upidId,
        'before' => $before,
        'message' => 'Database update failed: ' . $e->getMessage(),
      ];
    }
  }

  private function propagateUpid(string $oldUpid, string $newUpid, int $clientId): void
  {
    $tables = [
      'encounter_main' => 'client_id',
      'encounter_patients' => 'client_id',
      'encounters' => 'client_id',
    ];

    foreach ($tables as $table => $clientColumn) {
      if (!$this->tableExists($table)) {
        continue;
      }

      $sql = "UPDATE {$table} SET upid = ? WHERE upid = ? AND {$clientColumn} = ?";
      $stmt = $this->db->prepare($sql);
      $stmt->execute([$newUpid, $oldUpid, $clientId]);
    }

    if ($this->tableExists('upids')) {
      $stmt = $this->db->prepare(
        'UPDATE upids SET upid = ?, status = 1, updated_at = NOW()
         WHERE upid = ? AND (client_id = ? OR client_id = 0)'
      );
      $stmt->execute([$newUpid, $oldUpid, $clientId]);
    }
  }

  private function tableExists(string $table): bool
  {
    $stmt = $this->db->prepare(
      'SELECT COUNT(*) FROM information_schema.tables
       WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $stmt->execute([$table]);

    return (int) $stmt->fetchColumn() > 0;
  }

  public function collectPending(int $limit = 25): array
  {
    $limit = max(1, min(100, $limit));
    $rows = $this->findInvalidUpids($limit, 0);
    $results = [];
    $ok = 0;
    $fail = 0;

    foreach ($rows as $row) {
      $result = $this->collectUpid((int) $row['upid_id']);
      $result['patient_label'] = $row['beneficiary'] ?? ('ID ' . $row['patient_id']);
      $results[] = $result;

      if (!empty($result['success'])) {
        $ok++;
      } else {
        $fail++;
      }
    }

    return [
      'success' => true,
      'processed' => count($results),
      'updated' => $ok,
      'failed' => $fail,
      'remaining' => $this->countInvalidUpids(),
      'results' => $results,
      'ran_at' => date('Y-m-d H:i:s'),
    ];
  }
}
