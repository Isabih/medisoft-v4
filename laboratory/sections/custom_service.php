<?php

include __DIR__ . '/php/manage_identification.php';
include __DIR__ . '/php/manage_receiption.php';

function identification($code)
{
?>
  <div class="card-header">
    <div class="row">
      <div class="col-md-7 col-lg-8 d-flex flex-row bd-highlight mb-3 border border-danger rounded bg-name">
        <?php
        client_identity($code);
        ?>
      </div>
      <div class="col-md-2">
        <div class="row">
          <div class="col-8">
            <a href="../homex.php" class="btn btn-primary border border-danger shadow-sm rounded d-flex flex-row">
              <b class="d-none d-md-block"> SUIVANT /</b>&nbsp; <b>NEXT</b>
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
<?php
}

function serviceee($hidden)
{
?>
  <form action="details.php" method="POST" id="myForm">
    <div class="input-group dashboard-stats" style="visibility: <?= $hidden ?>;" id="">
      <!-- <select id="services" name="services" class="form-control"> -->
      <select name="services" class="form-control">
        <option value="">SELECT SERVICE</option>
        <option value="1">OPD ADULTS</option>
        <option value="2">CPN</option>
        <option value="3">OPHTALMOLOGY</option>
        <option value="4">PF</option>
        <option value="5">MATERNITY</option>
        <option value="6">ARV</option>
        <option value="7">PCIME KIDS</option>
        <option value="8">SURGERY</option>
        <option value="9">DENTISTRY</option>
        <option value="10">NCDs</option>
        <option value="11">MENTAL HEALTH</option>
        <option value="12">BABYL</option>
      </select>
      <div class="input-group-prepend">
        <button class="btn btn-primary rounded" type="button">OK</button>
        <!-- <button class="btn btn-primary rounded" type="button" id="dropdownButton">OK</button> -->
      </div>
    </div>
  </form>
<?php
}
// <?php
function service($hidden, $id, $date)
{
?>
  <form action="details.php?code1=<?= $id; ?>&date=<?= $date; ?>" method="POST" id="myForm">
    <div class="input-group dashboard-stats" style="visibility: <?= $hidden ?>;" id="">
      <select name="services" class="form-control">
        <option value="">SELECT SERVICE</option>
        <option value="1">OPD ADULTS</option>
        <option value="2">CPN</option>
        <option value="3">OPHTALMOLOGY</option>
        <option value="4">PF</option>
        <option value="5">MATERNITY</option>
        <option value="6">ARV</option>
        <option value="7">PCIME KIDS</option>
        <option value="8">SURGERY</option>
        <option value="9">DENTISTRY</option>
        <option value="10">NCDs</option>
        <option value="11">MENTAL HEALTH</option>
        <option value="12">BABYL</option>
      </select>
      <input type="hidden" value="<?= $id; ?>" id="code1">
      <input type="hidden" value="<?= $date; ?>" id="date">
      <div class="input-group-prepend">
        <button class="btn btn-primary rounded" type="button" onclick="submitForm()">OK</button>
      </div>
    </div>
  </form>

<?php
}


function consumables($hidden)
{
?>
  <div class="input-group dashboard-stats" style="visibility: <?= $hidden ?>;">
    <select name="" class="form-control" id="">
      <option value="">SELECT CONSUMABLE</option>
      <?php select_consumable(); ?>
    </select>
    <div class="input-group-prepend">
      <button class="btn btn-primary rounded" type="button">OK</button>
    </div>
  </div>
<?php
}

function tm($hidden)
{
?>
  <div class="dashboard-stats" style="visibility: <?= $hidden ?>; background:salmon ;">
    MUSA-Ticket modurateur(200)
  </div>
<?php
}

function uselater($hidden)
{
?>
  <div class="dashboard-stats" style="visibility: <?= $hidden ?>;">
    <!-- <label><b style="margin-left: 12px;">SELECT SERVICE :</b></label> -->
    <select name="" class="form-control" id="">
      <option value="">1</option>
      <option value="">2</option>
    </select>
  </div>
<?php
}

function ambulance($hidden)
{
?>
  <div class="dashboard-stats" style="visibility: <?= $hidden ?>;">
    <select name="" class="form-control" id="">
      <option value="">AMBULANCE</option>
      <?php ambu(); ?>
    </select>
  </div>
<?php
}

function transfert($hidden)
{
?>
  <div class="dashboard-stats" style="visibility: <?= $hidden ?>; background:green ; color:whitesmoke">
    Click to TRANSFER
  </div>
<?php
}

function signature($hidden)
{
?>
  <div class="dashboard-stats" style="visibility: <?= $hidden ?>; padding:18px; background:red ; color:whitesmoke">
    CLICK to Update Client Signature
  </div>
<?php
}

function print_bill($hidden)
{
?>
  <div class="dashboard-stats" style="visibility: <?= $hidden ?>; padding:18px;display:flex">
    BILL: (<h5> &nbsp;<b>560</b>&nbsp;</h5>Frw)
    <button class="btn btn-success" style="margin-left: 15px;">View</button>
    <button class="btn btn-success" style="margin-left: 15px;">Payer</button>
  </div>
<?php
}

function print_fiche_musa($hidden)
{
?>
  <div class="dashboard-stats" style="visibility: <?= $hidden ?>; background:green ; color:whitesmoke">
    PRINT FICHE MUSA
  </div>
<?php
}

function today_report($hidden)
{
?>
  <!-- <div class="col-4 "> -->
  <div class="todays-report d-<?= $hidden ?>">
    <div class="h5">Todays Report</div>
    <table class="table table-bordered table-striped table-hover">
      <tbody>
        <tr>
          <th>Paid </th>
          <th>Not Paid</th>
        </tr>
        <tr>
          <td><b style="color: green;">18&nbsp;/&nbsp;24</b> (4570 Frw)</td>
          <td><b style="color: red;">6&nbsp;/&nbsp;24</b> (2570 Frw)</td>
        </tr>
      </tbody>
    </table>
  </div>
  <!-- </div> -->
<?php
}
