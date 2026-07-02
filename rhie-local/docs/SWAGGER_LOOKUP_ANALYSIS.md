# RHIE Swagger Lookup Analysis

**Authority:** `rhie-local/docs/swagger.yaml` (OpenAPI 3.0.3)  
**Analysis date:** 2026-07-01  
**Servers defined in spec:**

| Server | Base path |
|--------|-----------|
| RHIE SHR API | `http://192.243.24.138:5001/shr` |
| RHIE Client Registry API | `http://192.243.24.138:5001/clientregistry` |

**Global authentication:** HTTP Basic Auth (`basicAuth`) on all endpoints.  
**Required headers (read operations):** `Accept: application/fhir+json` (Medisoft also sends `Content-Type: application/fhir+json`).

---

## Phase 1 — Endpoint inventory

### Patient (Client Registry — `/clientregistry`)

| Method | URL | Query params | Path params | Request body | Responses |
|--------|-----|--------------|-------------|--------------|-----------|
| GET | `/Patient` | `identifier`, `given`, `family`, `birthdate` | — | — | 200 (Bundle), 401 |
| POST | `/Patient` | — | — | Patient (FHIR JSON) | 201, 400, 401 |
| GET | `/Patient/{id}` | — | `id` (UUID) | — | 200 (Patient), 404 |

### Encounter (SHR — `/shr`)

| Method | URL | Query params | Path params | Request body | Responses |
|--------|-----|--------------|-------------|--------------|-----------|
| POST | `/Encounter` | — | — | EncounterVisit | 201 |
| GET | `/Encounter` | `fromDate`, `toDate`, `page`, `size`, `searchSet`, `value` | — | — | 200 (Bundle) |
| GET | `/Encounter/{id}` | — | `id` (UUID) | — | 200 (EncounterVisit) |
| DELETE | `/Encounter/{id}` | — | `id` | — | 204 |
| GET | `/Encounter/$list-encounters` | `patient` **(required)** | — | — | 200 (Bundle) |
| POST | `/Encounter/consultation` | — | — | EncounterConsultation | 201 |
| POST | `/Encounter/transfer` | — | — | EncounterTransfer | 201 |
| GET | `/Encounter/$list-transfers` | `patient` **(required)** | — | — | 200 (Bundle) |

### Observation (SHR)

| Method | URL | Query params | Path params | Request body | Responses |
|--------|-----|--------------|-------------|--------------|-----------|
| POST | `/Observation/vital-signs` | — | — | ObservationVitalSigns | 201 |
| POST | `/Observation/consultation` | — | — | ObservationConsultation | 201 |
| POST | `/Observation/lab-results` | — | — | ObservationLabResults | 201 |
| GET | `/Observation/{id}` | — | `id` (UUID) | — | 200 (Observation) |
| DELETE | `/Observation/{id}` | — | `id` | — | 204 |
| GET | `/Observation` | `page`, `size` | — | — | 200 (Bundle) |
| GET | `/Observation/$list-observations` | `patient` **(required)** | — | — | 200 (Bundle) |

### Condition (SHR)

| Method | URL | Query params | Path params | Request body | Responses |
|--------|-----|--------------|-------------|--------------|-----------|
| POST | `/Condition` | — | — | Condition | 201 |
| GET | `/Condition` | `patient`, `page`, `size` | — | — | 200 (Bundle) |
| GET | `/Condition/{id}` | — | `id` (UUID) | — | 200 (Condition) |
| DELETE | `/Condition/{id}` | — | `id` | — | 204 |
| GET | `/Condition/$list-conditions` | `patient` **(required)** | — | — | 200 (Bundle) |

### MedicationRequest (SHR)

| Method | URL | Query params | Path params | Request body | Responses |
|--------|-----|--------------|-------------|--------------|-----------|
| POST | `/MedicationRequest` | — | — | MedicationRequest | 201 |
| GET | `/MedicationRequest` | `page`, `size` | — | — | 200 (Bundle) |
| GET | `/MedicationRequest/{id}` | — | `id` (UUID) | — | 200 (MedicationRequest) |
| DELETE | `/MedicationRequest/{id}` | — | `id` | — | 204 |
| GET | `/MedicationRequest/$list-medicationrequests` | `patient` **(required)** | — | — | 200 (Bundle) |

### ServiceRequest (SHR)

