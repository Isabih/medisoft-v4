<?php
require_once __DIR__ . '/../php/lab_status.php';

require_once __DIR__ . '/../php/lab_view_helpers.php';

if (isset($_POST['laboratory_id'])) {
  $labo_name = (string) ($_POST['act_name'] ?? '');
  $labo_id = (int) $_POST['laboratory_id'];
  $code = (int) ($_POST['code'] ?? 0);
  $date = lab_date($_POST['date'] ?? '', '');
  if ($code > 0 && $date !== '') {
    if ($labo_id != 234) {
      $stmt = $link->prepare("DELETE FROM `lab_results` WHERE `act` = ? AND client_id = ? AND date = ?");
      $stmt->bind_param('sis', $labo_name, $code, $date);
      $stmt->execute();
    } else {
      $stmt = $link->prepare("DELETE FROM `lab_results` WHERE `act` IN ('234','286', '277', '276', '274', '269', '270', '315', '317', '316', '283', '278', '271') AND client_id = ? AND date = ?");
      $stmt->bind_param('is', $code, $date);
      $stmt->execute();
    }
  }
}

/* ---------------------------------------------------------------------------
   Exam search box (typeahead). Behaviour lives in assets/js/lab.js, which
   reads the data-* context and calls search/labsearch.php + addLaboratory.php
   exactly as before.
   --------------------------------------------------------------------------- */
function text_input($col, $placeholder, $label, $flex, $footer, $type, $insu, $code, $date, $service)
{
?>
  <div class="lab-search typeahead">
    <div class="field with-icon">
      <span class="h-icon" data-icon="plus"></span>
      <input type="text" id="search-box-<?= lab_h($type); ?>" name="<?= lab_h($type); ?>" placeholder="<?= lab_h($placeholder); ?>: type to search the catalogue" autocomplete="off"
        data-type="<?= lab_h($type); ?>" data-code="<?= lab_h($code); ?>" data-insu="<?= lab_h($insu); ?>" data-date="<?= lab_h($date); ?>" data-service="<?= lab_h($service); ?>" />
    </div>
    <div id="suggesstion-box-<?= lab_h($type); ?>" class="ta-results" role="listbox"></div>
    <?php if ($footer == "footer") { ?><button type="submit" class="btn btn-primary">OK</button><?php } ?>
  </div>
<?php
}

