# HEARTS360 API Contract

These PHP files are backend-ready placeholders for the static frontend. They return JSON, use PDO, and fail gracefully with an empty placeholder response when MySQL is not connected yet.

## Endpoints

- GET/POST api/patients.php
- GET api/worklist.php?date=YYYY-MM-DD
- GET/POST/PATCH api/followup.php?issue=all|ltfu|missed|uncontrolled
- GET/POST api/vitals.php
- GET/POST api/complaints.php
- GET/POST api/lab-tests.php
- GET/POST api/diagnoses.php
- GET/POST api/medications.php
- GET/POST api/appointments.php
- GET/POST api/transfers.php
- GET/POST api/encounters.php
- GET/POST api/settings.php
- GET api/catalogs.php?type=all|conditions|medications|lab-tests
- GET api/hie-records.php?patient_id=ID
- GET/POST api/reports-hmis.php?month=YYYY-MM

## Notes

- Frontend demo mode is controlled by USE_BACKEND_API in assets/js/api.js.
- Demo data lives in assets/js/data.js and should remain usable during migration.
- POST endpoints accept patient_id, and most patient-owned endpoints can also resolve patient_code such as MS-204881 after the patient exists in MySQL.
- Add authentication, authorization, CSRF protection, and stricter validation before production use.
