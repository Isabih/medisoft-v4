<?php
/**
 * RHIE HIE Resource Lookup — developer diagnostic (GET only).
 * Uses endpoints defined in rhie-local/docs/swagger.yaml only.
 */
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>RHIE HIE Resource Lookup</title>
  <link rel="stylesheet" href="assets/css/hie-lookup.css">
  <script src="assets/js/hie-lookup.js" defer></script>
<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>
</head>
<body>
  <div class="hie-lookup">
    <header class="hl-header">
      <div>
        <h1>HIE Resource Lookup</h1>
        <p class="hl-subtitle">Developer diagnostic — <strong>GET only</strong>, no HIE modifications</p>
      </div>
      <div class="hl-header-links">
        <a href="docs/SWAGGER_LOOKUP_ANALYSIS.md" target="_blank" rel="noopener">Swagger analysis</a>
        <a href="ops-dashboard.php">Operations Dashboard</a>
        <span data-ms-lang-slot></span>
      </div>
    </header>

    <div class="hl-banner">Read-only lookups per <code>rhie-local/docs/swagger.yaml</code>. Credentials are applied server-side.</div>

    <nav class="hl-tabs" role="tablist">
      <button type="button" class="hl-tab active" data-tab="patient">Patient</button>
      <button type="button" class="hl-tab" data-tab="encounter">Encounter</button>
      <button type="button" class="hl-tab" data-tab="observation">Observation</button>
      <button type="button" class="hl-tab" data-tab="condition">Condition</button>
      <button type="button" class="hl-tab" data-tab="laboratory">Laboratory</button>
      <button type="button" class="hl-tab" data-tab="medication">Medication</button>
    </nav>

    <!-- PATIENT -->
    <section class="hl-panel active" id="panel-patient" data-resource="patient">
      <form class="hl-form" data-resource="patient">
        <div class="hl-form-row">
          <label>Search mode</label>
          <select name="mode" class="hl-mode">
            <option value="upid">UPID (identifier)</option>
            <option value="national_id">National ID (identifier)</option>
            <option value="hie_id">HIE Patient ID (GET /Patient/{id})</option>
            <option value="demographics">Demographics (given + family + birthdate)</option>
          </select>
        </div>
        <div class="hl-form-row hl-field-value">
          <label>Value</label>
          <input type="text" name="value" placeholder="UPID, NID, or Patient UUID">
        </div>
        <div class="hl-form-row hl-field-demo hidden">
          <label>Given name</label>
          <input type="text" name="given" placeholder="Given">
        </div>
        <div class="hl-form-row hl-field-demo hidden">
          <label>Family name</label>
          <input type="text" name="family" placeholder="Family">
        </div>
        <div class="hl-form-row hl-field-demo hidden">
          <label>Birth date</label>
          <input type="date" name="birthdate">
        </div>
        <p class="hl-hint">Swagger: <code>GET /clientregistry/Patient?identifier=</code> or <code>GET /clientregistry/Patient/{id}</code></p>
        <button type="submit" class="hl-btn">Search Patient</button>
      </form>
    </section>

    <!-- ENCOUNTER -->
    <section class="hl-panel" id="panel-encounter" data-resource="encounter">
      <form class="hl-form" data-resource="encounter">
        <div class="hl-form-row">
          <label>Search mode</label>
          <select name="mode" class="hl-mode">
            <option value="uuid">Encounter UUID (GET /Encounter/{id})</option>
            <option value="patient_upid">Patient UPID (searchSet=UPI)</option>
            <option value="patient_ref">Patient reference ($list-encounters)</option>
            <option value="search">Advanced search (fromDate, toDate, searchSet)</option>
          </select>
        </div>
        <div class="hl-form-row hl-field-value">
          <label>Value</label>
          <input type="text" name="value" placeholder="Encounter UUID, UPID, or Patient/{id}">
        </div>
        <div class="hl-form-row hl-field-search hidden">
          <label>searchSet</label>
          <select name="searchSet">
            <option value="UPI">UPI</option>
            <option value="LOCATION">LOCATION</option>
            <option value="ALL">ALL</option>
          </select>
        </div>
        <div class="hl-form-row hl-field-search hidden">
          <label>fromDate</label>
          <input type="date" name="fromDate">
        </div>
        <div class="hl-form-row hl-field-search hidden">
          <label>toDate</label>
          <input type="date" name="toDate">
        </div>
        <p class="hl-hint hl-warn">Encounter identifier search is <strong>not</strong> in swagger — use UUID or patient-scoped search.</p>
        <button type="submit" class="hl-btn">Search Encounter</button>
      </form>
    </section>

    <!-- OBSERVATION -->
    <section class="hl-panel" id="panel-observation" data-resource="observation">
      <form class="hl-form" data-resource="observation">
        <div class="hl-form-row">
          <label>Search mode</label>
          <select name="mode" class="hl-mode">
            <option value="uuid">Observation UUID</option>
            <option value="patient_ref">By patient ($list-observations)</option>
            <option value="page">Paged search (no patient filter)</option>
          </select>
        </div>
        <div class="hl-form-row hl-field-value">
          <label>Value</label>
          <input type="text" name="value" placeholder="Observation UUID or Patient/{id}">
        </div>
        <div class="hl-form-row hl-field-page hidden">
          <label>Page / Size</label>
          <input type="number" name="page" value="1" min="1" style="width:80px"> /
          <input type="number" name="size" value="20" min="1" max="100" style="width:80px">
        </div>
        <button type="submit" class="hl-btn">Search Observation</button>
      </form>
    </section>

    <!-- CONDITION -->
    <section class="hl-panel" id="panel-condition" data-resource="condition">
      <form class="hl-form" data-resource="condition">
        <div class="hl-form-row">
          <label>Search mode</label>
          <select name="mode" class="hl-mode">
            <option value="uuid">Condition UUID</option>
            <option value="patient_ref">By patient ($list-conditions)</option>
            <option value="patient_search">By patient (GET /Condition?patient=)</option>
          </select>
        </div>
        <div class="hl-form-row hl-field-value">
          <label>Value</label>
          <input type="text" name="value" placeholder="Condition UUID or Patient/{id}">
        </div>
        <button type="submit" class="hl-btn">Search Condition</button>
      </form>
    </section>

    <!-- LABORATORY -->
    <section class="hl-panel" id="panel-laboratory" data-resource="laboratory">
      <form class="hl-form" data-resource="laboratory">
        <div class="hl-form-row">
          <label>Search mode</label>
          <select name="mode" class="hl-mode">
            <option value="service_request_id">Lab order UUID (ServiceRequest)</option>
            <option value="observation_id">Lab result UUID (Observation)</option>
            <option value="patient_ref">Lab orders by patient ($list-servicerequests)</option>
            <option value="service_request_page">Paged ServiceRequest search</option>
          </select>
        </div>
        <div class="hl-form-row hl-field-value">
          <label>Value</label>
          <input type="text" name="value" placeholder="UUID or Patient/{id}">
        </div>
        <div class="hl-form-row hl-field-page hidden">
          <label>Page / Size</label>
          <input type="number" name="page" value="1" min="1" style="width:80px"> /
          <input type="number" name="size" value="20" min="1" max="100" style="width:80px">
        </div>
        <p class="hl-hint">No DiagnosticReport in swagger — lab results are Observations.</p>
        <button type="submit" class="hl-btn">Search Laboratory</button>
      </form>
    </section>

    <!-- MEDICATION -->
    <section class="hl-panel" id="panel-medication" data-resource="medication">
      <form class="hl-form" data-resource="medication">
        <div class="hl-form-row">
          <label>Search mode</label>
          <select name="mode" class="hl-mode">
            <option value="uuid">MedicationRequest UUID</option>
            <option value="patient_ref">By patient ($list-medicationrequests)</option>
            <option value="page">Paged search (no patient filter)</option>
          </select>
        </div>
        <div class="hl-form-row hl-field-value">
          <label>Value</label>
          <input type="text" name="value" placeholder="MedicationRequest UUID or Patient/{id}">
        </div>
        <div class="hl-form-row hl-field-page hidden">
          <label>Page / Size</label>
          <input type="number" name="page" value="1" min="1" style="width:80px"> /
          <input type="number" name="size" value="20" min="1" max="100" style="width:80px">
        </div>
        <button type="submit" class="hl-btn">Search Medication</button>
      </form>
    </section>

    <!-- RESULTS -->
    <section class="hl-results" id="hlResults" hidden>
      <div class="hl-results-toolbar">
        <h2>Response</h2>
        <div class="hl-toolbar-actions">
          <button type="button" id="btnCopyJson" class="hl-btn secondary">Copy JSON</button>
          <button type="button" id="btnCopyRequest" class="hl-btn secondary">Copy Request</button>
        </div>
      </div>

      <div class="hl-meta-grid">
        <div class="hl-meta"><span>HTTP Status</span><strong id="resStatus">—</strong></div>
        <div class="hl-meta"><span>Exists in HIE</span><strong id="resExists">—</strong></div>
        <div class="hl-meta"><span>Request time</span><strong id="resTiming">—</strong></div>
        <div class="hl-meta hl-meta-wide"><span>Request URL</span><code id="resUrl">—</code></div>
      </div>

      <div id="resError" class="hl-error" hidden></div>

      <div class="hl-split">
        <div class="hl-pane">
          <h3>Parsed summary</h3>
          <pre id="resSummary" class="hl-pre"></pre>
        </div>
        <div class="hl-pane">
          <h3>Response headers</h3>
          <pre id="resHeaders" class="hl-pre"></pre>
        </div>
      </div>

      <div class="hl-pane full">
        <h3>Raw JSON</h3>
        <pre id="resJson" class="hl-pre json"></pre>
      </div>
    </section>
  </div>
</body>
</html>
