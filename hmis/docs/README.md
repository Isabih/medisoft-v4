> **In Medisoft:** this kit is installed as `hmis/api/`, `hmis/mapping/`, `db/migrations/2026_11_29_hmis_send.sql` and the Send to HMIS dialog on
> `manager/hmis.php`. The report figures are computed on the server (`hmis/api/HmisReportValues.php`). See `INTEGRATION_NOTES.md` first;
> this README is the original kit documentation (paths like `hie\medisoft\hmis\` refer to the kit, not to Medisoft).

# Medisoft → Rwanda HMIS: "Send to HMIS" integration kit

Everything a developer needs to add a **Send to HMIS** button to the Medisoft HMIS monthly report.
Each health centre's data manager saves their own HMIS access token once. After that, sending a month
is: generate the report → **Check** (dry run) → **Confirm send**.

Verified on 25 Nov 2026 against the live server (`aggregate.moh.gov.rw`, DHIS2 **2.41.10.1**) with
**dry runs only**. Nothing has been written to HMIS yet. See [Not verified yet](#not-verified-yet).

---

## 1. What's in this folder

| Path | What it is |
|---|---|
| `mapping/hmis_mapping.json` | **The contract.** 1,445 HMIS fields in 12 datasets, each with a stable `key`, data element ID, category option combo ID and value type. |
| `mapping/HMIS_Medisoft_mapping.xlsx` | The same mapping for people: report section → HMIS field, match notes, IMCI sheet, gaps. |
| `examples/` | Medisoft values in → HMIS payloads out → real HMIS responses (success and conflicts). |
| `api/` | Reference PHP 8.2 code: HMIS client, encrypted token vault, payload builder, two endpoints. |
| `db/migrations/001_hmis_core.php` | Tables `hmis_credentials`, `hmis_facility`, `hmis_submissions`. Medisoft migration format. |
| `tests/test_kit.php` | 11 checks: builder output equals the payloads HMIS accepted, value rules, encryption, auth handling. |
| `mapping/source/` | Scripts that produced the mapping (for refreshing it, section 9). |

The PHP follows the Medisoft module rules: only `hmis_` tables, no foreign keys into host tables,
`link.php` supplies `$dbh`, 401 `code:'auth'` / 403 `code:'role'`, and **no invented zeros**.
Put the folder at `hie\medisoft\hmis\` (`api/_bootstrap.php` includes `../../link.php`).

---

## 2. The flow

```
Data manager (browser)                  Medisoft server                         HMIS
─────────────────────                   ───────────────                         ────
Report page (period 202610)
  [Send to HMIS] ──POST mode=check──▶  hmis_send.php
                                         load + decrypt THIS user's token
                                         values → 1 payload per dataset
                                         for each dataset ───────── POST /api/dataValueSets?dryRun=true ─▶
                                         log every call in hmis_submissions ◀── ImportSummary ──────────
  ◀── per-dataset result, conflicts mapped back to report rows, canSend
  shows "11 values OK, 2 problems"
  [Confirm send] ──POST mode=send───▶  same, dryRun=false ────────────────────────────────────────────▶
  ◀── imported / updated / ignored per dataset                                   values stored
```

The browser never sees a token and never talks to HMIS. HMIS records each value as sent by the data
manager's own HMIS account, so the HMIS audit trail shows who sent what.

---

## 3. Setting up a centre (once)

1. **Run the migration** (`db/migrate.php?action=up`, or run the three `CREATE TABLE` statements).
2. **Create the encryption key** and keep it outside `htdocs` and outside the database:
   ```
   php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
   ```
   Put it in Apache (`SetEnv HMIS_TOKEN_KEY <value>`) or in `C:\xampp\secrets\hmis_token_key.txt`.
   Losing the key only means data managers must save their tokens again.
3. **Set the facility**: `INSERT INTO hmis_facility (org_unit, name) VALUES ('XaZQokuZaTR', 'Kinyinya CS');`
   Find a centre's ID in HMIS (Maintenance → Organisation units), or call
   `GET /api/organisationUnits?filter=name:ilike:kinyinya&fields=id,name`.
4. **Confirm the role name**: `HMIS_SEND_ROLES` in `api/hmis_config.php` must contain the `post` value
   data managers have in Medisoft.

### Each data manager (once, and again when the token expires)

In HMIS: **profile → Edit profile → Personal access tokens → Generate new token**.
- Type: *Server/script context*. Expiry: e.g. 90 days.
- Allowed methods: `GET`, `POST`. If the Medisoft server has a fixed public IP, also set it as an allowed IP.
- Copy the token (shown once) and paste it into Medisoft's **HMIS token** screen (`POST api/hmis_token.php`).

Medisoft checks the token with HMIS (`GET /api/me`) and confirms the account is assigned to this
centre before saving it. If it isn't, the data manager is told to ask HMIS support (`hisupport@moh.gov.rw`).

---

## 4. Storing tokens

- **One token per Medisoft user**, in `hmis_credentials`, **encrypted with AES-256-GCM**. The user id is
  bound in as associated data, so a token copied to another user's row won't decrypt (tested).
- The plain token exists only in server memory during a request. It is never returned to the browser,
  never logged, and never put in a URL. The UI shows the HMIS username, the last 4 characters and the expiry.
- When HMIS rejects a token, the row is marked `invalid` and the user is asked to save a new one.
- When a data manager leaves: `DELETE api/hmis_token.php` locally, **and** revoke the token in HMIS.
- Do not use one shared admin token for all centres. Per-person tokens keep HMIS's audit trail and
  facility permissions meaningful.

---

## 5. What the report generator must provide

A flat map of **mapping key → number**, for one month (`examples/1_medisoft_report_values.json`):

```json
{ "period": "202610",
  "values": { "opd.new_cases.lt_5_years_male": 3, "opd.referred_to_other_levels": 1281 } }
```

Rules:
- **Leave a key out** when Medisoft didn't compute it. Never default to `0`; HMIS stores zeros as real data.
- Send `0` only when the count really is zero.
- **OPD disease rows take ≥ 5 years only.** Under-5 diagnoses go to `imci.*` keys, by IMCI age band
  (`<7 days`, `7 days – <2 months`, `≥2–59 months`) with **no sex split**. See the IMCI sheet in the xlsx.
- Each field's `inMedisoftReport` says `yes`, `check` (verify the meaning first) or `no` (Medisoft doesn't
  produce it yet, so don't send it). Start with the `yes` fields.
- **Staffing** is quarterly. The builder sends it only with the last month of a quarter (`202612` → `2026Q4`).

---

## 6. Medisoft endpoints (reference implementation in `api/`)

### `GET | POST | DELETE api/hmis_token.php`

```http
POST /hie/medisoft/hmis/api/hmis_token.php
{ "token": "d2p_…", "expiresOn": "2027-02-23" }
```
```json
{ "ok": true, "token": { "hmis_username": "jdoe", "token_hint": "a1B2", "expires_on": "2027-02-23",
  "status": "active", "verified_at": "2026-11-25 19:40:00", "org_units": [{"id":"XaZQokuZaTR","name":"Kinyinya CS"}] } }
```
Errors (422): `format`, `auth` (HMIS refused it), `facility` (account not assigned to this centre).

### `POST api/hmis_send.php`

```http
POST /hie/medisoft/hmis/api/hmis_send.php
{ "period": "202610", "mode": "check", "values": { "...": 0 } }
```
```json
{ "ok": true, "mode": "check", "dryRun": true, "batchId": "…", "canSend": true,
  "localErrors": [], "skipped": {},
  "datasets": [
    { "dataSet": "Qx2g5JtPbJP", "name": "01 Outpatient Consultations (OPD)", "period": "202610",
      "status": "SUCCESS", "values": 11,
      "importCount": { "imported": 1, "updated": 10, "ignored": 0, "deleted": 0 },
      "conflicts": [], "completed": false } ] }
```
When there are conflicts, each one names the **report keys** involved and gives a hint:
```json
{ "code": "E7641", "keys": ["opd.new_cases.lt_5_years_male"], "message": "Period … is after latest open future period …",
  "hint": "This month is not open yet in HMIS. Send after the month ends." }
```
Then `{"mode": "send"}` with the same values does the real import. Add `"complete": true` to also mark each
dataset complete. Errors: 401 `auth` / `hmis_auth`, 403 `role`, 409 `no_token`, 422 `period` / `values` / `empty`.

**UI behaviour:** show the check result per dataset; enable **Confirm send** only when `canSend` is true.
Show "imported / updated / ignored" after sending. *Ignored without a conflict* means the value is
already the same in HMIS. Keep the button disabled for the current month.

---

## 7. The HMIS API calls used

All calls send `Authorization: ApiToken <token>` and `Accept: application/json`, and **don't follow redirects**.

| Call | Purpose |
|---|---|
| `GET /api/me?fields=username,organisationUnits[id,name]` | Verify a token; list the facilities it can enter data for |
| `POST /api/dataValueSets?dryRun=true\|false&importStrategy=CREATE_AND_UPDATE` | Check / send one dataset (`examples/2_payload_opd.json`) |
| `POST /api/completeDataSetRegistrations` | Optional: mark complete (`examples/6_payload_complete.json`) |
| `GET /api/dataValueSets?dataSet=…&period=…&orgUnit=…` | Read back what HMIS holds (for a "compare" view) |

### Response handling (as observed on this server)

| HTTP | Meaning | Action |
|---|---|---|
| 200, `status: SUCCESS` | All values accepted | Show counts |
| 409, `status: WARNING` | **Some values rejected**; the others were processed (and stored, if not a dry run) | Show conflicts per key |
| 400 `"Checksum validation failed"` | Token mistyped or garbled | Ask for the token again |
| 401 / 403 | Token expired, revoked or not allowed | Mark invalid, ask for a new token |
| 302 to `/dhis-web-login` | No usable credentials | Treat as auth failure. Never follow it (it points to `http://`). |

### Conflict codes seen in the dry runs

| Code | Seen when | Message to the user |
|---|---|---|
| `E7641` | Period is the current month (**a month opens only after it ends**; latest open was 202610 on 25 Nov) | "Send after the month ends." |
| `E7640` | A value's data element also belongs to an **old dataset whose entry window has closed**. This happens when `dataSet` isn't named in the payload. | Always include `dataSet`. |
| `E7619` | Value doesn't match the value type (e.g. `-5` for a count) | "Check the Medisoft figure." |

Add codes to `hmis_hint()` as they come up (locked or approved periods, facility access and so on).

---

## 8. Rules learned from the dry runs

1. **One request per dataset, always with `dataSet` named.** Without it, three OPD elements were checked
   against "OutPatient Consultations (OPD)" (`IjOSsTCZA7y`, old, 1 expiry day) and rejected.
2. **Send a month after it ends.** `hmis_send.php` refuses the current month before calling HMIS.
3. **Re-sending is safe.** Values are replaced, not duplicated. Unchanged values come back as `ignored`.
4. **An empty value deletes** the value in HMIS. The builder never sends empty values; keep it that way.
5. Zeros are stored (`zeroIsSignificant: true` on the malaria elements checked), so a `0` shows as reported data.

---

## 9. The mapping file

```json
{ "defaults": { "attributeOptionCombo": "BNTdWBe0N1F" },
  "datasets": [ { "code": "opd", "id": "Qx2g5JtPbJP", "name": "01 Outpatient Consultations (OPD)",
      "periodType": "Monthly", "note": "...",
      "fields": [ { "key": "opd.new_cases.lt_5_years_male", "reportSection": "II",
                    "formLabel": "1.New cases", "column": "<5 years, Male",
                    "dataElement": "T6H8cO1Tr5t", "categoryOptionCombo": "FCdiaRlPumY",
                    "valueType": "INTEGER_ZERO_OR_POSITIVE", "inMedisoftReport": "yes",
                    "medisoftSource": null } ] } ] }
```

| Code | Dataset | ID | Fields | Fit with the Medisoft report |
|---|---|---|---|---|
| `opd` | 01 Outpatient Consultations | `Qx2g5JtPbJP` | 130 | Strong (≥5 yrs for diseases) |
| `imci` | 02 IMCI / PCIME | `Pufth0G8E2U` | 53 | Partial: needs age bands and IMCI classifications |
| `malaria` | 03 Malaria | `bJ4j4VX9jah` | 44 | Good. HMIS splits treatment by drug |
| `ncd_injuries` | 04 Mental Health and NCD's | `Hw7dH152CGc` | 207 | Only the 3 injury rows |
| `hosp` | 05 Hospitalisation | `tDXSm2SYx1t` | 225 | Summary by age only |
| `surgery` | 006RH Surgery (medicalized HC) | `WJRCQkiAg86` | 59 | Medicalized HCs only |
| `obstetric` | 08 Obstetrical Complications and Deliveries | `tYlcT8nm9w6` | 61 | Strong |
| `pnc_vaccination` | 09 Postnatal care and Vaccination | `aqglo1tZj7e` | 58 | Strong |
| `nutrition_fp` | 10 Nutrition and Family Planning | `ubFDcR1wsoI` | 199 | FP part only |
| `lab` | 11 Laboratory | `sew4R5V6yYC` | 69 | Strong |
| `finance` | 12 Finance | `d8kBFbdt3km` | 66 | **Does not match**; the finance section needs redesigning |
| `staffing` | 014 Staffing Information | `Eb94c0LrXWN` | 274 | Good. **Quarterly** |

Fields that exist in a dataset but aren't on the HMIS entry form (626 cells, mostly legacy) are left out on purpose.

**Refreshing the mapping.** HMIS forms change, usually once a year. Re-pull the metadata
(`GET /api/dataSets/{id}?fields=dataSetElements[dataElement[id,name,valueType,categoryCombo[categoryOptionCombos[id,name]]]],dataEntryForm[htmlCode]`),
then re-run `mapping/source/match.js` → `gen_mapping.js`. Keys come from names, so a renamed element
gets a new key. Diff the old and new files and update Medisoft's key list to match.

---

## 10. Testing

```
php tests/test_kit.php        # 11 checks; the last one calls HMIS read-only with a fake token
```
Before going live at a centre:
1. Save a real token for the data manager. The screen should show their username and facility.
2. Run **Check** for last month and compare `importCount` with what's already in HMIS.
3. Pilot **Send** at one centre for one dataset (OPD), then check in the HMIS data entry app.

---

## Not verified yet

- **A real send (`dryRun=false`)** has not been done. Every check so far was a dry run.
- `completeDataSetRegistrations` hasn't been called.
- The response to a **well-formed but expired or revoked** token hasn't been seen (401 is expected).
  Garbled tokens give 400 "Checksum validation failed".
- The Medisoft `post` name for data managers (`HMIS_SEND_ROLES`) and the report generator's output keys
  need confirming in the Medisoft codebase.
- Sections that don't line up (finance, hospitalization details, IMCI classifications) need Medisoft changes
  before their `no` and `check` fields can be sent.
