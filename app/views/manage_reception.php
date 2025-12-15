<<<<<<< HEAD
<input type="hidden" id="code" value="<?php echo $code; ?>" />
<input type="hidden" id="date" value="<?php echo $date; ?>" />
<input type="hidden" id="service" value="<?php echo $service; ?>" />
<input type="hidden" id="insu" value="<?php echo $insu; ?>" />
<input type="hidden" id="categorie" value="<?php echo $cat; ?>" />
<nav>
    <div class="nav nav-tabs mx-4" id="nav-tab" role="tablist">
        <button class="nav-link border border-info mr-1 active" id="nav-consum-tab" data-bs-toggle="tab"
            data-bs-target="#nav-consum" type="button" role="tab" aria-controls="nav-consum"
            aria-selected="false"><?= substr('CONSUMMABLES', 0, 12); ?></button>
        <button class="nav-link border border-info mr-1" id="nav-act-med-tab" data-bs-toggle="tab"
            data-bs-target="#nav-act-med" type="button" role="tab" aria-controls="nav-act-med"
            aria-selected="false"><?= substr('ACTS MEDICAL', 0, 19); ?></button>
        <button class="nav-link border border-info mr-1" id="nav-ambulance-tab" data-bs-toggle="tab"
            data-bs-target="#nav-ambulance" type="button" role="tab" aria-controls="nav-ambulance"
            aria-selected="true"><?= substr('AMBULANCE', 0, 12); ?></button>
        <button class="nav-link border border-info mr-1" id="nav-facture-tab" data-bs-toggle="tab"
            data-bs-target="#nav-facture" type="button" role="tab" aria-controls="nav-facture"
            aria-selected="false"><?= substr('FACTURE', 0, 15); ?></button>
        <?php if ($insu == "MUSA"): ?>
        <a href="#" id="signatureLink" class="bg-danger text-white text-center rounded p-1 mr-1 blinking"
            data-bs-toggle="modal" data-bs-target="#signatureModal" style="text-decoration: none;">
            <font size="-1">Click To Upload Client's Signature</font><br>
            <font size="-4"><strong>NB:</strong> NI ICYAHA GIHANWA N'AMATEGEKO GUSINYIRA UNDI</font>
        </a>
        <?php endif; ?>
    </div>
