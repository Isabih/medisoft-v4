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
	include '../link.php';
	include 'sections/hc.php';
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
		tr_head(5, 'II. Outpatient Consultations / Consultations Externes');
		?>
		<tr>
			<td align='left' valign='middle' colspan="">
				A) Outpatient Morbidity summary table/ Tableau synthétique : Consultations externes
			</td>
			<td rowspan="" width="45"></td>
		</tr>
		<tr>
			<td align='center' valign='middle' rowspan="2">Outpatient visits/ Consultations Externes</td>
			<td align='center' valign='middle' colspan="2" width="110">
				< 5 yrs</td>
			<td align='center' valign='middle' colspan="2">5 year and above</td>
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
		<?php
		tbl();
		four_td('B) Referrals / Transferts','Total','C) Origin of outpatients / D) Origine des Patients Ambulatoires (OPD)','Total','','','');
		four_td('1.Referred to Hospital / Référés à l’hôpital','','1. New cases from the catchment area (zone) / Nouveaux cas de la zone de Rayonnement (zone)','','','','');
		four_td('2. Counter referrals received / Contres référés reçues','','2. New cases from out of the catchment area(Hors zone)/ Nouveaux cas (hors zone)','','','','');
		?>
		
		</table>
		
		<br>

		<?php
		tbl();
		thirteen_td_title('D) Heath Insurance Status / Assurance maladies');
		thirteen_td('', 'CBHI', 'RAMA', 'MMI', 'UR', 'RADIANT', 'OLD MUTUAL', 'SANLAM','BRITAM','EDEN CARE','OTHER INSURANCE','NON INSURED','','');
		thirteen_td('OPD cases (New and Old)', '', '', '', '', '', '','','','','','','','');
		thirteen_td('Hospitalization case', '', '', '', '', '', '','','','','','','','');
		thirteen_td('Total amount of co-Payment', '', '', '', '', '', '','','','','','','','');
		thirteen_td('Total amount of bills submitted during the reporting month', '', '', '', '', '', '','','','','','','','');
		thirteen_td('Total Amount of bills paid at end of the month', '', '', '', '', '', '','','','','','','','');
		thirteen_td('Social case (number of cases)', '', '', '', '', '', '','','','','','','','');
		thirteen_td('Amount Billed for Social Cases', '', '', '', '', '', '','','','','','','','');
		?>
		</table>
		<br>
		<?php
		tbl();
		five_td('E) New cases of priority health problems in OPD (not including <5 years) / Nouveaux cas de maladies (Consultation pour enfants <5 ans voir PECIME)','5 Year and Above','','','','','','');
		five_td('#','Diagnosis / Diagnostique','ICD-11','M','F','','','');
		five_td('1','Diarrhea diseases/Maladies diarrhéiques','','','','','','');
		five_td('2','Intestinal parasites/Parasitose intestinale','','','','','','');
		five_td('3','Snake bite /Morsure de serpent','','','','','','');
		five_td('4','Pneumonia /Pneumonie','','','','','','');
		five_td('5','Bronchitis','','','','','','');
		five_td('6','Acute Respiratory diseases other/Maladies aigues des voies respiratoires autres','','','','','','');
		five_td('7','Acute Malnutrition/Malnutrition Aigue','','','','','','');
		five_td('8','HIV/AIDS related opportunistic Infection/Infection opportuniste du VIH','','','','','','');
		five_td('9','Gastritis and duodenitis/ Gastrite et Duodénite','','','','','','');
		five_td('10','Scabies (Crusted or classic scabies)','','','','','','');
		five_td('11','Tungiasis/ Jigger Disease (amavunja)','','','','','','');
		five_td('12','Skin Diseases/Maladies de la peau','','','','','','');
		five_td('13','Abscesses / Abcès','','','','','','');
		five_td('14','Anemia/Anémie (confirmée)','','','','','','');
		five_td('15','Viral hepatitis B, C Chronic/ Hépatite B,C Chronique','','','','','','');
		five_td('16','Diseases of Urinary tract system/ Maladies du système urinaire','','','','','','');
		five_td('17','Bone and Joint Diseases, other than fractures /Maladies des os et des articulations, autres que les traumatismes','','','','','','');
		five_td('18','Bone and Joint Fractures/ Fracture osseuse et articulaire','','','','','','');
		five_td('19','Physical traumas, other than fractures/ Traumatismes Physiques, Autres que les Fractures','','','','','','');
		five_td('20','Sepsis/Septicémie','','','','','','');
		five_td('21','Goitre/Goitre','','','','','','');
		five_td('22','Gynecological problems/Problèmes gynécologiques','','','','','','');
		?>
		
		</table>
		<br>
		
		<?php
		tbl();
		nine_td('F) Eye, oral and ear diseases','New cases','','','','','','','','');
		nine_td('','','','','','0-19 yrs','20-39 yrs','>= 40 Yrs','','');
		nine_td('a) Eye diseases','ICD-11','M','F','M','F','M','F','','');
		nine_td('1 Refractive errors / Affection oculaire erreurs de réfraction','','','','','','','','','');
		nine_td('2 Allergic Conjunctivitis/ Conjonctivite Allergique','','','','','','','','','');
		nine_td('3 Infectious Conjunctivitis/ Infection conjonctivale','','','','','','','','','');
		nine_td('4 Eye problem other/Affection oculaire, autres','','','','','','','','','');
		nine_td('b) Diseases of the ear/ Maladies de l’oreille','','','','','','','','','');
		nine_td('1 Otitis externa, unspecified/ Otite externe, non specifiée','','','','','','','','','');
		nine_td('2 Disorders of external ear, unspecified/ Troubles de loreille externe, non spécifiés','','','','','','','','','');
		nine_td('3 Suppurative otitis media, unspecified/ Otite moyenne suppurée, non spécifié','','','','','','','','','');
		nine_td('4 Hearing impairment/ deafness/ Déficience auditive/surdité','','','','','','','','','');
		nine_td('5 Other ear diseases ( Autres maladies del’Oreille)','','','','','','','','','');
		nine_td('c ) Oral and dental problems)','','','','','','','','','');
		nine_td('1 Dental caries / Caries dentaires','','','','','','','','','');
		nine_td('2 Periodontal disease / Maladies périodontales','','','','','','','','','');
		nine_td('3 Other Teeth and oro-buccal cavity diseases /Autres Infections des dents et de la cavité buccale','','','','','','','','','');
		
		?>
		
		</table>
		<br>
		
		<?php
		tbl();
		tr_head(5, 'III. Integrated Management of Childhood Illnesses for children under 5');

		four2_td('','<7 days','7 days - <2 months','≥2-59 months','','','');
		four2_td('5','Diarrhea with some dehydration/ Desydratation moderee','','','','','');
		four2_td('6','Very severe Febrile disease / Maladie fébrile très grave','','','','','');
		four2_td('7','Severe anemia / Anémie sévère','','','','','');
		four2_td('8','Acute malnutrition/Malnutrition aigue','','','','','');
		four2_td('9','Skin Infections (all forms) / Infection Cutanées (toutes les formes)','','','','','');
		four2_td('10','Intestinal Parasites','','','','','');
		four2_td('11','Eye problems/ Problème des yeux','','','','','');
		four2_td('12','Urinary tract infection','','','','','');
		four2_td('13','Tonsillitis(angine)','','','','','');
		four2_td('I','I Treatment/traitement','','','','','');
		four2_td('1','U5s treated who received amoxicillin or erythromycin for Pneumonia/ traite avec amoxicilline or or erythromycin','','','','','');
		four2_td('2','U5s treated who received ORS and Zinc for Diarrhea/ traite avec ORS et Zinc','','','','','');
		four2_td('3','Children given pre -referral treatment / traitement pre transfert','','','','','');
		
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
    xi_labo_stool('','','', '', '', '', '', '', '', $mon, '420');
		?>
	</div>
</body>

</html>