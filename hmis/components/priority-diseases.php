<?
/* priority disease component */
 /* Dynamically retrieves Outpatient section from HMIS API.*/

// Get selected month from POST/GET
$selectedMonth = $_POST['period'] ?? $_GET['month'] ?? null;
$selectedMonth = trim($selectedMonth, "\"' ");

// Build API endpoint URL
$apiUrl = "http://localhost/hie/medisoft/app/api/hmis/priority-diseases.php";
if ($selectedMonth) {
    $apiUrl .= "?month=" . urlencode($selectedMonth);
}
// Request API
$apiResponse = @file_get_contents($apiUrl);
$data = null;
if ($apiResponse !== false) {
    $json = json_decode($apiResponse, true);
    if (isset($json['status']) && $json['status'] === 'success') {
        $data = $json['priority_diseases'] ?? null;
    }
}
// Fallback if API unavailable
if (!$data) {
    $data = [];
} 
// Helper function to safely extract values by ID
function pd($data, $id)
{
    return isset($data[$id]['value']) ? (int)$data[$id]['value'] : 0;
}
// Placeholder IDs - replace with real ones when mapping is finalized
$diarrheal_diseases_under_5_male    = pd($data, "PD_DD_U5_M");  // <-- replace with real ID
$diarrheal_diseases_under_5_female  = pd($data, "PD_DD_U5_F");
$diarrheal_diseases_over_5_male     = pd($data, "PD_DD_O5_M");  
$diarrheal_diseases_over_5_female   = pd($data, "PD_DD_O5_F");  
$intestinal_parasites_under_5_male   = pd($data, "PD_IP_U5_M");
$intestinal_parasites_under_5_female = pd($data, "PD_IP_U5_F");
$intestinal_parasites_over_5_male    = pd($data, "PD_IP_O5_M");
$intestinal_parasites_over_5_female  = pd($data, "PD_IP_O5_F");
$snake_bite_under_5_male            = pd($data, "PD_SB_U5_M");
$snake_bite_under_5_female          = pd($data, "PD_SB_U5_F");
$snake_bite_over_5_male            = pd($data, "PD_SB_O5_M");       
$snake_bite

?>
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