</nav>
<!-- signature -->
<div class="modal fade" id="signatureModal" tabindex="-1" aria-labelledby="signatureModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="dialog" aria-modal="true">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="signatureModalLabel">Client Signature</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <input type="hidden" id="clientId" value="<?= $code ?>">
                <input type="hidden" id="clientDate" value="<?= $date ?>">

                <div class="mb-3">
                    <canvas id="signatureCanvas" width="400" height="200" style="border:1px solid #ccc;"></canvas>
                </div>

                <div class="mt-3 d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-sm btn-secondary" id="clearSig">Clear</button>
                    <button type="button" class="btn btn-sm btn-success" data-bs-dismiss="modal" aria-label="Close"
                        id="saveSig">Save</button>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="tab-content mx-4 rounded border border-secondary shadow-sm" id="nav-tabContent"
    style="height: 250px; background:#daf0f0;">

    <div class="tab-pane fade show active mx-2 m-3" id="nav-consum" role="tabpanel" aria-labelledby="nav-consum-tab">
        <form id="orderConsumForm">
            <div class="d-flex">
                <input class="col-5 form-control border border-success" type="text" id="searchConsumDetail"
                    placeholder="Search Consummables..." autocomplete="off" onkeyup="fetchConsumDetails(this.value)">
                <input type="number" name="quantity" id="quantityConsum"
                    class="col-1 mx-2 form-control border border-success" placeholder="qtty"
                    oninput="checkQuantityConsumDetail()">
                <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
            </div>
            <div id="searchResultsConsumDetails" class="suggestions-box col-5"></div>

            <input type="hidden" name="client_id" value="<?= $code ?>">
            <input type="hidden" name="item" id="consum_id_detail" readonly>
            <input type="hidden" name="type" value="consommable" readonly>
            <input type="hidden" name="unityp" id="priceConsumDetail" readonly>
            <input type="hidden" name="service" id="service" value="<?= $_GET['service'] ?>">
            <input type="hidden" name="period" value="<?php echo $period; ?>">
            <input type="hidden" name="date" value="<?= $date ?>">
            <input type="hidden" name="status" value="finished" readonly>
            <input type="hidden" name="insured" id="insured-consum_detail" readonly>
            <input type="hidden" name="availableqtty" id="availableQtyDetail" readonly>
            <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
            <input type="hidden" name="insu" id="insu" value="<?= $insu ?>">

            <div id="qtyconsum-feedback" class="col-5"></div>
        </form>


    </div>
    <div class="tab-pane fade mx-2 m-3" id="nav-act-med" role="tabpanel" aria-labelledby="nav-act-med-tab">
        <form id="orderActForm">
            <div class="d-flex">
                <input class="col-5 form-control border border-success" type="text" id="searchActsDetails"
                    placeholder="Search Acts..." autocomplete="off"
                    onkeyup="fetchActsDetails(this.value,<?= $insu_id ?>)">
                <input type="number" name="quantity" id="" class="col-1 mx-2 form-control border border-success"
                    placeholder="qtty">
                <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
            </div>
            <div id="searchResultsActsDetails" class="suggestions-box col-5"></div>
            <input type="hidden" name="client_id" value="<?= $code ?>">
            <input type="hidden" name="item" id="act_med_id_details" readonly>
            <input type="hidden" name="type" value="soins" readonly>
            <input type="hidden" name="unityp" id="priceActsDetails" readonly>
            <input type="hidden" name="service" id="service" value="<?= $_GET["service"] ?>">
            <input type="hidden" name="period" value="<?php echo $period; ?>">
            <input type="hidden" name="date" value="<?= $date ?>">
            <input type="hidden" name="status" value="finished" readonly>
            <input type="hidden" name="insured" id="insured_acts_details" readonly>
            <input type="hidden" name="insu" id="insu" value="<?= $insu ?>">
            <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
        </form>
    </div>
    <div class="tab-pane fade mx-2 m-3" id="nav-ambulance" role="tabpanel" aria-labelledby="nav-ambulance-tab">
        <form id="orderAmbForm">
            <div class="d-flex">
                <div class="col-5">
                    <input class="form-control border border-success" type="text" id="searchAmb"
                        placeholder="Search ambulance..." autocomplete="off"
                        onkeyup="fetchAmb(this.value,<?= $insu_id ?>)">
                </div>
                <input type="number" name="quantity" id="qtty_amb" class="col-1 mx-2 form-control border border-success"
                    placeholder="KM" required min="1">

                <div class="col-1">
                    <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
                </div>
            </div>
            <div id="searchResultsAmb" class="suggestions-box col-5"></div>
            <input type="hidden" name="client_id" value="<?= $code ?>">
            <input type="hidden" name="item" id="act_amb_id" readonly>
            <input type="hidden" name="type" value="ambulance" readonly>
            <input type="hidden" name="unityp" id="priceAmb" readonly>
            <input type="hidden" name="service" id="service" value="<?= $_GET["service"] ?>">
            <input type="hidden" name="period" value="<?php echo $period; ?>">
            <input type="hidden" name="date" value="<?= $date ?>">
            <input type="hidden" name="status" value="finished" readonly>
            <input type="hidden" name="insured" id="insured_amb" readonly>
            <input type="hidden" name="insu" id="insu" value="<?= $insu ?>">
            <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
        </form>
    </div>

    <iframe class="tab-pane fade mx-2 my-3 p-2 rounded" id="nav-facture" role="tabpanel"
        aria-labelledby="nav-facture-tab"
        src="../detail/sections/bill.php?code=<?= $code ?>&date=<?= $date ?>&insu=<?= $insu ?>&name=<?= $name ?>&service=<?= $service ?>&cat=<?= $cat ?>"
        style="border: none; width: 44%; height: 220px; top: -2px; overflow-y:scroll;"></iframe>
</div>
<!-- Add this JavaScript -->
<script>
document.getElementById("nav-facture-tab").addEventListener("click", function() {
    const iframe = document.getElementById("nav-facture");
    iframe.src = iframe.src;
});
</script>
<script src="js/manage_signeture.js"></script>
=======
<!-- Context values (single source of truth for IDs used by JS elsewhere) -->
<input type="hidden" id="code"      value="<?php echo $code; ?>" />
<input type="hidden" id="date"      value="<?php echo $date; ?>" />
<input type="hidden" id="service"   value="<?php echo $service; ?>" />
<input type="hidden" id="insu"      value="<?php echo $insu; ?>" />
<input type="hidden" id="categorie" value="<?php echo $cat; ?>" />

