# Security Review — RHIE Integration Platform v1.0.0

**Review date:** 2026-07-01  
**Scope:** Authentication, secrets, logging, injection, permissions  
**Status:** Documented — recommendations for production hardening

---

## Executive summary

The upload pipeline uses **HTTP Basic Authentication** to the HIE API. Credentials are stored in PHP configuration files outside version control best practices. The operations dashboard is **read-only** with no write endpoints. SQL uses **prepared statements** throughout Phase N models. No XSS/CSRF vectors were found in the dashboard (static read-only UI).

**Priority actions before connecting to production HIE:**

1. Move credentials to environment variables
2. Enable SSL verification (`verify_ssl => true`)
3. Disable `display_errors` on all API/batch entry points
4. Restrict dashboard and API access by network ACL or authentication

---

## Authentication

| Component | Method | Assessment |
|-----------|--------|------------|
| HIE API (Phases 2–9) | HTTP Basic Auth via `RhieHieClient` | ✅ Standard for RHIE dev |
| Client Registry | HTTP Basic Auth | ✅ Same |
| Operations Dashboard | **None** | ⚠️ Anyone with URL access can view metrics |
| Legacy API endpoints (`api/get_*`) | **None** | ⚠️ Expose payload previews |
| Consent APIs | Basic Auth (inline in some files) | ⚠️ Inconsistent |

### Recommendations

- Add HTTP Basic Auth or IP allowlist for `ops-dashboard.php` and `api/dashboard_api.php`
- Disable or protect legacy `api/get_*_encounter_api.php` endpoints in production
- Use a secrets manager or `.env` file (not committed) for HIE credentials

---

## Secrets and credentials

### Current state

| Location | Content | Risk |
|----------|---------|------|
| `config/hie.php` (parent) | `$hie_url`, `$hie_username`, `$hie_password` hardcoded | 🔴 High |
| `config/fhir.php` | Dev credentials in plain text | 🔴 High |
| `batches/upload_consult_encounters_batch.php` | Inline credentials | 🔴 High |
| `api/consents/create_consent.php` | Inline credentials | 🔴 High |
| `api/consultation/upload_consultation_api.php` | Inline credentials | 🔴 High |

**Note:** Phase 2–9 upload controllers correctly load credentials via `config/hie.php` → `config/hie_client.php`. No credentials appear in RhieLogger output (verified by log structure).

### Recommendations

```bash
# Production pattern (recommended)
HIE_URL=https://hie.moh.gov.rw:5000
HIE_USERNAME=...
HIE_PASSWORD=...
```

Update `config/hie.php` to read from `getenv()` with fallback for development only.

**Never commit** production credentials. Rotate dev credentials if this repository is shared.

---

## Environment variables

| Variable | Current | Recommended |
|----------|---------|-------------|
| `HIE_URL` | Not used | Required in production |
| `HIE_USERNAME` | Not used | Required in production |
| `HIE_PASSWORD` | Not used | Required in production |
| `HIE_VERIFY_SSL` | Hardcoded `false` | Set `true` in production |
| `RHIE_CUTOVER_DATE` | In `config/rebuild.php` | Optional env override |

See `docs/CONFIGURATION.md` for full list.

---

## SSL / TLS

| Setting | Value | Risk |
|---------|-------|------|
| `verify_ssl` in `config/hie_client.php` | `false` | 🔴 MITM possible |

**Recommendation:** Set `verify_ssl => true` and configure CA bundle for production HIE endpoint.

---

## Logging and sensitive data exposure

| Aspect | Status |
|--------|--------|
| RhieLogger writes full request/response JSON | ⚠️ Contains patient UPID, names, clinical data |
| Log directory | `rhie-local/logs/` — web-accessible if misconfigured |
| Password in logs | ✅ Not logged |
| Dashboard log viewer | Shows recent upload events (clinical metadata) |

### Recommendations

- Ensure `rhie-local/logs/` is **not** web-accessible (Apache/Nginx deny rule)
- Set log file permissions to `640` (owner read/write, group read)
- Implement log rotation (logrotate) with retention policy per Rwanda health data regulations
- Consider redacting `subject.display` in production logs

---

## SQL injection

| Area | Method | Status |
|------|--------|--------|
| Phase N Get*Model queries | PDO prepared statements | ✅ Safe |
| DashboardMetricsModel | Static SQL with RhieStatus constants | ✅ Safe |
| Legacy UploadEncounterController | Mixed | ⚠️ Frozen — not in production path |

No SQL injection vectors found in active upload pipeline.

---

## XSS (Cross-Site Scripting)

| Component | Status |
|-----------|--------|
| `ops-dashboard.php` | Data rendered via JS from JSON API; Chart.js only |
| `assets/js/ops-dashboard.js` | Uses `textContent` patterns; modal content from API |

Low risk — dashboard is internal tooling. Sanitize if exposing to untrusted users.

---

## CSRF

| Component | Status |
|-----------|--------|
| Dashboard | Read-only GET API — no state-changing endpoints |
| Upload batches | CLI-only — no CSRF surface |

No CSRF risk in current architecture (no browser-initiated writes).

---

## Directory and file permissions

| Path | Recommended permission | Notes |
|------|------------------------|-------|
| `rhie-local/` | `755` | Application root |
| `rhie-local/logs/` | `750` | Writable by web/CLI user only |
| `config/hie.php` | `640` | Contains credentials |
| `rhie-local/batches/*.php` | `750` | Executable by cron user only |

### Recommendations

- Run batch cron as dedicated `rhie` system user, not root
- Deny HTTP access to `batches/`, `scripts/`, `config/`, `logs/`

---

## API token exposure

No OAuth or API tokens used. HIE uses HTTP Basic Auth only. Credentials must not appear in:

- Git history
- Dashboard UI
- Error pages (disable `display_errors`)

---

## Security checklist for production

- [ ] Move HIE credentials to environment variables
- [ ] Enable `verify_ssl => true`
- [ ] Disable `display_errors` on all 17 affected files
- [ ] Restrict dashboard URL by VPN or HTTP auth
- [ ] Block web access to `logs/`, `batches/`, `scripts/`
- [ ] Set `config/hie.php` permissions to `640`
- [ ] Configure log rotation
- [ ] Remove `upload_consult_encounters_batch.php` from deploy
- [ ] Rotate credentials if repo was shared while hardcoded

---

## Conclusion

No critical vulnerabilities in Phase 1–9 upload **logic**. Primary risks are **operational**: hardcoded credentials, disabled SSL verification, and unauthenticated dashboard access. These are documented for post-release hardening and do not block v1.0.0 tagging for the completed dev HIE deployment.
