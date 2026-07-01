# Configuration Reference — RHIE Integration Platform v1.0.0

All configuration files and options for the RHIE Integration Platform.

---

## Configuration files

| File | Purpose | Production |
|------|---------|:----------:|
| `config/hie.php` (parent) | HIE URL, username, password | ✅ Required |
| `rhie-local/config/hie_client.php` | Endpoints, SSL, content types | ✅ Required |
| `rhie-local/config/batch_config.php` | Batch limits, locks, logging paths | ✅ Required |
| `rhie-local/config/rebuild.php` | Cutover date, status semantics | ✅ Required |
| `rhie-local/config/upid_filter.php` | UPID validation rules | ✅ Required |
| `rhie-local/config/date_helper.php` | ISO 8601 date formatting | ✅ Required |
| `rhie-local/config/fhir.php` | Consent/consultation only | ⚠️ Not used by Phases 1–9 |

---

## `config/hie.php` (parent directory)

**Path:** `/opt/lampp/htdocs/hie/medisoft/config/hie.php`

| Option | Type | Default (dev) | Production |
|--------|------|---------------|------------|
| `$production` | bool | `true` | `true` |
| `$hie_url` | string | `https://devhie.moh.gov.rw:5000` | Production HIE URL |
| `$hie_username` | string | `MRS_MEDISOFT` | Facility credentials |
| `$hie_password` | string | (hardcoded) | **Use env var** |

### Recommended production pattern

```php
$production = true;
$hie_url      = getenv('HIE_URL')      ?: 'https://devhie.moh.gov.rw:5000';
$hie_username = getenv('HIE_USERNAME') ?: 'MRS_MEDISOFT';
$hie_password = getenv('HIE_PASSWORD') ?: '';
```

---

## `config/hie_client.php`

| Option | Type | Default | Description |
|--------|------|---------|-------------|
| `base_url` | string | From `hie.php` | HIE base URL (no trailing slash) |
| `username` | string | From `hie.php` | Basic auth username |
| `password` | string | From `hie.php` | Basic auth password |
| `verify_ssl` | bool | `false` | SSL certificate verification |

### Endpoint definitions

Each endpoint block contains:

| Key | Value |
|-----|-------|
| `endpoint` | Path (e.g. `/shr/MedicationRequest`) |
| `method` | `POST` |
| `content_type` | `application/fhir+json` |
| `accept` | `application/fhir+json` |
| `auth` | `basicAuth` |

| Config key | FHIR resource | Phase |
|------------|---------------|------:|
| `patient` | Client Registry Patient | 2 |
| `visit_encounter` | Encounter | 3 |
| `transfer_encounter` | Encounter/transfer | 4 |
| `observation_consultation` | Observation/consultation | 5 |
| `observation_vital_signs` | Observation/vital-signs | 6 |
| `condition` | Condition | 7 |
| `service_request_lab` | ServiceRequest/lab | 8 |
| `observation_lab_results` | Observation/lab-results | 8 |
| `medication_request` | MedicationRequest | 9 |
| `medication_administration` | MedicationAdministration | 9 |

**Production:** Set `verify_ssl => true`.

---

## `config/batch_config.php`

| Option | Type | Default | Description |
|--------|------|---------|-------------|
| `lock_dir` | string | `sys_get_temp_dir()` | File lock directory |
| `log_dir` | string | `rhie-local/logs/` | Log output directory |
| `metrics_file` | string | `logs/batch_metrics.jsonl` | Batch metrics |
| `status_file` | string | `logs/batch_status.json` | Last batch status |
| `max_execution_seconds` | int | `540` | PHP max execution (9 min) |
| `alert_runtime_seconds` | int | `480` | Alert threshold |
| `recommended_cron_minutes` | int | `15` | Suggested cron interval |
| `lock_ttl_seconds` | int | `7200` | Lock expiry (2 hours) |
| `use_db_lock` | bool | `true` | Use MySQL advisory lock |
| `max_facilities_per_run` | int | `2` | Multi-facility limit |
| `max_records_per_batch` | int | `25` | Records per batch run |
| `max_clients_registry_per_run` | int | `15` | Patients per registry run |
| `retry_batch_max_records` | int | `5` | Retry batch limit |
| `facility_state_file` | string | `/tmp/rhie_facility_offset.txt` | Facility rotation |
| `enable_transfer_batch` | bool | `false` | Transfer in master_batch |
| `transfer_batch_max_records` | int | `5` | Transfer batch limit |
| `memory_limit` | string | `256M` | PHP memory for batches |
| `master_lock_name` | string | `rhie_master_batch` | Master batch lock name |

