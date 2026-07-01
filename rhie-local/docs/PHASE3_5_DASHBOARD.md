# Phase 3.5 — RHIE Operations & Monitoring Dashboard

**Status:** Complete  
**Date:** 2026-07-01  
**Scope:** Read-only monitoring — **does not modify upload logic**

Patient Registry and Visit Encounter implementations remain **frozen** (`phase3-visit-stable`).

---

## Objective

Production-grade operations center for monitoring the entire RHIE integration platform in real time — similar to Grafana / Datadog / Azure Monitor with dark glass UI, live counters, charts, and drill-down.

---

## Access

```
http://{host}/rhie-local/ops-dashboard.php
```

API (JSON):

```
GET /rhie-local/api/dashboard_api.php
GET /rhie-local/api/dashboard_api.php?section=overview|pipeline|queue|health|statistics|fhir|errors|activity|reconciliation|batches
GET /rhie-local/api/dashboard_api.php?section=detail&resource_id={uuid|upid}
```

Filters (query params): `date`, `facility`, `patient`, `upid`, `resource`, `status`, `batch`

---

## Architecture

```
ops-dashboard.php          ← Main UI (HTML + CSS + Chart.js)
assets/css/ops-dashboard.css
assets/js/ops-dashboard.js ← Auto-refresh, charts, drill-down, toasts

api/dashboard_api.php      ← JSON API entry point

controllers/DashboardController.php   ← Aggregates all sections
models/DashboardMetricsModel.php      ← Database metrics (read-only)
lib/DashboardLogReader.php            ← Parses rhie-local/logs/*.jsonl
lib/DashboardHealthChecker.php        ← HIE probe + system health
```

**Separation of concerns:**

| Layer | Responsibility |
|-------|----------------|
| Model | SQL queries against `upid_patients`, `encounter_main`, `encounter_patients`, `rhie_upload_queue` |
| LogReader | Activity, errors, batch history, upload statistics from JSONL logs |
| HealthChecker | HIE GET probe, DB ping, batch lock status, disk/memory |
| Controller | Composes full dashboard payload |
| View | `ops-dashboard.php` + JS client |
| API | Thin HTTP wrapper, no business logic |

**No upload controllers are invoked.** HIE probe uses read-only GET only.

---

## API endpoints

| Endpoint | Method | Returns |
|----------|--------|---------|
| `dashboard_api.php` | GET | Full dashboard payload |
| `dashboard_api.php?section=overview` | GET | Overview cards only |
| `dashboard_api.php?section=pipeline` | GET | Live pipeline stages |
| `dashboard_api.php?section=queue` | GET | Upload queue table |
| `dashboard_api.php?section=health` | GET | System + HIE health |
| `dashboard_api.php?section=statistics` | GET | Chart data |
| `dashboard_api.php?section=fhir` | GET | FHIR resource status table |
| `dashboard_api.php?section=errors` | GET | Error center (grouped) |
| `dashboard_api.php?section=activity` | GET | Recent activity timeline |
| `dashboard_api.php?section=reconciliation` | GET | Reconciliation panel |
| `dashboard_api.php?section=batches` | GET | Batch history |
| `dashboard_api.php?section=detail&resource_id=X` | GET | Drill-down payload |

---

## Database queries

### Patient Registry (`upid_patients`)

```sql
-- Uploaded (on HIE)
SELECT COUNT(*) FROM upid_patients WHERE status = 2;

-- Pending
SELECT COUNT(*) FROM upid_patients WHERE status IN (0, 1);

-- Errors
SELECT COUNT(*) FROM upid_patients WHERE status = 3;

-- Today's uploads
SELECT COUNT(*) FROM upid_patients
WHERE status = 2 AND DATE(updated_at) = CURDATE();
```

### Visit Encounters (`encounter_main`)

```sql
SELECT COUNT(*) FROM encounter_main
WHERE type = 'VISIT_ENCOUNTER' AND rhie_status = {1|2|3};
```

### Transfer Encounters

```sql
SELECT COUNT(*) FROM encounter_main
WHERE type = 'E_TRANSFER' AND rhie_status = {1|2|3};
```

### Observations (`encounter_patients`)

| Resource | `type` value |
|----------|-------------|
| Complaint | `complaint` |
| Vital Signs | `vital_sign` |
| Diagnosis | `diagnostic` |
| Laboratory | `lab`, `lab_request` |
| Medication | `MEDICINE_ENCOUNTER` |
| Referral | `referral` |

### Upload queue

```sql
SELECT * FROM rhie_upload_queue ORDER BY created_at DESC LIMIT 50;
```

### Reconciliation

```sql
-- Duplicate UUID check
SELECT encount_id, COUNT(*) FROM encounter_main
WHERE type = 'VISIT_ENCOUNTER' GROUP BY encount_id HAVING COUNT(*) > 1;
```

---

## Dashboard components