function identification($code, $link, $date)
{
  if ($code == 0) {
    echo '<div class="row">
    <div class="col-md-4 col-lg-8 bd-highlight mb-3 border border-body rounded bg-name">
    <h5>Please select patient</>
    </div>
    </div>';
  } else {
    ?>
    <div class="row mx-3">
      <div class="col-md-4 col-lg-11 text-sm bg-light mb-3 border border-light rounded bg-name">
        <?php
        global $link;
        $client_identity = mysqli_query($link, "SELECT DISTINCT *  FROM patients WHERE client_id='$code'");
        if (!$client_identity) {
          die('Could not get data: 6' . mysqli_error($link));
        }
        while ($rowlast = mysqli_fetch_array($client_identity, MYSQLI_ASSOC)) {
          $day = date('d', strtotime($rowlast['age']));
          $mon = date('M', strtotime($rowlast['age']));
          $year = date('Y', strtotime($rowlast['age']));
          $nowyear = date('Y');
          $dobDateTime = new DateTime($rowlast['age']);
          $currentDate = new DateTime();
          $diff = $currentDate->diff($dobDateTime);
          $mons = $diff->m;
          $years = $diff->y;
          $sect=$rowlast['sector'];
          $cell=$rowlast['cellule'];
          $vil=$rowlast['village'];
          $sector = mysqli_query($link, "SELECT DISTINCT *  FROM sectors_client WHERE sector_id='$sect'");
          $rowsector = mysqli_fetch_array($sector, MYSQLI_ASSOC);
          $cell = mysqli_query($link, "SELECT DISTINCT *  FROM cells_client WHERE cell_id='$cell'");
          $rowcell = mysqli_fetch_array($cell, MYSQLI_ASSOC);
          $village = mysqli_query($link, "SELECT DISTINCT *  FROM villages WHERE village_id='$vil'");
          $rowvil = mysqli_fetch_array($village, MYSQLI_ASSOC)
          ?>
          <div class="row">
            <div class="col-md-4 border border-warning rounded m-1"  style="font-size:12px;">
              <div class="p-1 bd-highlight">
                &nbsp;<b>NAME</b>&nbsp;:&nbsp;<b><?= strtoupper($rowlast['beneficiary']); ?></b>
              </div>
              <div class="p-1 bd-highlight d-none d-md-block">
                &nbsp;<b>(<?= $rowlast['insurance']; ?></b>:&nbsp;- <?= $rowlast['famille']; ?>&nbsp;)
              </div>
              <div class="p-1 bd-highlight">
                &nbsp;<b>Chef de Famille</b>&nbsp;:&nbsp;<?= strtoupper($rowlast['chef']); ?>
              </div>
              <div class="p-1 bd-highlight">
                &nbsp;<b>AGE</b>&nbsp;:&nbsp;<font color="#F00">
                  <?php if (($nowyear - $year) <= 1 || $mons > 12) {
                    echo $mons . ' mons';
                  } else {
                    echo $years . ' yrs';
                  }
                  echo ' </font>' . '(' . $day . ' ' . $mon . ' ' . $year . ')';
                  ?>&nbsp;
              </div>
            </div>
            <div class="col-md-3 border border-warning rounded mx-4 my-1" style="font-size:12px;">
              <div class="p-1 bd-highlight">
                &nbsp;<b>District</b>&nbsp;:&nbsp;<?= strtoupper($rowlast['district']); ?>
              </div>
              <div class="p-1 bd-highlight">
                &nbsp;<b>Sector</b>&nbsp;:&nbsp;<?= strtoupper($rowsector['sector']); ?>
              </div>
              <div class="p-1 bd-highlight">
                &nbsp;<b>Cell</b>&nbsp;:&nbsp;<?= strtoupper($rowcell['cell']); ?>
              </div>
              <div class="p-1 bd-highlight">
                &nbsp;<b>Village</b>&nbsp;:&nbsp;<?= strtoupper($rowvil['village']); ?>
              </div>

            </div>
            <div class="col-md-3 border border-warning rounded m-1" style="font-size:10px;">
              <div class="p-1 bd-highlight">
                <b>CODE</b>:&nbsp;<font color="salmon" size=+2><?= $rowlast['client_id']; ?></font>
              </div>
              <div class="p-1 bd-highlight">
                &nbsp;<b>DATE</b>&nbsp;:&nbsp;<?= $date; ?>
              </div>
              <div class="p-1 bd-highlight">
                &nbsp;<b>PHONE</b>&nbsp;:&nbsp;<?= strtoupper($rowlast['tel']); ?>
              </div>
              <div class="p-1 bd-highlight d-none d-md-block">
                <b>CATEGORY</b>:&nbsp;<font color="salmon" size=+2><?= $rowlast['categorie']; ?></font>
              </div>
            </div>
          </div>
        <?php } ?>
      </div>
    </div>
    <?php
  }
}

function nfs_details($i, $code, $date)
{
  global $link;

  $retvalpricex = mysqli_query($link, "SELECT * FROM acts WHERE act_id IN ('184','185','186','187','188','189','315','317','316','283','278','271','318')");
  if (!$retvalpricex) {
    die('Could not get data: ' . mysqli_error($link));
  }
  while ($rowpx = mysqli_fetch_array($retvalpricex, MYSQLI_ASSOC)) {
    $act = $rowpx['act'];
    $com = "SELECT * FROM lab_results WHERE lab_results.client_id='$code' AND lab_results.date='$date' AND act='$act'";
    $com_run = mysqli_query($link, $com);
    if (!$com_run) {
      die('Could not get data:' . mysqli_error($link));
    }
    if (mysqli_num_rows($com_run) > 0) {
      while ($rws = mysqli_fetch_array($com_run, MYSQLI_ASSOC)) {
        $result = $rws['result'];
        $lab_id = $rws['result_id'];
        $lb = ($rws['unit_label'] == '0.0-0.0 unit') ? '' : $rws['unit_label'];
        $lu = ($rws['less_unit'] == 0) ? '' : $rws['less_unit'];
        $lg = ($rws['great_unit'] == 0) ? '' : $rws['great_unit'];
        if ($rowpx['act_id'] == '234') {
          echo "<div class=\"col-md-3 rounded bg-light m-1 p-2\" style='text-align: left'>";
          echo $rowpx['act'];
          echo "</div>";
        } else {
          echo "<div class=\"col-md-3 rounded bg-light m-1 p-2\" style='text-align: left;display:flex;'>";
          echo '-' . $rowpx['act'] . '(<font color="#0033FF">' . $result . '</font>) ' . $lb;
          echo '<form action="" method="post">
          <input type="hidden" value="' . $code . '" name="code" />
          <input type="hidden" value="' . date('Y-m-d') . '" name="date" />
          ';
          echo '<input type="hidden" name="sympto_id" value="' . $lab_id . '">';
          echo '<input class="m-2" type="image" src="../img/del.png" style=" border:0px solid #FFF;">';
          echo '</form>';
          echo "</div>";
        }
      }
    } else {
      if ($rowpx['act_id'] == '234') {
        echo "<div class=\"col-md-3 rounded bg-light m-1 p-2\" style='text-align: left'>";
        echo $rowpx['act'];
        echo "</div>";
      } else {
        echo "<div class=\"col-md-3 rounded bg-light m-1 p-2\" style='text-align: left'>";
        echo '-' . $rowpx['act'];
        echo "</div>";
      }
    }
  }
}

