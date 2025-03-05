<nav>
  <div class="nav nav-tabs mx-4" id="nav-tab" role="tablist">
    <button class="nav-link active" id="nav-home-tab" data-bs-toggle="tab" data-bs-target="#nav-home" type="button" role="tab" aria-controls="nav-home" aria-selected="true"><?=substr('CONSULTATION', 0, 8) . "..."; ?></button>
    <button class="nav-link" id="nav-profile-tab" data-bs-toggle="tab" data-bs-target="#nav-profile" type="button" role="tab" aria-controls="nav-profile" aria-selected="false"><?=substr('EXAMS', 0, 8) . "..."; ?></button>
    <button class="nav-link" id="nav-contact-tab" data-bs-toggle="tab" data-bs-target="#nav-contact" type="button" role="tab" aria-controls="nav-contact" aria-selected="false"><?=substr('DIAGNOSTICS', 0, 8) . "..."; ?></button>
    <button class="nav-link" id="nav-contact-tab" data-bs-toggle="tab" data-bs-target="#nav-contact" type="button" role="tab" aria-controls="nav-contact" aria-selected="false"><?=substr('MEDICAMENTS', 0, 8) . "..."; ?></button>
    <button class="nav-link" id="nav-contact-tab" data-bs-toggle="tab" data-bs-target="#nav-contact" type="button" role="tab" aria-controls="nav-contact" aria-selected="false"><?=substr('CONSUMMABLES', 0, 8) . "..."; ?></button>
    <button class="nav-link" id="nav-contact-tab" data-bs-toggle="tab" data-bs-target="#nav-contact" type="button" role="tab" aria-controls="nav-contact" aria-selected="false"><?=substr('ACTS MEDICAL', 0, 12) . "..."; ?></button>
    <button class="nav-link" id="nav-contact-tab" data-bs-toggle="tab" data-bs-target="#nav-contact" type="button" role="tab" aria-controls="nav-contact" aria-selected="false"><?=substr('HOSPITALISATION', 0, 8) . "..."; ?></button>
    <button class="nav-link" id="nav-contact-tab" data-bs-toggle="tab" data-bs-target="#nav-contact" type="button" role="tab" aria-controls="nav-contact" aria-selected="false"><?=substr('REFERENCE', 0, 8) . "..."; ?></button>
    <button class="nav-link" id="nav-contact-tab" data-bs-toggle="tab" data-bs-target="#nav-contact" type="button" role="tab" aria-controls="nav-contact" aria-selected="false"><?=substr('2nd DIAG  FOUNDATION', 0, 18) . "..."; ?></button>
  </div>
</nav>
<div class="tab-content mx-4 rounded border border-light shadow-sm" id="nav-tabContent" style="height: 220px;">
  <div class="tab-pane fade show active mx-2 m-3" id="nav-home" role="tabpanel" aria-labelledby="nav-home-tab">
    <div class="d-flex">
      <input class="col-5 form-control" type="text" id="searchConsult" placeholder="Search consultation..." autocomplete="off">
      <!-- <button type="button" class="btn btn-primary mx-3" id="okConsult" >OK</button> -->
    </div>
    <div id="searchResultsConsult"></div>
    <input type="hidden" id="client_id" value="<?=$code?>">
    <input type="hidden" id="date" value="<?=$date?>">
  </div>
  <div class="tab-pane fade" id="nav-profile" role="tabpanel" aria-labelledby="nav-profile-tab">..2.</div>
  <div class="tab-pane fade" id="nav-contact" role="tabpanel" aria-labelledby="nav-contact-tab">3...</div>
  <div class="tab-pane fade" id="nav-contact" role="tabpanel" aria-labelledby="nav-contact-tab">4...</div>
  <div class="tab-pane fade" id="nav-contact" role="tabpanel" aria-labelledby="nav-contact-tab">5...</div>
  <div class="tab-pane fade" id="nav-contact" role="tabpanel" aria-labelledby="nav-contact-tab">6...</div>
  <div class="tab-pane fade" id="nav-contact" role="tabpanel" aria-labelledby="nav-contact-tab">7...</div>
</div>