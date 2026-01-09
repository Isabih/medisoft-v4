<div class="tab-pane fade mx-2 m-3" id="nav-refer" role="tabpanel" aria-labelledby="nav-refer-tab">
    <form id="orderreferForm">
        <div class="d-flex">
            <input class="col-5 form-control border border-success" name="ref" type="text"
                placeholder="insert reference..." autocomplete="off">
            <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
        </div>
        <input type="hidden" name="client_id" value="<?= $code ?>">
        <input type="hidden" name="diag_id" value="0" readonly>
        <input type="hidden" name="diag_id_sec" value="0" readonly>
        <input type="hidden" name="date" value="<?= $date ?>">
        <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
        <input type="hidden" name="online" value="0" readonly>
        <input type="hidden" id="insu" value="<?php echo $insu; ?>" />
        <input type="hidden" name="rhie_status" value="0" readonly>
    </form>
</div>