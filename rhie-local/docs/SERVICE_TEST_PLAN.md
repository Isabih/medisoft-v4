# RHIE Service Test Plan

Verification steps for production systemd infrastructure (no upload logic changes).

---

## 1. Installation

| # | Test | Expected |
|---|------|----------|
| 1.1 | Run `install-services.sh` as root | Units in `/etc/systemd/system/`, `/etc/rhie/rhie.env` created |
| 1.2 | Run `enable-services.sh` | All units enabled + active |
| 1.3 | `status-services.sh` | JSON state files present |

---

## 2. Auto-start on boot

| # | Test | Expected |
|---|------|----------|
| 2.1 | `sudo reboot` | After boot, all 4 services active |
| 2.2 | Dashboard reachable | ops-dashboard loads within 2 min |
| 2.3 | Sync log | New cycle within `RHIE_SYNC_INTERVAL_SECONDS` |

---

## 3. Crash recovery

| # | Test | Expected |
|---|------|----------|
| 3.1 | `kill -9 $(pgrep -f sync_daemon)` | systemd restarts; new PID in state JSON |
| 3.2 | Repeat for health/monitor/dashboard | Each service recovers |
| 3.3 | Check `errors.log` | Crash logged; no corrupt state files |

---

## 4. Duplicate protection

| # | Test | Expected |
|---|------|----------|
| 4.1 | Start second sync manually while service runs | Second instance exits (lock held) |
| 4.2 | Run same upload batch twice with flock | One completes, one skips |
| 4.3 | Review upload logs | No duplicate successful uploads for same resource |

---

## 5. HIE unavailable

| # | Test | Expected |
|---|------|----------|
| 5.1 | Block HIE host (firewall / wrong URL in test env) | `hie_pause.flag` created |
| 5.2 | Sync cycle runs | Upload steps skipped; generate may still run |
| 5.3 | Restore HIE | Flag removed; uploads resume |
| 5.4 | Pending DB counts | Unchanged during pause |

---

## 6. Lock recovery

| # | Test | Expected |
|---|------|----------|
| 6.1 | Kill batch mid-run, leave stale flock | Next cycle breaks stale lock or skips safely |
| 6.2 | Remove stale lock after PID confirmed dead | Next batch runs normally |

---

## 7. Log rotation

| # | Test | Expected |
|---|------|----------|
| 7.1 | `logrotate -f /etc/logrotate.d/rhie` | Logs rotated, services continue |
| 7.2 | Compressed archives created | `.gz` after delaycompress |

---

## 8. Dashboard updates

| # | Test | Expected |
|---|------|----------|
| 8.1 | Open ops-dashboard | Production Services table populated |
| 8.2 | Wait one refresh interval | Last/Next run timestamps update |
| 8.3 | Trigger monitor alert (test failures) | Alert count visible |
| 8.4 | `api/dashboard_api.php?section=services` | Valid JSON |

---

## 9. Graceful shutdown

| # | Test | Expected |
|---|------|----------|
| 9.1 | `systemctl stop rhie-sync` | SIGTERM; state → stopped; PID file removed |
| 9.2 | `systemctl reload rhie-health` | SIGHUP logged; daemon continues |

---

## 10. Pipeline order (integration)

| # | Test | Expected |
|---|------|----------|
| 10.1 | One sync cycle in `sync.log` | Steps in order: registry → generate → visit → … → medication |
| 10.2 | Dashboard cache | `logs/cache/dashboard_snapshot.json` updated after cycle |

---

## Pass criteria

All critical tests (sections 2, 3, 4, 5, 8) pass on staging before HC production cutover.

---

## Related

- [DEPLOYMENT_CHECKLIST.md](DEPLOYMENT_CHECKLIST.md)
- [SYSTEMD_SERVICES.md](SYSTEMD_SERVICES.md)
