<?php
/**
 * app/models/anc/AncFollowupViewModel.php — everything the ANC follow-up page (anc/sections/followup.php)
 * reads before it renders (7 Oct 2026, code quality pass phase 4; the queries lived inline in the view).
 *
 * Read only. One PDO in, plain arrays out; the view prints them. Sister of LabResultsModel (the lab
 * panel) and VitalSignsModel. The host tables read: anc_patient_details, orders + acts / consommables /
 * products, vital_sign, anc_consultation + anc_general_info, users, address.
 *
 *   datingForToday($pid)              LMP / EDD from today's Patient-details row (visit_date = CURDATE())
 *   consultationActOn($pid, $date)    the consultation act ordered that day (orders.type = 'consultation')
 *   triageVitals($pid, $date)         today's triage readings on the ANC service, keyed by name
 *   partnerHasRapidTestOn($partnerId, $date)   his order of act 168 (rapid test) that day
 *   riskFromRecord($pid)              ['is_risky' => 'Yes'|'No'|'', 'factors' => [...labels]] from the latest consultation
 *   preventiveSuppliesOn($pid, $date) ['mosquito_net' => bool, 'iron_folic' => …, 'mebendazole', 'mms', 'calcium'] from that day's orders
 *   practitioner($userId)             ['fullname', 'post'] of the logged-in user (vaccination form)
 *   facilityName()                    address.hc of the facility (vaccination form)
 */
class AncFollowupViewModel
{
    /** vital_sign.vital_id as the triage form writes them (care/api/lib/host.php HZ_VITAL — keep in step) */
    const VITALS = [1 => 'bmi', 29 => 'temperature', 27 => 'muac', 2 => 'height', 3 => 'weight',
                    11 => 'systolic', 12 => 'diastolic', 30 => 'heart_rate', 5 => 'resp_rate'];

    /** anc_general_info columns that count as a risk factor when 'Yes', with the label the page shows */
    const RISK_FACTORS = [
        'surgical_cervical_trauma' => 'Surgical history or cervical trauma',
        'kidney_history'           => 'History of kidney problems',
        'diabetes_history'         => 'History of Diabetes',
        'lung_disease_history'     => 'Lung disease history',
        'medical_allergies'        => 'Medical allergies',
        'hypertension_history'     => 'History/current hypertension',
        'mental_illness'           => 'Mental illness',
        'heart_disease_history'    => 'History of heart disease',
    ];

    const ACT_RAPID_TEST = 168;   // acts.act_id of the partner's rapid test

    private PDO $pdo;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function datingForToday(int $pid): array
    {
        $q = $this->pdo->prepare("SELECT lmp_date, edd_date FROM anc_patient_details WHERE patient_id = :pid AND visit_date = CURDATE()");
        $q->execute([':pid' => $pid]);
        $r = $q->fetch(PDO::FETCH_ASSOC);
        return ['lmp' => $r['lmp_date'] ?? '', 'edd' => $r['edd_date'] ?? ''];
    }

    /** @return array|false  {item, act} */
    public function consultationActOn(int $pid, string $date)
    {
        $q = $this->pdo->prepare("SELECT orders.item, acts.act FROM orders JOIN acts ON orders.item = acts.act_id
                                  WHERE orders.client_id = ? AND orders.type = 'consultation' AND DATE(orders.date) = ?");
        $q->execute([$pid, $date]);
        return $q->fetch(PDO::FETCH_ASSOC);
    }

    /** today's triage readings on the ANC service: every key of VITALS, '' when not taken; plus 'bp' = "sys/dia" or '' */
    public function triageVitals(int $pid, string $date): array
    {
        $out = array_fill_keys(array_values(self::VITALS), '');
        $q = $this->pdo->prepare("SELECT vital_id, value FROM vital_sign WHERE patient_id = :pid AND date = :today AND service = 2");
        $q->execute([':pid' => $pid, ':today' => $date]);
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $k = self::VITALS[(int) $r['vital_id']] ?? null;
            if ($k) $out[$k] = $r['value'];
        }
        $out['bp'] = ($out['systolic'] && $out['diastolic']) ? $out['systolic'] . '/' . $out['diastolic'] : '';
        return $out;
    }