<nav>
  <div class="nav nav-tabs mx-4" id="nav-tab" role="tablist">
    <button
      class="nav-link border border-info mr-1 active"
      id="nav-consum-tab"
      data-bs-toggle="tab"
      data-bs-target="#nav-consum"
      type="button"
      role="tab"
      aria-controls="nav-consum"
      aria-selected="true"
    >
      <?= substr('CONSUMMABLES', 0, 12); ?>
    </button>

    <button
      class="nav-link border border-info mr-1"
      id="nav-act-med-tab"
      data-bs-toggle="tab"
      data-bs-target="#nav-act-med"
      type="button"
      role="tab"
      aria-controls="nav-act-med"
      aria-selected="false"
    >
      <?= substr('ACTS MEDICAL', 0, 19); ?>
    </button>

    <button
      class="nav-link border border-info mr-1"
      id="nav-ambulance-tab"
      data-bs-toggle="tab"
      data-bs-target="#nav-ambulance"
      type="button"
      role="tab"
      aria-controls="nav-ambulance"
      aria-selected="false"
    >
      <?= substr('AMBULANCE', 0, 12); ?>
    </button>

    <button
      class="nav-link border border-info mr-1"
      id="nav-facture-tab"
      data-bs-toggle="tab"
      data-bs-target="#nav-facture"
      type="button"
      role="tab"
      aria-controls="nav-facture"
      aria-selected="false"
    >
      <?= substr('FACTURE', 0, 15); ?>
    </button>

    <?php if ($insu == "MUSA"): ?>
      <a
        href="#"
        id="signatureLink"
        class="bg-danger text-white text-center rounded p-1 mr-1 blinking"
        data-bs-toggle="modal"
        data-bs-target="#signatureModal"
        style="text-decoration: none;"
      >
        <small>Click To Upload Client's Signature</small><br>
        <span style="font-size: 0.65rem;">
          <strong>NB:</strong> NI ICYAHA GIHANWA N'AMATEGEKO GUSINYIRA UNDI
        </span>
      </a>
    <?php endif; ?>
  </div>
</nav>

<!-- Signature Modal -->
<div class="modal fade" id="signatureModal" tabindex="-1" aria-labelledby="signatureModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="dialog" aria-modal="true">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="signatureModalLabel">Client Signature</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body text-center">
        <input type="hidden" id="clientId"   value="<?= $code ?>">
        <input type="hidden" id="clientDate" value="<?= $date ?>">

        <div class="mb-3">
          <canvas id="signatureCanvas" width="400" height="200" style="border:1px solid #ccc;"></canvas>
        </div>

        <div class="mt-3 d-flex justify-content-center gap-2">
          <button type="button" class="btn btn-sm btn-secondary" id="clearSig">Clear</button>
          <button type="button" class="btn btn-sm btn-success" data-bs-dismiss="modal" aria-label="Close" id="saveSig">Save</button>
        </div>
      </div>
    </div>
  </div>
</div>

<style>

    #nav-tabContent {
        min-height: clamp(420px, 70vh, 900px);
        background: #daf0f0;
    }
    #nav-facture {
        width: 100% !important;
        height: clamp(360px, 68vh, 860px) !important;
        overflow-y: auto;
    }
</style>

<div
  class="tab-content mx-8 rounded border border-secondary shadow-sm"
  id="nav-tabContent"
