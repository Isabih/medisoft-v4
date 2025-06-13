<input type="hidden" id="code" value="<?php echo $code; ?>" />
<input type="hidden" id="date" value="<?php echo $date; ?>" />
<input type="hidden" id="insu" value="<?php echo $insu; ?>" />
<input type="hidden" id="percentage" value="<?php echo $perc; ?>" />
<input type="hidden" id="categorie" value="<?php echo $cat; ?>" />
<font size="-2" face="Tahoma, Geneva, sans-serif">
    <center>
        <strong>RECEIPT</strong><br />
        -------------------------------------<br />
        <!-- _________________________<br /> -->
        <table class="table table-sm table-borderless mb-1">
            <tbody id="orders-body" class=" justify-content-between "></tbody>
        </table>
        -------------------------------------<br />

        <div class="d-flex justify-content-between ">
            <span><strong>TOTAL</strong></span>
            <span id="total-amount"><strong>0 RWF</strong></span>
        </div>
        <?php if (!in_array($insu, ['PRIVE', 'MUSA'])) : ?>
        <div class="d-flex justify-content-between">
            <span><strong>Total (insured):</strong></span>
            <span id="total-insured"><strong>0 RWF</strong></span>
        </div>
        <div class="d-flex justify-content-between">
            <span><strong>Total (not insured):</strong></span>
            <span id="total-not-insured"><strong>0 RWF</strong></span>
        </div>
        <div class="d-flex justify-content-between">
            <span><strong>TM:</strong></span>
            <span id="tm-amount"><strong>0 RWF</strong></span>
        </div>
        <div class="d-flex justify-content-between">
            <span><strong>TM-Ambulance:</strong></span>
            <span id="tm-ambulance-amount"><strong>0 RWF</strong></span>
        </div>
        <div class="d-flex justify-content-between h6">
            <span><strong>TOTAL DUE:</strong></span>
            <span id="tot-due-amount"><strong>0 RWF</strong></span>
        </div>
        <?php endif; ?>

        <hr style="border:1px solid #000;" />
        Date: <?php echo date('d/m/Y') . ' @ ' . date('H:i:s'); ?><br />
        By: <?php echo $_SESSION['name'] ?? ''; ?><br />
    </center>
</font>