| Section | Data source |
|---------|-------------|
| **Top bar** | Facility (`address`), environment (`config/hie.php`), HIE latency probe |
| **Overview cards (6)** | DB counts + batch engine locks + HIE API timing |
| **Live pipeline** | Per-resource pending/uploading/completed/failed |
| **Upload queue** | JSONL logs + `rhie_upload_queue` table |
| **System health (9)** | HIE GET, DB ping, batch locks, cron staleness, disk, memory |
| **Charts (3)** | Uploads/hour, success rate, pending vs uploaded (Chart.js) |
| **FHIR resource table** | All resource types with uploaded/pending/failed |
| **Error center** | Grouped errors from logs by category |
| **Recent activity** | Timeline from all `*.jsonl` channels |
| **Reconciliation** | Local counts + last `phase3_final_reconciliation_*.json` |
| **Batch history** | `visit_bulk_rollout_state.json`, `bulk_rollout_state.json`, `batch_status.json` |
| **Drill-down modal** | Log entry + DB record for UUID/UPID |
| **Toasts** | Client-side notifications on refresh/errors |
| **Filters** | Date, UPID, resource channel, status |
| **Auto-refresh** | 5s / 15s / 30s / 60s / off |

---

## Screens implemented

✅ Top bar with connection status (🟢 Connected / 🟡 Slow / 🔴 Offline)  
✅ 6 overview glass cards  
✅ Live pipeline (8 stages)  
✅ Upload queue table (newest first, click to drill down)  
✅ System health grid (9 cards, green/yellow/red)  
✅ 3 Chart.js charts  
✅ FHIR resource status table  
✅ Error center (grouped by category)  
✅ Recent activity timeline  
✅ Reconciliation panel  
✅ Batch history table  
✅ Filters + auto-refresh + manual refresh  
✅ Toast notifications  
✅ Drill-down modal (request/response/OperationOutcome/DB)

---

## Design

- **Theme:** Dark operations center (`#0b0f19` background)
- **Cards:** Glass morphism with backdrop blur
- **Typography:** Segoe UI system stack
- **Charts:** Chart.js 4.x (CDN)
- **No Bootstrap** — custom CSS only (`assets/css/ops-dashboard.css`)
- **Responsive:** Desktop-first, collapses to single column below 900px
- **Animations:** Counter scale on update, toast slide-in, connection pulse dot

---

## Validation (2026-07-01)

API smoke test against live database:

| Metric | Value |
|--------|------:|
| Patients uploaded | 662 |
| Visit encounters uploaded | 78 |
| Transfer encounters pending | 78 |
| HIE latency | ~218ms |
| API response | Valid JSON, `ok: true` |

---

## Files created

| File | Purpose |
|------|---------|
| `ops-dashboard.php` | Main dashboard page |
| `assets/css/ops-dashboard.css` | Dark glass theme |
| `assets/js/ops-dashboard.js` | Client logic |
| `api/dashboard_api.php` | JSON API |
| `controllers/DashboardController.php` | Aggregator |
| `models/DashboardMetricsModel.php` | DB metrics |
| `lib/DashboardLogReader.php` | Log parser |
| `lib/DashboardHealthChecker.php` | Health probes |

**Not modified:** Any Phase 2/3 upload controllers, payload builders, or batch upload logic.

---

## Future enhancements

| Enhancement | Priority |
|-------------|----------|
| Multi-facility view (via `config/hie_link.php`) | High |
| WebSocket live push instead of polling | Medium |
| Retry button wired to existing batch scripts (with confirmation) | Medium |
| Alert rules (email/SMS when HIE offline > 5 min) | Medium |
| Export CSV/PDF for batch history | Low |
| Role-based access control | High (before production URL exposure) |
| Separate read-only DB user for dashboard queries | Medium |
| Phase 4 resource panels (consultation, transfer upload progress) | When Phase 4 starts |

---

## Operator checklist

An operator can immediately answer:

| Question | Where to look |
|----------|---------------|
| Is the HIE online? | Top bar connection badge + System Health → API Reachable |
| Are uploads working? | Overview cards + Success Rate chart + Recent Activity |
| Which batches are running? | Batch Engine card + System Health → Worker Status |
| What is waiting? | Pipeline + FHIR Resource Status table |
| What failed? | Error Center + Upload Queue (failed rows) |
| What needs attention? | Reconciliation panel (missing on HIE, duplicates) |
| Current progress per resource? | Live Pipeline + Overview cards |
| Safe to continue uploads? | Visits complete (78/78), patients complete (662), HIE connected |

---

## Success criteria

| Criterion | Status |
|-----------|:------:|
| Production-ready appearance | ✅ |
| Real data (no fake metrics) | ✅ |
| Separated MVC + API | ✅ |
| Upload logic untouched | ✅ |
| Auto-refresh + filters | ✅ |
| Drill-down detail view | ✅ |
| Documentation complete | ✅ |

**Phase 4 may begin only after explicit approval.** This dashboard is the permanent Operations Center for ongoing RHIE monitoring.
