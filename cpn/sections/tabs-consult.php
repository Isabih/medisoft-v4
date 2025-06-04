<nav>
  <div class="nav nav-tabs mx-4" id="nav-tab" role="tablist">
    <button class="nav-link border border-info mr-1 active" id="nav-consult-tab" data-bs-toggle="tab" data-bs-target="#nav-consult" type="button" role="tab" aria-controls="nav-consult" aria-selected="true"><?= substr('CONSULTATION', 0, 8); ?></button>
    <button class="nav-link border border-info mr-1" id="nav-exam-tab" data-bs-toggle="tab" data-bs-target="#nav-exam" type="button" role="tab" aria-controls="nav-exam" aria-selected="false"><?= substr('EXAMS', 0, 5) ; ?></button>
    <button class="nav-link border border-info mr-1" id="nav-diag-tab" data-bs-toggle="tab" data-bs-target="#nav-diag" type="button" role="tab" aria-controls="nav-diag" aria-selected="false"><?= substr('DIAGNOSTICS', 0, 8); ?></button>
    <button class="nav-link border border-info mr-1" id="nav-med-tab" data-bs-toggle="tab" data-bs-target="#nav-med" type="button" role="tab" aria-controls="nav-med" aria-selected="false"><?= substr('MEDICAMENTS', 0, 8); ?></button>
    <button class="nav-link border border-info mr-1" id="nav-consum-tab" data-bs-toggle="tab" data-bs-target="#nav-consum" type="button" role="tab" aria-controls="nav-consum" aria-selected="false"><?= substr('CONSUMMABLES', 0, 8); ?></button>
    <button class="nav-link border border-info mr-1" id="nav-act-med-tab" data-bs-toggle="tab" data-bs-target="#nav-act-med" type="button" role="tab" aria-controls="nav-act-med" aria-selected="false"><?= substr('ACTS MEDICAL', 0, 10) . "..."; ?></button>
    <button class="nav-link border border-info mr-1" id="nav-hospital-tab" data-bs-toggle="tab" data-bs-target="#nav-hospital" type="button" role="tab" aria-controls="nav-hospital" aria-selected="false"><?= substr('HOSPITALISATION', 0, 10); ?></button>
    <button class="nav-link border border-info mr-1" id="nav-refer-tab" data-bs-toggle="tab" data-bs-target="#nav-refer" type="button" role="tab" aria-controls="nav-refer" aria-selected="false"><?= substr('REFERENCE', 0, 10); ?></button>
    <button class="nav-link border border-info mr-1" id="nav-sec-diag-tab" data-bs-toggle="tab" data-bs-target="#nav-sec-diag" type="button" role="tab" aria-controls="nav-sec-diag" aria-selected="false"><?= substr('2nd DIAG  FOUNDATION', 0, 10) . "...."; ?></button>
    <button class="nav-link border border-info mr-1" id="nav-ncds-followup-tab" data-bs-toggle="tab" data-bs-target="#nav-ncds-followup" type="button" role="tab" aria-controls="nav-ncds-followup" aria-selected="false"><?= substr('NCDs Followup', 0, 10) . "...."; ?></button>
    <button class="nav-link border border-info mr-1" id="nav-ncds-followup-tab" data-bs-toggle="tab" data-bs-target="#nav-ncds-followup" type="button" role="tab" aria-controls="nav-ncds-followup" aria-selected="false"><?= substr('NCDs Followup', 0, 10) . "...."; ?></button>
