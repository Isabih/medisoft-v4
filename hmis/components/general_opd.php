<?php

/**
 * Section E: Priority Health Problems in General OPD
 * Populated from the HMIS indicator mapping (see _hmis_counts.php)
 */

// 25 Nov 2026: counted like "HMIS indicators by diagnosis" - each row adds up every diagnosis mapped to its
// indicator (app/models/hmis/HmisIndicatorModel.php), e.g. Diarrheal diseases = diarrhea + functional diarrhea +
// dysentery. Before, each row counted one diagnosis only.
require_once __DIR__ . '/_hmis_counts.php';
?>

<!-- Section E: Priority Health Problems -->
<table>
    <tr class="header-row">
        <th rowspan="2">#</th>
        <th rowspan="2">
            E) New cases of priority health problems in General OPD /
            Nouveaux cas de maladies (Causes majeures de Consultation)
        </th>
        <th rowspan="2">ICD-11</th>
        <th colspan="2">Under 5 years</th>
        <th colspan="2">&gt;= 5 Year</th>
    </tr>
    <tr>
        <th>M</th>
        <th>F</th>
        <th>M</th>
        <th>F</th>
    </tr>

    <!-- 1. Diarrheal diseases (101) -->
    <tr>
        <td>1</td>
        <td>Diarrheal diseases / Maladies diarrhéiques</td>
        <td></td>
        <td><?php echo hmis_n('Diarrhea diseases', 'u5_m'); ?></td>
        <td><?php echo hmis_n('Diarrhea diseases', 'u5_f'); ?></td>
        <td><?php echo hmis_n('Diarrhea diseases', 'o5_m'); ?></td>
        <td><?php echo hmis_n('Diarrhea diseases', 'o5_f'); ?></td>
    </tr>

    <!-- 2. Intestinal parasites (218) -->
    <tr>
        <td>2</td>
        <td>Intestinal parasites / Parasitose intestinale</td>
        <td>B65-B83</td>
        <td><?php echo hmis_n('Intestinal parasites', 'u5_m'); ?></td>
        <td><?php echo hmis_n('Intestinal parasites', 'u5_f'); ?></td>
        <td><?php echo hmis_n('Intestinal parasites', 'o5_m'); ?></td>
        <td><?php echo hmis_n('Intestinal parasites', 'o5_f'); ?></td>
    </tr>

    <!-- 3. Snake bite (348) -->
    <tr>
        <td>3</td>
        <td>Snake bite / Morcure de serpent</td>
        <td></td>
        <td><?php echo hmis_n('Snake bite', 'u5_m'); ?></td>
        <td><?php echo hmis_n('Snake bite', 'u5_f'); ?></td>
        <td><?php echo hmis_n('Snake bite', 'o5_m'); ?></td>
        <td><?php echo hmis_n('Snake bite', 'o5_f'); ?></td>
    </tr>

    <!-- 4. Pneumonia (394) -->
    <tr>
        <td>4</td>
        <td>Pneumonia / Pneumonie</td>
        <td>J09-J10</td>
        <td><?php echo hmis_n('Pneumonia', 'u5_m'); ?></td>
        <td><?php echo hmis_n('Pneumonia', 'u5_f'); ?></td>
        <td><?php echo hmis_n('Pneumonia', 'o5_m'); ?></td>
        <td><?php echo hmis_n('Pneumonia', 'o5_f'); ?></td>
    </tr>

    <!-- 5. Bronchitis (54) -->
    <tr>
        <td>5</td>
        <td>Bronchitis</td>
        <td></td>
        <td><?php echo hmis_n('Bronchitis', 'u5_m'); ?></td>
        <td><?php echo hmis_n('Bronchitis', 'u5_f'); ?></td>
        <td><?php echo hmis_n('Bronchitis', 'o5_m'); ?></td>
        <td><?php echo hmis_n('Bronchitis', 'o5_f'); ?></td>
    </tr>

    <!-- 6. Acute respiratory diseases other (12) -->
    <tr>
        <td>6</td>
        <td>Acute respiratory diseases other / Maladies aigües des voies respiratoires autres</td>
        <td></td>
        <td><?php echo hmis_n('Acute Respiratory diseases other', 'u5_m'); ?></td>
        <td><?php echo hmis_n('Acute Respiratory diseases other', 'u5_f'); ?></td>
        <td><?php echo hmis_n('Acute Respiratory diseases other', 'o5_m'); ?></td>
        <td><?php echo hmis_n('Acute Respiratory diseases other', 'o5_f'); ?></td>
    </tr>

    <!-- 7. Malnutrition (10) -->
    <tr>
        <td>7</td>
        <td>Malnutrition / Malnutrition</td>
        <td></td>
        <td><?php echo hmis_n('Malnutrition', 'u5_m'); ?></td>
        <td><?php echo hmis_n('Malnutrition', 'u5_f'); ?></td>
        <td><?php echo hmis_n('Malnutrition', 'o5_m'); ?></td>
        <td><?php echo hmis_n('Malnutrition', 'o5_f'); ?></td>
    </tr>

    <!-- 8. HIV/AIDS OI (202) -->
    <tr>
        <td>8</td>
        <td>HIV/AIDS related opportunistic infection / Infection opportuniste du VIH</td>
        <td></td>
        <td><?php echo hmis_n('HIV/AIDS related opportunistic Infection', 'u5_m'); ?></td>
        <td><?php echo hmis_n('HIV/AIDS related opportunistic Infection', 'u5_f'); ?></td>
        <td><?php echo hmis_n('HIV/AIDS related opportunistic Infection', 'o5_m'); ?></td>
        <td><?php echo hmis_n('HIV/AIDS related opportunistic Infection', 'o5_f'); ?></td>
    </tr>

    <!-- 9. Gastritis and duodenitis (178) -->
    <tr>
        <td>9</td>
        <td>Gastritis and duodenitis / Gastrite et duodénite</td>
        <td>K29.9</td>
        <td><?php echo hmis_n('Gastritis and duodenitis', 'u5_m'); ?></td>
        <td><?php echo hmis_n('Gastritis and duodenitis', 'u5_f'); ?></td>
        <td><?php echo hmis_n('Gastritis and duodenitis', 'o5_m'); ?></td>
        <td><?php echo hmis_n('Gastritis and duodenitis', 'o5_f'); ?></td>
    </tr>

    <!-- 10. Skin disease (275) -->
    <tr>
        <td>10</td>
        <td>Skin diseases / Maladies de la peau</td>
        <td></td>
        <td><?php echo hmis_n('Skin Diseases', 'u5_m'); ?></td>
        <td><?php echo hmis_n('Skin Diseases', 'u5_f'); ?></td>
        <td><?php echo hmis_n('Skin Diseases', 'o5_m'); ?></td>
        <td><?php echo hmis_n('Skin Diseases', 'o5_f'); ?></td>
    </tr>

    <!-- 11. Scabies (332) -->
    <tr>
        <td>11</td>
        <td>Scabies (crusted or classic)</td>
        <td></td>
        <td><?php echo hmis_n('Scabies (Crusted or classic scabies)', 'u5_m'); ?></td>
        <td><?php echo hmis_n('Scabies (Crusted or classic scabies)', 'u5_f'); ?></td>
        <td><?php echo hmis_n('Scabies (Crusted or classic scabies)', 'o5_m'); ?></td>
        <td><?php echo hmis_n('Scabies (Crusted or classic scabies)', 'o5_f'); ?></td>
    </tr>

    <!-- 12. Tungiasis (374) -->
    <tr>
        <td>12</td>
        <td>Tungiasis / Jigger disease (amavunja)</td>
        <td></td>
        <td><?php echo hmis_n('Tungiasis/ Jigger Disease (amavunja)', 'u5_m'); ?></td>
        <td><?php echo hmis_n('Tungiasis/ Jigger Disease (amavunja)', 'u5_f'); ?></td>
        <td><?php echo hmis_n('Tungiasis/ Jigger Disease (amavunja)', 'o5_m'); ?></td>
        <td><?php echo hmis_n('Tungiasis/ Jigger Disease (amavunja)', 'o5_f'); ?></td>
    </tr>

    <!-- 13. Abscesses (6) -->
    <tr>
        <td>13</td>
        <td>Abscesses / Abcès</td>
        <td>D64.9</td>
        <td><?php echo hmis_n('Abscesses', 'u5_m'); ?></td>
        <td><?php echo hmis_n('Abscesses', 'u5_f'); ?></td>
        <td><?php echo hmis_n('Abscesses', 'o5_m'); ?></td>
        <td><?php echo hmis_n('Abscesses', 'o5_f'); ?></td>
    </tr>

    <!-- 14. Anemia (30) -->
    <tr>
        <td>14</td>
        <td>Anemia / Anémie (confirmée)</td>
        <td>D64.9</td>
        <td><?php echo hmis_n('Anemia', 'u5_m'); ?></td>
        <td><?php echo hmis_n('Anemia', 'u5_f'); ?></td>
        <td><?php echo hmis_n('Anemia', 'o5_m'); ?></td>
        <td><?php echo hmis_n('Anemia', 'o5_f'); ?></td>
    </tr>

    <!-- 15. Viral hepatitis (391) -->
    <tr>
        <td>15</td>
        <td>Viral hepatitis (B, C chronic) / Hépatite B,C chronique</td>
        <td>(B15-B19)</td>
        <td><?php echo hmis_n('Viral hepatitis B, C Chronic', 'u5_m'); ?></td>
        <td><?php echo hmis_n('Viral hepatitis B, C Chronic', 'u5_f'); ?></td>
        <td><?php echo hmis_n('Viral hepatitis B, C Chronic', 'o5_m'); ?></td>
        <td><?php echo hmis_n('Viral hepatitis B, C Chronic', 'o5_f'); ?></td>
    </tr>

    <!-- 16. Urinary tract diseases (103) -->
    <tr>
        <td>16</td>
        <td>Diseases of urinary tract system / Maladies du système urinaire</td>
        <td></td>
        <td><?php echo hmis_n('Diseases of Urinary tract system', 'u5_m'); ?></td>
        <td><?php echo hmis_n('Diseases of Urinary tract system', 'u5_f'); ?></td>
        <td><?php echo hmis_n('Diseases of Urinary tract system', 'o5_m'); ?></td>
        <td><?php echo hmis_n('Diseases of Urinary tract system', 'o5_f'); ?></td>
    </tr>

    <!-- 17. Bone & Joint diseases other (401) -->
    <tr>
        <td>17</td>
        <td>Bone and Joint diseases, other than fractures</td>
        <td></td>
        <td><?php echo hmis_n('Bone and Joint Diseases, other than fractures', 'u5_m'); ?></td>
        <td><?php echo hmis_n('Bone and Joint Diseases, other than fractures', 'u5_f'); ?></td>
        <td><?php echo hmis_n('Bone and Joint Diseases, other than fractures', 'o5_m'); ?></td>
        <td><?php echo hmis_n('Bone and Joint Diseases, other than fractures', 'o5_f'); ?></td>
    </tr>

    <!-- 18. Bone & Joint fractures (49) -->
    <tr>
        <td>18</td>
        <td>Bone and Joint fractures / Fracture osseuse et articulaire</td>
        <td></td>
        <td><?php echo hmis_n('Bone and Joint Fractures', 'u5_m'); ?></td>
        <td><?php echo hmis_n('Bone and Joint Fractures', 'u5_f'); ?></td>
        <td><?php echo hmis_n('Bone and Joint Fractures', 'o5_m'); ?></td>
        <td><?php echo hmis_n('Bone and Joint Fractures', 'o5_f'); ?></td>
    </tr>

    <!-- 19. Physical traumas (293) -->
    <tr>
        <td>19</td>
        <td>Physical traumas, other than fractures / Traumatismes physiques, autres que les fractures</td>
        <td></td>
        <td><?php echo hmis_n('Physical traumas, other than fractures', 'u5_m'); ?></td>
        <td><?php echo hmis_n('Physical traumas, other than fractures', 'u5_f'); ?></td>
        <td><?php echo hmis_n('Physical traumas, other than fractures', 'o5_m'); ?></td>
        <td><?php echo hmis_n('Physical traumas, other than fractures', 'o5_f'); ?></td>
    </tr>

    <!-- 20. Sepsis (335) -->
    <tr>
        <td>20</td>
        <td>Sepsis / Septicémie</td>
        <td>IG40, 1g41</td>
        <td><?php echo hmis_n('Sepsis', 'u5_m'); ?></td>
        <td><?php echo hmis_n('Sepsis', 'u5_f'); ?></td>
        <td><?php echo hmis_n('Sepsis', 'o5_m'); ?></td>
        <td><?php echo hmis_n('Sepsis', 'o5_f'); ?></td>
    </tr>

    <!-- 21. Goitre (186) -->
    <tr>
        <td>21</td>
        <td>Goitre / Goitre</td>
        <td>E04.9</td>
        <td><?php echo hmis_n('Goitre', 'u5_m'); ?></td>
        <td><?php echo hmis_n('Goitre', 'u5_f'); ?></td>
        <td><?php echo hmis_n('Goitre', 'o5_m'); ?></td>
        <td><?php echo hmis_n('Goitre', 'o5_f'); ?></td>
    </tr>

    <!-- 22. Gynecological problems (189) -->
    <tr>
        <td>22</td>
        <td>Gynecological problems / Problèmes gynécologiques</td>
        <td></td>
        <td><?php echo hmis_n('Gynecological problems', 'u5_m'); ?></td>
        <td><?php echo hmis_n('Gynecological problems', 'u5_f'); ?></td>
        <td><?php echo hmis_n('Gynecological problems', 'o5_m'); ?></td>
        <td><?php echo hmis_n('Gynecological problems', 'o5_f'); ?></td>
    </tr>
</table>