<?php
/**
 * hmis/api/HmisReportValues.php - 29 Nov 2026.
 *
 * The figures of the Medisoft HMIS monthly report (manager/hmis.php) as { mapping key => number }, ready for
 * HmisPayloadBuilder. Every figure comes from the SAME code that prints the report, so what is sent is what the
 * data manager sees on the form:
 *   - diagnosis rows (II E/F, III malaria, IV injuries)  app/models/hmis/HmisIndicatorModel::getFormCounts()
 *   - II A new / old cases                             app/models/hmis/OutpatientCaseVisits::breakdown()
 *   - II C referrals, II D zone / hors zone            app/models/hmis/HmisFormModel::outpatient()
 *   - V hospitalizations                               app/models/hmis/HmisFormModel::hospitalizations()
 *
 * Only mapping fields marked inMedisoftReport = "yes" are produced. Rows the report leaves blank (counter-referrals,
 * malaria treatment with AL ...) and "check" rows (diarrhoea, other acute respiratory, refractive errors, ear rows,
 * IMCI age bands ...) are NOT sent: HMIS stores a 0 as real data, so a figure Medisoft did not compute is left out.
 * A section whose source could not be read is left out entirely (listed in 'notes'), never sent as zeros.
 *
 * To send another report row: add it to one of the maps below (the key must exist in hmis_mapping.json).
 */
final class HmisReportValues
{
    /** Diagnosis indicator (HmisIndicatorModel) => OPD key; disease rows take >= 5 years only (under 5 is IMCI). */
    private const OPD_DISEASES_GE5 = [
        'Intestinal parasites'                          => 'opd.intestinal_parasites_others',
        'Snake bite'                                    => 'opd.snake_bite',
        'Pneumonia'                                     => 'opd.pneumonia',
        'Bronchitis'                                    => 'opd.bronchitis',
        'Malnutrition'                                  => 'opd.acute_malnutrition',
        'HIV/AIDS related opportunistic Infection'      => 'opd.hiv_aids_related_opportunistic_infection',
        'Gastritis and duodenitis'                      => 'opd.gastritis_and_duodenitis',
        'Scabies (Crusted or classic scabies)'          => 'opd.skin_infection_scabies',
        'Tungiasis/ Jigger Disease (amavunja)'          => 'opd.skin_infection_tungiasis',
        'Skin Diseases'                                 => 'opd.other_skin_diseases',
        'Abscesses'                                     => 'opd.abscesses',
        'Anemia'                                        => 'opd.anemia',
        'Viral hepatitis B, C Chronic'                  => 'opd.viral_hepatitis_b_and_c_chronic',
        'Diseases of Urinary tract system'              => 'opd.diseases_of_urinary_tract_system',
        'Bone and Joint Diseases, other than fractures' => 'opd.bone_and_joint_diseases_other_than_fractures',
        'Bone and Joint Fractures'                      => 'opd.bone_and_joint_fractures',
        'Physical traumas, other than fractures'        => 'opd.physical_traumas_other_than_fractures',
        'Sepsis'                                        => 'opd.sepsis',
        'Goitre'                                        => 'opd.goitre',
        'Gynecological problems'                        => 'opd.gynecological_problems',   // female column only on the form
    ];

    /** Eye, ear and oral rows (section F): 0-19 / 20-39 / 40+ years by sex. */
    private const OPD_AGE_BANDS = [
        'Allergic Conjunctivitis'                    => 'opd.allergic_conjunctivitis',
        'Infectious Conjunctivitis'                  => 'opd.infectious_conjunctivitis',
        'Eye problem other'                          => 'opd.eye_problem_other_opdnew',
        'Other ear diseases'                         => 'opd.other_ear_diseases',
        'Dental caries'                              => 'opd.dental_caries_opdnew',
        'Periodontal disease'                        => 'opd.periodontal_disease_opd',
        'Other Teeth and oro-buccal cavity diseases' => 'opd.other_teeth_and_oro_buccal_cavity_diseases',
    ];

