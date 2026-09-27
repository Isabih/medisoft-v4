<?php
/**
 * Reception sidebar — navigation between the reception sections.
 *
 * These links are Bootstrap tab triggers (data-bs-toggle="tab"), not page
 * navigations: all eight sections render in reception/index.php's single
 * request exactly as they did in homex.php, and Bootstrap's own tab.js
 * (already loaded) shows/hides them and toggles the .active class — which
 * hearts.css's .hz-sidebar .hz-nav .active rule also uses, so the current
 * section highlights in the sidebar with no extra JS.
 *
 * IDs/hrefs match the panes rendered later in index.php exactly; nothing
 * here is new business logic, only navigation chrome around it.
 */
?>
<aside class="hz-sidebar">
  <div class="hz-brand">
    <img src="img/medisoft.jpeg" alt="Medisoft">
    <span>Reception</span>
  </div>

  <div class="hz-menu-label">Sections</div>
  <ul class="hz-nav" id="patientTabs" role="tablist">
    <li>
      <a class="active" id="add-patient-tab" data-label="Add New Patient" data-bs-toggle="tab" href="#addPatient" role="tab"
         aria-controls="addPatient" aria-selected="true">
        <i class="fas fa-user-plus"></i> Add New Patient
      </a>
    </li>
    <li>
      <a id="existing-tab" data-label="Existing" data-bs-toggle="tab" href="#existing" role="tab"
         aria-controls="existing" aria-selected="false">
        <i class="fas fa-users"></i> Existing
      </a>
    </li>
    <li>
      <a id="new-service-tab" data-label="Get New Service" data-bs-toggle="tab" href="#newService" role="tab"
         aria-controls="newService" aria-selected="false">
        <i class="fas fa-clipboard-list"></i> Get New Service
      </a>
    </li>
    <li>
      <a id="insurance-tab" data-label="Insurance" data-bs-toggle="tab" href="#insuranceTab" role="tab"
         aria-controls="insuranceTab" aria-selected="false">
        <i class="fas fa-file-shield"></i> Insurance
      </a>
    </li>
    <li>
      <a id="ncds-tab" data-label="NCDS Patients" data-bs-toggle="tab" href="#ncds" role="tab"
         aria-controls="ncds" aria-selected="false">
        <i class="fas fa-heart-pulse"></i> NCDS Patients
      </a>
    </li>
    <li>
      <a id="anc-tab" data-label="ANC Patients" data-bs-toggle="tab" href="#anc" role="tab"
         aria-controls="anc" aria-selected="false">
        <i class="fas fa-baby-carriage"></i> ANC Patients
      </a>
    </li>
    <li>
      <a id="triage-tab" data-label="Triage" data-bs-toggle="tab" href="#triage" role="tab"
         aria-controls="triage" aria-selected="false">
        <i class="fas fa-stethoscope"></i> Triage
        <span id="triage-pending-badge" class="hz-badge hz-badge-danger d-none" style="margin-left:auto;">0</span>
      </a>
    </li>
    <li>
      <a id="tp-nida-tab" data-label="Update UPID" data-bs-toggle="tab" href="#tpNida" role="tab"
         aria-controls="tpNida" aria-selected="false">
        <i class="fas fa-id-card"></i> Update UPID
      </a>
    </li>
  </ul>

  <div class="hz-sidebar-foot">Medisoft &middot; Reception</div>
</aside>