| Method | URL | Query params | Path params | Request body | Responses |
|--------|-----|--------------|-------------|--------------|-----------|
| POST | `/ServiceRequest/lab` | — | — | ServiceRequestLab | 201 |
| POST | `/ServiceRequest/imaging` | — | — | ServiceRequestImaging | 201 |
| GET | `/ServiceRequest/{id}` | — | `id` (UUID) | — | 200 (ServiceRequestLab) |
| DELETE | `/ServiceRequest/{id}` | — | `id` | — | 204 |
| GET | `/ServiceRequest` | `page`, `size` | — | — | 200 (Bundle) |
| GET | `/ServiceRequest/$list-servicerequests` | `patient` **(required)** | — | — | 200 (Bundle) |

### DiagnosticReport

**NOT DEFINED IN SWAGGER.** Laboratory results are modeled as `Observation/lab-results` (POST) with read via `GET /Observation/{id}`.

### Organization, Practitioner, Location, DocumentReference, Coverage, Provenance

**NOT DEFINED IN SWAGGER** as standalone REST resources or search endpoints.

These appear only as **reference patterns inside request schemas** (e.g. `Practitioner/{id}`, `Location/{id}`, `Coverage/{id}`). There is no GET/POST `/Practitioner`, `/Location`, etc.

---

## Phase 2 — Lookup capabilities

### Supported read patterns

| Pattern | Supported? | Endpoints |
|---------|:----------:|-----------|
| GET `/{Resource}` type search | Partial | Patient, Encounter, Observation, Condition, MedicationRequest, ServiceRequest |
| GET `/{Resource}/{id}` read by logical id | Yes | Patient, Encounter, Observation, Condition, MedicationRequest, ServiceRequest |
| GET `/{Resource}?identifier=` | **Patient only** | `GET /clientregistry/Patient?identifier=` |
| GET `/{Resource}?subject=` | **No** | Not in swagger (Procedure uses `subject`; Condition uses `patient`) |
| GET `/{Resource}?$list-*` by patient | Yes | Encounters, Observations, Conditions, MedicationRequests, ServiceRequests |
| GET `/Encounter?part-of=` | **No** | Not defined |
| GET `/Encounter?date=` | Partial | Uses `fromDate` / `toDate`, not FHIR `date` |
| Standard FHIR `_search` params (`subject`, `encounter`, `category`, `code`) | **Mostly no** | Only documented query params apply |

### Search parameters by resource

**Patient (`GET /clientregistry/Patient`)**

- `identifier` — UPID, NID, etc.
- `given` — given name
- `family` — family name
- `birthdate` — YYYY-MM-DD

**Encounter (`GET /shr/Encounter`)**

- `fromDate`, `toDate` — date range
- `page`, `size` — pagination (default size 20)
- `searchSet` — `ALL` | `UPI` | `LOCATION`
- `value` — search value paired with `searchSet`

**Encounter list operation (`GET /shr/Encounter/$list-encounters`)**

- `patient` — patient reference (required)

**Observation (`GET /shr/Observation`)**

- `page`, `size` only — **no patient/subject filter on type search**

**Observation list (`GET /shr/Observation/$list-observations`)**

- `patient` — required

**Condition (`GET /shr/Condition`)**

- `patient`, `page`, `size`

**Condition list (`GET /shr/Condition/$list-conditions`)**

- `patient` — required

**MedicationRequest (`GET /shr/MedicationRequest`)**

- `page`, `size` only — **no patient filter on type search**

**MedicationRequest list (`GET /shr/MedicationRequest/$list-medicationrequests`)**

- `patient` — required

**ServiceRequest (`GET /shr/ServiceRequest`)**

- `page`, `size` only

**ServiceRequest list (`GET /shr/ServiceRequest/$list-servicerequests`)**

- `patient` — required

---

## Phase 3 — Patient existence check

### Can we check if a patient already exists?

**Yes — per swagger, using Client Registry GET endpoints.**

#### Option A: Search by identifier (UPID or National ID)

```http
GET /clientregistry/Patient?identifier={value}
Authorization: Basic {credentials}
Accept: application/fhir+json
```

- **UPID:** pass UPID value directly (schema: Patient.id matches UPID pattern `^\d{6}-\d{4}-\d{4}`)
- **National ID (NID):** pass NID value via same `identifier` query param (swagger description: "UPID, NID, etc.")
- Identifier systems in schema: `NID`, `UPI`, `NIN`, `NID_APPLICATION_NUMBER`, `PASSPORT`

