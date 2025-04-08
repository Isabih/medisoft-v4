<input type="hidden" id="code" value="<?php echo $code; ?>" />
<input type="hidden" id="date" value="<?php echo $date; ?>" />
<input type="hidden" id="service" value="<?php echo $service; ?>" />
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
        <a href="../homex.php" class="bg-danger text-white text-center rounded p-1 mr-1" style="text-decoration: none;">
            <font size=-1>Click To Upload Client's Signature</font><br>
            <font size=-4><strong>NB:</strong> NI ICYAHA GIHANWA N'AMATEGEKO GUSINYIRA UNDI</font>
        </a>
    </div>

</nav>
<div class="tab-content mx-4 rounded border border-secondary shadow-sm" id="nav-tabContent"
    style="height: 220px; background:#daf0f0;">

    <div class="tab-pane fade show active mx-2 m-3" id="nav-consum" role="tabpanel" aria-labelledby="nav-consum-tab">
        <form id="orderConsumForm">
            <div class="d-flex">
                <input class="col-5 form-control border border-success" type="text" id="searchConsum"
                    placeholder="Search Consummables..." autocomplete="off" onkeyup="fetchConsum(this.value)">
                <input type="number" name="quantity" id="quantityConsum"
                    class="col-1 mx-2 form-control border border-success" placeholder="qtty"
                    oninput="checkQuantityConsum()">
                <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
            </div>
            <div id="searchResultsConsum" class="suggestions-box"></div>
            <input type="hidden" name="client_id" value="<?= $code ?>">
            <input type="hidden" name="item" id="consum_id" readonly>
            <input type="hidden" name="type" value="consommable" readonly>
            <input type="hidden" name="unityp" id="priceConsum" readonly>
            <input type="hidden" name="service" value="<?= $service ?>">
            <input type="hidden" name="period" value="<?php echo $period; ?>">
            <input type="hidden" name="date" value="<?= $date ?>">
            <input type="hidden" name="status" value="finished" readonly>
            <input type="hidden" name="insured" value="1" readonly>
            <input type="hidden" name="availableqtty" id="qttyConsum" readonly>
            <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
            <div id="qtyconsum-feedback" class="col-5"></div>
        </form>

    </div>
    <div class="tab-pane fade mx-2 m-3" id="nav-act-med" role="tabpanel" aria-labelledby="nav-act-med-tab">
        <form id="orderActForm">
            <div class="d-flex">
                <input class="col-5 form-control border border-success" type="text" id="searchActs"
                    placeholder="Search Acts..." autocomplete="off" onkeyup="fetchActs(this.value,<?= $insu_id ?>)">
                <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
            </div>
            <div id="searchResultsActs" class="suggestions-box"></div>
            <input type="hidden" name="client_id" value="<?= $code ?>">
            <input type="hidden" name="item" id="act_med_id" readonly>
            <input type="hidden" name="type" value="soins" readonly>
            <input type="hidden" name="unityp" id="priceActs" readonly>
            <input type="hidden" name="service" value="<?= $service ?>">
            <input type="hidden" name="period" value="<?php echo $period; ?>">
            <input type="hidden" name="date" value="<?= $date ?>">
            <input type="hidden" name="status" value="finished" readonly>
            <input type="hidden" name="insured" id="insured_acts" readonly>
            <input type="hidden" name="quantity" value="1" readonly>
            <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
        </form>
    </div>
    <div class="tab-pane fade mx-2 m-3" id="nav-ambulance" role="tabpanel" aria-labelledby="nav-ambulance-tab">
        <form id="orderHospForm">
            <div class="d-flex">
                <div class="col-5">
                    <label for="">Type</label>
                    <input class="form-control border border-success" type="text" id="searchHosp"
                        placeholder="Search Hospitalisation..." autocomplete="off"
                        onkeyup="fetchHosp(this.value,<?= $insu_id ?>)">
                </div>
                <div class="col-2">
                    <label for="">Entry </label>
                    <input type="date" name="entry_date" value="<?= $date ?>"
                        class="form-control border border-success">
                </div>
                <div class="col-2">
                    <label for="">Exit</label>
                    <input type="date" name="exit_date" value="<?= $date ?>" class="form-control border border-success">
                </div>
                <div class="col-1">
                    <label for="">&nbsp;</label>
                    <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
                </div>
            </div>
            <div id="searchResultsHosp" class="suggestions-box"></div>
            <input type="hidden" name="client_id" value="<?= $code ?>">
            <input type="hidden" name="item" id="act_hosp_id" readonly>
            <input type="hidden" name="type" value="hospitalisation" readonly>
            <input type="hidden" name="unityp" id="priceHosp" readonly>
            <input type="hidden" name="service" value="<?= $service ?>">
            <input type="hidden" name="period" value="<?php echo $period; ?>">
            <input type="hidden" name="date" value="<?= $date ?>">
            <input type="hidden" name="status" value="finished" readonly>
            <input type="hidden" name="insured" id="insured_hosp" readonly>
            <input type="hidden" name="quantity" value="1" readonly>
            <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
        </form>
    </div>
    <div class="tab-pane fade mx-2 my-3 p-2 rounded" id="nav-facture" role="tabpanel" aria-labelledby="nav-facture-tab">
        <div class="d-flex align-items-start">
            <div class="iframe-container" style="flex: 1; max-width: 30%; overflow: hidden;">
                <iframe class="rounded-bill" id="receipt-iframe"
                    src="
                    ../detail/sections/bill.php?code=<?= $code ?>&date=<?= $date ?>&insu=<?= $insu ?>&name=<?= $name ?>"
                    style="border: none;  width: 100%;"></iframe>
            </div>

            <div class="d-flex align-items-center justify-content-center" style="width: 6%; padding-left: 10px;">
                <form action="bill.php?id=<?= $client_id ?>&date=<?= $date ?>" method="post" style="width: 100%;"
                    id="payer-form">
                    <input type="hidden" name="paid" value="1">
                    <button type="button" class="btn btn-primary btn-sm w-100"
                        id="payer-btn"><span>PAYER</span></button>
                </form>
            </div>
        </div>
    </div>


</div>