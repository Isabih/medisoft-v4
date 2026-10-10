<?php

/**
 * Section E: Priority Health Problems in General OPD
 * Populated from /app/api/hmis/priority-diseases.php
 */

// Get selected month (same logic used across HMIS components)
$selectedMonth = $_POST['period'] ?? $_GET['month'] ?? null;
$selectedMonth = trim($selectedMonth, "\"' ");

// Build API URL
$apiUrl = BASE_URL . "app/api/hmis/priority-diseases.php";
if ($selectedMonth) {
    $apiUrl .= "?month=" . urlencode($selectedMonth);
}

// Call API
$apiResponse = @file_get_contents($apiUrl);
$priorityData = [];

if ($apiResponse !== false) {
    $json = json_decode($apiResponse, true);
    if (
        is_array($json)
        && isset($json['status'])
        && $json['status'] === 'success'
        && isset($json['priority_diseases'])
        && is_array($json['priority_diseases'])
    ) {
        $priorityData = $json['priority_diseases'];
    }
}

// Safe helper to get age/sex breakdown from API data
function pd_val(array $data, string $id, string $field): int
{
    return isset($data[$id][$field]) ? (int)$data[$id][$field] : 0;
}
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
        <td><?php echo pd_val($priorityData, '101', 'u5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '101', 'u5_f'); ?></td>
        <td><?php echo pd_val($priorityData, '101', 'o5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '101', 'o5_f'); ?></td>
    </tr>

    <!-- 2. Intestinal parasites (218) -->
    <tr>
        <td>2</td>
        <td>Intestinal parasites / Parasitose intestinale</td>
        <td>B65-B83</td>
        <td><?php echo pd_val($priorityData, '218', 'u5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '218', 'u5_f'); ?></td>
        <td><?php echo pd_val($priorityData, '218', 'o5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '218', 'o5_f'); ?></td>
    </tr>

    <!-- 3. Snake bite (348) -->
    <tr>
        <td>3</td>
        <td>Snake bite / Morcure de serpent</td>
        <td></td>
        <td><?php echo pd_val($priorityData, '348', 'u5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '348', 'u5_f'); ?></td>
        <td><?php echo pd_val($priorityData, '348', 'o5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '348', 'o5_f'); ?></td>
    </tr>

    <!-- 4. Pneumonia (394) -->
    <tr>
        <td>4</td>
        <td>Pneumonia / Pneumonie</td>
        <td>J09-J10</td>
        <td><?php echo pd_val($priorityData, '394', 'u5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '394', 'u5_f'); ?></td>
        <td><?php echo pd_val($priorityData, '394', 'o5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '394', 'o5_f'); ?></td>
    </tr>

    <!-- 5. Bronchitis (54) -->
    <tr>
        <td>5</td>
        <td>Bronchitis</td>
        <td></td>
        <td><?php echo pd_val($priorityData, '54', 'u5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '54', 'u5_f'); ?></td>
        <td><?php echo pd_val($priorityData, '54', 'o5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '54', 'o5_f'); ?></td>
    </tr>

    <!-- 6. Acute respiratory diseases other (12) -->
    <tr>
        <td>6</td>
        <td>Acute respiratory diseases other / Maladies aigües des voies respiratoires autres</td>
        <td></td>
        <td><?php echo pd_val($priorityData, '12', 'u5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '12', 'u5_f'); ?></td>
        <td><?php echo pd_val($priorityData, '12', 'o5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '12', 'o5_f'); ?></td>
    </tr>

    <!-- 7. Malnutrition (10) -->
    <tr>
        <td>7</td>
        <td>Malnutrition / Malnutrition</td>
        <td></td>
        <td><?php echo pd_val($priorityData, '10', 'u5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '10', 'u5_f'); ?></td>
        <td><?php echo pd_val($priorityData, '10', 'o5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '10', 'o5_f'); ?></td>
    </tr>

    <!-- 8. HIV/AIDS OI (202) -->
    <tr>
        <td>8</td>
        <td>HIV/AIDS related opportunistic infection / Infection opportuniste du VIH</td>
        <td></td>
        <td><?php echo pd_val($priorityData, '202', 'u5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '202', 'u5_f'); ?></td>
        <td><?php echo pd_val($priorityData, '202', 'o5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '202', 'o5_f'); ?></td>
    </tr>

    <!-- 9. Gastritis and duodenitis (178) -->
    <tr>
        <td>9</td>
        <td>Gastritis and duodenitis / Gastrite et duodénite</td>
        <td>K29.9</td>
        <td><?php echo pd_val($priorityData, '178', 'u5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '178', 'u5_f'); ?></td>
        <td><?php echo pd_val($priorityData, '178', 'o5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '178', 'o5_f'); ?></td>
    </tr>

    <!-- 10. Skin disease (275) -->
    <tr>
        <td>10</td>
        <td>Skin diseases / Maladies de la peau</td>
        <td></td>
        <td><?php echo pd_val($priorityData, '275', 'u5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '275', 'u5_f'); ?></td>
        <td><?php echo pd_val($priorityData, '275', 'o5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '275', 'o5_f'); ?></td>
    </tr>

    <!-- 11. Scabies (332) -->
    <tr>
        <td>11</td>
        <td>Scabies (crusted or classic)</td>
        <td></td>
        <td><?php echo pd_val($priorityData, '332', 'u5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '332', 'u5_f'); ?></td>
        <td><?php echo pd_val($priorityData, '332', 'o5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '332', 'o5_f'); ?></td>
    </tr>

    <!-- 12. Tungiasis (374) -->
    <tr>
        <td>12</td>
        <td>Tungiasis / Jigger disease (amavunja)</td>
        <td></td>
        <td><?php echo pd_val($priorityData, '374', 'u5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '374', 'u5_f'); ?></td>
        <td><?php echo pd_val($priorityData, '374', 'o5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '374', 'o5_f'); ?></td>
    </tr>

    <!-- 13. Abscesses (6) -->
    <tr>
        <td>13</td>
        <td>Abscesses / Abcès</td>
        <td>D64.9</td>
        <td><?php echo pd_val($priorityData, '6', 'u5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '6', 'u5_f'); ?></td>
        <td><?php echo pd_val($priorityData, '6', 'o5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '6', 'o5_f'); ?></td>
    </tr>

    <!-- 14. Anemia (30) -->
    <tr>
        <td>14</td>
        <td>Anemia / Anémie (confirmée)</td>
        <td>D64.9</td>
        <td><?php echo pd_val($priorityData, '30', 'u5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '30', 'u5_f'); ?></td>
        <td><?php echo pd_val($priorityData, '30', 'o5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '30', 'o5_f'); ?></td>
    </tr>

    <!-- 15. Viral hepatitis (391) -->
    <tr>
        <td>15</td>
        <td>Viral hepatitis (B, C chronic) / Hépatite B,C chronique</td>
        <td>(B15-B19)</td>
        <td><?php echo pd_val($priorityData, '391', 'u5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '391', 'u5_f'); ?></td>
        <td><?php echo pd_val($priorityData, '391', 'o5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '391', 'o5_f'); ?></td>
    </tr>

    <!-- 16. Urinary tract diseases (103) -->
    <tr>
        <td>16</td>
        <td>Diseases of urinary tract system / Maladies du système urinaire</td>
        <td></td>
        <td><?php echo pd_val($priorityData, '103', 'u5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '103', 'u5_f'); ?></td>
        <td><?php echo pd_val($priorityData, '103', 'o5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '103', 'o5_f'); ?></td>
    </tr>

    <!-- 17. Bone & Joint diseases other (401) -->
    <tr>
        <td>17</td>
        <td>Bone and Joint diseases, other than fractures</td>
        <td></td>
        <td><?php echo pd_val($priorityData, '401', 'u5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '401', 'u5_f'); ?></td>
        <td><?php echo pd_val($priorityData, '401', 'o5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '401', 'o5_f'); ?></td>
    </tr>

    <!-- 18. Bone & Joint fractures (49) -->
    <tr>
        <td>18</td>
        <td>Bone and Joint fractures / Fracture osseuse et articulaire</td>
        <td></td>
        <td><?php echo pd_val($priorityData, '49', 'u5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '49', 'u5_f'); ?></td>
        <td><?php echo pd_val($priorityData, '49', 'o5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '49', 'o5_f'); ?></td>
    </tr>

    <!-- 19. Physical traumas (293) -->
    <tr>
        <td>19</td>
        <td>Physical traumas, other than fractures / Traumatismes physiques, autres que les fractures</td>
        <td></td>
        <td><?php echo pd_val($priorityData, '293', 'u5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '293', 'u5_f'); ?></td>
        <td><?php echo pd_val($priorityData, '293', 'o5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '293', 'o5_f'); ?></td>
    </tr>

    <!-- 20. Sepsis (335) -->
    <tr>
        <td>20</td>
        <td>Sepsis / Septicémie</td>
        <td>IG40, 1g41</td>
        <td><?php echo pd_val($priorityData, '335', 'u5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '335', 'u5_f'); ?></td>
        <td><?php echo pd_val($priorityData, '335', 'o5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '335', 'o5_f'); ?></td>
    </tr>

    <!-- 21. Goitre (186) -->
    <tr>
        <td>21</td>
        <td>Goitre / Goitre</td>
        <td>E04.9</td>
        <td><?php echo pd_val($priorityData, '186', 'u5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '186', 'u5_f'); ?></td>
        <td><?php echo pd_val($priorityData, '186', 'o5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '186', 'o5_f'); ?></td>
    </tr>

    <!-- 22. Gynecological problems (189) -->
    <tr>
        <td>22</td>
        <td>Gynecological problems / Problèmes gynécologiques</td>
        <td></td>
        <td><?php echo pd_val($priorityData, '189', 'u5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '189', 'u5_f'); ?></td>
        <td><?php echo pd_val($priorityData, '189', 'o5_m'); ?></td>
        <td><?php echo pd_val($priorityData, '189', 'o5_f'); ?></td>
    </tr>
</table>