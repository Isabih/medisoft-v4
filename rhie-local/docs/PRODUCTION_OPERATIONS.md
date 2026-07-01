# RHIE Production Operations

Day-2 operations for the RHIE Integration Platform running under systemd.

---

## Architecture

```
┌─────────────────┐     ┌──────────────────┐     ┌─────────────┐
│  rhie-sync      │────▶│  Batch scripts   │────▶│  HIE (SHR)  │
│  (pipeline)     │     │  (Phases 1–9)    │     └─────────────┘
└────────┬────────┘     └──────────────────┘
         │
┌────────┴────────┐     ┌──────────────────┐
│ rhie-health       │     │ HC MySQL DB      │
│ rhie-monitor      │────▶│ rhie-local/logs  │
│ rhie-dashboard    │     └──────────────────┘
└─────────────────┘
         │
         ▼
   ops-dashboard.php  (Apache or RHIE_DASHBOARD_SERVE)
```

Operators monitor **`rhie-local/ops-dashboard.php`** instead of running batch scripts manually.

---

## Boot sequence

1. OS starts `mysql` / `mariadb`
2. systemd starts `rhie-health`, `rhie-dashboard`, `rhie-monitor`, `rhie-sync`
3. Health daemon validates DB + HIE; clears or sets pause flag
4. Sync daemon begins first pipeline cycle
5. Dashboard shows service status in **Production Services** panel

---

## Normal operation

| Task | Command / location |
|------|-------------------|
| Check all services | `./deploy/status-services.sh` |
| View dashboard | `/rhie-local/ops-dashboard.php` |
| Tail sync log | `tail -f rhie-local/logs/sync.log` |
| Active alerts | `cat rhie-local/logs/alerts.json` |
| HIE paused? | `test -f rhie-local/logs/service_state/hie_pause.flag && cat ...` |

Default sync interval: **15 minutes** (`RHIE_SYNC_INTERVAL_SECONDS=900`).

---

## Recovery

### Service crash

systemd restarts automatically (`Restart=always`). Verify:

```bash
systemctl status rhie-sync
cat rhie-local/logs/service_state/rhie-sync.json
```

### HIE unavailable

- Health daemon sets `hie_pause.flag`
- Sync skips upload batches; **pending DB records are not deleted**
- When HIE returns, flag is removed and uploads resume on next cycle

### Duplicate execution protection

- Each **service** holds `{service}.service.lock`
- Each **batch** uses `flock` on `rhie_{batch_name}.lock`
- Overlapping cron/manual runs exit safely if lock held

### Stale lock recovery

1. Confirm PID in lock file is dead: `cat /tmp/rhie_master_batch.lock`
2. Remove lock file only if process is gone
3. `sudo systemctl restart rhie-sync`

---

## Upgrade

1. `sudo ./deploy/stop-services.sh`
2. Deploy new code (git pull / rsync)
3. `php -l rhie-local/workers/sync_daemon.php` (smoke)
4. `sudo ./deploy/install-services.sh` (refresh unit paths if moved)
5. `sudo ./deploy/enable-services.sh`
6. Verify dashboard + one sync cycle in logs

---

## Rollback

1. Stop services
2. Restore previous code tag/commit
3. Re-run `install-services.sh` + `enable-services.sh`
4. Upload state remains in DB (`rhie_status` columns unchanged)

---

## Security notes

- Run services as non-root (`www-data` or dedicated `rhie` user)
- Restrict `/etc/rhie/rhie.env` to `root:rhie` mode `640`
- Dashboard is read-only; protect with Apache auth or VPN in production
- Do not commit `.env` with HIE credentials

---

## When to intervene manually

| Scenario | Manual action |
|----------|----------------|
| Phase validation / bulk rollout | Use `rhie-local/scripts/phase*_*.php` (maintenance window) |
| Referral encounter regen | `regenerate_referral_encounters_batch.php` |
| Change processing baseline | Update `RHIE_PROCESSING_START_DATE`, restart sync |
| Legacy writer emergency | `RHIE_ALLOW_LEGACY_WRITERS=1` (avoid in prod) |

---

## Related

- [SYSTEMD_SERVICES.md](SYSTEMD_SERVICES.md)
- [SERVICE_MONITORING.md](SERVICE_MONITORING.md)
- [DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md)
- [TROUBLESHOOTING_GUIDE.md](TROUBLESHOOTING_GUIDE.md)
