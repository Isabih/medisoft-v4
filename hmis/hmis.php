<?php
include '../link.php';
// error_reporting(1 | 0)

?>

<!DOCTYPE html
  PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>HC Monthly HMIS Report</title>
  <style>
    table {
      width: 80%;
      margin-left: 10%;
      margin-right: 10%;
    }

    td,
    th {
      padding: 3px;
    }

    body {
      margin: 0;
      padding: 0;
      background-image: url('../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }
  </style>
</head>

<body>
  <?php
  include 'sections/table.php';
  include 'php/manage_hmis.php';
  if (isset($_POST['period'])) {
    $mon = $_POST['period'];
  } else
    $mon = date('Y-m-d');
  $hc = hc();
  $fullname = titulaire('titulaire');

  ?>
  <div class="container" style="background-color: white;">
    <h2 style="margin-top:5px;">HMIS Monthly Reports</h2>
    <?php

    $year = date('Y', strtotime($mon));
    $per = date('F', strtotime($mon));
    tbl();
    tr_head(4, 'I. Identification / Identification ');
    four_td_title('A) Report Identification / Identification');
    // four_td_title('');
    four_td('1. Facility Name/Nom de la formation sanitaire', $hc, '3. Year/ Année', $year, 280, '', '');
    four_td('2. Catchment Area Population / Population totale de la zone de rayonnement', '', '4. Month/ Mois', $per, 330, '', '');
    // four_td('',$hc,'',$mon);
    ?>
    </table>
    <br>
    <?php
    tbl();
    four_td_title('B) Report Approvals and Processing / Processus de validation et de transmission du rapport');
    four_td('1. Name of Health Center Manager/ Nom du Titulaire', $fullname, '3 Date of Data Entry in HMIS / Date d’encodage dans HMIS', '', '', '', '');
    four_td('2. Signature /', '', '4 Signature/ Signature', '', '', '', '');
    ?>
    </table>
    <br>

    <?php
    tbl();
    tr_head(8, 'II. Outpatient Consultations / Consultations Externes');
    ?>
    <tr>
      <td align='center' valign='middle' colspan="5">
        A) Outpatient Morbidity summary table/ Tableau synthétique : Consultations externes
      </td>
      <td rowspan="5" width="45"></td>
      <td align='center' valign='middle'>
        B) Health insurance status of new cases/ Assurance maladies pour nouveaux cas
      </td>
      <td align='center' valign='middle' width="110">Total</td>
    </tr>
    <tr>
      <td align='center' valign='middle' rowspan="2">Outpatient visits/ Consultations Externes</td>
      <td align='center' valign='middle' colspan="2" width="110">
        <5 yr</td>
      <td align='center' valign='middle' colspan="2">5 year and above</td>
      <td align='center' valign='middle' rowspan="4">
        Insured (Mutuelle or other insurance members)/ Assurés (Mutuelle ou autres assurances)
      </td>
      <td align='center' valign='middle' rowspan="4"></td>
    <tr>
      <?php
      td_Female_Male('M', 'F');
      td_Female_Male('M', 'F');
      ?>
    </tr>
    <tr>
      <td align='center' valign='middle'>New cases (NC)/ Nouveaux cas</td>
      <?php
      td_Female_Male_newcases($mon, '<', 1826);
      td_Female_Male_newcases($mon, '>=', 1826);
      ?>
    </tr>
    <tr>
      <td align='center' valign='middle'>Old cases/ Anciens cas</td>
      <?php
      td_Female_Male_oldcases($mon, '<', 1826);
      td_Female_Male_oldcases($mon, '>=', 1826);
      ?>
    </tr>
    </table>
    <br>
    <div style="display: flex; ">
      <?php
      tbl();
      two_td('C) Referrals/ Transferts', 'Total');
      two_td('1. Referred to other levels/ Référés aux autres niveaux', '');
      two_td('2. Counter referrals received/ Contres référés reçues', '');
      ?>
      </table>
      <?php
      tbl();
      two_td('D) Origin of outpatients/ Origine du Malade', 'Total');
      two_td('1. New cases from the catchment area (zone)/ Nouveau cas de la zone de rayonnement (zone)', '');
      two_td('2. New cases (hors zone)/ Nouveau cas (hors zone)', '');
      ?>
      </table>
    </div>
    <br>
    <?php

    tbl();
    seven_th('E) New cases of priority health problems in General OPD/ Nouveaux cas de maladies (Causes majeures de Consultation)', 3, 'Under 5 years', '>= 5 Year');
    // seven_th('b', '', '','', '', '');
    seven_td_h2('#', 'Diagnosis/ Diagnostique', 'ICD-11', 'M', 'F', 'M', 'F');
    seven_td_diag('1', 'Diarrheal diseases/Maladies diarrheiques', '', $mon, '101');
    seven_td_diag('2', 'Intestinal parasites/Parasitose intestinale', 'B65-B83', $mon, '218');
    seven_td_diag('3', 'Snake bite/Morcure de serpent', '', $mon, '348');
    seven_td_diag('4', 'Pneumonia/Pneumonie', 'J09-J10', $mon, '394');
    seven_td_diag('5', 'Bronchitis', '', $mon, '54');
    seven_td_diag('6', 'Acute Respiratory diseases other/Maladies aigues des voies respiratoires autres', '', $mon, '12');
    seven_td_diag('7', 'Malnutrition/Malnutrition', '', $mon, '10');
    seven_td_diag('8', 'HIV/AIDS related opportunistic Infection/Infection opportuniste du VIH', '', $mon, '202');
    seven_td_diag('9', 'Gastritis and duodenitis/Gastrite et Duodénite', 'K29.9', $mon, '178');
    seven_td_diag('10', 'Skin Diseases/Maladie de la peau', '', $mon, '275');
    seven_td_diag('11', 'Scabies (Crusted or classic scabies)', '', $mon, '332');
    seven_td_diag('12', 'Tungiasis/ Jigger Disease (amavunja)', '', $mon, '374');
    seven_td_diag('13', 'Abscesses/Abcès', 'D64.9', $mon, '6');
    seven_td_diag('14', 'Anemia/ Anémie (confirmée)', 'D64.9', $mon, '30');
    seven_td_diag('15', 'Viral hepatitis (B, C Chronic)/Hépatite B,C Chronique', '(B15-B19)', $mon, '391');
    seven_td_diag('16', 'Diseases of urinary tract system/Maladies du système urinaire', '', $mon, '103');
    seven_td_diag('17', 'Bone and Joint Diseases, other than fractures /Maladies des os et des articulations, autres que les traumatismes', '', $mon, '401');
    seven_td_diag('18', 'Bone and Joint Fractures/ Fracture osseuse et articulaire', '', $mon, '49');
    seven_td_diag('19', 'Physical traumas, other than fractures/ Traumatismes Physiques, Autres que les Fractures', '', $mon, '293');
    seven_td_diag('20', 'Sepsis/Septicémie', 'IG40, 1g41', $mon, '335');
    seven_td_diag('21', 'Goitre/ Goitre', 'E04.9', $mon, '186');
    seven_td_diag('22', 'Gynecological problems/Problèmes gynécologiques', '', $mon, '189');
    // seven_td('', '', '','', '', '', '');
    ?>
    </table>
    <br>

    <?php
    tbl();
    ?>
    <tr>
      <th align='left' valign='middle' colspan="3">F) Eye, oral and ear diseases</th>
      <th align='center' valign='middle' colspan="6">New cases</th>
    </tr>
    <tr>
      <th align='center' valign='middle'></th>
      <th align='center' valign='middle'></th>
      <th align='center' valign='middle'></th>
      <?php
      th_Female_Male('0-19 yrs');
      th_Female_Male('20-39 yrs');
      th_Female_Male('>= 40 Yrs');
      ?>
    </tr>
    <?php
    nine_td('a', 'Eye diseases', 'ICD-11', 'M', 'F', 'M', 'F', 'M', 'F');
    nine_td_diag('1', 'Refractive errors / Affection oculaire erreurs de réfraction', '', $mon, '324');
    nine_td_diag('2', 'Allergic Conjunctivitis/ Conjonctivite Allergique', '', $mon, '17');
    nine_td_diag('3', 'Infectious Conjunctivitis/ Infection conjonctivale', '', $mon, '213');
    nine_td_diag('4', 'Eye problem other/Affection oculaire, autres', '', $mon, '26');
    nine_td_diag('5', 'Total eye cases consulted or screened/ Total cas consultés ou dépistés pour problème des yeux', '', $mon, '9999');
    nine_td_diag('b', 'Diseases of the ear/ Maladies de l’oreille', '', $mon, '9999');
    nine_td_diag('1', 'Otitis externa, unspecified/ Otite externe, non specifiée', '', $mon, '427');
    nine_td_diag('2', 'Disorders of external ear, unspecified/ Troubles de l\'oreille externe, non spécifiés', '', $mon, '122');
    nine_td_diag('3', 'Suppurative otitis media, unspecified/ Otite moyenne suppurée, non spécifié', '', $mon, '447');
    nine_td_diag('4', 'Hearing impairment/ deafness/ Déficience auditive/surdité', '', $mon, '191');
    nine_td_diag('5', 'Other ear diseases ( Autres maladies del’Oreille)', '', $mon, '271');
    nine_td_diag('c', 'Oral and dental problems', '', $mon, '9999');
    nine_td_diag('1', 'Total cases consulted for oro-buccal cavity and Dental problems/ Total cas consultés pour problème de dents et gencive', '', $mon, '9999');
    nine_td_diag('2', 'Dental caries / Caries dentaires', '', $mon, '91');
    nine_td_diag('3', 'Periodontal disease / Maladies périodontales', '', $mon, '290');
    nine_td_diag('4', 'Other Teeth and oro-buccal cavity diseases /Autres Infections des dents et de la cavité buccale', '', $mon, '276');
    ?>
    </table>
    <br>

    <?php
    // tbl();
    // tr_head(4, 'III. Malaria');
    // four_td('', '', 'Under 5yrs', 'Under 5yrs', '', '', '');
    // four_td_diag('a', 'Simple Malaria / Paludisme simple', '', $mon, '9999');
    // four_td_diag('1', 'All fever cases received/ tous les cas de fièvre reçus', '', $mon, '16');
    // four_td_diag('2', 'Simple Malaria not in Pregnancy (exclude post-partum) / Paludisme simple hormis les femmes enceintes et apres l\'accouchement', '', $mon, '343');
    // four_td_diag('3', 'Simple Malaria in Pregnancy/ Paludisme simple sur la grossesse', '', $mon, '342');
    // four_td_diag('4', 'Simple Malaria in post-partum (within 42 days after delivery) / Paludisme simple Durant la periode du postpartum dans les 42 jours après accouchement', '', $mon, '341');
    // four_td_diag('5', 'Simple Malaria with Minor Digestive Symptoms (not in Pregnancy) /Paludisme simple avec troubles digestifs mineurs (exclure paludisme sur la grossesse)', '', $mon, '344');
    // four_td_diag('6', 'Simple Malaria with Minor Digestive Symptoms in Pregnancy/Paludisme simple avec troubles digestifs mineurs sur la grossesse', '', $mon, '345');
    // four_td_diag('7', 'Simple Malaria with Minor Digestive Symptoms in post-partum (within 42 days after delivery) /Paludisme simple avec troubles digestifs mineurs en postpartum (dans les 42 jours après accouchement)', '', $mon, '346');
    // four_td_diag('b', 'Severe Malaria', '', $mon, '9999');
    // four_td_diag('8', 'Severe Malaria Referred to upper level / Paludisme severe référés au Niveau Superieur', '', $mon, '9999');
    // four_td_diag('c', 'Treatment', '', $mon, '9999');
    // four_td_diag('1', 'Number of Persons who received first line treatment with ACTs(Total )', '', $mon, '9999');
    // four_td_diag('2', 'Number of Persons who received first line treatment with Quinine (Total )', '', $mon, '9999');
    // four_td_diag('3', 'Number of Persons who treated with Artesunate(Total)', '', $mon, '9999');

    ?>
    </table>
    <br>
    <?php
    tbl();
    ?>
    <tr>
      <th rowspan="2">d</th>
      <th rowspan="2" align='left' valign='middle'>Malaria cases Summary</th>
      <th colspan="2" style="text-align:center;">Under 5 yrs</th>
      <th colspan="2" style="text-align:center;">>=5Yrs</th>
    </tr>

    <tr>
      <?php
      td_Female_Male('Male', 'Female');
      td_Female_Male('Male', 'Female');
      ?>
    </tr>
    <tr>
      <td rowspan="2">1</td>
      <td rowspan="2" align='left' valign='middle'>Malaria cases received in OPD</td>
      <?php
      td_Female_Male('', '');
      td_Female_Male('', '');
      ?>
    </tr>

    </table>
    <br>

    <?php
    tbl();
    tr_head(5, 'IV. Injuries');
    ?>
    <tr>
      <th rowspan="" align='left' valign='middle'></th>
      <th rowspan="" align='left' valign='middle'>Cause of Injury</th>
      <th rowspan="" align='left' valign='middle'>ICD-11</th>
      <th colspan="2" align='center' valign='middle'>New cases</th>
    </tr>
    <?php
    five_td('', '', '', 'Under 5', '>=5Yrs', 'left', '', '');
    five_td_diag('1', 'Road traffic injuries (including cycling) Accidents de circulation routière', '', '', '', 'left', $mon, '228');
    five_td_diag('2', 'Fire/burns (thermal, electrical, chemical) Incendie/brulure (thermique, électrique, chimique)', '', '', '', 'left', $mon, '229');
    five_td_diag('3', 'Other injuries / Autre traumatismes', '', '', '', 'left', $mon, '230');
    ?>
    </table>
    <br>

    <?php
    tbl();
    tr_head(4, 'V. Hospitalizations / Hospitalisations');
    ?>
    </table>
    <br>

    <?php
    tbl();
    five_td('', 'J) Summary by age/ Synthèse par age', 'Under 1 years (include neonates)', '1 to 4 years', '5 Years and above', 'left', '', '');
    five_td('1', 'Hospitalized/ (Admissions during the month)/Hospitalisé', '', '', '', 'left', '', '');
    five_td('2', 'Deaths/ Décès', '', '', '', 'left', '', '');
    ?>
    </table>
    <br>

    <?php
    // tbl();
    // tr_head(5, 'VI. Surgery/ Chururgie');
    // five_td('', 'Services', 'Type of surgical intervention/ type d’intervention chirurgicale', 'Total interventions/ interventions', 'Post-surgical Infection Total/<br>Total d’infections post chirurgicales', 'center', '', '');
    // five_td_sugery('1', 'General surgery/<br><br>Chirurgie generale', '1. Appendicectomy/ Appendicectomie', 'left', '13', '', $mon, '267');
    // five_td_sugery('', '', '2. Hernioraphy/ Hernioraphie', 'left', '', '13', $mon, '268');
    // five_td_sugery('', '', '3. Laparotomy/Laparotomie', 'left', '', '13', $mon, '269');
    // five_td_sugery('', '', '4. Thyroidectomy/ Thyroidectomie', 'left', '', '13', $mon, '270');
    // five_td_sugery('', '', '5. Adenomectomy/Adenomectomie', 'left', '', '13', $mon, '271');
    // five_td_sugery('', '', '6. Breast surgery/Operation de sein', 'left', '', '13', $mon, '272');
    // five_td_sugery('', '', '7. Hydrocele repair/Réparation de l’hydrocèle', 'left', '', '13', $mon, '273');
    // five_td_sugery('', '', '8. testis tortion repair/Réparation de la torsion testiculaire', 'left', '', '13', $mon, '274');
    // five_td_sugery('', '', '9. hemorrhoidectomy/Ablation des hemorroides', 'left', '', '13', $mon, '275');
    // five_td_sugery('', '', '10. Tissue debridement /Débridement tissulaire', 'left', '', '13', $mon, '276');
    // five_td_sugery('', '', '11. Skin grafting', 'left', '', '13', $mon, '277');
    // five_td_sugery('', '', '12. Hernia repair', 'left', '', '13', $mon, '278');
    // five_td_sugery('', '', '13.Surgery due to ascariasis complications', 'left', '', '13', $mon, '279');
    // five_td_sugery('2', 'Gyneco -Obstetrical/<br><br>Gyneco- obstetricales', '1.Caesarean Section/Césarienne', 'left', '15', '', $mon, '280');
    // five_td_sugery('', '', '2. Dilatation and Curettage/ Dilatation et curettage', 'left', '', '15', $mon, '281');
    // five_td_sugery('', '', '3. Gynecological Hysterectomy/ Hysterectomie gynecologique', 'left', '', '15', $mon, '282');
    // five_td_sugery('', '', '4. Obstetrical Hysterectomy/ Hysterectomie obstetricale', 'left', '', '15', $mon, '283');
    // five_td_sugery('', '', '5. Laparotomy for uterine rupture / Laparatomie pour rupture uterine', 'left', '', '15', $mon, '284');
    // five_td_sugery('', '', '6. Laparotomy for ectopic pregnancy/ Laparatomie pour grossesse extra-uterine', 'left', '', '15', $mon, '285');
    // five_td_sugery('', '', '7. Uterine repair / Réparation de rupture utérine', 'left', '', '15', $mon, '286');
    // five_td_sugery('', '', '8. Myomectomy/ myomectomie', 'left', '', '15', $mon, '287');
    // five_td_sugery('', '', '9. Vesico vaginal Fistula Repair/Fistules vesico-vaginale réparées', 'left', '', '15', $mon, '288');
    // five_td_sugery('', '', '10. Recto vaginal Fistula Repair/Fistules recto-vaginale réparées', 'left', '', '15', $mon, '289');
    // five_td_sugery('', '', '11. Ureteric vaginal Fistula Repair /Fistules uretero-vaginale réparées', 'left', '', '15', $mon, '290');
    // five_td_sugery('', '', '12 Tubal Ligation/ Ligature des trompes', 'left', '', '15', $mon, '291');
    // five_td_sugery('', '', '13 Vasectomy/ Vasectomie', 'left', '', '15', $mon, '292');
    // five_td_sugery('', '', '14. Episiotomy/ Episiotomie', 'left', '', '15', $mon, '293');
    // five_td_sugery('', '', '15.Other Gyneco -Obstetrical Surgery', 'left', '', '15', $mon, '294');
    // five_td_sugery('3', 'Orthopedic', '1. Amputations', 'left', '7', '', $mon, '295');
    // five_td_sugery('', '', '2. Open fracture repair by external fixation/Fixation externe de fracture ouverte', 'left', '', '7', $mon, '296');
    // five_td_sugery('', '', '3.Clubfoot repair', 'left', '', '7', $mon, '297');
    // five_td_sugery('', '', '4. Closed treatment of fracture', 'left', '', '7', $mon, '298');
    // five_td_sugery('', '', '5.Joint dislocation treatment', 'left', '', '7', $mon, '299');
    // five_td_sugery('', '', '6.Drainage of osteomyelitis/ septic arthritis', 'left', '', '7', $mon, '300');
    // five_td_sugery('', '', '7.Orthopedic surgery other/Autre chirurgie orthopédique', 'left', '', '7', $mon, '301');
    // five_td_sugery('4', 'Ophthalmologic', '1. Glaucoma/Glaucome', 'left', '7', '', $mon, '302');
    // five_td_sugery('', '', '2. Trachoma/Trachome', 'left', '', '7', $mon, '303');
    // five_td_sugery('', '', '3. Cataract/Cataracte', 'left', '', '7', $mon, '304');
    // five_td_sugery('', '', '4. Eye Trauma/Traumatisme oculaire', 'left', '', '7', $mon, '305');
    // five_td_sugery('', '', '5. Ophthalmological surgery other/Autre chirurgie oculaire', 'left', '', '7', $mon, '306');
    // five_td_sugery('', '', '6. Cornea transplantation', 'left', '', '7', $mon, '307');
    // five_td_sugery('', '', '7.Pterygium', 'left', '', '7', $mon, '308');
    // five_td_sugery('5', 'Plastic surgery', '1. Cleft palate,cleft lip/Bec de lièvre', 'left', '2', '', $mon, '309');
    // five_td_sugery('', '', '2. Other plastic surgery/Autre chirurgie plastique', 'left', '', '2', '', '310');
    // five_td_sugery('6', 'Other Surgery procedures', '1. Neonatal abdominal defect repair', 'left', '9', '', $mon, '311');
    // five_td_sugery('', '', '2. Colostomy for imperforate anus', 'left', '', '9', $mon, '312');
    // five_td_sugery('', '', '3. Cystostomy', 'left', '', '9', $mon, '313');
    // five_td_sugery('', '', '4. Chest tube insertion', 'left', '', '9', $mon, '314');
    // five_td_sugery('', '', '5. Tracheostomy/ Cricothyroidotomy', 'left', '', '9', $mon, '315');
    // five_td_sugery('', '', '6. Circumcision', 'left', '', '9', $mon, '316');
    // five_td_sugery('', '', '7. Suturing wound', 'left', '', '9', $mon, '317');
    // five_td_sugery('', '', '8. Wound debridement', 'left', '', '9', $mon, '318');
    // five_td_sugery('', '', '9. Incision and drainage of abscess', 'left', '', '9', $mon, '319');
    // five_td_sugery('7', 'SURGICAL INTERVENTIONS TOTAL of which', '1. Major surgery/Chirurgie majeure', 'left', '2', '', $mon, '320');
    // five_td_sugery('', '', '2. Minor surgery/Chirurgie mineure', 'left', '', '2', $mon, '321');
    ?>
    </table>
    <br>

    <?php
    tbl();
    tr_head(4, 'VII. Obstetrical Complications/Complications obstetricales');
    ?>
    </table>
    <br>
    <?php
    tbl();
    three_td('B', 'Emergency Obstetric and Neonatal Care Interventions (Basic and Comprehensive): Les fonctions de Soins obstetricaux et neonataux d’urgence complets', 'Number', '', '');
    three_td('1', 'Intravenous/Intramuscular antibiotics to manage Obstetrical Infections/ Cas ayant reçu les Antibiotiques intraveineuses/Intramusculaires pour traiter les infections puerpérales', '', $mon, '342');
    three_td('2', 'Mother received uterotonic drugs to manage PPH/ Femme ayant recu un uterotonique pour traiter l’hémorragie du post partum', '', $mon, '343');
    three_td('3', 'Manual removal of placenta/ Delivrance manuelle du placenta', '', $mon, '344');
    three_td('4', 'Post-Abortion Care (Manual vacuum aspiration)/ Soins Post-Avortement (Aspiration Manuelle ou curettage)', '', $mon, '345');
    three_td('5', 'Delivery by Vacuum extraction/ Accouchement par ventouse obstetricale', '', $mon, '346');
    three_td('6', 'Severe Pre and eclampsia cases receiving magnesium sulfate/ Cas de (pré) éclampsie qui ont reçus le sulfate de magnésium', '', $mon, '347');
    three_td('7', 'Blood transfusion for obstetrical complications /Transfusion sanguine pour complication obstétricales', '', $mon, '348');
    three_td('8', 'Women with obstetrical complications referred for emergency care to higher levels /Femmes avec complications obstetricales transferees a l’echelon supérieur', '', $mon, '349');

    ?>
    </table>
    <br>

    <?php
    // tbl();
    // three_td('C', 'Deliveries and Births at Health facility/Accouchements et naissances Formation sanitaire', 'Total', '', '');
    // three_td('1', 'Deliveries total at health facility /Accouchements, total', '', $mon, '350');
    // three_td('2', 'Deliveries by Caesarean Section/Césarienne', '', $mon, '351');
    // three_td('3', 'Delivery complicated by perineal tear (second-,third,-fourth degree)/Accouchement compliqués par déchirure périnéale', '', $mon, '352');
    // three_td('4', 'Birth trauma to newborn/Traumatismes du nouveau- né à la naissance', '', $mon, '353');
    // three_td('5', 'Cleft palate or Cleft lip/Bec de lievre ou Fente Labio-palatine', '', $mon, '354');
    // three_td('6', 'Other congenital malformation/Autre malformation congénitale', '', $mon, '355');
    // three_td('7', 'Deliveries under 15 years) / Accouchement, femmes âgées de moins 15 ans t', '', $mon, '356');
    // three_td('8', 'Deliveries 15 – 17 years', '', $mon, '357');
    // three_td('9', 'Deliveries 18 – 19 years', '', $mon, '358');
    // three_td('10', 'Multiple Pregnancies (women who delivered twins, triplets, etc.)/Grossesses multiples (Jumeaux, triplets, etc.)', '', $mon, '359');
    // three_td('11', 'Women consulted for risk of premature delivery between 24-34 weeks /Femmes qui ont consulté pour ménace d’accouchement premature entre24-34 semaines', '', $mon, '360');
    // three_td('12', 'Women consulted for risk of premature delivery between 24-34 weeks who received Corticosteroid / Femmes qui ont consulté pour ménace d’accouchement prématuré entre24-34 qui ont recu les corticosteroides', '', $mon, '361');
    // three_td('13', 'Women consulted with Preterm Premature rupture membranes (PPROM) /Les femmes qui ont consulté avec rupture premature des membranes sur grossesse non a terme', '', $mon, '362');
    // three_td('14', 'Women consulted with Preterm Premature rupture membranes who received prophylactic antibiotics/Les femmes qui ont consulté avec rupture premature des membranes sur grossesse non a terme qui ont recu les antibiotiques', '', $mon, '363');
    // three_td('15', 'Women who received oxytocin immediately after birth for active management of third stage of labor/ Femmes qui ont recu Oxytocin après l’accouchement pour la prise en charge active du troisieme stade du travail', '', $mon, '364');
    // three_td('16', 'Maternal deaths during labor, delivery and 24 hours after delivery/ Décès maternel pendant le travail, accouchement ou pendant 24 après accouchement', '', $mon, '365');
    // three_td('17', 'Births, live /Naissances vivantes', '', $mon, '366');
    // three_td('18', 'Birth weight <2500 gr (alive) /Poids à la naissance <2500 grvivantes', '', $mon, '367');
    // three_td('19', 'Premature newborns (alive) 22-37 weeks) /Nouveaux né vivants qui sont prématurés', '', $mon, '368');
    // three_td('20', 'Birth Weight ≤2 Kg (alive newborns ) all /Poids à la naissance ≤2000 gr (Tous les nouveaux nés vivants)', '', $mon, '369');
    // three_td('21', 'Still births fresh (≥28 weeks or ≥1000grams) all/ Morts nés frais (≥ 28 semaines ou ≥ 1000 Grams', '', $mon, '370');
    // three_td('22', 'Still births macerated (≥28 weeks or≥1000 grams) /Morts nés macérés ( ≥28 Semaines ou ≥1000 Grams )', '', $mon, '371');
    // three_td('23', 'Still births fresh (≥2500 grams) /Morts nés frais 2500 gr)', '', $mon, '372');
    // three_td('24', 'Deaths at birth of live born babies (within 30 minutes)/Décès a la naissance pour les bebes nes vivants (endéans 30 minutes de la naissance)', '', $mon, '373');
    // three_td('25', 'Newborns breastfed within 1 hour of delivery/ Nouveaux-nés allaité endéans la première heure après naissance', '', $mon, '374');
    // three_td('26', 'Live Newborns who didn’t cry/breath at birth/ Nouveau- nés vivants qui n’ont pas crié (pleuré)/respiré a la naissance', '', $mon, '375');
    // three_td('27', 'Live Newborns who didn’t cry/breath at birth and were resuscitated successfully (cry/breath within 5 minutes APGAR > 5 at 5 min)/ Les nouveaux nes vivants réanimés avec succès (Ceux qui n’avaient pas crié/respiré a la naissance mais qui ont pu crier/respirer endéans 5 minutes après la réanimation, APGAR > 5 a la 5 min', '', $mon, '376');
    ?>
    </table>
    <br>

    <?php
    tbl();
    tr_head(4, 'VIII. Postnatal care');
    four_td('', '', 'Mother', 'Newborn', '', '', '');
    four_td('1', 'PNC1 visit at 24th Hour of birth / CPoN1 endéans 24 heures', '', '', '', $mon, '377');
    four_td('2', 'Mothers screened for anemia during PNC 1 Visit Mères depistées pour anémie pendant la CPoN 1', '', '', '', $mon, '378');
    four_td('3', 'Mothers received Iron/Folic Acid during PNC1 Visit/ Meres ayant t reçu le fer/acide folique pendant la CPoN1', '', '', '', $mon, '379');
    four_td('4', 'PNC 2 visits at 3rd Day after birth /CPoN 2 au 3eme jour après la naissance', '', '', '', $mon, '380');
    four_td('5', 'PNC 3 visits between 7th and 14th Day after birth /CPoN3 entre le 7eme et le 14-eme jour après la naissance', '', '', '', $mon, '381');
    four_td('6', 'PNC 4 Visit at 6 weeks (42 days) after birth/CPoN4 a 6 semaines (42-eme jour) après la naissance', '', '', '', $mon, '382');
    four_td('7', 'Mothers screened by MUAC for malnutrition during PNC4 Visit / Les mères depistées pour malnutrition avec MUAC pendant la CPoN 4', '', '', '', $mon, '283');
    four_td('8', 'Mothers malnourished (MUAC < 21 cm) during PNC4 Visit/ Les mères depistées malnourries pendant la CPoN 4(MUAC < 21 cm)', '', '', '', $mon, '384');
    four_td('9', 'Mothers screened for anemia during PNC 4 Visit/Les mères depistées pour anémie pendant la CPoN4', '', '', '', $mon, '385');
    four_td('10', 'Mother with anemia (Hb<9.5 Gr/Dl) detected during PNC Visits (PNC1 and PNC4) /Les mères detectées anemiques durant les CPoN 1 et CPoN4 )', '', '', '', $mon, '386');
    ?>
    </table>
    <br>

    <?php
    tbl();
    tr_head(4, 'IX. Vaccination');
    four_td('', 'Vaccine Antigen/Item distributed', '0 -11 Months', '<u> > </u>1 Year', '', '', '');
    four_td('1', 'BCG', '', '', '', $mon, '387');
    four_td('2', 'Polio-Zero (P0)', '', '', '', $mon, '388');
    four_td('3', 'Polio-1 (OPV1)', '', '', '', $mon, '389');
    four_td('4', 'Polio-2 (OPV2)', '', '', '', $mon, '390');
    four_td('5', 'Polio-3 (OPV3)', '', '', '', $mon, '391');
    four_td('6', 'IPV', '', '', '', $mon, '392');
    four_td('7', 'DTP-HepB-Hib1', '', '', '', $mon, '393');
    four_td('8', 'DTP-HepB-Hib2', '', '', '', $mon, '394');
    four_td('9', 'DTP-HepB-Hib3', '', '', '', $mon, '395');
    four_td('10', 'Pneumococus 1', '', '', '', $mon, '396');
    four_td('11', 'Pneumococus 2', '', '', '', $mon, '397');
    four_td('12', 'Pneumococus 3', '', '', '', $mon, '398');
    four_td('13', 'Rotavirus 1', '', '', '', $mon, '399');
    four_td('14', 'Rotavirus 2', '', '', '', $mon, '400');
    four_td('15', 'Measles&Rubella (MR)1', '', '', '', $mon, '401');
    td_colspan(4, 'Vaccines for other age groups');
    four_td('', '&nbsp;', '15 Months', '16 Months +', '', '', '');
    four_td('16', 'Measles & Rubella (MR) 2', '', '', '', $mon, '402');
    four_td('', '&nbsp;', '12 years', '', '', '', '');
    four_td('17', 'HPV 1', '', '', '', $mon, '403');
    four_td('18', 'HPV 2', '', '', '', $mon, '404');
    ?>
    </table>
    <br>

    <?php
    // tbl();
    // tr_head(7, 'X. Family Planning / Planification familiale');
    // seven_td('A', 'Methods', 'New Acceptors in the program /<br> Nouveaux (elles) Acceptant(es) <br>dans le programme', 'PPFP uptake <br>(Before discharge)/ <br>PF en postpartum <br>avant la sortie de maternité', 'New Users of FP methods /<br> Nouveaux (elles)
    // Utilisateurs(trices) <br>de la methods de PF', 'Stopped FP Method /<br> Arrêt de la methode PF', 'Active users at end of month /<br> Utilisateur /trice a la fin du mois', '', '', '');
    // seven_td('1', 'Oral Contraceptives, progestative/ Contraceptifs oraux, progestatif', '', '', '', '', '', '', $mon, '405');
    // seven_td('2', 'Oral Contraceptives, combined /Contraceptifs oraux, combiné', '', '', '', '', '', '', $mon, '406');
    // seven_td('3', 'Injectables (Depo-Provera/Injectables (Depo-Provera)', '', '', '', '', '', '', $mon, '407');
    // seven_td('4', 'Injectables_DMPA-SC/Injectables_DMPA SC', '', '', '', '', '', '', $mon, '408');
    // seven_td('5', 'Injectables(norristerat)', '', '', '', '', '', '', $mon, '409');
    // seven_td('6', 'Implants/Implanon NXT', '', '', '', '', '', '', $mon, '410');
    // seven_td('7', 'Implants/Jadelle', '', '', '', '', '', '', $mon, '411');
    // seven_td('8', 'IUD_Copper / DIU', '', '', '', '', '', '', $mon, '412');
    // seven_td('9', 'IUD_Hormonal', '', '', '', '', '', '', $mon, '413');
    // seven_td('10', 'Male condoms / Préservatifs masculins', '', '', '', '', '', '', $mon, '414');
    // seven_td('11', 'Female condoms / Préservatifs féminins', '', '', '', '', '', '', $mon, '415');
    // seven_td('12', 'Cycle beads / MJF (Collier)', '', '', '', '', '', '', $mon, '416');
    // seven_td('13', 'Lactational amenorrhea (LAM) / MAMA', '', '', '', '', '', '', $mon, '417');
    // seven_td('14', 'Auto-observation', '', '', '', '', '', '', $mon, '418');
    ?>
    </table>
    <br>

    <?php
    tbl();
    five_td('B', 'Summary by age', '15-19 Yrs/ Ans', '20 – 24 Yrs/ Ans', '25yrs and above', '', '', '');
    five_td('', 'New Acceptors in the program by age group(All methods) / Nouveaux (elles) Acceptant (es)dans le programme', '', '', '', '', '', '');
    ?>
    </table>
    <br>
    <?php
    tbl();
    tr_head(10, 'XI. Laboratory/ Laboratoire');
    xi_labo_head('Results/ Résultats','Total');
    xi_labo_title('A. Exams/ Examens', 'Positives', 'Negatives', '<5Yrs', '5Yrs+', 'Total');
    xi_labo_exam('1. Blood Smears Plasmodium', '', '', '', '', '', $mon, '420');
    xi_labo_exam('2. Rapid Diagnostic Tests for Malaria/ Test rapide du paludisme', '', '', '', '', '', $mon, '421');
    xi_labo_stool_title('3. Stools Samples TOTAL/. Examens de selles (nombre d’échantillons analysés)', '', '', '', '', '', $mon, '422');
    xi_labo_stool('Of which','Positif/Age group', '','','','', '', '', '', $mon, '');
    xi_labo_stool('','', '0-4Yrs', '5-15Yrs', '16+Yrs', '', '', '', '', $mon, '');
    xi_labo_stool('','3.1 Ascaris', '', '', '', '', '', '', '', $mon, '423');
    xi_labo_stool('','3.2 Trichuris (Tricocephale)','', '', '', '', '', '', '', $mon, '424');
    xi_labo_stool('','3.3 Ankylostoma (hookworms)','', '', '', '', '', '', '', $mon, '425');
    xi_labo_stool('','3.4 Schistosoma in stool','', '', '', '', '', '', '', $mon, '426');
    // xi_labo_stool('','','', '', '', '', '', '', '', $mon, '420'); // sample
    xi_labo_urine_title();
    xi_labo_urine('4.1. Sugar/ Sucre','','','','','');
    xi_labo_urine('4.2. Albumin/ Albumine','','','','','');
    xi_labo_urine('4.3. Pregnancy test/ Test de grossesse','','','','','');
    // td_colspan(9, '4. Urine');
    // nine_td_col_row('', '', '4.1. Sugar/ Sucre', '', '', '', '', '', '', '', 3, '', $mon, '434');
    // nine_td_col_row('', '', '4.2. Albumin/ Albumine', '', '', '', '', '', '', '', '', '3', $mon, '435');
    // nine_td_col_row('', '', '4.3. Pregnancy test/ Test de grossesse', '', '', '', '', '', '', '', '', '3', $mon, '436');
    
    // td_colspan(9, '5. Bacteriology/ Bactériologie', '', '');
    // nine_td_col_row('', '5.1.Vaginal swab/ Ecouvillon vaginal', '5.1.a Fresh/ Frais', '', '', '', '', '', '', '', 3, '', $mon, '437');
    // nine_td_col_row('', '', '5.1.b Gram/ Gram', '', '', '', '', '', '', '', '', '3', $mon, '438');
    // nine_td_col_row('', '', '5.1.c Of which diplococcus gram (-)/don’t diplococcus gram (-)', '', '', '', '', '', '', '', '', '3', $mon, '439');
    // nine_td_col_row('', '5.2. Urethral swab/ Ecouvillon urétral', '5.2.a Fresh/ Frais', '', '', '', '', '', '', '', 3, '', $mon, '437');
    // nine_td_col_row('', '', '5.2.b Gram/ Gram', '', '', '', '', '', '', '', '', '3', $mon, '438');
    // nine_td_col_row('', '', '5.2.c Of which diplococcus gram (-)/don’t diplococcus gram (-)', '', '', '', '', '', '', '', '', '3', $mon, '439');
    // nine_td_col_row('', '5.3 Urine', '5.3.a Fresh/ Frais', '', '', '', '', '', '', '', 3, '', $mon, '437');
    // nine_td_col_row('', '', '5.3.b Gram/ Gram', '', '', '', '', '', '', '', '', '3', $mon, '438');
    // nine_td_col_row('', '', '5.3.c Of which diplococcus gram (-)/don’t diplococcus gram (-)', '', '', '', '', '', '', '', '', '3', $mon, '439');
    ?>

    <?php
    // td_colspan(9, '6. Blood/ Sang');
    // nine_td_col_row('','', '', '6.1. RPR', '', '', '', '', '', '', '', 10, '', $mon, '465');
    // nine_td_col_row('','', '6.2. HIV final result/ HIV résultat final', '', '', '', '', '', '', '', '', '', '10', $mon, '466');
    // nine_td_col_row('','', '6.3. ESR/VS', '', '', '', '', '', '', '', '', '', '10', $mon, '467');
    // nine_td_col_row('','', '6.4. Full Blood Count (FBC/NFS)', '', '', '', '', '', '', '', '', '', '10', $mon, '468');
    // nine_td_col_row('','', '6.5. ALAT(GPT)', '', '', '', '', '', '', '', '', '', '10', $mon, '469');
    // nine_td_col_row('','', '6.6. Creatinine', '', '', '', '', '', '', '', '', '', '10', $mon, '470');
    // nine_td_col_row('','', '6.7. Blood glucose', '', '', '', '', '', '', '', '', '', '10', $mon, '471');
    // nine_td_col_row('','', '6.8. Amylase', '', '', '', '', '', '', '', '', '', '10', $mon, '472');
    // nine_td_col_row('','', '6.9. CD4', '', '', '', '', '', '', '', '', '', '10', $mon, '473');
    // nine_td_col_row('','', '6.10. Pregnancy test/ Test de grossesse', '', '', '', '', '', '', '', '', '', '10', $mon, '474');
    // nine_td_col_row('7. Other Lab tests/ Autres tests de laboratoires', '', '', '', '', '', '', '', '', '', '', '', '', '');
    // nine_td_col_row('8. Total Test Conducted in Laboratory', '', '', '', '', '', '', '', '', '', '', '', '', '');
    ?>
    </table>
    <br>
    <?php
    tbl();
    tr_head(7, 'XII. Finances (For financial year June every year)');
    six_td('', 'Description', 'Total Amount', '', '', 'Total Amount', '', '');
    six_td('1', 'Mutuelle RSSB', '', '1', 'Purchase of medicines and consumables', '', $mon, '476');
    six_td('2', 'RAMA-RSSB', '', '2', 'Capital expenses of fixed assets (infrastructure and equipment)', '', $mon, '477');
    six_td('3', 'MMI', '', '3', 'Operating recurrent expenses (salaries electricity, water bills, maintenance, etc)', '', $mon, '478');
    six_td('4', 'SORAS', '', '4', 'Digital health expenses (for E-clinics only)', '', $mon, '');
    six_td('5', 'RADIANT', '', '', '', '', $mon, '479');
    six_td('6', 'SAHAM', '', '', '', '', $mon, '480');
    six_td('7', 'UAP Rwanda', '', '', '', '', $mon, '481');
    six_td('8', 'Britam Insurance', '', '', '', '', $mon, '482');
    six_td('9', 'Prime Insurance', '', '', '', '', $mon, '483');
    six_td('10', 'Mutuelle UR', '', '', '', '', $mon, '484');
    six_td('11', 'FARG', '', '', '', '', $mon, '485');
    six_td('12', 'Co-Payment (10 %, 15 %,…)', '', '', '', '', $mon, '486');
    six_td('13', 'Out Of Pocket – OOP (100% private)', '', '', '', '', $mon, '487');
    six_td('14', 'Private Employers (BK, MAGERWA, OIM, etc)', '', '', '', '', $mon, '488');
    six_td('15', 'Medical tourism revenues', '', '', '', '', $mon, '489');
    six_td('16', 'Other revenues', '', '', '', '', $mon, '490');
    six_td('', 'Total Receipts (A)', '', '', '', '', $mon, '');
    ?>
    </table>
    <br>

    <?php
    tbl();
    tr_head(12, 'XIII. Staffing Information (Quarterly reporting form)');
    twelve_th('', '', 'Gender', 'Age Group', 'Nationality', '2', '6', '2');
    twelve_td('A', 'Category', 'Male', 'Female', '<25 Yrs', '25-34 yrs', '35-44 yrs', '45-54 yrs', '55-64 yrs', '>65 Yrs', 'Rwandan', 'Foreign', '', '');
    twelve_td('1', 'Doctors (Specialist)', '', '', '', '', '', '', '', '', '', '', $mon, '495');
    twelve_td('2', 'Doctors (Generalist)', '', '', '', '', '', '', '', '', '', '', $mon, '496');
    twelve_td('3', 'Dental Surgeons', '', '', '', '', '', '', '', '', '', '', $mon, '497');
    twelve_td('4', 'Nurses', '', '', '', '', '', '', '', '', '', '', $mon, '498');
    twelve_td('5', 'Midwives', '', '', '', '', '', '', '', '', '', '', $mon, '499');
    twelve_td('6', 'Dentist therapist', '', '', '', '', '', '', '', '', '', '', $mon, '500');
    twelve_td('7', 'Pharmacists', '', '', '', '', '', '', '', '', '', '', $mon, '501');
    twelve_td('8', 'Lab technicians', '', '', '', '', '', '', '', '', '', '', $mon, '502');
    twelve_td('9', 'Ophthalmology clinical Officers', '', '', '', '', '', '', '', '', '', '', $mon, '503');
    twelve_td('10', 'Non-Physician Anesthetists (Anesthesia Technician)', '', '', '', '', '', '', '', '', '', '', $mon, '504');
    twelve_td('11', 'Nutritionist', '', '', '', '', '', '', '', '', '', '', $mon, '505');
    twelve_td('12', 'Mental Health Nurses', '', '', '', '', '', '', '', '', '', '', $mon, '506');
    twelve_td('13', 'Medical Imagery Technologists', '', '', '', '', '', '', '', '', '', '', $mon, '507');
    twelve_td('14', 'Environmental Health officers', '', '', '', '', '', '', '', '', '', '', $mon, '508');
    twelve_td('15', 'Biomedical technician', '', '', '', '', '', '', '', '', '', '', $mon, '509');
    twelve_td('16', 'Physiotherapist', '', '', '', '', '', '', '', '', '', '', $mon, '510');
    twelve_td('17', 'Health Information System Staff (Data manager, M&E, supervisors)', '', '', '', '', '', '', '', '', '', '', $mon, '511');
    twelve_td('18', 'Social Worker', '', '', '', '', '', '', '', '', '', '', $mon, '512');
    twelve_td('19', 'Clinical Psychologist', '', '', '', '', '', '', '', '', '', '', $mon, '513');
    twelve_td('20', 'Administrative and Support Personnel', '', '', '', '', '', '', '', '', '', '', '', $mon, '514');

    ?>
    </table>
    <br>
  </div>
</body>

</html>