    public function partnerHasRapidTestOn(int $partnerId, string $date): bool
    {
        if (!$partnerId) return false;
        $q = $this->pdo->prepare("SELECT COUNT(*) AS count FROM orders o JOIN acts a ON o.item = a.act_id
                                  WHERE o.client_id = ? AND a.act_id = ? AND DATE(o.date) = ?");
        $q->execute([$partnerId, self::ACT_RAPID_TEST, $date]);
        $r = $q->fetch(PDO::FETCH_ASSOC);
        return ($r['count'] ?? 0) > 0;
    }

    /** risk status and factors from her latest ANC consultation (general info wins over the consultation flag) */
    public function riskFromRecord(int $pid): array
    {
        $q = $this->pdo->prepare("SELECT COALESCE(g.is_risky, c.is_risky) AS is_risky, c.anc_consultation_id,
                g.surgical_cervical_trauma, g.kidney_history, g.diabetes_history, g.lung_disease_history, g.medical_allergies,
                g.hypertension_history, g.mental_illness, g.heart_disease_history, g.hiv_test, g.sti_screening
            FROM anc_consultation c LEFT JOIN anc_general_info g ON c.anc_consultation_id = g.consultation_id
            WHERE c.patient_id = ? ORDER BY c.anc_consultation_id DESC LIMIT 1");
        $q->execute([$pid]);
        $r = $q->fetch(PDO::FETCH_ASSOC);
        $isRisky = $r && $r['is_risky'] !== null ? ($r['is_risky'] == 1 ? 'Yes' : 'No') : '';
        $factors = [];
        if ($r) {
            foreach (self::RISK_FACTORS as $field => $label) {
                if (isset($r[$field]) && $r[$field] === 'Yes') $factors[] = $label;
            }
            if (isset($r['hiv_test']) && $r['hiv_test'] === 'Positive') $factors[] = 'HIV Test is Positive';
            if (isset($r['sti_screening']) && $r['sti_screening'] === 'Positive') $factors[] = 'STI Screening is Positive';
        }
        return ['is_risky' => $isRisky, 'factors' => $factors];
    }

    /** what was dispensed that day: a mosquito net (consommables) and the preventive medicines (products.description) */
    public function preventiveSuppliesOn(int $pid, string $date): array
    {
        $q = $this->pdo->prepare("SELECT orders.item, orders.date, c.name_consommable FROM orders JOIN consommables c ON orders.item = c.id
                                  WHERE orders.client_id = :client_id AND orders.type = 'consommable' AND DATE(orders.date) = :visit_date");
        $q->execute([':client_id' => $pid, ':visit_date' => $date]);
        $out = ['mosquito_net' => !empty($q->fetch(PDO::FETCH_ASSOC)), 'iron_folic' => false, 'mebendazole' => false, 'mms' => false, 'calcium' => false];

        $q = $this->pdo->prepare("SELECT orders.item, p.description FROM orders JOIN products p ON orders.item = p.prod_id
                                  WHERE orders.client_id = :client_id AND orders.type = 'medical' AND DATE(orders.date) = :visit_date");
        $q->execute([':client_id' => $pid, ':visit_date' => $date]);
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $supply) {
            $desc = strtolower($supply['description'] ?? '');
            if (strpos($desc, 'iron') !== false && strpos($desc, 'folic') !== false) $out['iron_folic'] = true;
            elseif (strpos($desc, 'mebendazole') !== false) $out['mebendazole'] = true;
            elseif (strpos($desc, 'mms') !== false || strpos($desc, 'multiple micronutrient') !== false) $out['mms'] = true;
            elseif (strpos($desc, 'calcium') !== false) $out['calcium'] = true;
        }
        return $out;
    }

    /** @return array|false  {fullname, post} */
    public function practitioner(int $userId)
    {
        $q = $this->pdo->prepare("SELECT fullname, post FROM users WHERE id = ?");
        $q->execute([$userId]);
        return $q->fetch(PDO::FETCH_ASSOC);
    }

    /** @return array|false  {hc} */
    public function facility()
    {
        $q = $this->pdo->prepare("SELECT hc FROM address WHERE address_id = 1");
        $q->execute();
        return $q->fetch(PDO::FETCH_ASSOC);
    }
}
