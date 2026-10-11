
```markdown
# Service-Based Patient Metrics API
**Endpoint:** `GET /hie/medisoft/app/api/patients/serviceMetrics.php`  
**Purpose:** Returns patient counts grouped by service category + a paginated record list. Supports filtering by `service_id`.

## Query Parameters
- `from_date` (optional, `YYYY-MM-DD`)
- `to_date` (optional, `YYYY-MM-DD`)
- `service_id` (optional, integer; filters records & metrics for a specific service id)
- `page` (optional, integer, default `1`)

**Date rules**
- If only one of `from_date` or `to_date` is provided, it is used for both.
- If both are omitted, totals are cumulative.
- `today` is always computed from the server date.

## Service Categories Returned
Metrics are grouped into these categories:
- `OPD`
- `Laboratory`
- `Pharmacy`
- `IMCI`
- `Maternity`
- `ANC`
- `Family Planning`
- `Mental Health`
- `NCDs Management`
- `IPD`

> These categories are derived from the `services.service` name via prefix matching.

## Filters / Data Rules
- Only active records: `clientts.discharge = 0`
- Only valid patients: `patients.beneficiary` must be non‑empty
- Patient name is taken from `patients.beneficiary`
- Service name is taken from `services.service`

## Pagination
- Limit is fixed at **100 records per page**.
- Response includes `next_url` and `prev_url`.

## Response (200)
```json
{
  "status": "success",
  "filters": {
    "from_date": "2025-07-01",
    "to_date": "2025-07-31",
    "today": "2026-01-15",
    "service_id": 1
  },
  "services": [
    {
      "service": "OPD",
      "total_patients": 13539,
      "total_patients_today": 0,
      "total_patients_range": 2287
    }
  ],
  "records": [
    {
      "mouvement_id": 13470,
      "client_id": 3480,
      "patient_name": "Meretrida Mutuyimana",
      "service_id": 1,
      "service_name": "OPD ADULTS",
      "service_group": "OPD",
      "date": "2025-07-31"
    }
  ],
  "pagination": {
    "page": 1,
    "limit": 100,
    "total_records": 4763,
    "total_pages": 48,
    "next_page": 2,
    "prev_page": null,
    "next_url": "http://localhost/hie/medisoft/app/api/patients/serviceMetrics.php?service_id=1&from_date=2025-07-01&to_date=2025-07-31&page=2",
    "prev_url": null
  }
}
