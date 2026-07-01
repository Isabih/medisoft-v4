# Deployment Guide — RHIE Integration Platform v1.0.0

---

## Requirements

| Component | Minimum | Verified |
|-----------|---------|----------|
| PHP | 8.0+ | 8.x |
| MySQL / MariaDB | 5.7+ / 10.3+ | MariaDB (XAMPP/LAMPP) |
| Web server | Apache 2.4+ or Nginx | Apache (LAMPP) |
| Composer | Not required | — |
| Python | 3.8+ (optional, for phase1_dry_run.py only) | 3.x |
| Network | HTTPS access to HIE endpoint | dev/prod HIE |

### PHP extensions (required)

- `pdo_mysql`
- `curl`
- `json`
- `mbstring`
- `openssl`

Verify:

```bash
php -m | grep -E 'pdo_mysql|curl|json|mbstring|openssl'
```

---

## Directory structure

Deploy the following from git tag `v1.0.0`:

```
medisoft/
├── config/hie.php              # HIE credentials (configure per environment)
├── link2.php                   # Database bootstrap
└── rhie-local/
    ├── api/                    # Dashboard + legacy read APIs
    ├── assets/                 # Dashboard CSS/JS
    ├── batches/                # Production batch scripts
    ├── config/                 # Application config
    ├── controllers/            # Upload + dashboard controllers
    ├── docs/                   # Documentation + swagger.yaml
    ├── lib/                    # Shared libraries
    ├── models/                 # Data models
    ├── services/               # RealtimeTransferService
    ├── sql/                    # Verification SQL
    ├── ops-dashboard.php       # Operations dashboard
    └── logs/                   # Runtime (create, writable)
```

### Exclude from production deploy

```
rhie-local/controllers/traches/
rhie-local/batches/traches/
rhie-local/test_payload_generation.php
rhie-local/batches/upload_consult_encounters_batch.php
rhie-local/scripts/               # Optional — QA tooling only
rhie-local/controllers/ConsentController copy.php
```

---

## Database

1. Restore or connect to Medisoft database
2. Verify cutover date matches config:

```php
// rhie-local/config/rebuild.php
'start_date' => '2026-06-28',
```

3. Run integrity verification:

```bash
mysql -u user -p database < rhie-local/sql/phase1_verify.sql
```

4. **Never run** `phase1_reset_for_review.sql` in production

---

## Environment variables (recommended)

Create `/opt/lampp/htdocs/hie/medisoft/.env` (not in git):

```bash
HIE_URL=https://hie.moh.gov.rw:5000
HIE_USERNAME=your_username
HIE_PASSWORD=your_password
HIE_VERIFY_SSL=true
RHIE_CUTOVER_DATE=2026-06-28
```

Update `config/hie.php` to read from environment (see `docs/CONFIGURATION.md`).

Until env migration, configure `config/hie.php` directly:

```php
$production = true;
$hie_url = "https://...";
$hie_username = "...";
$hie_password = "...";
```

---

## Permissions

```bash
# Application
chown -R www-data:www-data /opt/lampp/htdocs/hie/medisoft/rhie-local
chmod 755 rhie-local/batches/*.php

# Logs (writable by cron + web user)
mkdir -p rhie-local/logs
chmod 750 rhie-local/logs
chown www-data:www-data rhie-local/logs

# Credentials
chmod 640 config/hie.php
```

---

## Apache configuration

```apache
# Deny access to sensitive directories
<Directory "/opt/lampp/htdocs/hie/medisoft/rhie-local/logs">
    Require all denied
</Directory>
<Directory "/opt/lampp/htdocs/hie/medisoft/rhie-local/batches">
    Require all denied
</Directory>
<Directory "/opt/lampp/htdocs/hie/medisoft/rhie-local/scripts">
    Require all denied
</Directory>
<Directory "/opt/lampp/htdocs/hie/medisoft/rhie-local/config">
    Require all denied
</Directory>

# Optional: protect dashboard
<Location "/rhie-local/ops-dashboard.php">
    AuthType Basic
    AuthName "RHIE Dashboard"
    AuthUserFile /etc/apache2/.htpasswd-rhie
    Require valid-user
</Location>
```

