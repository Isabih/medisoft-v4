# Medisoft HIS

Medisoft HIS is a modular Hospital Information System for outpatient and inpatient workflows, laboratory, pharmacy, billing, reporting, and HIE integrations. This README documents features, setup, configuration, and key modules.

## Key Features

- **Patient Management**: Registration, demographics, search in `search/`, `home/`, OPD/ANC/Maternity flows.
- **Clinical Workflows**:
  - **OPD**: `opd/`
  - **ANC**: `anc/`, `anc1/` (legacy/alternate ANC flows)
  - **Maternity & Labour Guide**: `maternity/`, `labour-guide/`
  - **NCDs**: `ncds/`
  - **Consultation** shared components: `consultation/`
- **Laboratory**: Orders, results, reporting in `laboratory/`, `labo/`, `examin/`.
- **Pharmacy**: Dispensing & stock reporting in `pharmacy/`.
- **Billing & Cashier**: Tariffs, invoicing, receipts in `cashier/`, `tarification/`, `invoices/`, `reports/`, `reports_med/`.
- **Administration**: Insurance and services management in `admin/`.
- **HIE/RHI Integration**:
  - FHIR resources push: `RHI/` (Encounter, Observation, MedicationRequest, ServiceRequest)
  - Client Registry uploader: `encounters/client_registry_uploader.php`, `insurances/client_registry_uploader.php`
- **Batch & Utilities**: Background tasks and transfers in `../app/batch/`.
- **Reporting & Exports**: Multiple exports in `reportz/`, printable PDFs with TCPDF in `register-pdf/`, `fiche/`, `fiche-ten/`.
- **Front-end Assets**: Bootstrap-based UI under `assets/`, `dist/`, `bootstrap/`, `fontawesome-free-5.15.3-web/`.

## Tech Stack

- **Language**: PHP (procedural + light MVC in `../app/`)
- **Database**: MySQL/MariaDB
- **UI**: Bootstrap, jQuery, DataTables
- **PDF**: TCPDF (`tcpdf/`, `register-pdf/`, `fiche/`)
- **Integrations**: HIE (FHIR-like endpoints), Client Registry, RSSB scraping utilities

## Requirements

- PHP 7.4+ (PHP 8.x recommended)
- MySQL/MariaDB
- Apache (XAMPP/LAMP/WAMP). Development path examples assume XAMPP: `/Applications/XAMPP/xamppfiles/htdocs/hie/medisoft`.

## Installation

1. **Clone/Copy the project** into your web root (e.g., `htdocs/hie/medisoft`).
2. **Install PHP dependencies** if using Composer libraries (bundled `vendor/` is included for PHPOffice/PhpSpreadsheet and others).
3. **Create database** and import schema/data:
   - Review SQL files in `db/` (e.g., `db/Register_patient.sql`, other module SQLs) and import into your MySQL instance.
4. **Configure application** (see Configuration below).
5. **Start** Apache and MySQL.
6. **Access** the app via your browser, e.g., `http://localhost/hie/medisoft/`.

## Central operations (70+ facilities)

See **[ops/README.md](ops/README.md)** for facility inventory, secrets hardening, versioned releases, Ansible deploy over VPN, heartbeat reporting, and the MCOP dashboard (`mcop/`). Production sites should update from release artifacts (`ops/release/build-release.sh`), not ad-hoc `git pull`.

## Configuration

Several modules have their own configuration files. Update these to match your environment.

- **Database connection (preferred)**: store credentials in `/etc/medisoft/db.env` (see `ops/secrets/db.env.example`). Copy `link.php.example` → `link.php` and `link2.php.example` → `link2.php`. Shared loader: `config/medisoft_db_bootstrap.php`. Do not commit real passwords.
- **Legacy**: older setups hardcoded credentials in `link2.php`; that pattern is retired for security.


- **HIE Integration (App-level)**: `../app/config/hie_config.php`

