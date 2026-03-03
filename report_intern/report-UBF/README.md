# UBF Insurance API

This small PHP project provides a simple REST API for accessing UBF (Universal Benefit Fund) insurance data stored in a MySQL database.

## Structure
```
report-UBF/
  config/
    Database.php          # database connection class
  controllers/
    ReportController.php  # handles requests and outputs JSON
  models/
    ReportData.php        # database queries for UBF data
    api.php               # primary API logic (also accessible via Routes/api.php)
  Routes/                 # new folder for compatibility with earlier docs
    api.php               # simple wrapper that includes ../models/api.php
  index.php              # redirects to the API entry point
```

## Setup
1. Place this folder inside your web server's document root (e.g. `c:/xampp/htdocs/medisoft/report-UBF`).
2. Ensure PHP is enabled and you can access the API via HTTP. A convenient URL is `http://localhost/medisoft/report-UBF/` which redirects to the router (`Routes/api.php`).
3. Update database credentials in `config/Database.php` if needed.

## Endpoints
All endpoints are accessed via `GET` requests to `Routes/api.php` (or simply `/` at the project root) with an `action` query parameter.

| URL example | Description |
|-------------|-------------|
| `/medisoft/report-UBF/` **or** `/medisoft/report-UBF/Routes/api.php?action=all` | Get all UBF records (filter with `period` and/or `category`) |
| `/medisoft/report-UBF/Routes/api.php?action=summary` | Summary statistics for UBF records |
| `/medisoft/report-UBF/Routes/api.php?action=by_category` | Grouped totals by patient category |

You can add query strings such as `?period=2024-01` or `?category=VIP` when `action=all`.

**Important:** the `patients` table must contain a `category` column for the category filter
(or the `/by_category` endpoint) to work. If the column is missing the API returns HTTP 400
with a descriptive message. Either add the column to your schema or remove references to it
in `Model/ReportData.php`.

### CORS
The API sends permissive CORS headers and handles `OPTIONS` preflight, so it can be called from a browser client.

## Error handling
- Non-GET methods return `405 Method not allowed`.
- Exceptions during query execution return `500` with an error message.

## Notes
- Use `view/index.php` for a quick JSON document describing available paths.
- File names and class names are aligned (`Database`, `ReportController`).
- Adjust or extend queries in `Model/ReportData.php` to meet your needs.

### Database schema
This code expects the following tables (names are case‑sensitive depending on your MySQL setup):

```sql
-- patients must include at least patient_id (PK) and optionally category
CREATE TABLE patients (
    patient_id INT PRIMARY KEY,
    category VARCHAR(50),
    beneficiary VARCHAR(100),
    nida VARCHAR(50),
    age INT,
    sex CHAR(1),
    chef VARCHAR(100),
    insurance_code VARCHAR(50),
    insurance_id INT
);

CREATE TABLE orders (
    id INT PRIMARY KEY,
    client_id INT,
    type VARCHAR(50),
    quantity INT,
    unityp VARCHAR(20),
    insured DECIMAL(10,2),
    item VARCHAR(100),
    period VARCHAR(20)
);

CREATE TABLE insurance_patients (
    id INT PRIMARY KEY,
    insu_id INT,
    categorie VARCHAR(50)
);

CREATE TABLE insurances (
    id INT PRIMARY KEY,
    insurance VARCHAR(100)
);
```

Modify the field names/types to match your real schema; the important point is that
column names referenced in the queries exist.
