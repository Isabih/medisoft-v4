<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>MONTHLY HMIS REPORT</title>
  <style>
    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 20px;
    }

    td,
    th {
      padding: 3px;
      border: 1px solid #000;
    }

    body {
      margin: 0;
      padding: 0;
      background-image: url('../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }

    .container {
      background-color: white;
      width: auto;
      padding: 20px;
      margin: 20px;
    }

    h2 {
      margin-top: 5px;
      text-align: center;
    }

    th {
      background-color: #f0f0f0;
      font-weight: bold;
    }

    tr.header-row th {
      background-color: #d0d0d0;
      text-align: center;
    }
  </style>
</head>

<body>
  <div class="container">
    <h2>HMIS Monthly Reports</h2>

    <!-- Section I: Identification -->
    <table>
      <tr class="header-row">
        <th colspan="4">I. Identification / Identification</th>
      </tr>
      <tr class="header-row">
        <th colspan="4">A) Report Identification / Identification</th>
      </tr>
      <tr>
        <td width="280">1. Facility Name/Nom de la formation sanitaire</td>
        <td></td>
        <td>4. Year/ Année</td>
        <td></td>
      </tr>
      <tr>
        <td width="330">2. Catchment Area Population / Population totale de la zone de rayonnement</td>
        <td></td>
        <td>4. Month/ Mois</td>
        <td></td>
      </tr>
    </table>

    <table>
      <tr class="header-row">
        <th colspan="4">B) Report Approvals and Processing / Processus de validation et de transmission du rapport</th>
      </tr>
      <tr>
        <td width="280">1. Name of Health Center Manager/ Nom du Titulaire</td>
        <td></td>
        <td>3 Date of Data Entry in HMIS / Date d'encodage dans HMIS</td>
        <td></td>
      </tr>
      <tr>
        <td width="330">2. Signature /</td>
        <td></td>
        <td>4 Signature/ Signature</td>
        <td></td>
      </tr>
    </table>

    <!-- Section II: Outpatient Consultations -->
    <table>
      <tr class="header-row">
        <th colspan="8">II. Outpatient Consultations / Consultations Externes</th>
      </tr>
      <tr>
        <td align='center' colspan="5">
          A) Outpatient Morbidity summary table/ Tableau synthétique : Consultations externes
        </td>
        <td rowspan="5" width="45"></td>
        <td align='center'>
          B) Health insurance status of new cases/ Assurance maladies pour nouveaux cas
        </td>
        <td align='center' width="110">Total</td>
      </tr>
      <tr>
        <td align='center' rowspan="2">Outpatient visits/ Consultations Externes</td>
        <td align='center' colspan="2" width="110">&lt;5 yr</td>
        <td align='center' colspan="2">5 year and above</td>
        <td align='center' rowspan="4">
          Insured (Mutuelle or other insurance members)/ Assurés (Mutuelle ou autres assurances)
        </td>
        <td align='center' rowspan="4"></td>
      </tr>
      <tr>
        <td align='center'>M</td>
        <td align='center'>F</td>
        <td align='center'>M</td>
        <td align='center'>F</td>
      </tr>
      <tr>
        <td align='center'>New cases (NC)/ Nouveaux cas</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td align='center'>Old cases/ Anciens cas</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
    </table>

    <div style="display: flex; gap: 20px;">
      <table style="flex: 1;">
        <tr>
          <td>C) Referrals/ Transferts</td>
          <td>Total</td>
        </tr>
        <tr>
          <td>1. Referred to other levels/ Référés aux autres niveaux</td>
          <td></td>
        </tr>
        <tr>
          <td>2. Counter referrals received/ Contres référés reçues</td>
          <td></td>
        </tr>
      </table>

      <table style="flex: 1;">
        <tr>
          <td>D) Origin of outpatients/ Origine du Malade</td>
          <td>Total</td>
        </tr>
        <tr>
          <td>1. New cases from the catchment area (zone)/ Nouveau cas de la zone de rayonnement (zone)</td>
          <td></td>
        </tr>
        <tr>
          <td>2. New cases (hors zone)/ Nouveau cas (hors zone)</td>
          <td></td>
        </tr>
      </table>
    </div>

    <!-- Section E: Priority Health Problems -->
    <table>
      <tr class="header-row">
        <th rowspan="2">#</th>
        <th rowspan="2">E) New cases of priority health problems in General OPD/ Nouveaux cas de maladies (Causes majeures de Consultation)</th>
        <th rowspan="2">ICD-11</th>
        <th colspan="2">Under 5 years</th>
        <th colspan="2">>= 5 Year</th>
      </tr>
      <tr>
        <th>M</th>
        <th>F</th>
        <th>M</th>
        <th>F</th>
      </tr>
      <tr>
        <td>1</td>
        <td>Diarrheal diseases/Maladies diarrheiques</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>2</td>
        <td>Intestinal parasites/Parasitose intestinale</td>
        <td>B65-B83</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>3</td>
        <td>Snake bite/Morcure de serpent</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>4</td>
        <td>Pneumonia/Pneumonie</td>
        <td>J09-J10</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>5</td>
        <td>Bronchitis</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
