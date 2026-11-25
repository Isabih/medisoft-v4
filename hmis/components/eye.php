<?php
/* Section F: eye, ear and oral diseases. 25 Nov 2026: filled like "HMIS indicators by diagnosis"
   (each row = the diagnoses mapped to its indicator, see _hmis_counts.php); the two total rows add up their rows. */
require_once __DIR__ . '/_hmis_counts.php';
$hmisEyeRows = ['Refractive errors', 'Allergic Conjunctivitis', 'Infectious Conjunctivitis', 'Eye problem other'];
$hmisOralRows = ['Dental caries', 'Periodontal disease', 'Other Teeth and oro-buccal cavity diseases'];
?>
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
      <td><?= hmis_n('Refractive errors', 'a0_19_m') ?></td>
      <td><?= hmis_n('Refractive errors', 'a0_19_f') ?></td>
      <td><?= hmis_n('Refractive errors', 'a20_39_m') ?></td>
      <td><?= hmis_n('Refractive errors', 'a20_39_f') ?></td>
      <td><?= hmis_n('Refractive errors', 'a40_m') ?></td>
      <td><?= hmis_n('Refractive errors', 'a40_f') ?></td>
    </tr>
    <tr>
      <td>2</td>
      <td>Allergic conjunctivitis/conjonctivite allergique</td>
      <td></td>
      <td><?= hmis_n('Allergic Conjunctivitis', 'a0_19_m') ?></td>
      <td><?= hmis_n('Allergic Conjunctivitis', 'a0_19_f') ?></td>
      <td><?= hmis_n('Allergic Conjunctivitis', 'a20_39_m') ?></td>
      <td><?= hmis_n('Allergic Conjunctivitis', 'a20_39_f') ?></td>
      <td><?= hmis_n('Allergic Conjunctivitis', 'a40_m') ?></td>
      <td><?= hmis_n('Allergic Conjunctivitis', 'a40_f') ?></td>
    </tr>
    <tr>
      <td>3</td>
      <td>infectious conjunctivitis/infection conjonctivite</td>
      <td></td>
      <td><?= hmis_n('Infectious Conjunctivitis', 'a0_19_m') ?></td>
      <td><?= hmis_n('Infectious Conjunctivitis', 'a0_19_f') ?></td>
      <td><?= hmis_n('Infectious Conjunctivitis', 'a20_39_m') ?></td>
      <td><?= hmis_n('Infectious Conjunctivitis', 'a20_39_f') ?></td>
      <td><?= hmis_n('Infectious Conjunctivitis', 'a40_m') ?></td>
      <td><?= hmis_n('Infectious Conjunctivitis', 'a40_f') ?></td>
    </tr>
    <tr>
      <td>4</td>
      <td>eye problem other/Affection ocukaire, autres</td>
      <td></td>
      <td><?= hmis_n('Eye problem other', 'a0_19_m') ?></td>
      <td><?= hmis_n('Eye problem other', 'a0_19_f') ?></td>
      <td><?= hmis_n('Eye problem other', 'a20_39_m') ?></td>
      <td><?= hmis_n('Eye problem other', 'a20_39_f') ?></td>
      <td><?= hmis_n('Eye problem other', 'a40_m') ?></td>
      <td><?= hmis_n('Eye problem other', 'a40_f') ?></td>
    </tr>
    <tr>
      <td>5</td>
      <td>Total eye cases consulted or screened/ Total cas consultes au depisted pour probleme des yeux</td>
      <td></td>
      <td><?= hmis_sum($hmisEyeRows, 'a0_19_m') ?></td>
      <td><?= hmis_sum($hmisEyeRows, 'a0_19_f') ?></td>
      <td><?= hmis_sum($hmisEyeRows, 'a20_39_m') ?></td>
      <td><?= hmis_sum($hmisEyeRows, 'a20_39_f') ?></td>
      <td><?= hmis_sum($hmisEyeRows, 'a40_m') ?></td>
      <td><?= hmis_sum($hmisEyeRows, 'a40_f') ?></td>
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
      <td><?= hmis_n('Otitis externa, unspecified', 'a0_19_m') ?></td>
      <td><?= hmis_n('Otitis externa, unspecified', 'a0_19_f') ?></td>
      <td><?= hmis_n('Otitis externa, unspecified', 'a20_39_m') ?></td>
      <td><?= hmis_n('Otitis externa, unspecified', 'a20_39_f') ?></td>
      <td><?= hmis_n('Otitis externa, unspecified', 'a40_m') ?></td>
      <td><?= hmis_n('Otitis externa, unspecified', 'a40_f') ?></td>
    </tr>
    <tr>
      <td>2</td>
      <td>Disorder of external ear, unspecified/troubles de l'oreille externe, non specifies </td>
      <td></td>
      <td><?= hmis_n('Disorders of external ear, unspecified', 'a0_19_m') ?></td>
      <td><?= hmis_n('Disorders of external ear, unspecified', 'a0_19_f') ?></td>
      <td><?= hmis_n('Disorders of external ear, unspecified', 'a20_39_m') ?></td>
      <td><?= hmis_n('Disorders of external ear, unspecified', 'a20_39_f') ?></td>
      <td><?= hmis_n('Disorders of external ear, unspecified', 'a40_m') ?></td>
      <td><?= hmis_n('Disorders of external ear, unspecified', 'a40_f') ?></td>
    </tr>
    <tr>
      <td>3</td>
      <td>Supportive otitis media, unspecified/ otite moyenne suppuree,non specifie</td>
      <td></td>
      <td><?= hmis_n('Suppurative otitis media, unspecified', 'a0_19_m') ?></td>
      <td><?= hmis_n('Suppurative otitis media, unspecified', 'a0_19_f') ?></td>
      <td><?= hmis_n('Suppurative otitis media, unspecified', 'a20_39_m') ?></td>
      <td><?= hmis_n('Suppurative otitis media, unspecified', 'a20_39_f') ?></td>
      <td><?= hmis_n('Suppurative otitis media, unspecified', 'a40_m') ?></td>
      <td><?= hmis_n('Suppurative otitis media, unspecified', 'a40_f') ?></td>
    </tr>
    <tr>
      <td>4</td>
      <td>Hearing imparlement/ deafness/ deficiance auditive/surdite</td>
      <td></td>
      <td><?= hmis_n('Hearing impairment/ deafness', 'a0_19_m') ?></td>
      <td><?= hmis_n('Hearing impairment/ deafness', 'a0_19_f') ?></td>
      <td><?= hmis_n('Hearing impairment/ deafness', 'a20_39_m') ?></td>
      <td><?= hmis_n('Hearing impairment/ deafness', 'a20_39_f') ?></td>
      <td><?= hmis_n('Hearing impairment/ deafness', 'a40_m') ?></td>
      <td><?= hmis_n('Hearing impairment/ deafness', 'a40_f') ?></td>
    </tr>
    <tr>
      <td>5</td>
      <td>Other ear diseases (Autres maladies de l'oreille)</td>
      <td></td>
      <td><?= hmis_n('Other ear diseases', 'a0_19_m') ?></td>
      <td><?= hmis_n('Other ear diseases', 'a0_19_f') ?></td>
      <td><?= hmis_n('Other ear diseases', 'a20_39_m') ?></td>
      <td><?= hmis_n('Other ear diseases', 'a20_39_f') ?></td>
      <td><?= hmis_n('Other ear diseases', 'a40_m') ?></td>
      <td><?= hmis_n('Other ear diseases', 'a40_f') ?></td>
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
      <td><?= hmis_sum($hmisOralRows, 'a0_19_m') ?></td>
      <td><?= hmis_sum($hmisOralRows, 'a0_19_f') ?></td>
      <td><?= hmis_sum($hmisOralRows, 'a20_39_m') ?></td>
      <td><?= hmis_sum($hmisOralRows, 'a20_39_f') ?></td>
      <td><?= hmis_sum($hmisOralRows, 'a40_m') ?></td>
      <td><?= hmis_sum($hmisOralRows, 'a40_f') ?></td>
    </tr>
    <tr>
      <td>2</td>
      <td>Dental carries/ caries dentaires</td>
      <td></td>
      <td><?= hmis_n('Dental caries', 'a0_19_m') ?></td>
      <td><?= hmis_n('Dental caries', 'a0_19_f') ?></td>
      <td><?= hmis_n('Dental caries', 'a20_39_m') ?></td>
      <td><?= hmis_n('Dental caries', 'a20_39_f') ?></td>
      <td><?= hmis_n('Dental caries', 'a40_m') ?></td>
      <td><?= hmis_n('Dental caries', 'a40_f') ?></td>
    </tr>
    <tr>
      <td>3</td>
      <td>Periodontal disease/ maladies periodantales</td>
      <td></td>
      <td><?= hmis_n('Periodontal disease', 'a0_19_m') ?></td>
      <td><?= hmis_n('Periodontal disease', 'a0_19_f') ?></td>
      <td><?= hmis_n('Periodontal disease', 'a20_39_m') ?></td>
      <td><?= hmis_n('Periodontal disease', 'a20_39_f') ?></td>
      <td><?= hmis_n('Periodontal disease', 'a40_m') ?></td>
      <td><?= hmis_n('Periodontal disease', 'a40_f') ?></td>
    </tr>
    <tr>
      <td>4</td>
      <td>Other teeth and oro-buccal cavity diseases/ Autres infectionsde dents et de la cavvite buccale </td>
      <td></td>
      <td><?= hmis_n('Other Teeth and oro-buccal cavity diseases', 'a0_19_m') ?></td>
      <td><?= hmis_n('Other Teeth and oro-buccal cavity diseases', 'a0_19_f') ?></td>
      <td><?= hmis_n('Other Teeth and oro-buccal cavity diseases', 'a20_39_m') ?></td>
      <td><?= hmis_n('Other Teeth and oro-buccal cavity diseases', 'a20_39_f') ?></td>
      <td><?= hmis_n('Other Teeth and oro-buccal cavity diseases', 'a40_m') ?></td>
      <td><?= hmis_n('Other Teeth and oro-buccal cavity diseases', 'a40_f') ?></td>
    </tr>
  </table>