**Exists if:** HTTP 200 and Bundle `total >= 1` (or `entry` array non-empty)  
**Not found if:** HTTP 200 with empty Bundle (`total: 0` or no entries)  
**Auth failure:** HTTP 401

#### Option B: Read by HIE logical id

```http
GET /clientregistry/Patient/{uuid}
Authorization: Basic {credentials}
Accept: application/fhir+json
```

**Exists if:** HTTP 200 with Patient resource  
**Not found if:** HTTP 404

#### Option C: Search by demographics

```http
GET /clientregistry/Patient?given={name}&family={name}&birthdate={YYYY-MM-DD}
```

Useful when identifier unknown; returns Bundle searchset.

### Medisoft pipeline usage

`RhieHieClient::getPatientByIdentifier()` already implements Option A.  
`UploadPatientController` and Phases 5–9 use this for pre-upload verification.

---

## Phase 4 — Encounter existence check

### Can we check if an encounter already exists?

**Yes — by logical UUID. Partial — by identifier or visit id.**

#### Option A: Read by Encounter UUID (primary method used in pipeline)

```http
GET /shr/Encounter/{encounter-uuid}
Authorization: Basic {credentials}
Accept: application/fhir+json
```

**Exists if:** HTTP 200 with Encounter resource  
**Not found if:** non-200 (swagger documents 200 only; HIE may return 404)

This is how upload verification works after POST (empty 201 or HTTP 409).

#### Option B: List encounters for a patient

```http
GET /shr/Encounter/$list-encounters?patient={patientReference}
```

`patient` is required. Format not fully specified in swagger (typically `Patient/{id}` or UPID-based reference — test with HIE).

#### Option C: Type search with filters

```http
GET /shr/Encounter?searchSet=UPI&value={upid}&fromDate={date}&toDate={date}&page=1&size=20
```

- `searchSet=UPI` + `value` — patient UPI scoped search (not encounter identifier)
- `searchSet=LOCATION` + `value` — location scoped
- `searchSet=ALL` — broad search

#### NOT supported in swagger

- `GET /Encounter?identifier={encounterIdentifier}` — **not defined**
- `GET /Encounter?subject={patient}` — **not defined** (use `$list-encounters` instead)
- `GET /Encounter?part-of=` — **not defined**

Transfer encounters: `GET /shr/Encounter/$list-transfers?patient={ref}` (list only; read by id uses same `GET /Encounter/{id}`).

---

## Phase 5 — Final answers

| # | Question | Answer |
|---|----------|--------|
| 1 | Can we check if a Patient already exists in HIE? | **Yes** — `GET /clientregistry/Patient?identifier=` or `GET /clientregistry/Patient/{id}` |
| 2 | Can we check if an Encounter already exists? | **Yes** — `GET /shr/Encounter/{id}`; list by patient via `$list-encounters` |
| 3 | Can we retrieve uploaded Observations? | **Yes** — by id `GET /shr/Observation/{id}`; by patient `GET /shr/Observation/$list-observations?patient=` |
| 4 | Can we retrieve uploaded Conditions? | **Yes** — by id or `GET /shr/Condition?patient=` / `$list-conditions` |
| 5 | Can we retrieve uploaded Medications? | **Yes** — `GET /shr/MedicationRequest/{id}` or `$list-medicationrequests?patient=` |
| 6 | Which search parameters are supported? | See Phase 2 table — limited vs standard FHIR; patient `identifier` only on Patient |
| 7 | Diagnostic page | Built at `rhie-local/hie-lookup.php` using **only** swagger-defined GET endpoints |

### Limitations (do not assume)

- No `DiagnosticReport` resource — lab results are Observations
- No Organization / Practitioner / Location / Coverage / Provenance / DocumentReference CRUD or search APIs
- Observation/MedicationRequest/ServiceRequest **type search** (`GET /Resource`) has pagination only — no patient filter; use `$list-*` operations
- Encounter search has no `identifier` query parameter
- Swagger documents DELETE on several resources — diagnostic page intentionally uses **GET only**

---

## Developer diagnostic page

**URL:** `rhie-local/hie-lookup.php`  
**API:** `rhie-local/api/hie_lookup_api.php` (GET-only proxy; credentials stay server-side)

Tabs implement only the lookup operations documented above.
