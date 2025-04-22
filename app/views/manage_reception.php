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
        <a href="#" class="bg-danger text-white text-center rounded p-1 mr-1" data-bs-toggle="modal"
            data-bs-target="#signatureModal" style="text-decoration: none;">
            <font size="-1">Click To Upload Client's Signature</font><br>
            <font size="-4"><strong>NB:</strong> NI ICYAHA GIHANWA N'AMATEGEKO GUSINYIRA UNDI</font>
        </a>


    </div>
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
                        <button type="button" class="btn btn-sm btn-success" id="saveSig">Save</button>
                    </div>
                </div>
            </div>
        </div>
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
            <div id="searchResultsConsum" class="suggestions-box col-5"></div>
            <input type="hidden" name="client_id" value="<?= $code ?>">
            <input type="hidden" name="item" id="consum_id" readonly>
            <input type="hidden" name="type" value="consommable" readonly>
            <input type="hidden" name="unityp" id="priceConsum" readonly>
            <input type="hidden" name="service" value="<?= $service ?>">
            <input type="hidden" name="period" value="<?php echo $period; ?>">
            <input type="hidden" name="date" value="<?= $date ?>">
            <input type="hidden" name="status" value="finished" readonly>
            <input type="hidden" name="insured" id="insured-consum" readonly>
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
            <div id="searchResultsActs" class="suggestions-box col-5"></div>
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
        <form id="orderAmbForm">
            <div class="d-flex">
                <div class="col-5">
                    <input class="form-control border border-success" type="text" id="searchAmb"
                        placeholder="Search ambulance..." autocomplete="off"
                        onkeyup="fetchAmb(this.value,<?= $insu_id ?>)">
                </div>
                <input type="number" name="quantity" id="" class="col-1 mx-2 form-control border border-success"
                    placeholder="KM">

                <div class=" col-1">
                    <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
                </div>
            </div>
            <div id="searchResultsAmb" class="suggestions-box col-5"></div>
            <input type="hidden" name="client_id" value="<?= $code ?>">
            <input type="hidden" name="item" id="act_amb_id" readonly>
            <input type="hidden" name="type" value="ambulance" readonly>
            <input type="hidden" name="unityp" id="priceAmb" readonly>
            <input type="hidden" name="service" value="<?= $service ?>">
            <input type="hidden" name="period" value="<?php echo $period; ?>">
            <input type="hidden" name="date" value="<?= $date ?>">
            <input type="hidden" name="status" value="finished" readonly>
            <input type="hidden" name="insured" id="insured_amb" readonly>
            <input type="hidden" name="quantity" value="1" readonly>
            <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
        </form>
    </div>
    <div class="tab-pane fade mx-2 my-3 p-2 rounded" id="nav-facture" role="tabpanel" aria-labelledby="nav-facture-tab">
        <div class="d-flex align-items-start">
            <iframe class="rounded-bill border border-dark rounded shadow" id="receipt-iframe"
                src="../detail/sections/bill.php?code=<?= $code ?>&date=<?= $date ?>&insu=<?= $insu ?>&name=<?= $name ?>"
                style="border: none; max-width: 29%; "></iframe>

            <div class="d-flex align-items-center justify-content-center" style="width: 9%; padding-left: 10px;">
                <input type="hidden" name="paid" id="paid" value="1">
                <input type="hidden" name="client_id" id="client_id" value="<?= $code ?>">
                <input type="hidden" name="date" id="date" value="<?= $date ?>">
                <input type="hidden" name="insu" id="insu" value="<?= $insu ?>">
                <button type="button" class="btn btn-primary btn-sm w-100" id="payer-btn"><span>PAYER</span></button>
                <iframe id="receipt-iframe" style="display: none;"></iframe>
            </div>
        </div>
    </div>
</div>
<script src="js/signature_pad.umd.js"></script>
<script src="../detail/js/detail_btns.js"></script>
<script>
const canvas = document.getElementById("signatureCanvas");
const ctx = canvas.getContext("2d");

let drawing = false;

canvas.addEventListener("mousedown", (e) => {
    drawing = true;
    ctx.beginPath();
    ctx.moveTo(e.offsetX, e.offsetY);
});

canvas.addEventListener("mousemove", (e) => {
    if (drawing) {
        ctx.lineTo(e.offsetX, e.offsetY);
        ctx.stroke();
    }
});

canvas.addEventListener("mouseup", () => {
    drawing = false;
});

canvas.addEventListener("mouseleave", () => {
    drawing = false;
});

document.getElementById("clearSig").addEventListener("click", () => {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
});

document.getElementById("saveSig").addEventListener("click", () => {
    const dataURL = canvas.toDataURL("image/png");
    alert("Signature captured!");
    console.log(dataURL);
});
document.getElementById("saveSig").addEventListener("click", () => {
    const dataURL = canvas.toDataURL("image/png");
    const code = document.getElementById("clientId").value;
    const date = document.getElementById("clientDate").value;

    console.log("Sending signature data:", {
        image: dataURL.substring(0, 50) + "...",
        client: code,
        date: date,
    });

    fetch("http://localhost/hie/medisoft/app/api/insert_signature.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded",
            },
            body: new URLSearchParams({
                image: dataURL,
                client: code,
                date: date,
            }),
        })
        .then((response) => response.text())
        .then((result) => {
            alert(result);
            const modal = bootstrap.Modal.getInstance(
                document.getElementById("signatureModal")
            );
            if (modal) modal.hide();
        })
        .catch((err) => alert(" Error sending signature"));
});
// 
</script>