# Patient Metrics API
**Endpoint:** `GET /hie/medisoft/app/api/patients/patientMetrics.php`  
**Purpose:** Returns overall patient metrics (all‑time, today, and optional date range) plus a paginated list of patient records.

## Query Parameters
- `from_date` (optional, `YYYY-MM-DD`)
- `to_date` (optional, `YYYY-MM-DD`)
- `page` (optional, integer, default `1`)

**Date rules**
- If only one of `from_date` or `to_date` is provided, it is used for both (single‑day range).
- If both are omitted, totals are cumulative.
- `today` is always computed from the server date and is independent of any provided range.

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
    "today": "2026-01-15"
  },
  "metrics": {
    "total_patients_all": 13539,
    "total_patients_today": 0,
    "total_patients_range": 2287
  },
  "records": [
    {
      "mouvement_id": 19379,
      "client_id": 10592,
      "patient_name": "Solange Uwingabire",
      "service_id": 5,
      "service_name": "MATERNITY",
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
    "next_url": "http://localhost/hie/medisoft/app/api/patients/patientMetrics.php?from_date=2025-07-01&to_date=2025-07-31&page=2",
    "prev_url": null
  }
}