    private const SEVERE_MALARIA = 'Severe Malaria Referred to Hospital/ Paludisme severe référés à l’hopital';

    /** Malaria rows: indicator => [key, columns sent]. Pregnancy / post-partum rows have a >= 5 years cell only. */
    private const MALARIA = [
        'All fever cases received/ tous les cas de fièvre reçus'
            => ['malaria.opd_all_fever_cases_received', ['lt', 'ge']],
        'Simple Malaria not in Pregnancy (exclude post-partum)'
            => ['malaria.opd_malaria_simple_not_in_pregnancy_exclude_postpartum', ['lt', 'ge']],
        'Simple Malaria in Pregnancy'
            => ['malaria.opd_malaria_simple_in_pregnancy', ['ge']],
        'Simple Malaria in post-partum (42 days after delivery)'
            => ['malaria.opd_malaria_simple_in_postpartum_within_42_days_after_delivery', ['ge']],
        'Simple Malaria with Minor Digestive Symptoms (not in Pregnancy)'
            => ['malaria.opd_malaria_simple_with_minor_digestive_symptoms_not_in_pregnant_exclude_post_partum', ['lt', 'ge']],
        'Simple Malaria with Minor Digestive Symptoms in Pregnancy'
            => ['malaria.opd_malaria_simple_with_minor_digestive_symptoms_in_pregnant', ['ge']],
        'Simple Malaria with Minor Digestive Symptoms in post-partum (within 42 days after delivery)'
            => ['malaria.opd_malaria_simple_with_minor_digestive_symptoms_in_postpartum_within_42_days_after_delivery', ['ge']],
        self::SEVERE_MALARIA
            => ['malaria.opd_severe_malaria_referred_to_hospital', ['lt', 'ge']],
    ];

    /** "Malaria cases received in OPD" = every malaria diagnosis of the month (same list as hmis/components/malaria.php). */
    private const MALARIA_ALL = [
        'Simple Malaria not in Pregnancy (exclude post-partum)', 'Simple Malaria in Pregnancy',
        'Simple Malaria in post-partum (42 days after delivery)', 'Simple Malaria with Minor Digestive Symptoms (not in Pregnancy)',
        'Simple Malaria with Minor Digestive Symptoms in Pregnancy',
        'Simple Malaria with Minor Digestive Symptoms in post-partum (within 42 days after delivery)',
        'Simple malaria', self::SEVERE_MALARIA,
    ];

    private const INJURIES = [
        'Road traffic injuries' => 'ncd_injuries.emergency_road_traffic_injuries_including_cycling',
        'burns'                 => 'ncd_injuries.emergency_fire_burns_thermo_electrical_chemical',
        'Other injuries'        => 'ncd_injuries.emergency_other_injuries',
    ];

    private string $month;   // YYYY-MM
    private array $values = [];
    private array $notes = [];