```php
<?php
return [
  'url' => 'https://<hie-host>:<port>',
  'username' => '<HIE_USERNAME>',
  'password' => '<HIE_PASSWORD>',
  'local_api_url' => 'http://localhost/hie/medisoft/app/api/view_upid_data.php'
];
```

- **RHI module config**: `RHI/config/config.php` consumes credentials and base URL from `encounters/hie_credential.php`. Create/update that file as:

```php
<?php
$hie_url = 'https://<hie-host>:<port>';
$hie_username = '<HIE_USERNAME>';
$hie_password = '<HIE_PASSWORD>';
```

- **Environment files (optional)**:

  - Root `.env` and `../app/.env_data` may store local flags.
  - `scrape_login/.env_rssb` and `scrape_login/.env_rssb_test` for RSSB scraping utilities.

- **Base URLs and endpoints**:
  - Some endpoints under `endpoint/` and module `endpoint/` folders rely on absolute/relative paths. Ensure your Apache DocumentRoot and project path reflect `http://localhost/hie/medisoft/` or update references accordingly.

## Running & Modules Overview

- **Entry points**: Many modules expose their own landing pages, e.g.,

  - OPD: `opd/`
  - ANC: `anc/anc.php`, `anc1/anc.php`
  - Maternity: `maternity/`
  - Cashier/Billing: `cashier/cashier.php`, `reports/factures.php`
  - Tariffication: `tarification/acts.php`, `tarification/products.php`
  - Lab: `laboratory/`, `labo/`, `examin/`

- **APIs**: REST-like PHP endpoints in `../app/api/` and `APIs/` organized by domain (OPD, PCM, etc.).

- **Batch jobs**: `../app/batch/` contains scripts such as `batch_master.php`, `batch_transfer.php`. If scheduling is needed, configure cron (Linux) or Task Scheduler (Windows) to invoke these via CLI or web hits.

## HIE/RHI Integration

- The `RHI/` module prepares and sends resources to HIE endpoints. Endpoints are configured in `RHI/config/config.php` and include:
  - `Encounter`, `Observation`, `MedicationRequest`, `ServiceRequest`
- Client Registry uploaders are available in:
  - `encounters/client_registry_uploader.php`
  - `insurances/client_registry_uploader.php`

Ensure the HIE credentials and URLs are correct and reachable from the host machine. Certificates and HTTPS requirements may apply.

## Reports & PDFs

- Printable registers and forms are produced via TCPDF in:
  - `register-pdf/`, `fiche/`, `fiche-ten/`
- Additional exports are available in `reportz/`.

## Development Notes

- **Directory highlights**:

  - `../app/controllers/`, `../app/api/`, `../app/config/` for core logic and APIs
  - `admin/` for insurance/services admin
  - `pharmacy/`, `laboratory/`, `examin/` for clinical services
  - `cashier/`, `tarification/`, `invoices/`, `reports/` for billing & finance
  - `RHI/` for HIE integrations

- **Front-end**: Common assets under `assets/`, `dist/`, and `bootstrap/`. Some legacy JS under `js/`, `docs/js/`.

## Security

- Do not commit real credentials. Replace values in:
  - `../app/config/hie_config.php`
  - `encounters/hie_credential.php`
  - Any `.env*` files under `scrape_login/`
- Restrict access to admin and API endpoints via server config and authentication middleware.

## Contributing

- Use feature branches and submit PRs for review.
- Keep module-specific logic within its directory and reuse shared helpers in `common/` and `../app/`.

## License

If applicable, add your license information here.

## Support

- For questions or support, contact the repository owners or your Medisoft administrator.

## Quick Start (TL;DR)

1. Import DB from `db/` into MySQL.
2. Create `../app/link2.php` with DB credentials.
3. Configure HIE in `../app/config/hie_config.php` and `encounters/hie_credential.php`.
4. Start Apache/MySQL and open `http://localhost/hie/medisoft/`.