---

## Nginx configuration (alternative)

```nginx
location ~ ^/rhie-local/(logs|batches|scripts|config)/ {
    deny all;
}

location = /rhie-local/ops-dashboard.php {
    # auth_basic "RHIE Dashboard";
    # auth_basic_user_file /etc/nginx/.htpasswd;
    fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
}
```

---

## Cron setup

See `docs/OPERATIONS_MANUAL.md` for full schedule.

Minimum production cron:

```cron
*/15 * * * * cd /opt/lampp/htdocs/hie/medisoft && php rhie-local/batches/master_batch.php >> rhie-local/logs/master_batch.log 2>&1
5,20,35,50 * * * * cd /opt/lampp/htdocs/hie/medisoft && php rhie-local/batches/upload_vital_sign_observations_batch.php >> rhie-local/logs/vitals_batch.log 2>&1
25,55 * * * * cd /opt/lampp/htdocs/hie/medisoft && php rhie-local/batches/upload_medications_batch.php >> rhie-local/logs/medication_batch.log 2>&1
```

Run as dedicated user (not root).

---

## Production checklist

### Pre-deploy

- [ ] Git tag `v1.0.0` checked out
- [ ] `config/hie.php` configured for production HIE
- [ ] `verify_ssl => true` in production
- [ ] Database connectivity verified
- [ ] `phase1_verify.sql` passes
- [ ] PHP extensions verified
- [ ] `logs/` directory writable
- [ ] Sensitive directories blocked in web server
- [ ] Cron jobs configured
- [ ] Dashboard accessible (with auth if required)

### Post-deploy

- [ ] Dashboard shows **connected** HIE status
- [ ] Run dry-run validation scripts (no pending expected after initial rollout)
- [ ] Monitor first cron cycle (15 min)
- [ ] Verify log files being written
- [ ] Spot-check GET reconciliation on HIE

### Security

- [ ] Credentials not in git
- [ ] `display_errors` disabled (recommended hardening)
- [ ] Log directory not web-accessible
- [ ] Dashboard access restricted

---

## Upgrade procedure

1. **Backup** database and `rhie-local/logs/`
2. **Stop** cron jobs
3. **Pull** new git tag
4. **Run** `phase1_verify.sql`
5. **Run** dry-run validation for affected phases
6. **Resume** cron
7. **Monitor** dashboard for 24 hours

No database migrations are required for v1.0.0 (schema unchanged from Phase 1).

---

## Rollback procedure

1. **Stop** cron jobs
2. **Checkout** previous git tag: `git checkout v0.9.0` (or prior)
3. **Restore** `config/hie.php` from backup
4. **Resume** cron

HIE resources already uploaded remain on HIE. Local `rhie_status` values are not automatically reverted.

---

## Initial production rollout sequence

Execute once after deploy (if starting fresh):

```bash
php rhie-local/batches/generate_encounters_batch.php
php rhie-local/batches/client_registry_batch.php
php rhie-local/batches/upload_visit_encounters_batch.php
php rhie-local/batches/upload_transfer_encounters_batch.php
php rhie-local/batches/upload_complaint_observations_batch.php
php rhie-local/batches/upload_vital_sign_observations_batch.php
php rhie-local/batches/upload_diagnosis_conditions_batch.php
php rhie-local/batches/upload_lab_service_requests_batch.php
php rhie-local/batches/upload_lab_result_observations_batch.php
php rhie-local/batches/upload_medications_batch.php
```

Use `--dry-run` first, then staged `--limit=N` via validation scripts before bulk.

---

## Support documentation

| Document | Purpose |
|----------|---------|
| `OPERATIONS_MANUAL.md` | Daily operations |
| `TROUBLESHOOTING_GUIDE.md` | Error resolution |
| `CONFIGURATION.md` | All config options |
| `SECURITY_REVIEW.md` | Security hardening |
| `API_DIFFERENCES.md` | HIE behaviour vs swagger |
