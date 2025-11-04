# Medisoft ANC/CPN Module (Bootstrap + PHP + PDO)

## Where to place
Copy the `medisoft/anc` folder into your project next to `cpn/cpn.php` and `link2.php`. Ensure `link2.php` DB credentials match your MySQL.

## SQL
Import `anc/schema.sql` into your database (same DB where `patients` lives).

## How to include from cpn.php
Use the section pages directly:
- `../anc/sections/patient_details.php`
- `../anc/sections/consultation.php`
- `../anc/sections/investigation.php`
- `../anc/sections/final_diagnosis.php`
- `../anc/sections/treatment.php`
- `../anc/sections/consumables.php`
- `../anc/sections/followup.php`
- `../anc/sections/vaccination.php`
- `../anc/sections/discharge.php`

All pages expect `client_id` in the query string and use it as `patient_id`.

## Behavior
- If `anc_patient_details` is missing for this patient, other pages show a warning requiring completion of Patient Details first.
- Active consultation (visit) is chosen in Consultation page; its ID is stored in `localStorage` and injected automatically into sub-forms that require `consultation_id`.
- All Yes/No fields are implemented with `<select>` elements.
- Each "table+form" section shows existing rows first (Obstetrical history, Investigation sections, Consumables, Follow-up, Vaccination).

## API
Generic endpoint: `anc/api/anc_api.php`
- `GET ?action=list&resource=anc_consultation&patient_id=123` (optional `consultation_id`, `who`)
- `GET ?action=get&resource=...&id=...`
- `POST ?action=save&resource=...`  JSON: `{ "data": { ...fields } }`
- `POST ?action=delete&resource=...` form: `id=...`

Resources match table names. See source for allowed columns and primary keys.