>
  <!-- Consumables -->
  <div class="tab-pane fade show active mx-2 m-3" id="nav-consum" role="tabpanel" aria-labelledby="nav-consum-tab">
    <form id="orderConsumForm">
      <div class="d-flex align-items-start">
        <input
          class="col-5 form-control border border-success"
          type="text"
          id="searchConsumDetail"
          placeholder="Search Consummables..."
          autocomplete="off"
          onkeyup="fetchConsumDetails(this.value)"
        />

        <input
          type="number"
          name="quantity"
          id="quantityConsum"
          class="col-1 mx-2 form-control border border-success"
          placeholder="qtty"
          oninput="checkQuantityConsumDetail()"
        />

        <button type="submit" class="btn btn-primary mx-3">OK</button>
      </div>

      <div id="searchResultsConsumDetails" class="suggestions-box col-5"></div>

      <!-- Required payload -->
      <input type="hidden" name="client_id"     value="<?= $code ?>">
      <input type="hidden" name="item"          id="consum_id_detail" readonly>
      <input type="hidden" name="type"          value="consommable" readonly>
      <input type="hidden" name="unityp"        id="priceConsumDetail" readonly>
      <input type="hidden" name="service"       value="<?= $_GET['service'] ?>">
      <input type="hidden" name="period"        value="<?php echo $period; ?>">
      <input type="hidden" name="date"          value="<?= $date ?>">
      <input type="hidden" name="status"        value="finished" readonly>
      <input type="hidden" name="insured"       id="insured-consum_detail" readonly>
      <input type="hidden" name="availableqtty" id="availableQtyDetail" readonly>
      <input type="hidden" name="user"          value="<?= $_SESSION['user_id'] ?? '' ?>">
      <input type="hidden" name="insu"          value="<?= $insu ?>">

      <div id="qtyconsum-feedback" class="col-5"></div>
    </form>
  </div>

  <!-- Acts Medical -->
  <div class="tab-pane fade mx-2 m-3" id="nav-act-med" role="tabpanel" aria-labelledby="nav-act-med-tab">
    <form id="orderActForm">
      <div class="d-flex align-items-start">
        <input
          class="col-5 form-control border border-success"
          type="text"
          id="searchActsDetails"
          placeholder="Search Acts..."
          autocomplete="off"
          onkeyup="fetchActsDetails(this.value, <?= $insu_id ?>)"
        />

        <input
          type="number"
          name="quantity"
          id="quantityActs"
          class="col-1 mx-2 form-control border border-success"
          placeholder="qtty"
        />

        <button type="submit" class="btn btn-primary mx-3">OK</button>
      </div>

      <div id="searchResultsActsDetails" class="suggestions-box col-5"></div>

      <input type="hidden" name="client_id" value="<?= $code ?>">
      <input type="hidden" name="item"      id="act_med_id_details" readonly>
      <input type="hidden" name="type"      value="soins" readonly>
      <input type="hidden" name="unityp"    id="priceActsDetails" readonly>
      <input type="hidden" name="service"   value="<?= $_GET['service'] ?>">
      <input type="hidden" name="period"    value="<?php echo $period; ?>">
      <input type="hidden" name="date"      value="<?= $date ?>">
      <input type="hidden" name="status"    value="finished" readonly>
      <input type="hidden" name="insured"   id="insured_acts_details" readonly>
      <input type="hidden" name="insu"      value="<?= $insu ?>">
      <input type="hidden" name="user"      value="<?= $_SESSION['user_id'] ?? '' ?>">
    </form>
  </div>

  <!-- Ambulance -->
  <div class="tab-pane fade mx-2 m-3" id="nav-ambulance" role="tabpanel" aria-labelledby="nav-ambulance-tab">
    <form id="orderAmbForm">
      <div class="d-flex align-items-start">
        <div class="col-5">
          <input
            class="form-control border border-success"
            type="text"
            id="searchAmb"
            placeholder="Search ambulance..."
            autocomplete="off"
            onkeyup="fetchAmb(this.value, <?= $insu_id ?>)"
          />
        </div>

        <input
          type="number"
          name="quantity"
          id="qtty_amb"
          class="col-1 mx-2 form-control border border-success"
          placeholder="KM"
          required
          min="1"
        />

        <div class="col-1">
          <button type="submit" class="btn btn-primary mx-3">OK</button>
        </div>
      </div>

      <div id="searchResultsAmb" class="suggestions-box col-5"></div>

      <input type="hidden" name="client_id" value="<?= $code ?>">
      <input type="hidden" name="item"      id="act_amb_id" readonly>
      <input type="hidden" name="type"      value="ambulance" readonly>
      <input type="hidden" name="unityp"    id="priceAmb" readonly>
      <input type="hidden" name="service"   value="<?= $_GET['service'] ?>">
      <input type="hidden" name="period"    value="<?php echo $period; ?>">
      <input type="hidden" name="date"      value="<?= $date ?>">
      <input type="hidden" name="status"    value="finished" readonly>
      <input type="hidden" name="insured"   id="insured_amb" readonly>
      <input type="hidden" name="insu"      value="<?= $insu ?>">
      <input type="hidden" name="user"      value="<?= $_SESSION['user_id'] ?? '' ?>">
    </form>
  </div>

  <!-- Bill -->
  <iframe
    class="tab-pane fade mx-2 my-3 p-2 rounded"
    id="nav-facture"
    role="tabpanel"
    aria-labelledby="nav-facture-tab"
    src="../detail/sections/bill.php?code=<?= $code ?>&date=<?= $date ?>&insu=<?= $insu ?>&name=<?= $name ?>&service=<?= $service ?>&cat=<?= $cat ?>"
    style="border:none;"
  ></iframe>
</div>


<!-- Behaviors -->
<script>
  // Refresh the bill iframe when the "FACTURE" tab is clicked
  document.getElementById("nav-facture-tab").addEventListener("click", function () {
    const iframe = document.getElementById("nav-facture");
    iframe.src = iframe.src;
  });
</script>

<script src="js/manage_signeture.js"></script>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