/* ---------------------------------------------------------------------------
   Result-entry card: payment lock banner OR (search box + requested exams).
   The hidden dataId / dataDate / dataService fields are emitted ONCE here
   (they used to be repeated per row with duplicate ids).
   --------------------------------------------------------------------------- */
function card_laboratory($link, $insu, $code, $date, $service)
{
  $locked = isset($GLOBALS['laboratory_answers_locked'])
    ? (bool) $GLOBALS['laboratory_answers_locked']
    : false;
?>
  <?php if ($locked): ?>
    <div class="protocol-banner warn lab-lock">
      <span class="h-icon" data-icon="lock"></span>
      <div>
        <b>Payment required before results can be entered</b>
        <span>This is a private patient and the laboratory services have not been paid. Send the patient to the cashier. The requested examinations and result fields unlock as soon as payment is confirmed.</span>
      </div>
      <form method="post" action="laboratory.php?code=<?= lab_h($code) ?>&service=<?= lab_h($service) ?>&pending=0&insu=<?= urlencode((string)$insu) ?>&date=<?= urlencode((string)$date) ?>">
        <button class="btn small" type="submit" name="submit"><span class="h-icon" data-icon="refresh"></span> Check again</button>
      </form>
    </div>
  <?php else: ?>
    <div id="laboratory_entry" class="lab-entry">
      <input type="hidden" id="dataId" name="dataId" value="<?= lab_h($code) ?>">
      <input type="hidden" id="dataDate" name="dataDate" value="<?= lab_h($date) ?>">
      <input type="hidden" id="dataService" name="dataService" value="<?= lab_h($service) ?>">
      <?php text_input(11, 'Examens de Labo', '', 'flex', '', 'consum', $insu, $code, $date, $service); ?>

      <div class="lab-list-head">
        <div class="section-title" style="margin:0"><span>Requested examinations</span><span class="lab-count badge b-neutral">0</span></div>
        <span class="muted small">Results save automatically as you enter them.</span>
      </div>
      <div id="laboratory_res" class="lab-list">
        <?php examin($link, $code, $date, $service); ?>
      </div>
    </div>
  <?php endif; ?>
<?php
}

