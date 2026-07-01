# RHIE Systemd Services

Production systemd units for 24/7 operation of the RHIE Integration Platform (Phases 1–9).

**No upload business logic is modified.** Workers invoke existing batch scripts as separate CLI processes.

---

## Services

| Unit | Worker | Purpose |
|------|--------|---------|
| `rhie-sync.service` | `workers/sync_daemon.php` | Full sync pipeline loop (Patient → … → Medication → dashboard cache) |
| `rhie-health.service` | `workers/health_daemon.php` | DB, HIE, disk, memory, batch lock probes; HIE pause flag |
| `rhie-monitor.service` | `workers/monitor_daemon.php` | Queue, failures, retries, alerts → `logs/alerts.json` |
| `rhie-dashboard.service` | `workers/dashboard_daemon.php` | Dashboard snapshot cache refresh |

### Sync pipeline order

1. Patient Registry (`client_registry_batch.php`)
2. Generate Encounters (`generate_encounters_batch.php`)
3. Visit Encounter
4. Transfer Encounter (optional, `RHIE_ENABLE_TRANSFER_ENCOUNTER`)
5. Complaint
6. Vital Signs
7. Diagnosis
8. Laboratory Request
9. Laboratory Result
10. Medication
11. Dashboard cache refresh

Each upload step uses `flock` + existing batch scripts with `--limit=RHIE_MAX_BATCH_SIZE`.

When HIE is unavailable, `health_daemon` writes `logs/service_state/hie_pause.flag` and sync **skips uploads** (generation still runs).

---

## Installation

```bash
cd /opt/lampp/htdocs/hie/medisoft/rhie-local/deploy
sudo ./install-services.sh    # copies units, creates /etc/rhie/rhie.env
sudo nano /etc/rhie/rhie.env    # set RHIE_PROCESSING_START_DATE, PHP path, etc.
sudo ./enable-services.sh       # enable + start on boot
```

### Prerequisites

- Linux with systemd
- PHP CLI 8.1+ (`which php`)
- `flock`, `timeout` (coreutils)
- MySQL/MariaDB reachable
- Project `.env` or `/etc/rhie/rhie.env` with `RHIE_PROCESSING_START_DATE`
- Service user (default `www-data`) can read project files and write `rhie-local/logs/`

---

## Configuration

Primary file: **`/etc/rhie/rhie.env`** (template: `rhie-local/systemd/rhie.env.example`)

| Variable | Default | Description |
|----------|---------|-------------|
| `RHIE_PROCESSING_START_DATE` | — | HC database pull date (required) |
| `RHIE_SYNC_INTERVAL_SECONDS` | 900 | Seconds between sync cycles |
| `RHIE_MAX_BATCH_SIZE` | 25 | `--limit` for upload batches |
| `RHIE_MAX_RETRIES` | 3 | Reserved for future retry wrapper |
| `RHIE_API_TIMEOUT` | 60 | HTTP timeout hint |
| `RHIE_HEALTH_CHECK_INTERVAL` | 60 | Health probe interval |
| `RHIE_MONITOR_INTERVAL` | 120 | Monitor interval |
| `RHIE_DASHBOARD_REFRESH_INTERVAL` | 30 | Dashboard cache interval |
| `RHIE_ENABLE_REALTIME` | true | Documents realtime referral path |
| `RHIE_LOG_LEVEL` | info | debug \| info \| warn \| error |
| `RHIE_ENABLE_TRANSFER_ENCOUNTER` | true | Include transfer encounter step |
| `RHIE_DASHBOARD_SERVE` | false | Built-in PHP HTTP server for dashboard |
| `RHIE_PHP_BINARY` | /usr/bin/php | PHP CLI path |

Application config: `rhie-local/config/services.php` (reads env via `RhieEnv`).

---

## Unit file features

All units include:

- `Restart=always` + `RestartSec`
- `WorkingDirectory` = project root
- `EnvironmentFile=-/etc/rhie/rhie.env`
- `ExecStop` / `ExecReload` (SIGTERM / SIGHUP)
- Separate stdout logs under `rhie-local/logs/`
- Service-level lock: `{lock_dir}/{service}.service.lock`
- PID files: `logs/service_state/{service}.pid`

---

## Commands

```bash
sudo systemctl status rhie-sync
sudo systemctl restart rhie-health
sudo journalctl -u rhie-sync -f

# Helper scripts
./deploy/status-services.sh
./deploy/restart-services.sh
./deploy/stop-services.sh
```

---

## Logs

| File | Source |
|------|--------|
| `logs/sync.log` | Sync daemon |
| `logs/health.log` | Health daemon |
| `logs/monitor.log` | Monitor daemon |
| `logs/dashboard.log` | Dashboard daemon |
| `logs/errors.log` | All errors |
| `logs/service_state/*.json` | Live service status (dashboard) |
| `logs/alerts.json` | Monitor alerts |

Log rotation: `/etc/logrotate.d/rhie` (installed by `install-services.sh`).

---

## Troubleshooting

| Symptom | Action |
|---------|--------|
| Service exits immediately | Check duplicate lock: `ls /tmp/rhie-*.lock` |
| Uploads paused | Read `logs/service_state/hie_pause.flag`; fix HIE connectivity |
| Stale batch lock | Remove stale file after confirming PID dead (see OPERATIONS_MANUAL) |
| Permission denied on logs | `chown -R www-data:www-data rhie-local/logs` |
| Wrong PHP path | Set `RHIE_PHP_BINARY` in `/etc/rhie/rhie.env`, re-run `install-services.sh` |

---

## Uninstall

```bash
sudo ./deploy/uninstall-services.sh
```

Preserves logs and upload history.

---

## Related docs

- [PRODUCTION_OPERATIONS.md](PRODUCTION_OPERATIONS.md)
- [SERVICE_MONITORING.md](SERVICE_MONITORING.md)
- [DEPLOYMENT_CHECKLIST.md](DEPLOYMENT_CHECKLIST.md)
- [SERVICE_TEST_PLAN.md](SERVICE_TEST_PLAN.md)
