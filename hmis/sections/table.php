<?php

function tbl()
{
?>
  <table style="font-size:13px; border-collapse: collapse;" width="0" border="1" cellspacing="0" cellpadding="0">
  <?php
}

function tr_head($colspan, $name)
{
  ?>
    <tr bgcolor="#000000" style="color:white; font-size:x-large;">
      <th align="left" valign="middle" colspan="<?= $colspan ?>"> <?= $name ?> </th>
    </tr>
  <?php
}

function td_rowspan($rowspan, $name)
{
  ?>
    <td scope="col" rowspan="<?= $rowspan; ?>" align="left" valign="middle"><?= $name; ?></td>
  <?php
}

function td_colspan($colspan, $name)
{
  ?>
    <td scope="col" colspan="<?= $colspan; ?>" align="left" valign="middle"><?= $name; ?></td>
  <?php
}

function td_Female_Male_newcases($mon, $sign, $age)
{
  $m2 = count_cases($mon, 'M', $sign, $age, 'evaluations_old', 'indicator_id', 2);
  $m214 = count_cases($mon, 'M', $sign, $age, 'evaluations', 'pcmid', 214);
  $mr220 = count_cases($mon, 'M', $sign, $age, 'evaluations_red', 'pcmid', 220);
  $my220 = count_cases($mon, 'M', $sign, $age, 'evaluations_yellow', 'pcmid', 220);
  $less_5_m = $m2 + $m214 + $mr220 + $my220;
  $f2 = count_cases($mon, 'F', $sign, $age, 'evaluations_old', 'indicator_id', 2);
  $f214 = count_cases($mon, 'F', $sign, $age, 'evaluations', 'pcmid', 214);
  $fr220 = count_cases($mon, 'F', $sign, $age, 'evaluations_red', 'pcmid', 220);
  $fy220 = count_cases($mon, 'F', $sign, $age, 'evaluations_yellow', 'pcmid', 220);
  $less_5_f = $f2 + $f214 + $fy220 + $fr220;

  ?>
    <td align='center' valign='middle'><?= $less_5_m ?></td>
    <td align='center' valign='middle'><?= $less_5_f ?></td>
  <?php
}

function td_Female_Male_oldcases($mon, $sign, $age)
{
  $m3 = count_cases($mon, 'M', $sign, $age, 'evaluations_old', 'indicator_id', 3);
  $m213 = count_cases($mon, 'M', $sign, $age, 'evaluations', 'pcmid', 213);
  $mr221 = count_cases($mon, 'M', $sign, $age, 'evaluations_red', 'pcmid', 221);
  $my221 = count_cases($mon, 'M', $sign, $age, 'evaluations_yellow', 'pcmid', 221);
  $less_5_m = $m3 + $m213 + $mr221 + $my221;
  $f3 = count_cases($mon, 'F', $sign, $age, 'evaluations_old', 'indicator_id', 3);
  $f213 = count_cases($mon, 'F', $sign, $age, 'evaluations', 'pcmid', 213);
  $fr221 = count_cases($mon, 'F', $sign, $age, 'evaluations_red', 'pcmid', 221);
  $fy221 = count_cases($mon, 'F', $sign, $age, 'evaluations_yellow', 'pcmid', 221);
  $less_5_f = $f3 + $f213 + $fy221 + $fr221;

  ?>
    <td align='center' valign='middle'><?= $less_5_m ?></td>
    <td align='center' valign='middle'><?= $less_5_f ?></td>
  <?php
}

function two_td($name, $total)
{
  ?>
    <tr>
      <td><?= $name ?></td>
      <td width="110"><?= $total ?></td>
    </tr>
  <?php
}

function three_td($name1, $name2, $name3, $mon, $did)
{
  ?>
    <tr>
      <td align='center' valign='middle'><?= $name1 ?></td>
      <td align='left' valign='middle'><?= $name2 ?></td>
      <td align='center' valign='middle'><?= $name3 ?></td>
    </tr>
  <?php
}

function four_td_title($name)
{
  ?>
    <tr bgcolor="#E5E5E5">
      <th scope="col" colspan="4" align="left" valign="middle"><?= $name; ?></th>
    </tr>
  <?php
}

