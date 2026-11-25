<?php
/* Section VI: Surgery. 25 Nov 2026: the rows of the national form are now listed once in
   app/models/hmis/HmisFormModel::surgeryRules() and counted there (surgical record sg_procedure +
   billed surgical acts matched by name + caesarean / episiotomy from the delivery record; the same
   operation found in two places counts once). The old markup had broken cells and commented-out rows,
   so the section is drawn from that list - same labels, same order. Post-surgical infections: procedures
   whose complication note says infection. Major / minor: groups 1-5 are major, group 6 and episiotomy minor. */
require_once __DIR__ . '/_hmis_counts.php';
$sg = hmis_section('surgery');
$sgRules = class_exists('HmisFormModel') ? HmisFormModel::surgeryRules() : [];
$sgH = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
?>
<!-- Section VI: Surgery -->
<table>
  <tr>
    <th colspan="5" class="section-title">VI. Surgery/ Chururgie</th>
  </tr>
  <tr>
    <th></th>
    <th align="center">Services</th>
    <th align="center">Type of surgical intervention/ type d'intervention chirurgicale</th>
    <th align="center">Total interventions/ interventions</th>
    <th align="center">Post-surgical Infection Total/<br>Total d'infections post chirurgicales</th>
  </tr>
<?php foreach ($sgRules as $g => [$group, $items]): $first = true; $n = count($items); ?>
<?php foreach ($items as $key => [$label]): ?>
  <tr>
<?php if ($first): ?>
    <td rowspan="<?= $n ?>"><?= $g ?></td>
    <td rowspan="<?= $n ?>"><?= $group ?></td>
<?php endif; ?>
    <td align="left"><?= $sgH($label) ?></td>
    <td><?= $key === 'id_abscess2' ? '' : hmis_v($sg['rows'][$key] ?? 0) ?></td>
<?php if ($first): ?>
    <td rowspan="<?= $n ?>"><?= hmis_v($sg['infections'][$g] ?? 0) ?></td>
<?php endif; ?>
  </tr>
<?php $first = false; endforeach; ?>
<?php endforeach; ?>
  <tr>
    <td rowspan="3">7</td>
    <td colspan="2"><b>SURGICAL INTERVENTIONS TOTAL</b></td>
    <td><b><?= hmis_v($sg['total'] ?? 0) ?></b></td>
    <td><?= hmis_v(array_sum($sg['infections'] ?? [])) ?></td>
  </tr>
  <tr>
    <td rowspan="2">of which</td>
    <td align="left">1. Major surgery/Chirurgie majeure</td>
    <td><?= hmis_v($sg['major'] ?? 0) ?></td>
    <td></td>
  </tr>
  <tr>
    <td align="left">2. Minor surgery/Chirurgie mineure</td>
    <td><?= hmis_v($sg['minor'] ?? 0) ?></td>
    <td></td>
  </tr>
</table>
