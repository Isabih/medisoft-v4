<?php
// 25 Nov 2026: filled on the server from app/models/anc/DeliveryReportModel. The old script read a
// select named "period" that the Manager page does not have, so the section always stayed at 0.
require_once __DIR__ . '/_hmis_counts.php';
$hmisDel = hmis_section('deliveries');
?>
 <table>
     <tr>
         <th>C</th>
         <th>Deliveries and Births at Health facility/Accouchements et naissances Formation sanitaire</th>
         <th>Total</th>
     </tr>
     <tr>
         <td>1</td>
         <td>Deliveries total at health facility /Accouchements, total</td>
         <td id="deliveries_total"><?= hmis_v($hmisDel['deliveries_total'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>2</td>
         <td>Deliveries by Caesarean Section/Césarienne</td>
         <td id="caesarean"><?= hmis_v($hmisDel['caesarean'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>3</td>
         <td>Delivery complicated by perineal tear (second-,third,-fourth degree)/Accouchement compliqués par déchirure
             périnéale</td>
         <td id="deliveries_perineal_tear"><?= hmis_v($hmisDel['deliveries_perineal_tear'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>4</td>
         <td>Birth trauma to newborn/Traumatismes du nouveau- né à la naissance</td>
         <td id="birth_trauma"><?= hmis_v($hmisDel['birth_trauma'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>5</td>
         <td>Cleft palate or Cleft lip/Bec de lievre ou Fente Labio-palatine</td>
         <td id="cleft_palate"><?= hmis_v($hmisDel['cleft_palate'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>6</td>
         <td>Other congenital malformation/Autre malformation congénitale</td>
         <td id="congenital_malformation"><?= hmis_v($hmisDel['congenital_malformation'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>7</td>
         <td>Deliveries under 15 years) / Accouchement, femmes âgées de moins 15 ans t</td>
         <td id="mothers_under15"><?= hmis_v($hmisDel['mothers_under15'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>8</td>
         <td>Deliveries 15 – 17 years</td>
         <td id="mothers_15_17"><?= hmis_v($hmisDel['mothers_15_17'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>9</td>
         <td>Deliveries 18 – 19 years</td>
         <td id="mothers_18_19"><?= hmis_v($hmisDel['mothers_18_19'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>10</td>
         <td>Multiple Pregnancies (women who delivered twins, triplets, etc.)/Grossesses multiples (Jumeaux, triplets,
             etc.)</td>
         <td id="multiple_pregnancy"><?= hmis_v($hmisDel['multiple_pregnancy'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>11</td>
         <td>Women consulted for risk of premature delivery between 24-34 weeks /Femmes qui ont consulté pour ménace
             d'accouchement premature entre24-34 semaines</td>
         <td id="risk_premature_delivery"><?= hmis_v($hmisDel['risk_premature_delivery'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>12</td>
         <td>Women consulted for risk of premature delivery between 24-34 weeks who received Corticosteroid / Femmes qui
             ont consulté pour ménace d'accouchement prématuré entre24-34 qui ont recu les corticosteroides</td>
         <td id="corticosteroid"><?= hmis_v($hmisDel['corticosteroid'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>13</td>
         <td>Women consulted with Preterm Premature rupture membranes (PPROM) /Les femmes qui ont consulté avec rupture
             premature des membranes sur grossesse non a terme</td>
         <td id="pprom"><?= hmis_v($hmisDel['pprom'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>14</td>
         <td>Women consulted with Preterm Premature rupture membranes who received prophylactic antibiotics/Les femmes
             qui ont consulté avec rupture premature des membranes sur grossesse non a terme qui ont recu les
             antibiotiques</td>
         <td id="prophylactic_antibiotics"><?= hmis_v($hmisDel['prophylactic_antibiotics'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>15</td>
         <td>Women who received oxytocin immediately after birth for active management of third stage of labor/ Femmes
             qui ont recu Oxytocin après l'accouchement pour la prise en charge active du troisieme stade du travail
         </td>
         <td id="oxytocin"><?= hmis_v($hmisDel['oxytocin'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>16</td>
         <td>Maternal deaths during labor, delivery and 24 hours after delivery/ Décès maternel pendant le travail,
             accouchement ou pendant 24 après accouchement</td>
         <td id="maternal_deaths"><?= hmis_v($hmisDel['maternal_deaths'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>17</td>
         <td>Births, live /Naissances vivantes</td>
         <td id="live_births"><?= hmis_v($hmisDel['live_births'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>18</td>
         <td>Birth weight <2500 gr (alive) /Poids à la naissance <2500 grvivantes</td>
         <td id="birth_weight_under2500"><?= hmis_v($hmisDel['birth_weight_under2500'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>19</td>
         <td>Premature newborns (alive) 22-37 weeks) /Nouveaux né vivants qui sont prématurés</td>
         <td id="premature_newborns"><?= hmis_v($hmisDel['premature_newborns'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>20</td>
         <td>Birth Weight ≤2 Kg (alive newborns ) all /Poids à la naissance ≤2000 gr (Tous les nouveaux nés vivants)
         </td>
         <td id="birth_weight_under2000"><?= hmis_v($hmisDel['birth_weight_under2000'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>21</td>
         <td>Still births fresh (≥28 weeks or ≥1000grams) all/ Morts nés frais (≥ 28 semaines ou ≥ 1000 Grams</td>
         <td id="fresh_stillbirth"><?= hmis_v($hmisDel['fresh_stillbirth'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>22</td>
         <td>Still births macerated (≥28 weeks or≥1000 grams) /Morts nés macérés ( ≥28 Semaines ou ≥1000 Grams )</td>
         <td id="macerated_stillbirth"><?= hmis_v($hmisDel['macerated_stillbirth'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>23</td>
         <td>Still births fresh (≥2500 grams) /Morts nés frais 2500 gr)</td>
         <td id="fresh_stillbirth_2500"><?= hmis_v($hmisDel['fresh_stillbirth_2500'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>24</td>
         <td>Deaths at birth of live born babies (within 30 minutes)/Décès a la naissance pour les bebes nes vivants
             (endéans 30 minutes de la naissance)</td>
         <td id="death_within30"><?= hmis_v($hmisDel['death_within30'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>25</td>
         <td>Newborns breastfed within 1 hour of delivery/ Nouveaux-nés allaité endéans la première heure après
             naissance</td>
         <td id="breastfed_within1hour"><?= hmis_v($hmisDel['breastfed_within1hour'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>26</td>
         <td>Live Newborns who didn't cry/breath at birth/ Nouveau- nés vivants qui n'ont pas crié (pleuré)/respiré a la
             naissance</td>
         <td id="did_not_cry"><?= hmis_v($hmisDel['did_not_cry'] ?? 0) ?></td>
     </tr>
     <tr>
         <td>27</td>
         <td>Live Newborns who didn't cry/breath at birth and were resuscitated successfully (cry/breath within 5
             minutes APGAR > 5 at 5 min)/ Les nouveaux nes vivants réanimés avec succès (Ceux qui n'avaient pas
             crié/respiré a la naissance mais qui ont pu crier/respirer endéans 5 minutes après la réanimation, APGAR >
             5 a la 5 min</td>
         <td id="resuscitated"><?= hmis_v($hmisDel['resuscitated'] ?? 0) ?></td>
     </tr>
 </table>
