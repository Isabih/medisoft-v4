<?php
/* Section IV: injuries. 25 Nov 2026: filled like "HMIS indicators by diagnosis" (see _hmis_counts.php). */
require_once __DIR__ . '/_hmis_counts.php';
?>
 <!-- Section IV: Injuries -->
 <table>
   <tr>
     <th colspan="5" class="section-title">IV. Injuries</th>
   </tr>
   <tr>
     <th align='left'></th>
     <th align='left'>Cause of Injury</th>
     <th align='left'>ICD-11</th>
     <th colspan="2" align='center'>New cases</th>
   </tr>
   <tr>
     <td></td>
     <td></td>
     <td></td>
     <td>Under 5</td>
     <td>>=5Yrs</td>
   </tr>
   <tr>
     <td>1</td>
     <td align='left'>Road traffic injuries (including cycling) Accidents de circulation routière</td>
     <td></td>
     <td><?= hmis_n('Road traffic injuries', 'u5') ?></td>
     <td><?= hmis_n('Road traffic injuries', 'o5') ?></td>
   </tr>
   <tr>
     <td>2</td>
     <td align='left'>Fire/burns (thermal, electrical, chemical) Incendie/brulure (thermique, électrique, chimique)</td>
     <td></td>
     <td><?= hmis_n('burns', 'u5') ?></td>
     <td><?= hmis_n('burns', 'o5') ?></td>
   </tr>
   <tr>
     <td>3</td>
     <td align='left'>Other injuries / Autre traumatismes</td>
     <td></td>
     <td><?= hmis_n('Other injuries', 'u5') ?></td>
     <td><?= hmis_n('Other injuries', 'o5') ?></td>
   </tr>
 </table>