<tr>
        <td>6</td>
        <td>Acute respiratorydiseases other/Maladieaigues des voies respiratoires autres</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>7</td>
        <td>Malnutrition/ Mulnitrution</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>8</td>
        <td>HIV/AIDS related opportunistic infection/ infection opportuniste du HIV</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>9</td>
        <td>Gastritis and duodenitis/Gastrete and duodenite</td>
        <td>K29.9</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>10</td>
        <td>Skin disease/ Maladie la peau</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr><tr>
        <td>11</td>
        <td>Scabies(crusted or classic scabies)</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>12</td>
        <td>Tungiasis/Jigger disease (amavunja)</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>13</td>
        <td>Abseccesses/Abces</td>
        <td>D64.9</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>14</td>
        <td>Anemia/Anemie (confirmee)</td>
        <td>D64.9</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>15</td>
        <td>viral hepatitis (B,C chronic)/Hepatite (B,C chronique)</td>
        <td>(B15-B19)</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr><tr>
        <td>16</td>
        <td>Disease of urinary tract system/maladies du systeme urinaire</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>17</td>
        <td>Bone and Joint diseases, other than fractures/maladies de os et des articulations, autres ques les traumatismes</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>18</td>
        <td>Bone and Joint fracture/ fractures osseuse et articulaire</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>19</td>
        <td>Phyisical traumes,other than frctures/traumatismes physiques, autres ques les fractures</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>20</td>
        <td>Sepsis/Septicemie</td>
        <td>IG40,1g41</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr><tr>
        <td>21</td>
        <td>Goitre/Goitre</td>
        <td>E04.9</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>22</td>
        <td>Gynecological problem/problemes gynecoligiques</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
    </table>

    <!-- Section F: Eye, Oral and Ear Diseases -->
    <table>
      <tr class="header-row">
        <th colspan="3">F) Eye, oral and ear diseases</th>
        <th colspan="6">New cases</th>
      </tr>
      <tr>
        <th></th>
        <th></th>
        <th></th>
        <th colspan="2">0-19 yrs</th>
        <th colspan="2">20-39 yrs</th>
        <th colspan="2">>= 40 Yrs</th>
      </tr>
      <tr>
        <th>a</th>
        <th>Eye diseases</th>
        <th>ICD-11</th>
        <th>M</th>
        <th>F</th>
        <th>M</th>
        <th>F</th>
        <th>M</th>
        <th>F</th>
      </tr>
      <tr>
        <td>1</td>
        <td>refrective errors/ affection oculaire erreurs de refraction</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>2</td>
        <td>Allergic conjunctivitis/conjonctivite allergique</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>3</td>
        <td>infectious conjunctivitis/infection conjonctivite</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>4</td>
        <td>eye problem other/Affection ocukaire, autres</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>5</td>
        <td>Total eye cases consulted or screened/ Total cas consultes au depisted pour probleme des yeux</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>b</td>
        <td>Disease of ear/Maladie de l'oreille</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>1</td>
        <td>Titis externe,unspecified/otitis externe, non specifiee</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>2</td>
        <td>Disorder of external ear, unspecified/troubles de l'oreille externe, non specifies </td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>3</td>
        <td>Supportive otitis media, unspecified/ otite moyenne suppuree,non specifie</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>4</td>
        <td>Hearing imparlement/ deafness/ deficiance auditive/surdite</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>5</td>
        <td>Other ear diseases (Autres maladies de l'oreille)</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>c</td>
        <td>Oral and dental problems</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>1</td>
        <td>total cases consulted for oro-buccal cavity and dental problems/ toutes cas consultespour problemede dentset gencive</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>2</td>
        <td>Dental carries/ caries dentaires</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>3</td>
        <td>Periodontal disease/ maladies periodantales</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>4</td>
        <td>Other teeth and oro-buccal cavity diseases/ Autres infectionsde dents et de la cavvite buccale </td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
    </table>

    <!-- Section III: Malaria -->
    <table>
      <tr>
        <th colspan="4" class="section-title">III. Malaria</th>
      </tr>
      <tr>
        <td></td>
        <td></td>
        <td>Under 5yrs</td>
        <td>Under 5yrs</td>
      </tr>
      <tr>
        <td>a</td>
        <td>Simple Malaria / Paludisme simple</td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>1</td>
        <td>All fever cases received/ tous les cas de fièvre reçus</td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>2</td>
        <td>Simple Malaria not in Pregnancy (exclude post-partum) / Paludisme simple hormis les femmes enceintes et apres l'accouchement</td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>3</td>
        <td>Simple Malaria in Pregnancy/ Paludisme simple sur la grossesse</td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>4</td>
        <td>Simple Malaria in post-partum (within 42 days after delivery) / Paludisme simple Durant la periode du postpartum dans les 42 jours après accouchement</td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>5</td>
        <td>Simple Malaria with Minor Digestive Symptoms (not in Pregnancy) /Paludisme simple avec troubles digestifs mineurs (exclure paludisme sur la grossesse)</td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>6</td>
        <td>Simple Malaria with Minor Digestive Symptoms in Pregnancy/Paludisme simple avec troubles digestifs mineurs sur la grossesse</td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>7</td>
        <td>Simple Malaria with Minor Digestive Symptoms in post-partum (within 42 days after delivery) /Paludisme simple avec troubles digestifs mineurs en postpartum (dans les 42 jours après accouchement)</td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>b</td>
        <td>Severe Malaria</td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>8</td>
        <td>Severe Malaria Referred to upper level / Paludisme severe référés au Niveau Superieur</td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>c</td>
        <td>Treatment</td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>1</td>
        <td>Number of Persons who received first line treatment with ACTs(Total )</td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>2</td>
        <td>Number of Persons who received first line treatment with Quinine (Total )</td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>3</td>
        <td>Number of Persons who treated with Artesunate(Total)</td>
        <td></td>
        <td></td>
      </tr>
    </table>

    <!-- Malaria Cases Summary -->
    <table>
      <tr>
        <th rowspan="2">d</th>
        <th rowspan="2" align='left'>Malaria cases Summary</th>
        <th colspan="2" style="text-align:center;">Under 5 yrs</th>
        <th colspan="2" style="text-align:center;">>=5Yrs</th>
      </tr>
      <tr>
        <th>Male</th>
        <th>Female</th>
        <th>Male</th>
        <th>Female</th>
      </tr>
      <tr>
        <td rowspan="2">1</td>
        <td rowspan="2" align='left'>Malaria cases received in OPD</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
    </table>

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
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>2</td>
        <td align='left'>Fire/burns (thermal, electrical, chemical) Incendie/brulure (thermique, électrique, chimique)</td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>3</td>
        <td align='left'>Other injuries / Autre traumatismes</td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
    </table>

    <!-- Section V: Hospitalizations -->
    <table>
      <tr>
        <th colspan="4" class="section-title">V. Hospitalizations / Hospitalisations</th>
      </tr>
    </table>

    <table>
      <tr>
        <td></td>
        <td align='left'>J) Summary by age/ Synthèse par age</td>
        <td>Under 1 years (include neonates)</td>
        <td>1 to 4 years</td>
        <td>5 Years and above</td>
      </tr>
      <tr>
        <td>1</td>
        <td align='left'>Hospitalized/ (Admissions during the month)/Hospitalisé</td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>2</td>
        <td align='left'>Deaths/ Décès</td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
    </table>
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

      <!-- General Surgery -->
      <tr>
        <td rowspan="13">1</td>
        <td rowspan="13">General surgery/<br><br>Chirurgie generale</td>
        <td align="left">1. Appendicectomy/ Appendicectomie</td>
        <td></td>
        <td rowspan="13"></td>
      </tr>
      <tr>
        <td align="left">2. Hernioraphy/ Hernioraphie</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">3. Laparotomy/Laparotomie</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">4. Thyroidectomy/ Thyroidectomie</td>
        <td></td
      </tr>
      <tr>
        <td align="left">5. Adenomectomy/Adenomectomie</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">6. Breast surgery/Operation de sein</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">7. Hydrocele repair/Réparation de l'hydrocèle</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">8. testis tortion repair/Réparation de la torsion testiculaire</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">9. hemorrhoidectomy/Ablation des hemorroides</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">10. Tissue debridement /Débridement tissulaire</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">11. Skin grafting</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">12. Hernia repair</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">13.Surgery due to ascariasis complications</td>
        <td></td>
      </tr>

      <!-- Gyneco-Obstetrical -->
        <tr>
        <td rowspan="15">2</td>
        <td rowspan="15">Gyneco -Obstetrical/ Gyneco- obstetricales</td>
        <td align="left">	1.Caesarean Section/Césarienne</td>
        <td></td>
        <td rowspan="15"></td>
      </tr>
      <tr>
        <td align="left"> 2. Dilatation and Curettage/ Dilatation et curettage</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">3. Gynecological Hysterectomy/ Hysterectomie gynecologique</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">4. Obstetrical Hysterectomy/ Hysterectomie obstetricale</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">5. Laparotomy for uterine rupture / Laparatomie pour rupture uterine</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">6. Laparotomy for ectopic pregnancy/ Laparatomie pour grossesse extra-uterine</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">7.Orthopedic surgery other/Autre chirurgie orthopédique</td>
        <td></td>
      
      </tr>
        <td align="left">8.Myomectomy/ myomectomie</td>
        <td></td>
        </tr>