function four_td_diag($num, $name, $width, $mon, $did)
{
  $did_under = select_diagnosis($mon, '', '<', 1825, $did);
  $did_above = select_diagnosis($mon, '', '>=', 1825, $did);
  ?>
    <tr>
      <td><?= $num; ?></td>
      <td align='left' valign='middle' width="<?= $width; ?>"><?= $name; ?></td>
      <td align='left' valign='middle' width="<?= $width; ?>"><?= $did_under; ?></td>
      <td align='center' valign='middle' width="120"><?= $did_above ?></td>
    </tr>
  <?php
}

function four_td($name, $hc, $year, $td4, $width, $mon, $did)
{

  ?>
    <tr>
      <td><?= $name; ?></td>
      <td align='left' valign='middle' width="<?= $width; ?>"><?= '<b>' . strtoupper($hc) . '</b>'; ?></td>
      <td align='left' valign='middle' width="<?= $width; ?>"><?= $year; ?></td>
      <td align='center' valign='middle' width="120"><?= $td4 ?></td>
    </tr>
    <?php
  }

  function five_td_diag($num, $name, $icd, $rowspan, $rowspan2, $align, $mon, $did)
  {
    $stop = true;
    $did_under = select_diagnosis($mon, '', '<', 1825, $did);
    $did_above = select_diagnosis($mon, '', '>=', 1825, $did);
    if ($rowspan != null && $stop) {
    ?>
      <tr>
        <td align='<?= $align ?>' valign='middle' rowspan="<?= $rowspan ?>"><?= $num ?></td>
        <td align='<?= $align ?>' valign='middle' rowspan="<?= $rowspan ?>"><?= $name ?></td>
        <td align='<?= $align ?>' valign='middle'><?= $icd ?></td>
        <td align='<?= $align ?>' valign='middle'><?= $did_under ?></td>
        <td align='<?= $align ?>' valign='middle' rowspan="<?= $rowspan; ?>"><?= $did_above ?></td>
      </tr>
    <?php
      return $rowspan;
      $stop = false;
    } else {
      if ($rowspan2 > 0) {
        $simbuka1 = '<td style="display: none;"></td>';
        $simbuka2 = '<td style="display: none;"></td>';
        $simbuka3 = '<td style="display: none;"></td>';
      } else {
        $simbuka1 = '<td align="' . $align . '" valign="middle" rowspan="">' . $num . '</td>';
        $simbuka2 = '<td align="' . $align . '" valign="middle" rowspan="">' . $name . '</td>';
        $simbuka3 = '<td align="' . $align . '" valign="middle" rowspan="">' . $did_above . '</td>';
      }
    ?>
      <tr>
        <?= $simbuka1 ?>
        <?= $simbuka2 ?>
        <td align='<?= $align ?>' valign='middle'><?= $icd ?></td>
        <td align='<?= $align ?>' valign='middle'><?= $did_under ?></td>
        <?= $simbuka3 ?>
      </tr>
    <?php
    }
  }

  function five_td_sugery($num, $service, $name, $align, $rowspan, $rowspan2, $mon, $did)
  {
    $stop = true;
    $did_above = select_diagnosis($mon, '', '>=', 1825, $did);
    $did_tot = select_diagnosis_gr_tot($mon, $did);

    if ($rowspan != null && $stop) {
    ?>
      <tr>
        <td align='<?= $align ?>' valign='middle' rowspan="<?= $rowspan ?>"><?= $num ?></td>
        <td align='<?= $align ?>' valign='middle' rowspan="<?= $rowspan ?>"><?= $service ?></td>
        <td align='<?= $align ?>' valign='middle'><?= $name ?></td>
        <td align='<?= $align ?>' valign='middle'><?= $did_above ?></td>
        <td align='<?= $align ?>' valign='middle' rowspan="<?= $rowspan; ?>"><?= $did_tot ?></td>
      </tr>
    <?php
      return $rowspan;
      $stop = false;
    } else {
      if ($rowspan2 > 0) {
        $simbuka1 = '<td style="display: none;"></td>';
        $simbuka2 = '<td style="display: none;"></td>';
        $simbuka3 = '<td style="display: none;"></td>';
      } else {
        $simbuka1 = '<td align="' . $align . '" valign="middle" rowspan="">' . $num . '</td>';
        $simbuka2 = '<td align="' . $align . '" valign="middle" rowspan="">' . $service . '</td>';
        $simbuka3 = '<td align="' . $align . '" valign="middle" rowspan="">' . $did_tot . '</td>';
      }
    ?>
      <tr>
        <?= $simbuka1 ?>
        <?= $simbuka2 ?>
        <td align='<?= $align ?>' valign='middle'><?= $name ?></td>
        <td align='<?= $align ?>' valign='middle'><?= $did_above ?></td>
        <?= $simbuka3 ?>
      </tr>
    <?php
    }
  }

  function five_td($name1, $name2, $name3, $name4, $name5, $align, $rowspan, $rowspan2)
  {
    $stop = true;

    if ($rowspan != null && $stop) {
    ?>
      <tr>
        <td align='<?= $align ?>' valign='middle' rowspan="<?= $rowspan ?>"><?= $name1 ?></td>
        <td align='<?= $align ?>' valign='middle' rowspan="<?= $rowspan ?>"><?= $name2 ?></td>
        <td align='<?= $align ?>' valign='middle'><?= $name3 ?></td>
        <td align='<?= $align ?>' valign='middle'><?= $name4 ?></td>
        <td align='<?= $align ?>' valign='middle' rowspan="<?= $rowspan; ?>"><?= $name5 ?></td>
      </tr>
    <?php
      return $rowspan;
      $stop = false;
    } else {
      if ($rowspan2 > 0) {
        $simbuka1 = '<td style="display: none;"></td>';
        $simbuka2 = '<td style="display: none;"></td>';
        $simbuka3 = '<td style="display: none;"></td>';
      } else {
        $simbuka1 = '<td align="' . $align . '" valign="middle" rowspan="">' . $name1 . '</td>';
        $simbuka2 = '<td align="' . $align . '" valign="middle" rowspan="">' . $name2 . '</td>';
        $simbuka3 = '<td align="' . $align . '" valign="middle" rowspan="">' . $name5 . '</td>';
      }
    ?>
      <tr>
        <?= $simbuka1 ?>
        <?= $simbuka2 ?>
        <td align='<?= $align ?>' valign='middle'><?= $name3 ?></td>
        <td align='<?= $align ?>' valign='middle'><?= $name4 ?></td>
        <?= $simbuka3 ?>
      </tr>
    <?php
    }
  }

  function six_td($name1, $name2, $name3, $name4, $name5, $name6, $mon, $did)
  {
    ?>
    <tr>
      <td align='center' valign='middle'><?= $name1 ?></td>
      <td align='left' valign='middle'><?= $name2 ?></td>
      <td align='center' valign='middle'><?= $name3 ?></td>
      <td align='center' valign='middle'><?= $name4 ?></td>
      <td align='left' valign='middle'><?= $name5 ?></td>
      <td align='center' valign='middle'><?= $name6 ?></td>
    </tr>
  <?php
  }

  function seven_tdd($name, $colspan, $male, $female)
  {
  ?>
    <tr>
      <?php
      if ($colspan == null) {
        for ($i = 1; $i >= 7; $i++) {
      ?>
          <td align='center' valign='middle'><?= $male ?></td>
        <?php
        }
      } else {
        for ($i = 1; $i >= $colspan; $i++) {
        ?>
          <td align='center' valign='middle' colspan="<?= $colspan ?>"><?= $name ?></td>
      <?php
        }
      }
      ?>

      <td align='center' valign='middle'><?= $female ?></td>
    </tr>

  <?php
  }

  function seven_th($name, $colspan, $th_name1, $th_name2)
  {
  ?>
    <tr>
      <td align='left' valign='middle' colspan="<?= $colspan ?>"><?= $name ?></td>
      <?php
      th_Female_Male($th_name1);
      th_Female_Male($th_name2);
      ?>

    </tr>

  <?php
  }

  function seven_td_h2($name1, $name2, $name3, $name4, $name5, $name6, $name7)
  {
  ?>
    <tr>
      <td align='center' valign='middle'><?= $name1 ?></td>
      <td align='left' valign='middle'><?= $name2 ?></td>
      <td align='center' valign='middle'><?= $name3 ?></td>
      <td align='center' valign='middle'><?= $name4 ?></td>
      <td align='center' valign='middle'><?= $name5 ?></td>
      <td align='center' valign='middle'><?= $name6 ?></td>
      <td align='center' valign='middle'><?= $name7 ?></td>
    </tr>

  <?php
  }

  function seven_td_diag($name1, $name2, $name3, $mon, $did)
  {
    $did_m = select_diagnosis($mon, 'M', '<', 1825, $did);
    $did_m_old = select_diagnosis($mon, 'M', '>=', 1825, $did);
    $did_f = select_diagnosis($mon, 'F', '<', 1825, $did);
    $did_f_old = select_diagnosis($mon, 'F', '>=', 1825, $did);
  ?>
    <tr>
      <td align='center' valign='middle'><?= $name1 ?></td>
      <td align='left' valign='middle'><?= $name2 ?></td>
      <td align='center' valign='middle'><?= $name3 ?></td>
      <td align='center' valign='middle'><?= $did_m ?></td>
      <td align='center' valign='middle'><?= $did_f ?></td>
      <td align='center' valign='middle'><?= $did_m_old ?></td>
      <td align='center' valign='middle'><?= $did_f_old ?></td>
    </tr>

  <?php
  }

  function seven_td($name1, $name2, $name3, $name4, $name5, $name6, $name7, $clid, $mon, $did)
  {

  ?>
    <tr>
      <td align='center' valign='middle'><?= $name1 ?></td>
      <td align='left' valign='middle'><?= $name2 ?></td>
      <td align='center' valign='middle'><?= $name3 ?></td>
      <td align='center' valign='middle'><?= $name4 ?></td>
      <td align='center' valign='middle'><?= $name5 ?></td>
      <td align='center' valign='middle'><?= $name6 ?></td>
      <td align='center' valign='middle'><?= $name7 ?></td>
    </tr>

  <?php
  }

  function nine_td_diag($num, $name, $icd, $mon, $did)
  {
    $did_m = select_diagnosis($mon, 'M', '<', 6935, $did);
    $did_m_dbl = select_diagnosis_double($mon, 'M', '>=', 7300, '<=', 14235, $did);
    $did_m_old = select_diagnosis($mon, 'M', '>=', 14600, $did);
    $did_f = select_diagnosis($mon, 'F', '<', 6935, $did);
    $did_f_dbl = select_diagnosis_double($mon, 'F', '>=', 7300, '<=', 14235, $did);
    $did_f_old = select_diagnosis($mon, 'F', '>=', 14600, $did);
  ?>
    <tr>
      <td align='center' valign='middle'><?= $num ?></td>
      <td align='left' valign='middle'><?= $name ?></td>
      <td align='center' valign='middle'><?= $icd ?></td>
      <td align='center' valign='middle'><?= $did_m ?></td>
      <td align='center' valign='middle'><?= $did_f ?></td>
      <td align='center' valign='middle'><?= $did_m_dbl ?></td>
      <td align='center' valign='middle'><?= $did_f_dbl ?></td>
      <td align='center' valign='middle'><?= $did_m_old ?></td>
      <td align='center' valign='middle'><?= $did_f_old ?></td>
    </tr>

  <?php
  }

  function nine_td($name1, $name2, $name3, $name4, $name5, $name6, $name7, $name8, $name9)
  {
  ?>
    <tr>
      <td align='center' valign='middle'><?= $name1 ?></td>
      <td align='left' valign='middle'><?= $name2 ?></td>
      <td align='center' valign='middle'><?= $name3 ?></td>
      <td align='center' valign='middle'><?= $name4 ?></td>
      <td align='center' valign='middle'><?= $name5 ?></td>
      <td align='center' valign='middle'><?= $name6 ?></td>
      <td align='center' valign='middle'><?= $name7 ?></td>
      <td align='center' valign='middle'><?= $name8 ?></td>
      <td align='center' valign='middle'><?= $name9 ?></td>
    </tr>

    <?php
  }

  function nine_td_col_row($name1, $name2, $name3, $name4, $name5, $name6, $name7, $name8, $name9, $align, $rowspan, $rowspan2, $mon, $did)
  {

    $stop = true;

    if ($rowspan != null && $stop) {
    ?>
      <tr>
        <td align='<?= $align ?>' valign='middle' rowspan="<?= $rowspan ?>"><?= $name1 ?></td>
        <td align='<?= $align ?>' valign='middle'><?= $name3 ?></td>
        <td align='<?= $align ?>' valign='middle'><?= $name4 ?></td>
        <td align='center' valign='middle'><?= $name4 ?></td>
        <td align='center' valign='middle'><?= $name5 ?></td>
        <td align='center' valign='middle'><?= $name6 ?></td>
        <td align='center' valign='middle'><?= $name7 ?></td>
        <td align='center' valign='middle'><?= $name8 ?></td>
        <td align='center' valign='middle'><?= $name9 ?></td>
      </tr>
    <?php
      return $rowspan;
      $stop = false;
    } else {
      if ($rowspan2 > 0) {
        $simbuka1 = '<td style="display: none;"></td>';
      } else {
        $simbuka1 = '<td align="' . $align . '" valign="middle" rowspan="">' . $name1 . '</td>';
      }
    ?>
      <tr>
        <?= $simbuka1 ?>
        <td align='<?= $align ?>' valign='middle'><?= $name3 ?></td>
        <td align='<?= $align ?>' valign='middle'><?= $name4 ?></td>
        <td align='center' valign='middle'><?= $name4 ?></td>
        <td align='center' valign='middle'><?= $name5 ?></td>
        <td align='center' valign='middle'><?= $name6 ?></td>
        <td align='center' valign='middle'><?= $name7 ?></td>
        <td align='center' valign='middle'><?= $name8 ?></td>
        <td align='center' valign='middle'><?= $name9 ?></td>
      </tr>
    <?php
    }
    ?>
    <!-- <tr>
      <td align='center' valign='middle'><?= $name1 ?></td>
      <td align='left' valign='middle'><?= $name2 ?></td>
      <td align='center' valign='middle'><?= $name3 ?></td>
      <td align='center' valign='middle'><?= $name4 ?></td>
      <td align='center' valign='middle'><?= $name5 ?></td>
      <td align='center' valign='middle'><?= $name6 ?></td>
      <td align='center' valign='middle'><?= $name7 ?></td>
      <td align='center' valign='middle'><?= $name8 ?></td>
      <td align='center' valign='middle'><?= $name9 ?></td>
    </tr> -->
  <?php
  }

  function twelve_th($num, $category, $name3, $name4, $name5, $colspan1, $colspan2, $colspan3)
  {
  ?>
    <tr>
      <th align='center' valign='middle'><?= $num ?></th>
      <th align='left' valign='middle'><?= $category ?></th>
      <th align='center' valign='middle' colspan="<?= $colspan1 ?>"><?= $name3 ?></th>
      <th align='center' valign='middle' colspan="<?= $colspan2 ?>"><?= $name4 ?></th>
      <th align='center' valign='middle' colspan="<?= $colspan3 ?>"><?= $name5 ?></th>
    </tr>

  <?php
  }

  function twelve_td($num, $category, $male, $female, $age25, $age34, $age44, $age54, $age64, $age65, $rw, $foreign, $mon, $did)
  {
  ?>
    <tr>
      <td align='center' valign='middle'><?= $num ?></td>
      <td align='left' valign='middle'><?= $category ?></td>
      <td align='center' valign='middle'><?= $male ?></td>
      <td align='center' valign='middle'><?= $female ?></td>
      <td align='center' valign='middle'><?= $age25 ?></td>
      <td align='center' valign='middle'><?= $age34 ?></td>
      <td align='center' valign='middle'><?= $age44 ?></td>
      <td align='center' valign='middle'><?= $age54 ?></td>
      <td align='center' valign='middle'><?= $age64 ?></td>
      <td align='center' valign='middle'><?= $age65 ?></td>
      <td align='center' valign='middle'><?= $rw ?></td>
      <td align='center' valign='middle'><?= $foreign ?></td>
    </tr>

  <?php
  }

  function th_Female_Male($th_name)
  {
  ?>
    <td align='center' valign='middle' colspan="2"><?= $th_name ?></td>
  <?php
  }

  function td_Female_Male($male, $female)
  {

  ?>
    <td align='center' valign='middle'><?= $male ?></td>
    <td align='center' valign='middle'><?= $female ?></td>
  <?php
  }

  function Outpatient($colspan)
  {
  ?>
    <td align='center' valign='middle'>Outpatient</td>
  <?php
  }

  function xi_labo_head($result, $tot)
  {
  ?>
    <tr>
      <td colspan="3">&nbsp;</td>
      <td colspan="4"><?= $result ?></td>
      <td colspan="3"><?= $tot ?></td>
    </tr>
  <?php
  }

  function xi_labo_title($exam, $pos, $neg, $underage, $overfive, $tot)
  {
  ?>
    <tr>
      <td colspan="3"><?= $exam ?></td>
      <td colspan="3"><?= $pos ?></td>
      <td colspan=""><?= $neg ?></td>
      <td colspan=""><?= $underage ?></td>
      <td colspan=""><?= $overfive ?></td>
      <td colspan=""><?= $tot ?></td>

    </tr>
  <?php
  }

  function xi_labo_exam($name, $pos, $neg, $underage, $overfive, $tot, $mon, $did)
  {
  ?>
    <tr>
      <td colspan="3"><?= $name ?></td>
      <td colspan="3"><?= $pos ?></td>
      <td colspan=""><?= $neg ?></td>
      <td colspan=""><?= $underage ?></td>
      <td colspan=""><?= $overfive ?></td>
      <td colspan=""><?= $tot ?></td>

    </tr>
  <?php
  }

  function xi_labo_stool_title($name, $pos, $neg, $underage, $overfive, $tot, $mon, $did)
  {
  ?>
    <tr>
      <td colspan="3"><?= $name ?></td>
      <td colspan="3"><?= $pos ?></td>
      <td colspan=""><?= $neg ?></td>
      <td colspan="3"><?= $underage ?></td>
    </tr>
  <?php
  }

  function xi_labo_stool($name, $pos, $zefo, $fivefi, $above, $neg, $underage, $overfive, $tot, $mon, $did)
  {
  ?>
    <tr>
      <?php if (!empty($name)) { ?>
        <td colspan="2" rowspan="6"><?= $name ?></td>
        <td colspan=""></td>
        <td colspan="3"><?= $pos ?></td>
        <td colspan=""><?= $neg ?></td>
        <td colspan="3"><?= $underage ?></td>

      <?php } elseif ($zefo == 'no') {
        xi_labo_stool_nonage($name, $pos, $zefo, $fivefi, $above, $neg, $underage, $overfive, $tot, $mon, $did);
      } else {
        xi_labo_stool_age($name, $pos, $zefo, $fivefi, $above, $neg, $underage, $overfive, $tot, $mon, $did);
      }
      ?>
    </tr>
  <?php
  }

  function xi_labo_stool_nonage($name, $pos, $zefo, $fivefi, $above, $neg, $underage, $overfive, $tot, $mon, $did)
  {
  ?>
    <!-- <tr> -->
    <td colspan="3"><?= $pos ?></td>
    <td colspan=""><?= $neg ?></td>
    <td colspan="3"><?= $underage ?></td>
    <!-- </tr> -->
  <?php
  }

  function xi_labo_stool_age($name, $pos, $zefo, $fivefi, $above, $neg, $underage, $overfive, $tot, $mon, $did)
  {
  ?>
    <!-- <tr> -->
    <td colspan=""><?= $pos ?></td>
    <td colspan=""><?= $zefo ?></td>
    <td colspan=""><?= $fivefi ?></td>
    <td colspan=""><?= $above ?></td>
    <td colspan=""><?= $neg ?></td>
    <td colspan="3"><?= $underage ?></td>
    <!-- </tr> -->
  <?php
  }

  function xi_labo_urine_title()
  {
  ?>
    <tr>
      <td colspan="12">4. Urine</td>
    </tr>
    <?php
  }

  function xi_labo_urine($name, $pos, $neg, $underage, $mon, $did)
  {
    echo '<tr>';
    if ($name == '4.1. Sugar/ Sucre') {
      echo '<td rowspan="3"></td>';
      echo '<td rowspan="3">Of which</td>';
      echo'<td>'. $name .'</td>';
    } else {
    ?>
      <td><?= $name ?></td>
      <td colspan="3"><?= $pos ?></td>
      <td colspan=""><?= $neg ?></td>
      <td colspan="3"><?= $underage ?></td>
      </tr>
    <?php
    }
  }

  function xi_labo_bacteriology_title()
  {
  ?>
    <tr>
      <td colspan="12">4. Urine</td>
    </tr>
    <?php
  }

  function xi_labo_bacteriology($name, $pos, $neg, $underage, $mon, $did)
  {
    echo '<tr>';
    if ($name == '4.1. Sugar/ Sucre') {
      ?>
      <td rowspan="3"></td>
      <td rowspan="3">Of which</td>
      <td><?= $name ?></td>
      <td colspan="3"><?= $pos ?></td>
      <td colspan=""><?= $neg ?></td>
      <td colspan="3"><?= $underage ?></td>
      <?php
    } else {
    ?>
      <td><?= $name ?></td>
      <td colspan="3"><?= $pos ?></td>
      <td colspan=""><?= $neg ?></td>
      <td colspan="3"><?= $underage ?></td>
      </tr>
    <?php
    }
  }

  function xi_labo_headd()
  {
    ?>
    <tr>
      <td></td>
      <td></td>
      <td></td>
      <td></td>
      <td></td>
      <td></td>
      <td></td>
      <td></td>
      <td></td>
    </tr>
  <?php
  }