<<<<<<< HEAD
function pos_neg($i, $locked = false, $selected = '')
{
  $opts = ['' => 'Select result', '1' => 'Positif', '3' => 'Negatif', '2' => 'Others', '4' => 'Not done'];
?>
  <select class="lab-select" id="dataResult<?= $i; ?>" name="dataResult" data-lab-result="<?= $i; ?>" data-v="<?= lab_h($selected) ?>" aria-label="Result"
    <?= $locked ? 'disabled title="Payment required before entering results"' : '' ?>>
    <?php foreach ($opts as $v => $label): ?>
      <option value="<?= $v ?>"<?= ((string)$selected === (string)$v && $v !== '') ? ' selected' : '' ?>><?= $label ?></option>
    <?php endforeach; ?>
=======
function pos_neg($i, $locked = false, $selected = null)
{
  // Reflect a previously saved lab_results.pos_neg_result value, the same way
  // result() below already reads it - otherwise this select always looks blank
  // on reload even when a result was successfully saved.
  $selected = ($selected === null || $selected === '') ? '' : (string) $selected;
?>
  <select class="form-control rounded border border-primary" id="dataResult<?= $i; ?>" name="dataResult"
    oninput="insertData(<?= $i; ?>)"
    <?= $locked ? 'disabled style="opacity:0.55;cursor:not-allowed;background:#e9ecef;" title="Payment required before entering results"' : 'required' ?>>
    <option value=""></option>
    <option value="1" <?= $selected === '1' ? 'selected' : '' ?>>Positif</option>
    <option value="3" <?= $selected === '3' ? 'selected' : '' ?>>Negatif</option>
    <option value="2" <?= $selected === '2' ? 'selected' : '' ?>>Others</option>
    <option value="4" <?= $selected === '4' ? 'selected' : '' ?>>Not Done</option>
>>>>>>> b848c9a56435597b59b8201d8ade80bcdc6959b8
  </select>
<?php
}

<<<<<<< HEAD
function groupe($i, $locked = false, $selected = '')
{
  $groups = ['A-', 'A+', 'B-', 'B+', 'AB-', 'AB+', 'O-', 'O+'];
?>
  <select class="lab-select" id="dataResult<?= $i; ?>" name="dataResult" data-lab-result="<?= $i; ?>" data-v="<?= $selected !== '' ? 'group' : '' ?>" aria-label="Blood group"
    <?= $locked ? 'disabled title="Payment required before entering results"' : '' ?>>
    <option value="">Blood group</option>
    <?php foreach ($groups as $g): ?>
      <option value="<?= $g ?>"<?= ((string)$selected === $g) ? ' selected' : '' ?>><?= $g ?></option>
    <?php endforeach; ?>
=======
function groupe($i, $locked = false, $selected = null)
{
  // Same fix as pos_neg(): for exam_id 14/241, process.php stores the picked
  // blood group in both comment and pos_neg_result, so $selected (passed as
  // the saved pos_neg_result) is the group code itself, e.g. "A-".
  $selected = ($selected === null) ? '' : (string) $selected;
?>
  <select class="form-control rounded border border-primary" id="dataResult<?= $i; ?>" name="dataResult"
    oninput="insertData(<?= $i; ?>)"
    <?= $locked ? 'disabled style="opacity:0.55;cursor:not-allowed;background:#e9ecef;" title="Payment required before entering results"' : 'required' ?>>
    <option value=""></option>
    <option value="A-" <?= $selected === 'A-' ? 'selected' : '' ?>>A-</option>
    <option value="A+" <?= $selected === 'A+' ? 'selected' : '' ?>>A+</option>
    <option value="B-" <?= $selected === 'B-' ? 'selected' : '' ?>>B-</option>
    <option value="B+" <?= $selected === 'B+' ? 'selected' : '' ?>>B+</option>
    <option value="AB-" <?= $selected === 'AB-' ? 'selected' : '' ?>>AB-</option>
    <option value="AB+" <?= $selected === 'AB+' ? 'selected' : '' ?>>AB+</option>
    <option value="O-" <?= $selected === 'O-' ? 'selected' : '' ?>>O-</option>
    <option value="O+" <?= $selected === 'O+' ? 'selected' : '' ?>>O+</option>
>>>>>>> b848c9a56435597b59b8201d8ade80bcdc6959b8
  </select>
<?php
}

function result_blood_group($result)
{
  if ($result == 1) {
    echo '<font color="#0033FF">A-</font>)';
  }
  if ($result == 2) {
    echo '<font color="#0033FF">A+</font>)';
  }
  if ($result == 3) {
    echo '<font color="#0033FF">B-</font>)';
  }
  if ($result == 4) {
    echo '<font color="#0033FF">B+</font>)';
  }
  if ($result == 5) {
    echo '<font color="#0033FF">AB-</font>)';
  }
  if ($result == 6) {
    echo '<font color="#0033FF">AB+</font>)';
  }
  if ($result == 7) {
    echo '<font color="#0033FF">O-</font>)';
  }
  if ($result == 8) {
    echo '<font color="#0033FF">0+</font>)';
  }
}

/* ---------------------------------------------------------------------------
   One requested examination = one .lab-row
   Element ids kept for the save contract: dataResult{i}, dataComment{i},
   dataAct{i}, cmt_result{i}. dataUser is now per row (dataUser{i}).
   --------------------------------------------------------------------------- */
function normal_input($row, $bg, $id, $date, $service, $nurse, $i, $item)
{
  $lb = ($row['unit_label'] == '0.0-0.0 unit') ? '' : $row['unit_label'];
  $lu = ($row['less_unit'] == 0) ? '' : $row['less_unit'];
  $lg = ($row['great_unit'] == 0) ? '' : $row['great_unit'];
  global $link;
  $locked = isset($GLOBALS['laboratory_answers_locked']) ? (bool) $GLOBALS['laboratory_answers_locked'] : false;

<<<<<<< HEAD
  $isPanelValue = in_array((string) $item, ['500','501','502','503','504','505','506','507','508','509','510','511','512','513','514','515','516','517','518','519','520','521','522','523','524'], true);
  $isBloodGroup = ($item == '14' || $item == '241');

  $saved = lab_result_row($link, $id, $date, $item);
  $savedResult = $saved ? (string) $saved['pos_neg_result'] : '';
  $savedComment = $saved ? (string) $saved['comment'] : '';
  $range = ($lu !== '' || $lg !== '') ? trim($lu . ' - ' . $lg, ' -') : '';

  /* Workflow: no entry before the visit is received; none on a rejected test. */
  $visit = lab_status_of($link, (int) $id, (string) $date);
  $gated = !$visit['received'];
  $rej = $visit['rejected'][(int) $item] ?? null;
  $dis = $locked ? ' disabled title="Payment required before entering results"'
       : ($rej ? ' disabled title="This examination was rejected"'
       : ($gated ? ' disabled title="Receive the patient and collect the samples first"' : ''));
  $rowCls = ($saved ? ' has-result' : '') . ($rej ? ' is-rejected' : ($gated ? ' is-gated' : ''));
  ?>
  <div class="lab-row<?= $rowCls ?>" data-i="<?= $i; ?>" data-item="<?= lab_h($item) ?>"
       data-kind="<?= $isPanelValue ? 'value' : ($isBloodGroup ? 'group' : 'std') ?>" data-rhic="<?= lab_h($row['rhic'] ?? '') ?>" data-name="<?= lab_h($row['act']) ?>"
       data-unit="<?= lab_h($lb) ?>" data-low="<?= lab_h($lu) ?>" data-high="<?= lab_h($lg) ?>">
    <div class="lab-row-exam">
      <div class="lab-exam-name"><?= lab_h($row['act']) ?></div>
      <div class="lab-exam-meta">
        <?php if (!empty($row['rhic'])): ?><span class="mono"><?= lab_h($row['rhic']) ?></span><?php endif; ?>
        <?php if (!empty($nurse)): ?><span>requested by <?= lab_h($nurse) ?></span><?php endif; ?>
=======
  // Look up any already-saved result for this exact client/date/exam so the
  // select and comment box below can reflect it instead of always starting blank.
  $existingResult = null;
  $existingComment = null;
  $existingRes = mysqli_query($link, "SELECT pos_neg_result, comment FROM lab_results WHERE client_id='$id' AND date='$date' AND exam_id=$item");
  if ($existingRes && ($existingRowData = mysqli_fetch_array($existingRes, MYSQLI_ASSOC))) {
    $existingResult = $existingRowData['pos_neg_result'];
    $existingComment = $existingRowData['comment'];
  }

  ?>
    <div class="row"  style="font-size:12px;">
      <div class="col m-1 d-inline-flex" style="background-color: <?= $bg; ?>;">
        <div class="col-md-5 pt-2">
          <label for="exampleInput" class="form-label" style="text-align:center;"><?= $row['act'] ?></label>
        </div>
        <!-- <div class="col-md-3 m-1"> -->
        <?php
          if ($item == '500'||$item == '501' || $item == '502' || $item == '503' || $item == '504' || $item == '505' 
          || $item == '506' || $item == '507' || $item == '508' || $item == '509' || $item == '510' || $item == '511' 
          || $item == '512' || $item == '513' || $item == '514' || $item == '515' || $item == '516' || $item == '517' 
          || $item == '518' || $item == '519' || $item == '520' || $item == '521' || $item == '522' || $item == '523' || $item == '524') {
            echo'<div class="col-md-2 m-1">';
            // groupe($i, $locked);
            ?>
            <input type="hidden" value="2"  id="dataResult<?= $i; ?>" name="dataResult" oninput="insertData(<?= $i; ?>)">

            <input value="" height="145" type="text" class="form-control rounded border border-primary" id="dataComment<?= $i; ?>" name="dataComment" placeholder="0.0-0.0 unit nn" oninput="insertData(<?= $i; ?>)" <?= $locked ? 'disabled readonly style="opacity:0.55;cursor:not-allowed;background:#e9ecef;" title="Payment required before entering results"' : '' ?>>
            </div>
            <div class="col-md-2 m-1">
            </div>

            <?php
          } elseif ($item == '14' || $item == '241') {
            echo'<div class="col-md-2 m-1">';
            groupe($i, $locked, $existingResult);
            ?>
            <input value="<?= htmlspecialchars((string) ($existingComment ?? '')) ?>" height="145" type="hidden" class="form-control rounded border border-primary" id="dataComment<?= $i; ?>" name="dataComment" placeholder="Comment" oninput="insertData(<?= $i; ?>)" <?= $locked ? 'disabled readonly style="opacity:0.55;cursor:not-allowed;background:#e9ecef;" title="Payment required before entering results"' : '' ?>>
            </div>
            <div class="col-md-2 m-1">
            </div>

            <?php
          } else {
            echo'<div class="col-md-2 m-1">';
            pos_neg($i, $locked, $existingResult);
            ?>
            </div>

            <div class="col-md-2 m-1">
            <input value="<?= htmlspecialchars((string) ($existingComment ?? '')) ?>" height="145" type="text" class="form-control rounded border border-primary" id="dataComment<?= $i; ?>" name="dataComment" placeholder="Comment" oninput="insertData(<?= $i; ?>)" <?= $locked ? 'disabled readonly style="opacity:0.55;cursor:not-allowed;background:#e9ecef;" title="Payment required before entering results"' : '' ?>>
            </div>
          <?php } ?>
          <input type="hidden" id="dataId" name="dataId" value="<?= $id ?>" oninput="insertData()">
          <input type="hidden" id="dataDate" name="dataDate" value="<?= $date ?>" oninput="insertData()">
          <input type="hidden" id="dataAct<?= $i; ?>" name="dataAct" value="<?= $item ?>" oninput="insertData()">
          <input type="hidden" id="dataService" name="dataService" value="<?= $service ?>" oninput="insertData()">
          <input type="hidden" id="dataUser" name="dataUser" value="<?= $nurse ?>" oninput="insertData()">

        <div class="col-md-2 bg-black mx-3 pt-2" id="cmt_result<?= $i; ?>">
          <?php 
          result($link,$id,$date,$item); 
          echo '&nbsp;('.$lu . ' - ' . $lg.')' ;
          ?>
        </div>
        <!-- <div class="col-md-3 bg-black mr-3 pt-2"> -->
          <?//=  $item;//$lu . ' - ' . $lg . ' ' . ?>
        <!-- </div> -->
>>>>>>> b848c9a56435597b59b8201d8ade80bcdc6959b8
      </div>
    </div>

    <div class="lab-row-input">
      <?php if ($isPanelValue): ?>
        <input type="hidden" value="2" id="dataResult<?= $i; ?>" name="dataResult">
        <div class="units">
          <input type="text" id="dataComment<?= $i; ?>" name="dataComment" data-lab-comment="<?= $i; ?>" value="<?= lab_h($savedComment) ?>" placeholder="Value" inputmode="decimal" autocomplete="off"<?= $dis ?>>
          <span class="unit"><?= lab_h($lb !== '' ? $lb : '-') ?></span>
        </div>
      <?php elseif ($isBloodGroup): ?>
        <?php groupe($i, $locked, $savedComment); ?>
        <input type="hidden" id="dataComment<?= $i; ?>" name="dataComment" value="">
      <?php else: ?>
        <?php pos_neg($i, $locked, $savedResult); ?>
        <input type="text" class="lab-comment" id="dataComment<?= $i; ?>" name="dataComment" data-lab-comment="<?= $i; ?>" value="<?= lab_h($savedComment) ?>" placeholder="Value / comment" autocomplete="off"<?= $dis ?>>
      <?php endif; ?>
    </div>

    <div class="lab-row-ref">
      <?php if ($range !== ''): ?><span class="lab-range" title="Reference range"><?= lab_h($range) ?></span><?php endif; ?>
    </div>

    <div class="lab-row-saved" id="cmt_result<?= $i; ?>"><?php if ($rej): ?>
      <span class="badge b-danger" title="<?= lab_h(($rej['note'] ?? '') !== '' ? $rej['note'] : '') ?>"><span class="dot"></span>Rejected</span>
      <span class="lab-rej-why"><?= lab_h(lab_reject_reasons()[$rej['reason']] ?? '') ?><?= ($rej['note'] ?? '') !== '' ? ': ' . lab_h($rej['note']) : '' ?></span>
    <?php else: result($link, $id, $date, $item); endif; ?></div>

    <div class="lab-row-act">
      <?php if ($rej): ?>
        <button type="button" class="btn small" data-test-reopen="<?= lab_h($item) ?>" title="Reopen this examination">Reopen</button>
      <?php elseif (!$locked && $visit['status'] !== 'completed'): ?>
        <button type="button" class="icon-btn ghost lab-reject-btn" data-test-reject="<?= lab_h($item) ?>" data-test-name="<?= lab_h($row['act']) ?>" title="Reject this examination" aria-label="Reject this examination"><span class="h-icon" data-icon="close"></span></button>
      <?php endif; ?>
    </div>

    <input type="hidden" id="dataAct<?= $i; ?>" name="dataAct" value="<?= lab_h($item) ?>">
    <input type="hidden" id="dataUser<?= $i; ?>" name="dataUser" value="<?= lab_h($nurse) ?>">
    <div class="lab-panel" hidden></div>
  </div>
  <?php
}

function diag_nurse($link,$code)
{
  if ($code == 0) {
    return;
  }
  global $link;$today=date('Y-m-d');
  $client_identity = mysqli_query($link, "SELECT DISTINCT *  FROM diag_client,diags,users WHERE client_id='$code' AND date='$today' AND diag_client.diag_id=diags.id AND diag_client.user=users.id");
  if($client_identity && mysqli_num_rows($client_identity)!=0){
    $nurse = '';
    while ($rowlast = mysqli_fetch_array($client_identity, MYSQLI_ASSOC)) {
      $nurse=$rowlast['fullname'];
    }
    echo '<div class="lab-foot-item"><span class="h-icon" data-icon="stethoscope"></span><div><span class="lbl">Treated by</span><b>' . lab_h(substr(strtoupper($nurse),0,25)) . '</b></div></div>';
  }else{
    echo '<div class="lab-foot-item is-muted"><span class="h-icon" data-icon="info"></span><div><span class="lbl">Diagnostic</span><b>None recorded</b></div></div>';
  }
}

/* Saved-result cell - same query as before, rendered as a status badge. */
function result($link,$code,$date,$item)
{
  $result = mysqli_query($link, "SELECT comment,pos_neg_result,exam_id FROM lab_results WHERE client_id='$code' AND date='$date' AND exam_id=$item");
  $shown = false;
  if ($result) {
    while ($rowres = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
      $shown = true;
      if($rowres['pos_neg_result']==3 || $rowres['pos_neg_result']==1){
        if($rowres['pos_neg_result'] == 3)
          echo '<span class="badge b-neutral"><span class="dot"></span>Negatif</span>';
        elseif($rowres['pos_neg_result'] == 1)
          echo '<span class="badge b-danger"><span class="dot"></span>Positif</span>';
      }else{
        if($rowres['exam_id'] == 14 || $rowres['exam_id'] == 241)
          echo '<span class="badge b-neutral">' . lab_h($rowres['comment']) . '</span>';
        elseif($rowres['pos_neg_result'] == 4)
          echo '<span class="badge b-neutral">Not done</span>';
        else
          echo '<span class="lab-val">' . lab_h($rowres['comment']) . '</span>';
      }
    }
  }
  if (!$shown) {
    echo '<span class="badge b-outline">Pending</span>';
  }
}

function sending_sms($link,$id, $date){
  if(isset($_POST['sms'])){
    $code = $_POST['code'];
    if(empty($date))
    $date = date("Y-m-d");
    $sql="UPDATE orders SET discharge=2 where date='$date' and client_id=$code";
    if ($link->query($sql) === TRUE) {
      echo "";
    } else {
      echo "Error updating record: " . $link->error;
    }
    $defper = "SELECT * FROM patients where patient_id = '$code'";
    $retvalper = mysqli_query($link,$defper);
    if(! $retvalper ){ die('Could not get data: ' . mysqli_error($link)); }
    $data = mysqli_fetch_array($retvalper, MYSQLI_ASSOC);
     $phone = "+25".$data['tel'];
    $sender = "Remera HC";
    $name= $data['beneficiary'];
    $message = $name.", Ibisubizo byawe byabonetse wabisanga kwa muganga wakwakiriye. Murakoze!....."; //ASCII UTF-8
    include("../include/sms.php");
    $defper = "INSERT INTO sms (client_id,phone,date) VALUES ($code,$phone,'$date')";
    $retvalper = mysqli_query($link,$defper);
    if( !$retvalper ){ die('Could not get data:6 ' . mysqli_error($link)); }
  }
  echo'<input type="hidden" name="sms">';
  echo'<input type="hidden" value="'.$id.'" name="code">';
  $defpera = "SELECT * FROM lab_results,patients where lab_results.client_id=patients.patient_id AND lab_results.client_id = '$id' AND lab_results.date='$date'";
  $retvalpera = mysqli_query($link,$defpera);
  if(! $retvalpera ){ die('Could not get data: ' . mysqli_error($link)); }
  $dat = mysqli_fetch_array($retvalpera, MYSQLI_ASSOC);
  $pho = '';
  if(!empty($dat['exam_id']))
  $pho=$dat['tel'];
  if(mysqli_num_rows($retvalpera)>0){
    if(!$sock=@fsockopen('www.google.com',80)){
      echo '<button class="btn" type="button" disabled title="No internet connection"><span class="h-icon" data-icon="message"></span> SMS unavailable</button>';
    }else{
      if(strlen($pho)==10){
        $defp = "SELECT * FROM sms where client_id = '$id' AND date='$date'";
        $retvalp = mysqli_query($link,$defp);
        if(! $retvalp ){ die('Could not get data: ' . mysqli_error($link)); }
        if(mysqli_num_rows($retvalp)>0){
          echo '<span class="badge b-neutral"><span class="h-icon" data-icon="check"></span> SMS sent</span>';
        }else{
          echo '<button class="btn" name="submit" type="submit"><span class="h-icon" data-icon="message"></span> Send SMS</button>';
        }
      }else{
        echo '<span class="badge b-danger" title="'.lab_h($pho).'">Phone number incorrect</span>';
      }
    }
  }
}

function discharge($link,$id, $date){
  $locked = isset($GLOBALS['laboratory_answers_locked']) ? (bool) $GLOBALS['laboratory_answers_locked'] : false;
  if(isset($_POST['discharge'])){
    if ($locked) {
      echo '<span class="badge b-danger">Payment is required before completing laboratory results.</span>';
    } else {
      $code = (int) $_POST['code'];
      $safeDate = mysqli_real_escape_string($link, (string) $_POST['date']);
      $sql="UPDATE orders SET discharge=2 where date='$safeDate' and client_id=$code";
      if ($link->query($sql) !== TRUE) {
        echo "Error updating record: " . $link->error;
      } else {
        if (function_exists('lab_status_log') && lab_status_ensure($link)) {
          lab_status_log($link, $code, (string) $_POST['date'], 'completed', '', '', (int) ($_SESSION['user_id'] ?? 0));
        }
        echo '<span class="badge b-neutral"><span class="h-icon" data-icon="check"></span> Visit completed</span>';
      }
    }
  }
?>
  <input type="hidden" value="<?=$id?>" name="code">
  <input type="hidden" value="<?=htmlspecialchars((string)$date, ENT_QUOTES, 'UTF-8')?>" name="date">
  <button class="btn btn-primary" name="discharge" type="submit" data-lab-complete
    <?= $locked ? 'disabled title="Payment required before completing laboratory results"' : '' ?>><span class="h-icon" data-icon="check"></span> Complete visit</button>
<?php
}