---

## `config/rebuild.php`

| Option | Type | Default | Description |
|--------|------|---------|-------------|
| `start_date` | string | `2026-06-28` | Cutover date for generation |
| `swagger_path` | string | `docs/swagger.yaml` | OpenAPI spec path |
| `status.legacy` | int | `0` | Skip legacy rows |
| `status.uploaded` | int | `1` | Uploaded to HIE |
| `status.pending` | int | `2` | Pending upload |
| `status.error` | int | `3` | Upload error |
| `upid_status.pending` | int | `0` | UPID pending |
| `upid_status.retry` | int | `1` | UPID retry |
| `upid_status.uploaded` | int | `2` | UPID on HIE |
| `upid_status.error` | int | `3` | UPID error |
| `log_channel` | string | `rhie_rebuild` | Log prefix |
| `referral.month_extension_from_day` | int | `25` | Referral validity extension |

**Must match** `@rhie_cutover` in `sql/phase1_verify.sql`.

---

## `config/upid_filter.php`

UPID validation for patient selection:

- Excludes UPIDs starting with `UP`
- Requires format `NNNNNN-NNNN-NNNN`
- Applied in all GetPatientModel queries

---

## Environment variables (recommended)

| Variable | Required | Default | Description |
|----------|:--------:|---------|-------------|
| `RHIE_PROCESSING_START_DATE` | **Yes (prod)** | — | HC database pull date; see `docs/PRODUCTION_BASELINE.md` |
| `HIE_URL` | Prod | dev HIE URL | HIE base URL |
| `HIE_USERNAME` | Prod | — | Basic auth user |
| `HIE_PASSWORD` | Prod | — | Basic auth password |
| `HIE_VERIFY_SSL` | No | `false` | Enable SSL verification |
| `RHIE_LOG_DIR` | No | `rhie-local/logs/` | Log directory |
| `RHIE_MEMORY_LIMIT` | No | `256M` | Batch memory limit |

---

## Hardcoded business constants

These are embedded in payload builders (not configurable in v1.0.0):

| Constant | Value | Used in |
|----------|-------|---------|
| Practitioner ID | `MS-PRAC-0025-001` | Phases 3–9 |
| Insurance coverage | `Coverage/cov-mituelle-230321` | Phase 9 |
| Location | `Location/198` (GISENYI FOSAID) | Phases 3–9 |
| Prescription code system | `http://moh.gov.rw/prescription-code` | Phase 9 |

**Production recommendation:** Externalize to facility config in v1.1.0.

---

## Database connection

Configured in parent `link2.php` (not in rhie-local):

```php
$dbHost = 'localhost';
$dbUser = '...';
$dbPass = '...';
$dbName = '...';
```

All rhie-local scripts bootstrap via:

```php
define('APP_ROOT', realpath(__DIR__ . '/../..'));
require_once APP_ROOT . '/link2.php';
$db = (new Database())->connect();
```

---

## Swagger specification

**Path:** `rhie-local/docs/swagger.yaml`

Authoritative API contract for all FHIR payload builders and validators. Referenced by `config/rebuild.php` → `swagger_path`.

---

## Log channels

Configured implicitly by `RhieLogger` constructor argument:

```php
new RhieLogger('medication');        // → logs/medication.jsonl
new RhieLogger('medication_live');   // → logs/medication_live.jsonl
```

Dashboard reads channels listed in `DashboardLogReader.php`.

---

## PHP settings (runtime)

Batches set via `batch_config.php`:

```php
ini_set('memory_limit', '256M');
set_time_limit(540);
```

**Recommended production:** `display_errors = Off` in php.ini or per-entry-point.

---

## Configuration checklist

| Item | Dev | Production |
|------|:---:|:----------:|
| HIE URL correct | ✅ | Configure |
| Credentials secure | ⚠️ | Env vars |
| verify_ssl | false | **true** |
| start_date matches SQL | ✅ | Verify |
| logs/ writable | ✅ | ✅ |
| Cron configured | Optional | **Required** |
| Dashboard protected | No | **Recommended** |