    public function __construct(private PDO $db, string $month, private string $modelsDir = '')
    {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            throw new InvalidArgumentException('Month must be YYYY-MM.');
        }
        $this->month = $month;
        if ($this->modelsDir === '') {
            $this->modelsDir = dirname(__DIR__, 2) . '/app/models/hmis';
        }
    }

    /** @return array{values: array<string,int>, notes: string[]} */
    public function compute(): array
    {
        $this->values = $this->notes = [];
        $this->diagnosisRows();
        $this->outpatientCases();
        $this->outpatientOrigin();
        $this->hospitalizations();
        return ['values' => $this->values, 'notes' => $this->notes];
    }

    /* ------------------------------------------------------------------ sections */

    private function diagnosisRows(): void
    {
        try {
            require_once $this->modelsDir . '/HmisIndicatorModel.php';
            $from = $this->month . '-01';
            $c = (new HmisIndicatorModel($this->db))->getFormCounts($from, date('Y-m-t', strtotime($from)));
        } catch (Throwable $e) {
            error_log('[hmis values] diagnoses: ' . $e->getMessage());
            $this->notes[] = 'Diagnosis rows (OPD diseases, eye/ear/oral, malaria, injuries) could not be read; not sent.';
            return;
        }
        $n = fn(string $ind, string $f): ?int => isset($c[$ind][$f]) ? (int) $c[$ind][$f] : null;

        foreach (self::OPD_DISEASES_GE5 as $ind => $key) {
            if ($key !== 'opd.gynecological_problems') $this->set("$key.ge_5_years_male", $n($ind, 'o5_m'));
            $this->set("$key.ge_5_years_female", $n($ind, 'o5_f'));
        }
        foreach (self::OPD_AGE_BANDS as $ind => $key) {
            foreach (['0_to_19_years' => 'a0_19', '20_to_39_years' => 'a20_39', 'ge_40y' => 'a40'] as $col => $f) {
                $this->set("$key.{$col}_male", $n($ind, $f . '_m'));
                $this->set("$key.{$col}_female", $n($ind, $f . '_f'));
            }
        }
        foreach (self::MALARIA as $ind => [$key, $cols]) {
            if (in_array('lt', $cols, true)) $this->set("$key.lt_5_years", $n($ind, 'u5'));
            if (in_array('ge', $cols, true)) $this->set("$key.ge_5_years", $n($ind, 'o5'));
        }
        foreach (['lt_5_years_male' => 'u5_m', 'lt_5_years_female' => 'u5_f', 'ge_5_years_male' => 'o5_m', 'ge_5_years_female' => 'o5_f'] as $col => $f) {
            $sum = 0;
            foreach (self::MALARIA_ALL as $ind) $sum += $n($ind, $f) ?? 0;
            $this->set("malaria.opd_malaria_cases_received_in_opd.$col", $sum);
        }
        foreach (self::INJURIES as $ind => $key) {
            $this->set("$key.lt_5_years", $n($ind, 'u5'));
            $this->set("$key.ge_5_years", $n($ind, 'o5'));
        }
    }

    /** II A: new and old cases by < 5 / 5+ and sex. */
    private function outpatientCases(): void
    {
        try {
            require_once $this->modelsDir . '/OutpatientCaseVisits.php';
            $nc = OutpatientCaseVisits::breakdown($this->db, $this->month, 'nc');
            $ac = OutpatientCaseVisits::breakdown($this->db, $this->month, 'ac');
        } catch (Throwable $e) {
            error_log('[hmis values] outpatient cases: ' . $e->getMessage());
            $this->notes[] = 'Outpatient new / old cases could not be read; not sent.';
            return;
        }
        // OutpatientCaseVisits turns a failed query into "no visits". A health centre with no consultation at all in a
        // month is not credible, so an all-zero result is treated as "not computed" rather than sent as 8 zeros.
        if ((int) ($nc['total'] ?? 0) + (int) ($ac['total'] ?? 0) === 0) {
            $this->notes[] = 'No outpatient consultations found for this month; new / old cases, zone and hors zone not sent.';
            return;
        }
        foreach (['new_cases' => $nc, 'old_cases' => $ac] as $row => $b) {
            $this->set("opd.$row.lt_5_years_male", (int) $b['u5_m']);
            $this->set("opd.$row.lt_5_years_female", (int) $b['u5_f']);
            $this->set("opd.$row.ge_5_years_male", (int) $b['o5_m']);
            $this->set("opd.$row.ge_5_years_female", (int) $b['o5_f']);
        }
    }

    /** II C1 referrals and II D zone / hors zone (only when new cases were found). */
    private function outpatientOrigin(): void
    {
        if (!isset($this->values['opd.new_cases.lt_5_years_male'])) return;
        try {
            require_once $this->modelsDir . '/HmisFormModel.php';
            $o = (new HmisFormModel($this->db, $this->month))->outpatient();
        } catch (Throwable $e) {
            error_log('[hmis values] outpatient origin: ' . $e->getMessage());
            $this->notes[] = 'Referrals and zone / hors zone could not be read; not sent.';
            return;
        }
        // HmisFormModel returns all zeros when its query fails; real data has nc > 0 whenever new cases exist
        if ((int) ($o['nc'] ?? 0) === 0) {
            $this->notes[] = 'Referrals and zone / hors zone could not be read; not sent.';
            return;
        }
        $this->set('opd.new_cases_from_the_catchment_area_zone', (int) $o['zone']);
        $this->set('opd.new_cases_hors_zone', (int) $o['hors_zone']);
        if ($this->hasTable('referral')) {
            $this->set('opd.referred_to_other_levels', (int) $o['referred']);
        } else {
            $this->notes[] = 'Referrals: no referral register in this database; not sent.';
        }
        $this->notes[] = 'Counter-referrals received: not recorded in Medisoft; not sent.';
    }

    /** V: admissions and deaths by age (IPD module). */
    private function hospitalizations(): void
    {
        if (!$this->hasTable('ipd_admission')) {
            $this->notes[] = 'Hospitalizations: the IPD module is not used here; not sent.';
            return;
        }
        try {
            require_once $this->modelsDir . '/HmisFormModel.php';
            $h = (new HmisFormModel($this->db, $this->month))->hospitalizations();
        } catch (Throwable $e) {
            error_log('[hmis values] hospitalizations: ' . $e->getMessage());
            $this->notes[] = 'Hospitalizations could not be read; not sent.';
            return;
        }
        $adm = $h['adm'] ?? []; $dth = $h['death'] ?? [];
        foreach (['lt_1year' => 'u1', '1_to_4_years' => 'a1_4', 'ge_5_years' => 'o5'] as $col => $f) {
            $this->set("hosp.hospitalized_admissions_during_the_month.$col", (int) ($adm[$f] ?? 0));
            $this->set("hosp.deaths.$col", (int) ($dth[$f] ?? 0));
        }
        $this->set('hosp.hospital_admissions_during_the_month', array_sum(array_map('intval', $adm)));
        $this->set('hosp.died_hospitalized_patient_hc', array_sum(array_map('intval', $dth)));
    }

    /* ------------------------------------------------------------------ helpers */

    private function set(string $key, ?int $v): void
    {
        if ($v !== null && $v >= 0) $this->values[$key] = $v;
    }

    private function hasTable(string $t): bool
    {
        try {
            $st = $this->db->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
            $st->execute([$t]);
            return (int) $st->fetchColumn() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    /** Every key this class can produce (used by the tests to check them against the mapping). */
    public static function allKeys(): array
    {
        $k = [];
        foreach (self::OPD_DISEASES_GE5 as $key) {
            if ($key !== 'opd.gynecological_problems') $k[] = "$key.ge_5_years_male";
            $k[] = "$key.ge_5_years_female";
        }
        foreach (self::OPD_AGE_BANDS as $key)
            foreach (['0_to_19_years', '20_to_39_years', 'ge_40y'] as $c) { $k[] = "$key.{$c}_male"; $k[] = "$key.{$c}_female"; }
        foreach (self::MALARIA as [$key, $cols]) foreach ($cols as $c) $k[] = $key . ($c === 'lt' ? '.lt_5_years' : '.ge_5_years');
        foreach (['lt_5_years_male', 'lt_5_years_female', 'ge_5_years_male', 'ge_5_years_female'] as $c) $k[] = "malaria.opd_malaria_cases_received_in_opd.$c";
        foreach (self::INJURIES as $key) { $k[] = "$key.lt_5_years"; $k[] = "$key.ge_5_years"; }
        foreach (['new_cases', 'old_cases'] as $r) foreach (['lt_5_years_male', 'lt_5_years_female', 'ge_5_years_male', 'ge_5_years_female'] as $c) $k[] = "opd.$r.$c";
        array_push($k, 'opd.new_cases_from_the_catchment_area_zone', 'opd.new_cases_hors_zone', 'opd.referred_to_other_levels');
        foreach (['lt_1year', '1_to_4_years', 'ge_5_years'] as $c) { $k[] = "hosp.hospitalized_admissions_during_the_month.$c"; $k[] = "hosp.deaths.$c"; }
        array_push($k, 'hosp.hospital_admissions_during_the_month', 'hosp.died_hospitalized_patient_hc');
        return $k;
    }
}