<div class="tab-content mx-4 rounded border border-secondary shadow-sm" id="nav-tabContent" style="height: 220px;">
    <div class="d-flex">
      <input class="col-5 form-control border border-success" type="text" id="searchConsult" placeholder="Search consultation..." autocomplete="off">
      <!-- <button type="button" class="btn btn-primary mx-3" id="okConsult" >OK</button> -->
    </div>
    <div id="searchResultsConsult"></div>
    <input type="hidden" id="client_id" value="<?= $code ?>">
    <input type="hidden" id="date" value="<?= $date ?>">
  </div>
  <div class="tab-pane fade mx-2 m-3" id="nav-exam" role="tabpanel" aria-labelledby="nav-exam-tab">
    <div class="d-flex">
      <input class="col-5 form-control border border-success" type="text" id="searchConsult" placeholder="Search consultation..." autocomplete="off">
      <!-- <button type="button" class="btn btn-primary mx-3" id="okConsult" >OK</button> -->
    </div>
    <div id="searchResultsConsult"></div>
    <input type="hidden" id="client_id" value="<?= $code ?>">
    <input type="hidden" id="date" value="<?= $date ?>">
  </div>
  <div class="tab-pane fade mx-2 m-3" id="nav-diag" role="tabpanel" aria-labelledby="nav-diag-tab">
    <div class="d-flex">
      <input class="col-5 form-control border border-success" type="text" id="searchConsult" placeholder="Search consultation..." autocomplete="off">
      <!-- <button type="button" class="btn btn-primary mx-3" id="okConsult" >OK</button> -->
    </div>
    <div id="searchResultsConsult"></div>
    <input type="hidden" id="client_id" value="<?= $code ?>">
    <input type="hidden" id="date" value="<?= $date ?>">
  </div>
  <div class="tab-pane fade mx-2 m-3" id="nav-med" role="tabpanel" aria-labelledby="nav-med-tab">
    <div class="d-flex">
      <input class="col-5 form-control border border-success" type="text" id="searchConsult" placeholder="Search consultation..." autocomplete="off">
      <!-- <button type="button" class="btn btn-primary mx-3" id="okConsult" >OK</button> -->
    </div>
    <div id="searchResultsConsult"></div>
    <input type="hidden" id="client_id" value="<?= $code ?>">
    <input type="hidden" id="date" value="<?= $date ?>">
  </div>
  <div class="tab-pane fade mx-2 m-3" id="nav-consum" role="tabpanel" aria-labelledby="nav-consum-tab">
    <div class="d-flex">
      <input class="col-5 form-control border border-success" type="text" id="searchConsult" placeholder="Search consultation..." autocomplete="off">
      <!-- <button type="button" class="btn btn-primary mx-3" id="okConsult" >OK</button> -->
    </div>
    <div id="searchResultsConsult"></div>
    <input type="hidden" id="client_id" value="<?= $code ?>">
    <input type="hidden" id="date" value="<?= $date ?>">
  </div>
  <div class="tab-pane fade mx-2 m-3" id="nav-act-med" role="tabpanel" aria-labelledby="nav-act-med-tab">
    <div class="d-flex">
      <input class="col-5 form-control border border-success" type="text" id="searchConsult" placeholder="Search consultation..." autocomplete="off">
      <!-- <button type="button" class="btn btn-primary mx-3" id="okConsult" >OK</button> -->
    </div>
    <div id="searchResultsConsult"></div>
    <input type="hidden" id="client_id" value="<?= $code ?>">
    <input type="hidden" id="date" value="<?= $date ?>">
  </div>
  <div class="tab-pane fade mx-2 m-3" id="nav-hospital" role="tabpanel" aria-labelledby="nav-hospital-tab">
    <div class="d-flex">
      <input class="col-5 form-control border border-success" type="text" id="searchConsult" placeholder="Search consultation..." autocomplete="off">
      <!-- <button type="button" class="btn btn-primary mx-3" id="okConsult" >OK</button> -->
    </div>
    <div id="searchResultsConsult"></div>
    <input type="hidden" id="client_id" value="<?= $code ?>">
    <input type="hidden" id="date" value="<?= $date ?>">
  </div>
  <div class="tab-pane fade mx-2 m-3" id="nav-refer" role="tabpanel" aria-labelledby="nav-refer-tab">
    <div class="d-flex">
      <input class="col-5 form-control border border-success" type="text" id="searchConsult" placeholder="Search consultation..." autocomplete="off">
      <!-- <button type="button" class="btn btn-primary mx-3" id="okConsult" >OK</button> -->
    </div>
    <div id="searchResultsConsult"></div>
    <input type="hidden" id="client_id" value="<?= $code ?>">
    <input type="hidden" id="date" value="<?= $date ?>">
  </div>
  <div class="tab-pane fade mx-2 m-3" id="nav-sec-diag" role="tabpanel" aria-labelledby="nav-sec-diag-tab">
    <div class="d-flex">
      <input class="col-5 form-control border border-success" type="text" id="searchConsult" placeholder="Search consultation..." autocomplete="off">
      <!-- <button type="button" class="btn btn-primary mx-3" id="okConsult" >OK</button> -->
    </div>
    <div id="searchResultsConsult"></div>
    <input type="hidden" id="client_id" value="<?= $code ?>">
    <input type="hidden" id="date" value="<?= $date ?>">
  </div>
</div>