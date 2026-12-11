<?php
/**
 * MaternityRecordModel — the one-row-per-woman `maternity` record (28 Sep 2026).
 * Replaces labour-guide/save_field_maternity.php (per-field autosave) with the same
 * contract: (patient_id, field, value[, id]) -> upsert one column.
 * Phase 2 (28 Sep): + 9 delivery-detail columns (migration 020).
 * The allow-list is THE definition of which columns the forms may write; the selftest
 * checks it against the live table so a field that has no column is caught before a
 * nurse meets "Unknown column".
 */
class MaternityRecordModel
{
    const TABLE = 'maternity';

    /** columns the forms may write, grouped by the sub-tab that owns them */
    const FIELDS = [
        // Mother's details
        'mother_id', 'admission_date', 'postnatal', 'anc_number', 'hof_id', 'hof_name', 'area', 'asm',
        'lmp', 'gestity', 'edd', 'parity', 'number_live_children', 'foetus', 'gestational_age_weeks', 'hiv_status_admission',
        'hiv_status_partner', 'number_c_section', 'pregnancy_terms', 'lastborn_dob', 'vaginal_discharge',
        'specify_discharge', 'number_premature', 'number_still_births', 'number_abortions', 'risk_factors',
        // Hospitalization
        'gynecological_history', 'family_history', 'social_history', 'surgical_history', 'alcohol_tobacco',
        'alcohol_tobacco_comment', 'medical_history', 'sti_screening', 'hepatitis_status', 'hbv_result',
        'any_allergy', 'which_allergy', 'family_planning', 'which_method', 'fp_user_type',
        'temperature', 'inspection', 'respiratory_rate', 'other_observations', 'spo2', 'general_state',
        // Delivery
        'compainion_choice', 'prolonged_labor', 'date_time_delivery', 'received_intrenvenous',
        'qualification_provider', 'provider_other', 'delivery_location', 'complication_newborn',
        'specify_complication', 'specify_mother_complications', 'delivery_episiotomy', 'mode_delivery',
        'indaction_labor', 'induction_specify', 'labor_augmentation', 'immidiate_oxytocin', 'term_delivery',
        'age_pregnancy', 'post_abortion', 'maternal_outcome', 'maternal_death_cause', 'uterotonic_3stage',
        'uterotonics_others', 'calibrated_drapes', 'placenta_delivery', 'placenta_delivery_time',
        'quanty_blood_loss', 'postpartum_hemorrhage', 'labor_onset', 'cause_pph', 'other_cause',
        'pph_management_given', 'hypertensive_disorder', 'specify_disorder', 'time_diagnosis', 'bp_systolic',
        'bp_diastolic', 'proteinuria', 'symptoms_present', 'noted_complications', 'hyper_management_given',
        'hyper_outcome', 'maternity_comment', 'late_postpartum_mother',
        // Delivery detail (Phase 2, migration 020)
        'vacuum_extraction', 'fundus_contracted', 'perineum', 'repaired_by', 'preeclampsia_case', 'magnesium_sulfate',
        'perineal_tear_complication', 'delivery_complication', 'delivery_complication_specify',
        // Revised Rwanda LCG — third-stage and PPH details (migration 092)
        'uterotonic_dose', 'uterotonic_administered_at', 'placenta_complete',
        'pph_diagnosed_at', 'pph_diagnosis_criteria',
        // Newborn tab (mother-level blocks)
        'rpr_result', 'hiv_testing', 'arv_initiated_during_labor', 'tdf_abc_3tc_dtg', 'arv_initiation_date',
        'azt_nvp_syrup', 'service_follow_up_notified', 'place_postnatal_follow_up', 'mothers_tracnet',
        'child_hbv_vaccine_24h',                       // Phase 3, migration 040
        'accomodation_type', 'history_of_present_illness', 'reason_for_modification',   // Phase 6, migration 070
        'previous_pregnancy_info', 'previous_pregnancy_pathologies', 'history_newborn_death',
        'vih_syphilis_tests', 'antenatal_consultations', 'tetanus_vaccination', 'late_postpartum_newborn',
        'family_planning_method', 'fp_method_received', 'health_insurance_type', 'insurance_specify',
        'infant_feeding_choice',
        // Discharge
        'patient_status', 'hospitalization_days', 'discharge_date', 'clinical_summary',
        'discharging_services', 'comment',
    ];

    /** blank means NULL for these (dates / datetimes) */
    const NULL_IF_EMPTY = ['admission_date', 'lmp', 'edd', 'lastborn_dob', 'date_time_delivery',
        'placenta_delivery_time', 'uterotonic_administered_at', 'pph_diagnosed_at', 'time_diagnosis',
        'arv_initiation_date', 'discharge_date'];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public static function isAllowed(string $field): bool { return in_array($field, self::FIELDS, true); }

    public function findByPatient(string $patientId): ?array
    {
        $s = $this->db->prepare("SELECT * FROM `" . self::TABLE . "` WHERE patient_id = ? ORDER BY id DESC LIMIT 1");
        $s->execute([$patientId]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    /**
     * Upsert one column. Returns ['id' => int, 'op' => 'insert'|'update'].
     * @throws InvalidArgumentException on a field outside FIELDS
     */
    public function saveField(string $patientId, string $field, ?string $value, ?int $id = null): array
    {
        if (!self::isAllowed($field)) throw new InvalidArgumentException("Invalid field: $field");
        $value = $value === null ? '' : trim($value);
        // 6 Oct 2026: a blank is "not recorded" for EVERY field, so it is stored NULL. Before, only the
        // dates in NULL_IF_EMPTY were; a cleared coded select (mode_delivery, patient_status…) sent ''
        // and MySQL strict mode refused it ("Incorrect integer value: ''"), so a field could not be cleared.
        $param = $value === '' ? null : $value;

        if ($id !== null && $id > 0) {
            $s = $this->db->prepare("UPDATE `" . self::TABLE . "` SET `$field` = :v WHERE id = :id");
            $s->execute([':v' => $param, ':id' => $id]);
            return ['id' => $id, 'op' => 'update'];
        }
        $existing = $this->findByPatient($patientId);
        if ($existing) {
            $s = $this->db->prepare("UPDATE `" . self::TABLE . "` SET `$field` = :v WHERE id = :id");
            $s->execute([':v' => $param, ':id' => (int) $existing['id']]);
            return ['id' => (int) $existing['id'], 'op' => 'update'];
        }
        $s = $this->db->prepare("INSERT INTO `" . self::TABLE . "` (patient_id, `$field`) VALUES (:pid, :v)");
        $s->execute([':pid' => $patientId, ':v' => $param]);
        return ['id' => (int) $this->db->lastInsertId(), 'op' => 'insert'];
    }
}
