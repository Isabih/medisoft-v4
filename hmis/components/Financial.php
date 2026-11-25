<?php
// 25 Nov 2026: receipts = the month's billed orders (quantity x unit price, deleted lines out, as the cashier's analysis)
// by the patient's insurance: the insurer's share on its line, the patient's co-payment % on line 12, private
// patients and uncovered items on line 13 - HmisFormModel::finance(). Expenses are not recorded in Medisoft.
require_once __DIR__ . '/_hmis_counts.php';
$fin = hmis_section('finance');
$money = function ($v) { return number_format((float) $v, 0, '.', ','); };
?>
 <!-- financeal section -->
 <table>
   <tr>
     <th colspan="6" class="section-title">XII. Financial Section / Section Financière</th>
   </tr>
   <tr>
     <th></th>
     <th>Description</th>
     <th>Total Amount</th>
     <th></th>
     <th></th>
     <th>Total Amount</th>
   </tr>
   <tr>
     <td>1</td>
     <td>Mituelle RSSB</td>
     <td><?= $money($fin[1] ?? 0) ?></td>
     <td>1</td>
     <td>purchase of medecines and consomables</td>
     <td></td>
   </tr>
   <tr>
     <td>2</td>
     <td>RAMA-RSSB</td>
     <td><?= $money($fin[2] ?? 0) ?></td>
     <td>2</td>
     <td>Capital expenses of fixed assets (infrastructure and equipment)</td>
     <td></td>
   </tr>
   <tr>
     <td>3</td>
     <td>MMI</td>
     <td><?= $money($fin[3] ?? 0) ?></td>
     <td>3</td>
     <td>Operating recurrent expenses (salaries electricity,water bills,maintenance,etc)</td>
     <td></td>
   </tr>
   <tr>
     <td>4</td>
     <td>SOLAS</td>
     <td><?= $money($fin[4] ?? 0) ?></td>
     <td>4</td>
     <td>Digital health expenses (expenses)</td>
     <td></td>
   </tr>
   <tr>
     <td>5</td>
     <td>RADIANT</td>
     <td><?= $money($fin[5] ?? 0) ?></td>
     <td></td>
     <td></td>
     <td></td>
   </tr>
   <tr>
     <td>6</td>
     <td>SAHAM</td>
     <td><?= $money($fin[6] ?? 0) ?></td>
     <td></td>
     <td></td>
     <td></td>
   </tr>
   <tr>
     <td>7</td>
     <td>UAP Rwanda</td>
     <td><?= $money($fin[7] ?? 0) ?></td>
     <td></td>
     <td></td>
     <td></td>
   </tr>
   <tr>
     <td>8</td>
     <td>Britam Insurance</td>
     <td><?= $money($fin[8] ?? 0) ?></td>
     <td></td>
     <td></td>
     <td></td>
   </tr>
   <tr>
     <td>9</td>
     <td>Prime Insurance</td>
     <td><?= $money($fin[9] ?? 0) ?></td>
     <td></td>
     <td></td>
     <td></td>
   </tr>
   <tr>
     <td>10</td>
     <td>Mituelle UR</td>
     <td><?= $money($fin[10] ?? 0) ?></td>
     <td></td>
     <td></td>
     <td></td>
   </tr>
   <tr>
     <td>11</td>
     <td>FARG</td>
     <td><?= $money($fin[11] ?? 0) ?></td>
     <td></td>
     <td></td>
     <td></td>
   </tr>
   <tr>
     <td>12</td>
     <td>Co-payment (10%,15%,....)</td>
     <td><?= $money($fin[12] ?? 0) ?></td>
     <td></td>
     <td></td>
     <td></td>
   </tr>
   <tr>
     <td>13</td>
     <td>Out Of Pocket - OOP (100% private)</td>
     <td><?= $money($fin[13] ?? 0) ?></td>
     <td></td>
     <td></td>
     <td></td>
   </tr>
   <tr>
     <td>14</td>
     <td>Private Employers (BK,MAGERWA,OIM,etc)</td>
     <td></td>
     <td></td>
     <td></td>
     <td></td>
   </tr>
   <tr>
     <td>15</td>
     <td>Medical tourism revenues</td>
     <td></td>
     <td></td>
     <td></td>
     <td></td>
   </tr>
   <tr>
     <td>16</td>
     <td>Other revenues</td>
     <td><?= $money($fin[16] ?? 0) ?></td>
     <td></td>
     <td></td>
     <td></td>
   </tr>
   <tr>
     <td></td>
     <td>Total Receipts (A)</td>
     <td><?= $money($fin['total'] ?? 0) ?></td>
     <td></td>
     <td></td>
     <td></td>
   </tr>
 </table>