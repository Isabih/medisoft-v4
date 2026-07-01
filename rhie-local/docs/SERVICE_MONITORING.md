# RHIE Service Monitoring

How production services expose status to operators and the ops dashboard.

---

## Status files

Each daemon writes JSON to `rhie-local/logs/service_state/`:

| File | Service |
|------|---------|
| `rhie-sync.json` | Sync pipeline |
| `rhie-health.json` | Health probes |
| `rhie-monitor.json` | Alerts / queue |
| `rhie-dashboard.json` | Cache refresh |
| `health.json` | Full probe payload (HIE, DB, batch engine) |

### Example `rhie-sync.json`

```json
{
  "service": "rhie-sync",
  "state": "running",
  "pid": 12345,
  "started_at": "2026-07-01T10:00:00+02:00",
  "last_execution": "2026-07-01T10:15:00+02:00",
  "next_execution": "2026-07-01T10:30:00+02:00",
  "uptime_seconds": 900,
  "memory_mb": 18.5,
  "message": "Cycle completed"
}
```

---

## Dashboard integration

**UI:** `ops-dashboard.php` → **Production Services** panel

**API:**

- Full: `GET api/dashboard_api.php`
- Section: `GET api/dashboard_api.php?section=services`
- Alerts: included in full payload as `alerts`

Fields shown:

| Column | Source |
|--------|--------|
| State | running / stopped / failed / restarting |
| PID | Process ID (live check via `/proc`) |
| Uptime | From `started_at` |
| Last / Next run | `last_execution`, `next_execution` |
| Memory | Worker RSS (MB) |
| Message | Last status text |

---

## Monitor alerts

`rhie-monitor` writes `logs/alerts.json`:

| Code | Meaning |
|------|---------|
| `upload_failures` | Failed uploads in statistics window |
| `failure_spike` | ≥5 failures in last 30 uploads |
| `long_running_batch` | Batch > 8 minutes |
| `hie_paused` | Uploads paused (HIE down) |
| `recent_error` | Error log entries |

---

## Health indicators

`rhie-health` updates:

- **System Health** cards (existing dashboard)
- **`hie_pause.flag`** — when set, sync skips upload batches

Probe targets:

- Database `SELECT 1`
- HIE `GET /shr/Encounter?page=1&size=1`
- Batch lock files + `batch_status.json` staleness
- Disk free space on log volume
- PHP memory usage

---

## systemd vs application status

| Layer | Tool |
|-------|------|
| OS service | `systemctl status rhie-sync` |
| Application | `logs/service_state/rhie-sync.json` |
| Batch engine | Dashboard **Worker Status** / `batch_status.json` |

Both should agree when healthy. If systemd shows `active (running)` but JSON shows `stopped`, the worker may have crashed without updating status — check logs and restart.

---

## Metrics for operators

**Green:** All 4 services `running`, no alerts, HIE connected, last sync < 2× interval

**Yellow:** HIE slow, long-running batch, or one service restarting

**Red:** HIE auth failed, stale cron/batch status, failure spike, sync `failed` state

---

## CLI monitoring

```bash
# All services
./deploy/status-services.sh

# Follow sync
tail -f rhie-local/logs/sync.log

# Alerts
jq . rhie-local/logs/alerts.json

# Health snapshot
jq . rhie-local/logs/service_state/health.json
```

---

## Related

- [SYSTEMD_SERVICES.md](SYSTEMD_SERVICES.md)
- [PRODUCTION_OPERATIONS.md](PRODUCTION_OPERATIONS.md)