<tr>
        <td align="left">9. Vesico vaginal Fistula Repair/Fistules vesico-vaginale réparées</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">10. Recto vaginal Fistula Repair/Fistules recto-vaginale réparées</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">11. Ureteric vaginal Fistula Repair /Fistules uretero-vaginale réparées</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">12. Tubal Ligation/ Ligature des trompes</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">13 Vasectomy/ Vasectomie</td>
        <td></td>
      
      </tr>
        <td align="left">14. Episiotomy/ Episiotomie</td>
        <td></td>
        </tr>
        <tr>
          <td align="left">15. Other Gyneco-Obstetrical Surgery</td>
        <td></td>
        </tr>

      <!-- Orthopedic -->
      <tr>
        <td rowspan="7">3</td>
        <td rowspan="7">Orthopedic</td>
        <td align="left">1. Amputations</td>
        <td></td>
        <td rowspan="7"></td>
      </tr>
      <tr>
        <td align="left">2. Open fracture repair by external
          fixation/Fixation externe de fracture ouverte</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">3.Clubfoot repair</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">4. Closed treatment of fracture</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">5.Joint dislocation treatment</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">6.Drainage of osteomyelitis/ septic arthritis</td>
        <td></td>
      </tr>
      <tr>
        <td align="left">7.Orthopedic surgery other/Autre chirurgie orthopédique</td>
        <td></td>
      
      </tr>

      <!-- Ophthalmologic -->
      <tr>
        <td rowspan="7">4</td>
        <td rowspan="7">Ophthalmologic</td>
        <td align="left">1. Glaucoma/Glaucome</td>
        <td></td>
        <td rowspan="7"></td>
      </tr>
      <tr>
        <td align="left">2. Trachoma/Trachome</td>
        <td></td>
        <!-- <td></td> -->
      </tr>
      <tr>
        <td align="left">3. Cataract/Cataracte</td>
        <td></td>
        <!-- <td></td> -->
      </tr>
      <tr>
        <td align="left">4. Eye Trauma/Traumatisme oculaire</td>
        <td></td>
        <!-- <td></td> -->
      </tr>
      <tr>
        <td align="left">5. Ophthalmological surgery other/Autre chirurgie oculaire</td>
        <td></td>
        <!-- <td></td> -->
      </tr>
      <tr>
        <td align="left">6. Cornea transplantation</td>
        <td></td>
        <!-- <td></td> -->
      </tr>
      <tr>
        <td align="left">7.Pterygium</td>
        <td></td>
        <!-- <td></td> -->
      </tr>

      <!-- Plastic Surgery -->
      <tr>
        <td rowspan="2">5</td>
        <td rowspan="2">Plastic surgery</td>
        <td align="left">1. Cleft palate,cleft lip/Bec de lièvre</td>
        <td></td>
        <td rowspan="2"></td>
      </tr>
      <tr>
        <td align="left">2. Other plastic surgery/Autre chirurgie plastique</td>
        <td></td>
        <!-- <td></td> -->
      </tr>

      <!-- Other Surgery Procedures -->
      <tr>
        <td rowspan="9">6</td>
        <td rowspan="9">Other Surgery procedures</td>
        <td align="left">1. Neonatal abdominal defect repair</td>
        <td rowspan="9"></td>
        <td rowspan="9"></td>
      </tr>
      <tr>

        <td align="left">2. Colostomy for imperforate anus</td>
        <!-- <td></td>
        <td></td> -->

      </tr>
      <tr>

        <td align="left">3. Cystostomy</td>
        <!-- <td></td>
        <td></td> -->

      </tr>
      <tr>
        <td align="left">4. Chest tube insertion</td>
        <!-- <td></td>
        <td></td> -->
      </tr>
      <tr>
        <td align="left">5. Tracheostomy/ Cricothyroidotomy</td>
        <!-- <td></td>
        <td></td> -->
      </tr>
      <tr>
        <td align="left">6. Incision and drainage of abscess</td>
        <!-- <td></td>
        <td></td> -->

      </tr>
      <tr>

        <td align="left">7. Suturing wound</td>
        <!-- <td></td>
        <td></td> -->

      </tr>
      <tr>
        <td align="left">8. Wound debridement</td>
        <!-- <td></td>
        <td></td> -->

      </tr>
      <tr>

        <td align="left">9. Incision and drainage of abscess</td>
        <!-- <td></td>
        <td></td> -->

      </tr>

      <!-- Surgery Total -->
      <tr>
        <td rowspan="2">7</td>
        <td rowspan="2">SURGICAL INTERVENTIONS TOTAL of which</td>
        <td align="left">1. Major surgery/Chirurgie majeure</td>
        <td></td>
        <td rowspan="2"></td>
      </tr>
      <tr>
        <td align="left">2. Minor surgery/Chirurgie mineure</td>
        <td></td>
        <!-- <td></td> -->
      </tr>
    </table>

    <!-- Section VII: Obstetrical Complications -->
    <table>
      <tr>
        <th colspan="4" class="section-title">VII. Obstetrical Complications/Complications obstetricales</th>
      </tr>
    </table>

    <table>
      <tr>
        <th>B</th>
        <th>Emergency Obstetric and Neonatal Care Interventions (Basic and Comprehensive): Les fonctions de Soins obstetricaux et neonataux d'urgence complets</th>
        <th>Number</th>
      </tr>
      <tr>
        <td>1</td>
        <td>Intravenous/Intramuscular antibiotics to manage Obstetrical Infections/ Cas ayant reçu les Antibiotiques intraveineuses/Intramusculaires pour traiter les infections puerpérales</td>
        <td></td>
      </tr>
      <tr>
        <td>2</td>
        <td>Mother received uterotonic drugs to manage PPH/ Femme ayant recu un uterotonique pour traiter l'hémorragie du post partum</td>
        <td></td>
      </tr>
      <tr>
        <td>3</td>
        <td>Manual removal of placenta/ Delivrance manuelle du placenta</td>
        <td></td>
      </tr>
      <tr>
        <td>4</td>
        <td>Post-Abortion Care (Manual vacuum aspiration)/ Soins Post-Avortement (Aspiration Manuelle ou curettage)</td>
        <td></td>
      </tr>
      <tr>
        <td>5</td>
        <td>Delivery by Vacuum extraction/ Accouchement par ventouse obstetricale</td>
        <td></td>
      </tr>
      <tr>
        <td>6</td>
        <td>Severe Pre and eclampsia cases receiving magnesium sulfate/ Cas de (pré) éclampsie qui ont reçus le sulfate de magnésium</td>
        <td></td>
      </tr>
      <tr>
        <td>7</td>
        <td>Blood transfusion for obstetrical complications /Transfusion sanguine pour complication obstétricales</td>
        <td></td>
      </tr>
      <tr>
        <td>8</td>
        <td>Women with obstetrical complications referred for emergency care to higher levels /Femmes avec complications obstetricales transferees a l'echelon supérieur</td>
        <td></td>
      </tr>
    </table>

    <table>
      <tr>
        <th>C</th>
        <th>Deliveries and Births at Health facility/Accouchements et naissances Formation sanitaire</th>
        <th>Total</th>
      </tr>
      <tr>
        <td>1</td>
        <td>Deliveries total at health facility /Accouchements, total</td>
        <td></td>
      </tr>
      <tr>
        <td>2</td>
        <td>Deliveries by Caesarean Section/Césarienne</td>
        <td></td>
      </tr>
      <tr>
        <td>3</td>
        <td>Delivery complicated by perineal tear (second-,third,-fourth degree)/Accouchement compliqués par déchirure périnéale</td>
        <td></td>
      </tr>
      <tr>
        <td>4</td>
        <td>Birth trauma to newborn/Traumatismes du nouveau- né à la naissance</td>
        <td></td>
      </tr>
      <tr>
        <td>5</td>
        <td>Cleft palate or Cleft lip/Bec de lievre ou Fente Labio-palatine</td>
        <td></td>
      </tr>
      <tr>
        <td>6</td>
        <td>Other congenital malformation/Autre malformation congénitale</td>
        <td></td>
      </tr>
      <tr>
        <td>7</td>
        <td>Deliveries under 15 years) / Accouchement, femmes âgées de moins 15 ans t</td>
        <td></td>
      </tr>
      <tr>
        <td>8</td>
        <td>Deliveries 15 – 17 years</td>
        <td></td>
      </tr>
      <tr>
        <td>9</td>
        <td>Deliveries 18 – 19 years</td>
        <td></td>
      </tr>
      <tr>
        <td>10</td>
        <td>Multiple Pregnancies (women who delivered twins, triplets, etc.)/Grossesses multiples (Jumeaux, triplets, etc.)</td>
        <td></td>
      </tr>
      <tr>
        <td>11</td>
        <td>Women consulted for risk of premature delivery between 24-34 weeks /Femmes qui ont consulté pour ménace d'accouchement premature entre24-34 semaines</td>
        <td></td>
      </tr>
      <tr>
        <td>12</td>
        <td>Women consulted for risk of premature delivery between 24-34 weeks who received Corticosteroid / Femmes qui ont consulté pour ménace d'accouchement prématuré entre24-34 qui ont recu les corticosteroides</td>
        <td></td>
      </tr>
      <tr>
        <td>13</td>
        <td>Women consulted with Preterm Premature rupture membranes (PPROM) /Les femmes qui ont consulté avec rupture premature des membranes sur grossesse non a terme</td>
        <td></td>
      </tr>
      <tr>
        <td>14</td>
        <td>Women consulted with Preterm Premature rupture membranes who received prophylactic antibiotics/Les femmes qui ont consulté avec rupture premature des membranes sur grossesse non a terme qui ont recu les antibiotiques</td>
        <td></td>
      </tr>
      <tr>
        <td>15</td>
        <td>Women who received oxytocin immediately after birth for active management of third stage of labor/ Femmes qui ont recu Oxytocin après l'accouchement pour la prise en charge active du troisieme stade du travail</td>
        <td></td>
      </tr>
      <tr>
        <td>16</td>
        <td>Maternal deaths during labor, delivery and 24 hours after delivery/ Décès maternel pendant le travail, accouchement ou pendant 24 après accouchement</td>
        <td></td>
      </tr>
      <tr>
        <td>17</td>
        <td>Births, live /Naissances vivantes</td>
        <td></td>
      </tr>
      <tr>
        <td>18</td>
        <td>Birth weight <2500 gr (alive) /Poids à la naissance <2500 grvivantes</td>
        <td></td>
      </tr>
      <tr>
        <td>19</td>
        <td>Premature newborns (alive) 22-37 weeks) /Nouveaux né vivants qui sont prématurés</td>
        <td></td>
      </tr>
      <tr>
        <td>20</td>
        <td>Birth Weight ≤2 Kg (alive newborns ) all /Poids à la naissance ≤2000 gr (Tous les nouveaux nés vivants)</td>
        <td></td>
      </tr>
      <tr>
        <td>21</td>
        <td>Still births fresh (≥28 weeks or ≥1000grams) all/ Morts nés frais (≥ 28 semaines ou ≥ 1000 Grams</td>
        <td></td>
      </tr>
      <tr>
        <td>22</td>
        <td>Still births macerated (≥28 weeks or≥1000 grams) /Morts nés macérés ( ≥28 Semaines ou ≥1000 Grams )</td>
        <td></td>
      </tr>
      <tr>
        <td>23</td>
        <td>Still births fresh (≥2500 grams) /Morts nés frais 2500 gr)</td>
        <td></td>
      </tr>
      <tr>
        <td>24</td>
        <td>Deaths at birth of live born babies (within 30 minutes)/Décès a la naissance pour les bebes nes vivants (endéans 30 minutes de la naissance)</td>
        <td></td>
      </tr>
      <tr>
        <td>25</td>
        <td>Newborns breastfed within 1 hour of delivery/ Nouveaux-nés allaité endéans la première heure après naissance</td>
        <td></td>
      </tr>
      <tr>
        <td>26</td>
        <td>Live Newborns who didn't cry/breath at birth/ Nouveau- nés vivants qui n'ont pas crié (pleuré)/respiré a la naissance</td>
        <td></td>
      </tr>
      <tr>
        <td>27</td>
        <td>Live Newborns who didn't cry/breath at birth and were resuscitated successfully (cry/breath within 5 minutes APGAR > 5 at 5 min)/ Les nouveaux nes vivants réanimés avec succès (Ceux qui n'avaient pas crié/respiré a la naissance mais qui ont pu crier/respirer endéans 5 minutes après la réanimation, APGAR > 5 a la 5 min</td>
        <td></td>
      </tr>
    </table>

    <!-- Section VIII: Postnatal Care -->
    <table>
      <tr>
        <th colspan="4" class="section-title">VIII. Postnatal care</th>
      </tr>
      <tr>
        <th></th>
        <th></th>
        <th>Mother</th>
        <th>Newborn</th>
      </tr>
      <tr>
        <td>1</td>
        <td>PNC1 visit at 24th Hour of birth / CPoN1 endéans 24 heures</td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>2</td>
        <td>Mothers screened for anemia during PNC 1 Visit Mères depistées pour anémie pendant la CPoN 1</td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>3</td>
        <td>Mothers received Iron/Folic Acid during PNC1 Visit/ Meres ayant t reçu le fer/acide folique pendant la CPoN1</td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>4</td>
        <td>PNC 2 visits at 3rd Day after birth /CPoN 2 au 3eme jour après la naissance</td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>5</td>
        <td>PNC 3 visits between 7th and 14th Day after birth /CPoN3 entre le 7eme et le 14-eme jour après la naissance</td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>6</td>
        <td>PNC 4 Visit at 6 weeks (42 days) after birth/CPoN4 a 6 semaines (42-eme jour) après la naissance</td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>7</td>
        <td>Mothers screened by MUAC for malnutrition during PNC4 Visit / Les mères depistées pour malnutrition avec MUAC pendant la CPoN 4</td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>8</td>
        <td>Mothers malnourished (MUAC < 21 cm) during PNC4 Visit/ Les mères depistées malnourries pendant la CPoN 4(MUAC < 21 cm)</td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>9</td>
        <td>Mothers screened for anemia during PNC 4 Visit/Les mères depistées pour anémie pendant la CPoN4</td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>10</td>
        <td>Mother with anemia (Hb<9.5 Gr/Dl) detected during PNC Visits (PNC1 and PNC4) /Les mères detectées anemiques durant les CPoN 1 et CPoN4 )</td>
        <td></td>
        <td></td>
      </tr>
    </table>

    <!-- Section IX: Vaccination -->
    <table><b>
        <tr>
          <th colspan="4" class="section-title">IX. Vaccination</th>
        </tr>
        <tr>
          <th></th>
          <th>Vaccine Antigen/Item distributed</th>
          <th>0 -11 Months</th>
          <th><u> > </u>1 Year</th>
        </tr>
        <tr>
          <td>1</td>
          <td>BCG</td>
          <td></td>
          <td></td>
        </tr>
        <tr>
          <td>2</td>
          <td>Polio-Zero (P0)</td>
          <td></td>
          <td></td>
        </tr>
        <tr>
          <td>3</td>
          <td>Polio-1 (OPV1)</td>
          <td></td>
          <td></td>
        </tr>
        <tr>
          <td>4</td>
          <td>Polio-2 (OPV2)</td>
          <td></td>
          <td></td>
        </tr>
        <tr>
          <td>5</td>
          <td>Polio-3 (OPV3)</td>
          <td></td>
          <td></td>
        </tr>
        <tr>
          <td>6</td>
          <td>IPV</td>
          <td></td>
          <td></td>
        </tr>
        <tr>
          <td>7</td>
          <td>DTP-HepB-Hib1</td>
          <td></td>
          <td></td>
        </tr>
        <tr>
          <td>8</td>
          <td>DTP-HepB-Hib2</td>
          <td></td>
          <td></td>
        </tr>
        <tr>
          <td>9</td>
          <td>DTP-HepB-Hib3</td>
          <td></td>
          <td></td>
        </tr>
        <tr>
          <td>10</td>
          <td>PNEUMOCOCUS 1</td>
          <td></td>
          <td></td>
        </tr>
        <tr>
          <td>11</td>
          <td>PNEUMOCOCUS 2</td>
          <td></td>
          <td></td>
        </tr>
        <tr>
          <td>12</td>
          <td>PNEUMOCOCUS 3</td>
          <td></td>
          <td></td>
        </tr>
        <tr>
          <td>13</td>
          <td>ROTAVIRUS 1</td>
          <td></td>
          <td></td>
        </tr>
        <tr>
          <td>14</td>
          <td>ROTAVIRUS 2</td>
          <td></td>
          <td></td>
        </tr>
        <tr>
          <td>15</td>
          <td>Measles & Rubella 1 (MR1)</td>
          <td></td>
          <td></td>
        </tr>
        <tr>
          <td colspan="3">Vaccines for other age groups</td>
        </tr>
        <tr>
          <td>16</td>
          <td>Measles-Rubella 2 (MR2)</td>
          <td></td>
          <td></td>
        </tr>
        <tr>
          <td>17</td>
          <td>Measles-Rubella 2 (MR2)</td>
          <td></td>
          <td></td>
        </tr>
        <tr>
          <td>18</td>
          <td>Measles-Rubella 2 (MR2)</td>
          <td></td>
          <td></td>
        </tr>
      </b>
    </table>
    <!-- family planning -->
    <table>
      <tr>
        <th colspan="7" class="section-title">X. Family Planning / Planification Familiale</th>
      </tr>
      <tr>
        <th>A.</th>
        <th>Methods</th>
        <th>
          New acceptors in program/ Nouveaux (elles) Acceptant (es)dans le programme</th>
        <th>PPFP uptake(before dischage)/PF en postpartum avan la sortie de maternite </th>
        <th>New Users of FP methods/Nouveaux (elles) utilisateurs (trices) de la methods de FP</th>
        <th>Stopped FP Method/ Arret de la methode PF</th>
        <th>Active users at end of the month/Utilisateur/trice a la fin du mois</th>
      </tr>
      <tr>
        <td>1</td>
        <td>Oral contraceptives,progestative/contraceptifs oraux, progestatif</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>2</td>
        <td>Oral contraceptives,combined/contraceptifs oraux,combine</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>3</td>
        <td>injectables(depo-provera)/injectables(depo-provera)</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>4</td>
        <td>injectbles_DMPA-SC/injectables_DMPA-SC</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>5</td>
        <td>injectables(norristerant)</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>6</td>
        <td>implants/implanon NXT</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>7</td>
        <td>implants/Jadelle</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>8</td>
        <td>IUD_Copper/DIU</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>9</td>
        <td>IUD_Hormonal</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>10</td>
        <td>Male condoms/ preservatifs masculins/td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>11</td>
        <td>Female condoms/ preservatifs feminins/td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>12</td>
        <td>Cycle beads/ MJF (Collier)</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>13</td>
        <td>Lactational amenorrhea (LAM)/ MAMA</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>14</td>
        <td>Auto-observation</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td colspan="3"></td>
      </tr>
      <tr>
        <td>B</td>
        <td>Summary by age</td>
        <td>15 - 19 yrs</td>
        <td>20 - 24 yrs</td>
        <td>25 yrs and above</td>
      </tr>
      <tr>
        <td></td>
        <td>New acceptors in the program by age group (All methods)/ Nouveaux (elles) acceptant (es) dans le programme</td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
    </table>
    <!-- Laboratory Services -->
    <table>
      <tr>
        <th colspan="10" class="section-title">XI. Laboratory /Laboratoire</th>
      </tr>

      <th></th>
      <th></th>
      <th>total</th>
      <th></th>
      <th></th>
      <th></th>
      <th></th>
      <th></th>
      <th></th>
      <th></th>
      </tr>
      <tr>
        <th>A.</th>
        <th>Examens</th>
        <th>Negatives</th>
        <th>
          <5yrs< /th>
        <th>
          <5yrs< /th>
        <th>5yrs +</th>
        <th>total</th>
        <th></th>
        <th></th>
        <th></th>
      </tr>
      <tr>
        <td>1</td>
        <td>Blood Smears Plasmodium</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>

      <td>2</td>
      <td>Rapid Diagnostic Tests for Malaria/ test rapide du paludisme</td>
      <td></td>
      <td></td>
      <td></td>
      <td></td>
      <td></td>
      <td></td>
      <td></td>
      <td></td>
      </tr>

      <td>3</td>
      <td>Stools Samples TOTAL/.Examens de selles (nombre d'echantillons analyses)</td>
      <td></td>
      <td></td>
      <td></td>
      <td></td>
      <td></td>
      <td></td>
      <td></td>
      <td></td>
      </tr>
      <tr>
        <td rowspan="5" colspan="1"></td>
        <td rowspan="5">Of Which</td>
        <td>Positif/ Age group</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>0 - 4 yrs</td>
        <td>5 - 15 yrs</td>
        <td>5 - 15 yrs</td>
        <td>5 - 15 yrs</td>
        <td>16 + yrs</td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td></td>
        <td> </td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>4</td>
        <td>urine</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td rowspan="3"></td>
        <td rowspan="3"></td>
        <td>4.1 Sugar/ Sucre</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>4.2 Albumine</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>4.3 Pregnancy test/ Test de grossesse</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>5</td>
        <td colspan="9"></td>
      </tr>
      <tr>
        <td rowspan="3"></td>
        <td rowspan="3"></td>
        <td>5.1.a Fresh/Frais</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>5.1.b Gram/Gram</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>5.1.c of which diplococcus gram (-)/don't diplococcus gram </td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td rowspan="3"></td>
        <td rowspan="3"></td>
        <td>5.2.a Fresh/Frais</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>5.2.b Gram/Gram</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>5.2.c of which diplococcus gram (-)/don't diplococcus gram </td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>

      </tr>
      <tr>
        <td rowspan="3"></td>
        <td rowspan="3"></td>
        <td>5.3.a Fresh/Frais</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>5.3.b Gram/Gram</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>

      </tr>
      <tr>
        <td>5.3. c of which diplococcus gram (-)/don't diplococcus gram</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>

      </tr>
      <tr>
        <td>6</td>
        <td>blood/sang</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td rowspan="10"></td>
        <td rowspan="10"></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>7</td>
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
      <tr>
        <td>8</td>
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
    </table>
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
        <td></td>
        <td>1</td>
        <td>purchase of medecines and consomables</td>
        <td></td>
      </tr>
      <tr>
        <td>2</td>
        <td>RAMA-RSSB</td>
        <td></td>
        <td>2</td>
        <td>Capital expenses of fixed assets (infrastructure and equipment)</td>
        <td></td>
      </tr>
      <tr>
        <td>3</td>
        <td>MMI</td>
        <td></td>
        <td>3</td>
        <td>Operating recurrent expenses (salaries electricity,water bills,maintenance,etc)</td>
        <td></td>
      </tr>
      <tr>
        <td>4</td>
        <td>SOLAS</td>
        <td></td>
        <td>4</td>
        <td>Digital health expenses (expenses)</td>
        <td></td>
      </tr>
      <tr>
        <td>5</td>
        <td>RADIANT</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>6</td>
        <td>SAHAM</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>7</td>
        <td>UAP Rwanda</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>8</td>
        <td>Britam Insurance</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>9</td>
        <td>Prime Insurance</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>10</td>
        <td>Mituelle UR</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>11</td>
        <td>FARG</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>12</td>
        <td>Co-payment (10%,15%,....)</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td>13</td>
        <td>Out Of Pocket - OOP (100% private)</td>
        <td></td>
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
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td></td>
        <td>Total Receipts (A)</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
    </table>
    <!-- staffing information -->
    <table>
      <tr>
        <th colspan="12" class="section-title">XIII. Staffing Information (Quarterly reporting form)</th>
      </tr>
      <tr>
        <th></th>
        <th></th>
        <th colspan="2">Gender</th>
        <th colspan="6">Age Group</th>
        <th colspan="2">Nationality</th>
      </tr>
      <tr>
        <th>A.</th>
        <th>Category</th>
        <th>Male</th>
        <th>Female</th>
        <th>
          <25 yrs </th>
        <th>25-34 yrs</th>
        <th>35-44 yrs</th>
        <th>45-54 yrs</th>
        <th>55-64 yrs</th>
        <th>>65 yrs</th>
        <th>Rwandan</th>
        <th>Foreign</th>
      </tr>
      <tr>
        <td>1</td>
        <td>Doctors (Specialist)</td>
        <td></td>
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
      <tr>
        <td>2</td>
        <td>Doctors (Generalist)</td>
        <td></td>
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
      </tr>
      <tr>
        <td>3</td>
        <td>Dental sergeons</td>
        <td></td>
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
      <tr>
        <td>4</td>
        <td>Nurses</td>
        <td></td>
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
      <tr>
        <td>5</td>
        <td>midwives</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>

      <tr>
        <td>6</td>
        <td>dentist therapist</td>
        <td></td>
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
      <tr>
        <td>7</td>
        <td>Pharmacists</td>
        <td></td>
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
      <tr>
        <td>8</td>
        <td>lab technicians</td>
        <td></td>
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
      <tr>
        <td>9</td>
        <td>opththalmology clinical offficers</td>
        <td></td>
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
      <tr>
        <td>10</td>
        <td>non-physician anesthetists (anesthisia technicians)</td>
        <td></td>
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
      <tr>
        <td>11</td>
        <td>nutrutiionist</td>
        <td></td>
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
      <tr>
        <td>12</td>
        <td>Mental health nurses</td>
        <td></td>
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
      <td>13</td>
      <td>Medical imaginery technologiests</td>
      <td></td>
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
      <td>14</td>
      <td>Environmental Health Officers</td>
      <td></td>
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
      <tr>
        <td>15</td>
        <td>Biomedical technician</td>
        <td></td>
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
      <tr>
        <td>16</td>
        <td>Physiotherapist</td>
        <td></td>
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
      <tr>
        <td>17</td>
        <td>Health Information System Staff (Data manager, M&E, supervisor)</td>
        <td></td>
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
      <tr>
        <td>18</td>
        <td>Social Worker</td>
        <td></td>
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
      <tr>
        <td>19</td>
        <td>clinic Psychologist</td>
        <td></td>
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
      <tr>
        <td>20</td>
        <td>Administrative and support personnel</td>
        <td></td>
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
    </table>
  </div>
</body>

</html>