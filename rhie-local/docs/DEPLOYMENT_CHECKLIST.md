# RHIE Production Deployment Checklist

Use before enabling systemd services on a Health Center server.

---

## Pre-deployment

- [ ] HC database restored and reachable from app server
- [ ] `RHIE_PROCESSING_START_DATE` set to actual HC pull date
- [ ] HIE credentials configured in `config/hie.php` (or env when wired)
- [ ] Facility FOSAID / HIE facility ID verified in config
- [ ] PHP CLI 8.1+ installed (`php -v`)
- [ ] Extensions: pdo_mysql, curl, json, posix (recommended)
- [ ] `flock` and `timeout` available
- [ ] Apache/nginx serves `rhie-local/ops-dashboard.php` (or plan `RHIE_DASHBOARD_SERVE=true`)
- [ ] `rhie-local/logs/` writable by service user

---

## Install services

```bash
cd rhie-local/deploy
sudo ./install-services.sh
sudo nano /etc/rhie/rhie.env          # verify dates, paths, intervals
sudo ./enable-services.sh
sudo ./status-services.sh
```

- [ ] All 4 units `active (running)`
- [ ] `logs/service_state/*.json` updating
- [ ] No errors in `logs/errors.log`

---

## Functional smoke test

- [ ] Dashboard loads and shows **Production Services**
- [ ] One full sync cycle in `logs/sync.log` (all pipeline steps)
- [ ] HIE connectivity green on dashboard
- [ ] Pending counts decrease or stay consistent (no duplicate uploads)
- [ ] `logs/alerts.json` empty or informational only

---

## Resilience tests

See [SERVICE_TEST_PLAN.md](SERVICE_TEST_PLAN.md)

- [ ] `systemctl restart rhie-sync` — recovers within RestartSec
- [ ] Kill sync PID — systemd restarts
- [ ] Simulate HIE pause — uploads skip, flag cleared when HIE returns
- [ ] Reboot server — all services auto-start

---

## Post-deployment

- [ ] Document server URL for operators
- [ ] Configure logrotate (installed by install script)
- [ ] Optional: Apache auth on ops dashboard
- [ ] Remove/disable legacy cron entries for RHIE batches (if any)
- [ ] Tag release / record deployment date

---

## Rollback

- [ ] `sudo ./stop-services.sh`
- [ ] Restore previous code
- [ ] Re-enable legacy cron if needed
- [ ] DB upload state unchanged (no rollback of `rhie_status` required)

---

## Sign-off

| Role | Name | Date |
|------|------|------|
| Deployer | | |
| HC IT | | |
| RHIE operator | | |
