<?php
/* app/models/hmis/HmisFormModel.php - 25 Nov 2026.
   The non-diagnosis sections of the HMIS Health Center monthly form (manager/hmis.php), counted from
   the Medisoft tables that hold each activity. Same rule as the diagnosis rows: one month (1st to last
   day), deleted rows left out, age in whole years on the day of the event (patients.age = date of birth).
   Every section is read on its own: a table this facility does not use (no IPD, no FP module ...) leaves
   that section at 0 and does not stop the report.

   Where each section comes from:
     II  B/C/D  new-case visits (evaluations* NC = 2) x patients insurance / zone; referral table
     V          ipd_admission (admitted_at; deaths = discharge_status 4 "Patient Died")
     VI         sg_procedure (surgical record) + billed acts (orders x acts) matched by name,
                caesarean and episiotomy from the maternity delivery record
     VII        maternity delivery record + maternity_transfer
     C          deliveries - app/models/anc/DeliveryReportModel (already written for this form)
     VIII       maternity_cpon (the CPoN grid: visit dates, Hb, MUAC, iron/folic acid, newborn exam)
     IX         newborn_details.bcg / .polio (birth doses given in maternity)
     X          fp_consultations / fp_enrollments (same counting as fp/api/hmis.php)
     XI         lab_results x acts, matched by exam name (rules in labRules())
     XII        billed orders of the month by the patient's insurance (amount = quantity x unit price) */

final class HmisFormModel
{
    private string $from;
    private string $to;     // last day of the month
    private string $next;   // first day of the next month (index-friendly upper bound)

    public function __construct(private PDO $db, string $month)
    {
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = date('Y-m');
        $this->from = $month . '-01';
        $this->to = date('Y-m-t', strtotime($this->from));
        $this->next = date('Y-m-d', strtotime($this->to . ' +1 day'));
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /* ---------------------------------------------------------------- helpers */
    private function rows(string $sql, array $p = []): array
    {
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function one(string $sql, array $p = []): int
    {
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return (int) $st->fetchColumn();
    }

    private array $tables = [];
    private function hasTable(string $t): bool
    {
        if (!isset($this->tables[$t])) {
            $st = $this->db->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
            $st->execute([$t]);
            $this->tables[$t] = (int) $st->fetchColumn() > 0;
        }
        return $this->tables[$t];
    }

    private array $cols = [];
    private function hasColumn(string $t, string $c): bool
    {
        $k = "$t.$c";
        if (!isset($this->cols[$k])) {
            $st = $this->db->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
            $st->execute([$t, $c]);
            $this->cols[$k] = (int) $st->fetchColumn() > 0;
        }
        return $this->cols[$k];
    }

    private function notDeleted(string $table, string $alias): string
    {
        return $this->hasColumn($table, 'deleted') ? " AND ({$alias}.deleted IS NULL OR {$alias}.deleted = 0)" : '';
    }

    /** Runs one section; a missing table or column gives that section's empty default */
    private function safe(string $name, callable $fn, $default = [])
    {
        try {
            return $fn();
        } catch (Throwable $e) {
            error_log("[HmisFormModel $name] " . $e->getMessage());
            return $default;
        }
    }

    /* ------------------------------------------------- II. outpatients (B, C, D) */
    /** New-case visits of the month (client|date), the same NC records as section A */
    private function newCaseVisits(): array
    {
        $parts = [];
        $p = [];
        foreach (['evaluations' => 'pcmid', 'evaluations_yellow' => 'pcmid', 'evaluations_red' => 'pcmid', 'evaluations_old' => 'indicator_id'] as $t => $col) {
            if (!$this->hasTable($t)) continue;
            $parts[] = "SELECT client_id, DATE(date) AS d FROM `$t` WHERE `$col` = 2 AND date >= ? AND date < ?";
            $p[] = $this->from;
            $p[] = $this->next;
        }
        if (!$parts) return [];
        return $this->rows("SELECT v.client_id, v.d, p.department_aff, i.insurance
                              FROM (" . implode(' UNION ', $parts) . ") v
                              JOIN patients p ON p.patient_id = v.client_id
                              LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
                              LEFT JOIN insurances i ON i.id = ip.insu_id", $p);
    }

    public function outpatient(): array
    {
        return $this->safe('outpatient', function () {
            $out = ['nc' => 0, 'insured' => 0, 'zone' => 0, 'hors_zone' => 0, 'referred' => 0];
            foreach ($this->newCaseVisits() as $v) {
                $out['nc']++;
                $ins = strtoupper(trim((string) $v['insurance']));
                if ($ins !== '' && $ins !== 'PRIVE' && $ins !== 'PRIVATE') $out['insured']++;
                $z = strtoupper(trim((string) $v['department_aff']));
                if ($z === 'Z') $out['zone']++;
                elseif ($z === 'HZ' || $z === 'HD') $out['hors_zone']++;
            }
            if ($this->hasTable('referral')) {
                $out['referred'] = $this->one("SELECT COUNT(*) FROM referral r WHERE r.referral_date >= ? AND r.referral_date < ?"
                    . $this->notDeleted('referral', 'r'), [$this->from, $this->next]);
            }
            return $out;
        }, ['nc' => 0, 'insured' => 0, 'zone' => 0, 'hors_zone' => 0, 'referred' => 0]);
    }

    /* ---------------------------------------------------- V. hospitalizations */
    public function hospitalizations(): array
    {
        $empty = [
            'admissions' => 0, 'discharges' => 0, 'deaths' => 0,
            'adm' => ['u1' => 0, 'a1_4' => 0, 'o5' => 0],
            'death' => ['u1' => 0, 'a1_4' => 0, 'o5' => 0],
        ];
        return $this->safe('hospitalizations', function () use ($empty) {
            if (!$this->hasTable('ipd_admission')) return $empty;
            // Maternity deliveries are counted from fp_v_deliveries below in the HMIS section.
            // Exclude an IPD stay when that same patient delivered during the stay, so it appears once.
            $notDeliveryStay = '';
            if ($this->hasTable('fp_v_deliveries')) {
                $notDeliveryStay = " AND NOT EXISTS (
                    SELECT 1 FROM fp_v_deliveries d
                    WHERE d.patient_id = a.patient_id
                      AND d.delivery_date >= DATE(a.admitted_at)
                      AND d.delivery_date <= COALESCE(DATE(a.discharged_at), DATE_ADD(DATE(a.admitted_at), INTERVAL 3 DAY))
                )";
            }
            $band = "CASE WHEN TIMESTAMPDIFF(YEAR, p.age, %s) < 1 THEN 'u1' WHEN TIMESTAMPDIFF(YEAR, p.age, %s) < 5 THEN 'a1_4'
                          WHEN TIMESTAMPDIFF(YEAR, p.age, %s) >= 5 THEN 'o5' END";
            $out = $empty;
            $admissionWhere = "FROM ipd_admission a JOIN patients p ON p.patient_id = a.patient_id
                               JOIN hospitals h ON h.id_hosp = a.hospitals_id AND h.deleted = 0
                               WHERE a.admitted_at >= ? AND a.admitted_at < ? $notDeliveryStay";
            $out['admissions'] = $this->one("SELECT COUNT(*) $admissionWhere", [$this->from, $this->next]);
            foreach ($this->rows("SELECT " . sprintf($band, 'a.admitted_at', 'a.admitted_at', 'a.admitted_at') . " AS b, COUNT(*) n
                                    $admissionWhere GROUP BY b", [$this->from, $this->next]) as $r)
                if ($r['b']) $out['adm'][$r['b']] = (int) $r['n'];

            $dischargeWhere = "FROM ipd_admission a JOIN patients p ON p.patient_id = a.patient_id
                               JOIN hospitals h ON h.id_hosp = a.hospitals_id AND h.deleted = 0
                               WHERE a.status = 2 AND a.discharged_at >= ? AND a.discharged_at < ? $notDeliveryStay";
            $out['discharges'] = $this->one("SELECT COUNT(*) $dischargeWhere", [$this->from, $this->next]);
            $out['deaths'] = $this->one("SELECT COUNT(*) $dischargeWhere AND a.discharge_status = 4", [$this->from, $this->next]);
            foreach ($this->rows("SELECT " . sprintf($band, 'a.discharged_at', 'a.discharged_at', 'a.discharged_at') . " AS b, COUNT(*) n
                                    $dischargeWhere AND a.discharge_status = 4 GROUP BY b", [$this->from, $this->next]) as $r)
                if ($r['b']) $out['death'][$r['b']] = (int) $r['n'];
            return $out;
        }, $empty);
    }

    /* ------------------------------------------------------------- VI. surgery */
    /** Surgery rows of the form: key => [group, label, name pattern] (patterns read the procedure / act name) */
    public static function surgeryRules(): array
    {
        return [
            1 => ['General surgery/<br><br>Chirurgie generale', [
                'appendic'   => ['1. Appendicectomy/ Appendicectomie', '/append/i'],
                'herniorr'   => ['2. Hernioraphy/ Hernioraphie', '/hernior+h?aph|herniorr|herniot/i'],
                'laparo'     => ['3. Laparotomy/Laparotomie', '/laparotom(?!.*(uter|ectop|g\.?e\.?u|rupture))/i'],
                'thyroid'    => ['4. Thyroidectomy/ Thyroidectomie', '/thyroid/i'],
                'adenom'     => ['5. Adenomectomy/Adenomectomie', '/adenomect|prostatect/i'],
                'breast'     => ['6. Breast surgery/Operation de sein', '/breast|mastect|\bsein/i'],
                'hydrocele'  => ['7. Hydrocele repair/Réparation de l\'hydrocèle', '/hydroc[eè]le/i'],
                'testis'     => ['8. testis tortion repair/Réparation de la torsion testiculaire', '/tors.*testi|testi.*tors|orchidopexy/i'],
                'hemorrh'    => ['9. hemorrhoidectomy/Ablation des hemorroides', '/h[ae]?emorr?h?o[iï]d/i'],
                'tissue_deb' => ['10. Tissue debridement /Débridement tissulaire', '/tissue debrid|necrosect/i'],
                'graft'      => ['11. Skin grafting', '/graft|greffe/i'],
                'hernia'     => ['12. Hernia repair', '/hernia repair|cure.*hernie|hernioplast/i'],
                'ascaris'    => ['13.Surgery due to ascariasis complications', '/ascari/i'],
            ]],
            2 => ['Gyneco -Obstetrical/<br>Gyneco- obstetricales', [
                'csection'   => ['1.Caesarean Section/Césarienne', '/c[ae]?esar|c-?section|c[ée]sarienne/i'],
                'dc'         => ['2. Dilatation and Curettage/ Dilatation et curettage', '/curet+age|d\s*&\s*c\b|dilat.*curet/i'],
                'hyst_gyn'   => ['3. Gynecological Hysterectomy/ Hysterectomie gynecologique', '/hysterect(?!.*obst)/i'],
                'hyst_obs'   => ['4. Obstetrical Hysterectomy/ Hysterectomie obstetricale', '/obst.*hysterect|hysterect.*obst/i'],
                'lap_rupt'   => ['5. Laparotomy for uterine rupture / Laparatomie pour rupture uterine', '/rupture.*ut[eé]r|ut[eé]r.*rupture/i'],
                'lap_ectop'  => ['6. Laparotomy for ectopic pregnancy/ Laparatomie pour grossesse extra-uterine', '/ectop|extra.?ut[eé]rine|\bgeu\b/i'],
                'ortho_gyn'  => ['7.Orthopedic surgery other/Autre chirurgie orthopédique', null],
                'myomect'    => ['8.Myomectomy/ myomectomie', '/myomect/i'],
                'vvf'        => ['9. Vesico vaginal Fistula Repair/Fistules vesico-vaginale réparées', '/v[eé]sico.?vagin/i'],
                'rvf'        => ['10. Recto vaginal Fistula Repair/Fistules recto-vaginale réparées', '/recto.?vagin/i'],
                'uvf'        => ['11. Ureteric vaginal Fistula Repair /Fistules uretero-vaginale réparées', '/ur[eé]t[eé]r[oa]?.?vagin/i'],
                'tubal'      => ['12. Tubal Ligation/ Ligature des trompes', '/tubal|ligature.*tromp|tubectom/i'],
                'vasect'     => ['13 Vasectomy/ Vasectomie', '/vasectom/i'],
                'episio'     => ['14. Episiotomy/ Episiotomie', '/episiot/i'],
                'other_gyn'  => ['15. Other Gyneco-Obstetrical Surgery', '/cerclage|colpo|vulv|bartholin|ovar|salping|conis/i'],
            ]],
            3 => ['Orthopedic', [
                'amput'      => ['1. Amputations', '/amput/i'],
                'ext_fix'    => ['2. Open fracture repair by external fixation/Fixation externe de fracture ouverte', '/external fix|fixateur|open fracture/i'],
                'clubfoot'   => ['3.Clubfoot repair', '/club ?foot|pied bot/i'],
                'closed_fx'  => ['4. Closed treatment of fracture', '/closed (treatment|reduction)|reduction.*fract|pl[aâ]tre|cast(ing)?\b|immobili[sz]/i'],
                'disloc'     => ['5.Joint dislocation treatment', '/dislocat|luxation/i'],
                'osteomy'    => ['6.Drainage of osteomyelitis/ septic arthritis', '/osteomy|septic arthr|arthrite sept/i'],
                'ortho_oth'  => ['7.Orthopedic surgery other/Autre chirurgie orthopédique', '/ortho|osteosynth|k-?wire|plating/i'],
            ]],
            4 => ['Ophthalmologic', [
                'glaucoma'   => ['1. Glaucoma/Glaucome', '/glaucom|trab[eé]cul/i'],
                'trachoma'   => ['2. Trachoma/Trachome', '/trachom|trichiasis/i'],
                'cataract'   => ['3. Cataract/Cataracte', '/catara/i'],
                'eye_trauma' => ['4. Eye Trauma/Traumatisme oculaire', '/(eye|ocul|corne).*(trauma|injur|foreign|suture|repair)|corps [eé]tranger.*oeil/i'],
                'eye_other'  => ['5. Ophthalmological surgery other/Autre chirurgie oculaire', '/chalaz|eyelid|paupi[eè]re|enucl[eé]|evisc[eé]r/i'],
                'cornea'     => ['6. Cornea transplantation', '/kerato.?plast|cornea.*transpl|greffe.*corn/i'],
                'pteryg'     => ['7.Pterygium', '/pt[eé]ryg/i'],
            ]],
            5 => ['Plastic surgery', [
                'cleft'      => ['1. Cleft palate,cleft lip/Bec de lièvre', '/cleft|bec de li[eè]vre|fente/i'],
                'plastic'    => ['2. Other plastic surgery/Autre chirurgie plastique', '/plast(y|ie)\b|plastic|z-?plasty|contractur/i'],
            ]],
            6 => ['Other Surgery procedures', [
                'abd_defect' => ['1. Neonatal abdominal defect repair', '/gastroschis|omphaloc/i'],
                'colostomy'  => ['2. Colostomy for imperforate anus', '/colostom|imperforat/i'],
                'cystostomy' => ['3. Cystostomy', '/cystostom/i'],
                'chest_tube' => ['4. Chest tube insertion', '/chest (tube|drain)|thoracostom|drain.*thorac/i'],
                'tracheo'    => ['5. Tracheostomy/ Cricothyroidotomy', '/trach[eé]ostom|cricothyr/i'],
                'id_abscess' => ['6. Incision and drainage of abscess', '/incision|drainage|abc[eè]s|abscess/i'],
                'suture'     => ['7. Suturing wound', '/sutur|stitch/i'],
                'wound_deb'  => ['8. Wound debridement', '/wound debrid|d[eé]bridement|parage/i'],
                'id_abscess2'=> ['9. Incision and drainage of abscess', null],   // the national form repeats the row; counted once, on row 6
            ]],
        ];
    }

    public function surgery(): array
    {
        return $this->safe('surgery', function () {
            $rules = self::surgeryRules();
            $count = [];
            $seen = [];   // patient|date|row - the same operation in the surgical record AND on the bill counts once
            $infections = [];
            $add = function (string $row, $pid, $date, int $group) use (&$count, &$seen) {
                $k = (int) $pid . '|' . substr((string) $date, 0, 10) . '|' . $row;
                if (isset($seen[$k])) return;
                $seen[$k] = $group;
                $count[$row] = ($count[$row] ?? 0) + 1;
            };
            $match = function (string $name) use ($rules): ?array {
                foreach ($rules as $g => [, $items]) {
                    foreach ($items as $key => [, $re]) {
                        if ($re !== null && preg_match($re, $name)) return [$key, $g];
                    }
                }
                return null;
            };
            $names = [];   // patient|date => procedures recorded
            if ($this->hasTable('sg_procedure')) {
                foreach ($this->rows("SELECT patient_id, visit_date, procedure_name, complication, complication_detail FROM sg_procedure s
                                       WHERE visit_date >= ? AND visit_date < ?" . $this->notDeleted('sg_procedure', 's'), [$this->from, $this->next]) as $r) {
                    if ($m = $match((string) $r['procedure_name'])) {
                        $add($m[0], $r['patient_id'], $r['visit_date'], $m[1]);
                        if ((int) $r['complication'] === 1 && preg_match('/infect|sepsi|pus/i', (string) $r['complication_detail']))
                            $infections[$m[1]] = ($infections[$m[1]] ?? 0) + 1;
                    }
                }
            }
            // billed surgical acts (procedures done without a surgical record)
            foreach ($this->rows("SELECT o.client_id, o.date, a.act FROM orders o JOIN acts a ON a.act_id = o.item
                                   WHERE o.type = 'soins' AND o.date >= ? AND o.date < ?" . $this->notDeleted('orders', 'o'), [$this->from, $this->next]) as $r) {
                if ($m = $match((string) $r['act'])) $add($m[0], $r['client_id'], $r['date'], $m[1]);
            }
            // caesarean and episiotomy are recorded on the delivery
            if ($this->hasTable('maternity')) {
                $dcol = $this->hasColumn('maternity', 'date_time_delivery') ? 'date_time_delivery' : 'admission_date';
                foreach ($this->rows("SELECT patient_id, DATE($dcol) d, mode_delivery, delivery_episiotomy FROM maternity
                                       WHERE $dcol >= ? AND $dcol < ?", [$this->from, $this->next]) as $r) {
                    if ((int) $r['mode_delivery'] === 3) $add('csection', $r['patient_id'], $r['d'], 2);
                    if ((int) $r['delivery_episiotomy'] === 1) $add('episio', $r['patient_id'], $r['d'], 2);
                }
            }
            $groupTotal = [];
            foreach ($seen as $k => $g) $groupTotal[$g] = ($groupTotal[$g] ?? 0) + 1;
            $minor = ($groupTotal[6] ?? 0) + ($count['episio'] ?? 0);
            $all = array_sum($groupTotal);
            return ['rows' => $count, 'infections' => $infections, 'groups' => $groupTotal,
                    'total' => $all, 'major' => $all - $minor, 'minor' => $minor];
        }, ['rows' => [], 'infections' => [], 'groups' => [], 'total' => 0, 'major' => 0, 'minor' => 0]);
    }

    /* ------------------------------------------------- VII. obstetric complications */
    public function obstetric(): array
    {
        $empty = array_fill(1, 8, 0);
        return $this->safe('obstetric', function () use ($empty) {
            $out = $empty;
            if ($this->hasTable('maternity')) {
                $dcol = $this->hasColumn('maternity', 'date_time_delivery') ? 'COALESCE(date_time_delivery, admission_date)' : 'admission_date';
                $c = fn($col) => $this->hasColumn('maternity', $col);
                $sum = [];
                $sum[1] = $c('received_intrenvenous') ? "SUM(received_intrenvenous = 1)" : '0';
                $sum[2] = $c('pph_management_given') ? "SUM(postpartum_hemorrhage = 1 AND (FIND_IN_SET('3', REPLACE(pph_management_given, ' ', '')) > 0 OR uterotonic_3stage IN (1, 2, 3)))" : '0';
                $sum[3] = $c('placenta_delivery') ? "SUM(placenta_delivery = 3 OR FIND_IN_SET('7', REPLACE(COALESCE(pph_management_given, ''), ' ', '')) > 0)" : '0';
                $sum[4] = $c('post_abortion') ? "SUM(post_abortion = 1)" : '0';
                $sum[5] = $c('mode_delivery') ? "SUM(mode_delivery = 4)" : '0';
                $sum[6] = $c('hyper_management_given') ? "SUM(FIND_IN_SET('1', REPLACE(COALESCE(hyper_management_given, ''), ' ', '')) > 0)" : '0';
                $sum[7] = $c('pph_management_given') ? "SUM(FIND_IN_SET('9', REPLACE(COALESCE(pph_management_given, ''), ' ', '')) > 0)" : '0';
                $r = $this->rows("SELECT " . implode(', ', array_map(fn($k, $s) => "COALESCE($s, 0) AS r$k", array_keys($sum), $sum)) .
                                 " FROM maternity WHERE $dcol >= ? AND $dcol < ?", [$this->from, $this->next])[0] ?? [];
                foreach ($sum as $k => $_) $out[$k] = (int) ($r["r$k"] ?? 0);
            }
            if ($this->hasTable('maternity_transfer')) {
                $out[8] = $this->one("SELECT COUNT(*) FROM maternity_transfer t WHERE t.transfer_datetime >= ? AND t.transfer_datetime < ?"
                    . $this->notDeleted('maternity_transfer', 't'), [$this->from, $this->next]);
            }
            return $out;
        }, $empty);
    }

    /* ----------------------------------------------------------- C. deliveries */
    public function deliveries(): array
    {
        return $this->safe('deliveries', function () {
            require_once __DIR__ . '/../anc/DeliveryReportModel.php';
            return (new DeliveryReportModel($this->db))->getDeliveryStatistics(substr($this->from, 0, 7));
        });
    }

    /* ---------------------------------------------------------- VIII. postnatal */
    public function postnatal(): array
    {
        $empty = [];
        for ($i = 1; $i <= 10; $i++) $empty[$i] = ['mother' => 0, 'newborn' => 0];
        return $this->safe('postnatal', function () use ($empty) {
            if (!$this->hasTable('maternity_cpon')) return $empty;
            // one line per patient: the 4 visit dates + the values the form needs
            $grid = [];
            foreach ($this->rows("SELECT patient_id, section, complaint, cpon1, cpon2, cpon3, cpon4 FROM maternity_cpon
                                   WHERE (section = 'Mother''s Exam' AND complaint = 'Consultation Date')
                                      OR (section = 'Screening' AND complaint IN ('Anemia (Hb value)', 'MUAC', 'Iron / folic acid supplementation'))
                                      OR section IN ('Newborn Exams', 'General Examination to Look for Signs of Danger')") as $r) {
                $pid = (int) $r['patient_id'];
                $key = $r['complaint'] === 'Consultation Date' ? 'date' : ($r['section'] === 'Screening' ? $r['complaint'] : 'newborn');
                for ($v = 1; $v <= 4; $v++) {
                    $val = trim((string) $r["cpon$v"]);
                    if ($val === '') continue;
                    if ($key === 'newborn') $grid[$pid]['newborn'][$v] = true;
                    else $grid[$pid][$key][$v] = $val;
                }
            }
            $out = $empty;
            $num = fn($s) => is_numeric(str_replace(',', '.', (string) $s)) ? (float) str_replace(',', '.', (string) $s) : null;
            foreach ($grid as $g) {
                $inMonth = function (int $v) use ($g) {
                    $d = substr((string) ($g['date'][$v] ?? ''), 0, 10);
                    return $d >= $this->from && $d <= $this->to;
                };
                $nb = $g['newborn'] ?? [];
                $hb = $g['Anemia (Hb value)'] ?? [];
                $muac = $g['MUAC'] ?? [];
                $iron = $g['Iron / folic acid supplementation'] ?? [];
                foreach ([1 => 1, 2 => 4, 3 => 5, 4 => 6] as $visit => $row) {
                    if (!$inMonth($visit)) continue;
                    $out[$row]['mother']++;
                    if (!empty($nb[$visit])) $out[$row]['newborn']++;
                }
                if ($inMonth(1)) {
                    if (isset($hb[1])) $out[2]['mother']++;
                    if (isset($iron[1]) && stripos($iron[1], 'yes') === 0) $out[3]['mother']++;
                    if (($h = $num($hb[1] ?? null)) !== null && $h < 9.5) $out[10]['mother']++;
                }
                if ($inMonth(4)) {
                    if (isset($muac[4])) $out[7]['mother']++;
                    if (($m = $num($muac[4] ?? null)) !== null && $m < 21) $out[8]['mother']++;
                    if (isset($hb[4])) $out[9]['mother']++;
                    if (($h = $num($hb[4] ?? null)) !== null && $h < 9.5 && !(($h1 = $num($hb[1] ?? null)) !== null && $h1 < 9.5 && $inMonth(1))) $out[10]['mother']++;
                }
            }
            return $out;
        }, $empty);
    }

    /* ---------------------------------------------------------- IX. vaccination */
    public function vaccination(): array
    {
        return $this->safe('vaccination', function () {
            $out = ['bcg' => 0, 'p0' => 0];
            if (!$this->hasTable('newborn_details') || !$this->hasColumn('newborn_details', 'bcg')) return $out;
            $r = $this->rows("SELECT COALESCE(SUM(bcg = 1), 0) bcg, COALESCE(SUM(polio = 1), 0) p0 FROM newborn_details
                               WHERE date_time_delivery >= ? AND date_time_delivery < ?", [$this->from, $this->next])[0] ?? [];
            return ['bcg' => (int) ($r['bcg'] ?? 0), 'p0' => (int) ($r['p0'] ?? 0)];
        }, ['bcg' => 0, 'p0' => 0]);
    }

    /* ------------------------------------------------------- X. family planning */
    /** Same counting as fp/api/hmis.php (the FP module's own HMIS report). Keys = report rows. */
    public function familyPlanning(): array
    {
        $empty = ['rows' => [], 'ages' => ['15-19' => 0, '20-24' => 0, '25+' => 0]];
        return $this->safe('fp', function () use ($empty) {
            if (!$this->hasTable('fp_consultations')) return $empty;
            $mx = "COALESCE(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(form_data, '$.\"chosen-method\"')), 'null'), chosen_method)";
            $px = "NULLIF(JSON_UNQUOTE(JSON_EXTRACT(form_data, '$.\"method-product\"')), 'null')";
            $canon = ['pill' => 'pc', 'inject' => 'inj', 'implant' => 'imp', 'iud' => 'cu', 'condom' => 'bar', 'natural' => 'mao', 'perm' => 'ccv'];
            $products = ['inj' => ['depo', 'dmpasc', 'nor'], 'imp' => ['implanon', 'jadelle'], 'bar' => ['male', 'female']];
            $known = ['pc', 'pp', 'inj', 'imp', 'cu', 'lng', 'mao', 'mama', 'col', 'bar', 'ccv'];
            $key = function ($raw, $prod) use ($canon, $products, $known) {
                if ($raw === null || $raw === '') return null;
                $m = in_array($raw, $known, true) ? $raw : ($canon[$raw] ?? null);
                if ($m === null) return null;
                if (!isset($products[$m])) return $m;
                $prod = trim((string) $prod);
                return $m . '_' . (in_array($prod, $products[$m], true) ? $prod : $products[$m][0]);   // no product: the family's first row, as the FP report does
            };
            $rows = [];
            $mk = function ($k) use (&$rows) { if (!isset($rows[$k])) $rows[$k] = ['newAcceptors' => 0, 'ppfp' => 0, 'newUsers' => 0, 'stopped' => 0, 'activeEnd' => 0]; return $k; };
            $first = []; $firstKey = []; $prev = []; $acceptors = [];
            /* 30 Nov 2026: the same hybrid counting as the FP module's own HMIS report
               (fp/api/hmis.php) - an explicit staff classification (user_category) wins
               over record-position inference; legacy rows without a category fall back
               to first-ever / first-of-key inference. The two reports never disagree. */
            $countedMonth = [];
            foreach ($this->rows("SELECT patient_id, consult_date, consult_type, user_category, $mx AS mkey, $px AS product FROM fp_consultations
                                   WHERE status = 'completed' ORDER BY patient_id, consult_date, id") as $c) {
                $pid = (int) $c['patient_id'];
                $k = $key($c['mkey'], $c['product']);
                $in = $c['consult_date'] >= $this->from && $c['consult_date'] <= $this->to;
                if ($k !== null) {
                    $isFirstEver = !isset($first[$pid]);
                    if ($isFirstEver) $first[$pid] = 1;
                    $fk = $pid . '|' . $k;
                    $isFirstOfKey = !isset($firstKey[$fk]);
                    if ($isFirstOfKey) $firstKey[$fk] = 1;
                    if ($in) {
                        $cat = trim((string) ($c['user_category'] ?? ''));
                        if ($cat === 'new_accepter') {
                            if (!isset($countedMonth[$fk . '|a'])) {
                                $countedMonth[$fk . '|a'] = true;
                                $rows[$mk($k)]['newAcceptors']++;
                                $acceptors[$pid] = true;
                            }
                            if (!isset($countedMonth[$fk . '|u'])) {
                                $countedMonth[$fk . '|u'] = true;
                                $rows[$mk($k)]['newUsers']++;
                            }
                        } elseif ($cat === 'new_user') {
                            if (!isset($countedMonth[$fk . '|u'])) {
                                $countedMonth[$fk . '|u'] = true;
                                $rows[$mk($k)]['newUsers']++;
                            }
                        } elseif ($cat === 'active_user') {
                            /* explicit continuing user: neither new acceptor nor new user */
                        } else {
                            if ($isFirstEver) { $rows[$mk($k)]['newAcceptors']++; $acceptors[$pid] = true; }
                            if ($isFirstOfKey) $rows[$mk($k)]['newUsers']++;
                        }
                    }
                }
                if ($in && stripos((string) $c['consult_type'], 'removal') !== false) {
                    $rk = $prev[$pid] ?? $k;
                    if ($rk !== null) $rows[$mk($rk)]['stopped']++;
                }
                if ($k !== null) $prev[$pid] = $k;
            }
            if ($this->hasTable('fp_v_deliveries')) {
                foreach ($this->rows("SELECT DISTINCT fc.patient_id, $mx AS mkey, $px AS product FROM fp_consultations fc
                                       JOIN fp_v_deliveries d ON d.patient_id = fc.patient_id AND fc.consult_date >= d.delivery_date
                                        AND fc.consult_date <= COALESCE(d.discharge_date, DATE_ADD(d.delivery_date, INTERVAL 3 DAY))
                                      WHERE fc.status = 'completed' AND fc.chosen_method IS NOT NULL AND fc.consult_date BETWEEN ? AND ?", [$this->from, $this->to]) as $c)
                    if (($k = $key($c['mkey'], $c['product'])) !== null) $rows[$mk($k)]['ppfp']++;
            }
            if ($this->hasTable('fp_enrollments')) {
                foreach ($this->rows("SELECT e.current_method AS canon,
                        (SELECT $mx FROM fp_consultations fc WHERE fc.patient_id = e.patient_id AND fc.status = 'completed' AND fc.chosen_method IS NOT NULL AND fc.consult_date <= ? ORDER BY fc.consult_date DESC, fc.id DESC LIMIT 1) AS mkey,
                        (SELECT $px FROM fp_consultations fc WHERE fc.patient_id = e.patient_id AND fc.status = 'completed' AND fc.chosen_method IS NOT NULL AND fc.consult_date <= ? ORDER BY fc.consult_date DESC, fc.id DESC LIMIT 1) AS product
                      FROM fp_enrollments e WHERE e.status = 'Active' AND e.current_method IS NOT NULL AND e.enrolled_date <= ?", [$this->to, $this->to, $this->to]) as $r)
                    if (($k = $key($r['mkey'] ?: $r['canon'], $r['product'])) !== null) $rows[$mk($k)]['activeEnd']++;
            }
            /* Age in whole years at month end, computed in PHP like the FP module does:
               patients.age is not reliably ISO - besides 'YYYY-MM-DD' the register carries
               '1968-1-1' and even '15-05-1985' (DD-MM-YYYY), which SQL TIMESTAMPDIFF parses
               to NULL and silently drops from every band. strtotime reads them all. */
            $ageAtEnd = function ($raw) {
                $v = trim((string) $raw);
                if ($v === '' || $v === '0000-00-00') return null;
                if (ctype_digit($v)) { $n = (int) $v; return ($n > 0 && $n < 130) ? $n : null; }
                $ts = strtotime($v);
                if ($ts === false) return null;
                $years = (int) floor((strtotime($this->to) - $ts) / 31557600);
                return ($years >= 0 && $years < 130) ? $years : null;
            };
            $ages = ['15-19' => 0, '20-24' => 0, '25+' => 0];
            if ($acceptors) {
                foreach ($this->rows("SELECT age FROM patients WHERE patient_id IN (" . implode(',', array_map('intval', array_keys($acceptors))) . ")") as $p) {
                    $a = $ageAtEnd($p['age'] ?? null);
                    if ($a === null) continue;
                    if ($a <= 19) $ages['15-19']++; elseif ($a <= 24) $ages['20-24']++; else $ages['25+']++;
                }
            }

            /* Section B rows 2-5 (form page 23) - the same counting rules as the FP module's own
               HMIS report (fp/api/hmis.php), so the two reports never disagree:
                 2 emergency contraceptives : not captured by the consultation form - null
                 3 post-abortion FP         : criterion A9 answered Y on the month's method consultation
                 4 partner accompanied     : the consultation's "accompanied-by" answer
                 5 active modern users     : active enrollments at month end, auto-observation excluded */
            $bucket = function (array $patientIds) use ($ageAtEnd) {
                $out = ['15-19' => 0, '20-24' => 0, '25+' => 0];
                $ids = array_values(array_unique(array_map('intval', $patientIds)));
                if (!$ids) return $out;
                foreach ($this->rows("SELECT age FROM patients WHERE patient_id IN (" . implode(',', $ids) . ")") as $p) {
                    $a = $ageAtEnd($p['age'] ?? null);
                    if ($a === null) continue;
                    if ($a <= 19) $out['15-19']++; elseif ($a <= 24) $out['20-24']++; else $out['25+']++;
                }
                return $out;
            };

            $postAbortion = [];
            if ($this->hasTable('fp_consultation_eligibility')) {
                foreach ($this->rows("SELECT DISTINCT fc.patient_id
                                        FROM fp_consultations fc
                                        JOIN fp_consultation_eligibility el
                                          ON el.consultation_id = fc.id AND el.criterion_code = 'A9' AND el.answer = 'Y'
                                       WHERE fc.status = 'completed' AND fc.chosen_method IS NOT NULL
                                         AND fc.consult_date >= ? AND fc.consult_date <= ?", [$this->from, $this->to]) as $r)
                    $postAbortion[] = (int) $r['patient_id'];
            }

            $accompanied = [];
            foreach ($this->rows("SELECT DISTINCT patient_id FROM fp_consultations
                                   WHERE status = 'completed' AND consult_date >= ? AND consult_date <= ?
                                     AND JSON_UNQUOTE(JSON_EXTRACT(form_data, '$.\"accompanied-by\"')) = 'Yes'", [$this->from, $this->to]) as $r)
                $accompanied[] = (int) $r['patient_id'];

            $activeModern = [];
            if ($this->hasTable('fp_enrollments')) {
                foreach ($this->rows("SELECT e.patient_id, e.current_method AS canon,
                        (SELECT $mx FROM fp_consultations fc WHERE fc.patient_id = e.patient_id AND fc.status = 'completed' AND fc.chosen_method IS NOT NULL AND fc.consult_date <= ? ORDER BY fc.consult_date DESC, fc.id DESC LIMIT 1) AS mkey
                      FROM fp_enrollments e WHERE e.status = 'Active' AND e.current_method IS NOT NULL AND e.enrolled_date <= ?", [$this->to, $this->to]) as $r) {
                    $k = $key($r['mkey'] ?: $r['canon'], null);
                    $fam = $k !== null ? preg_replace('/_(depo|dmpasc|nor|implanon|jadelle|male|female)$/', '', $k) : null;
                    if ($fam !== null && $fam !== 'mao') $activeModern[] = (int) $r['patient_id'];
                }
            }

            return ['rows' => $rows, 'ages' => $ages, 'ageRows' => [
                'newAcceptors'            => $ages,
                'emergencyContraceptives' => null,
                'postAbortionFp'          => $bucket($postAbortion),
                'partnerAccompanied'      => $bucket($accompanied),
                'activeModernUsers'       => $bucket($activeModern),
            ]];
        }, $empty);
    }

    /* ---------------------------------------------------------- XI. laboratory */
    /** Exam rules: key => [exam name pattern, positive-result pattern on the comment (null = result code 1)] */
    public static function labRules(): array
    {
        $smear = '/smear|goutte [eé]paisse|thin film|thick film|blood film|frottis/i';
        return [
            'smear'      => [$smear, null],
            'smear_pf'   => [$smear, '/falc/i'],
            'smear_pm'   => [$smear, '/malari(ae|a\b)|\bp\.?\s*m\b/i'],
            'smear_pv'   => [$smear, '/vivax/i'],
            'smear_pk'   => [$smear, '/knowles/i'],
            'rdt'        => ['/(malaria|palu).*(rapid|tdr|rdt)|(rapid|tdr|rdt).*(malaria|palu)|ag malaria/i', null],
            'stool'      => ['/stool|selle|copro|fecal|faecal|kaop/i', null],
            'urine_sug'  => ['/(dipstick|urine|urinary).*(glucose|sugar|sucre)|glycosur/i', null],
            'urine_alb'  => ['/(dipstick|urine|urinary).*(albumin|protein)|proteinur|albuminur/i', null],
            'urine_preg' => ['/pregnan|grossesse|\bhcg\b|\bbhcg/i', null],
            'swab_gram'  => ['/(swab|[eé]couvillon).*(stain|gram|coloration)|gram.*(swab|vagin|ur[eé]thr)/i', null],
            'swab_fresh' => ['/swab|[eé]couvillon|vaginal|ur[eé]thral|cervical/i', null],
            'urine_fresh'=> ['/urinalysis|urine (sed|micro|exam|fresh)|sediment urin|ecbu/i', null],
            'urine_gram' => ['/urine.*gram|gram.*urine/i', null],
            'rpr'        => ['/rpr|vdrl|syphil|tpha/i', null],
            'hiv'        => ['/^(?!.*(viral|load|pcr|dna|charge)).*\b(hiv|vih)\b/i', null],
            'esr'        => ['/sedimentation|\besr\b|\bvs\b/i', null],
            'fbc'        => ['/full blood|\bfbc\b|\bnfs\b|hemogram|h[eé]mogramme|\bcbc\b/i', null],
            'alat'       => ['/alat|sgpt|\bgpt\b|\balt\b/i', null],
            'creat'      => ['/cr[eé]atinin/i', null],
            'glucose'    => ['/glucose|glyc[eé]mie|blood sugar|capillary.*sugar|hba1c|glyqu/i', null],
            'amylase'    => ['/amylas/i', null],
            'cd4'        => ['/\bcd ?4\b/i', null],
            'crag'       => ['/crag|cryptococ/i', null],
            'hbv'        => ['/^(?!.*(viral|load|pcr|charge)).*(hbs ?ag|hepatitis b|\bhbv\b|h[eé]patite b)/i', null],
            'hcv'        => ['/^(?!.*(viral|load|pcr|charge)).*(hcv|hepatitis c|h[eé]patite c)/i', null],
            'csf'        => ['/\bcsf\b|\blcr\b|c[eé]r[eé]bro.?spin|lumbar/i', null],
            'outbreak'   => ['/covid|sars|rift valley|ebola|marburg|cholera|influenza|mpox|monkeypox/i', null],
        ];
    }

    /** Stool parasites (positive stool exams, read from the result comment) */
    public static function stoolParasites(): array
    {
        return [
            'ascaris'    => '/ascar/i',
            'trichuris'  => '/trichur|tricoc|trichoc/i',
            'hookworm'   => '/ankylos|hookworm|necator/i',
            'schisto'    => '/schisto|bilharz/i',
            'taenia'     => '/t(a)?enia|solium|saginata/i',
            'entamoeba'  => '/entamo|histolyt|amib/i',
            'giardia'    => '/giard|lamblia/i',
            'enterobius' => '/enterob|oxyur/i',
            'strongy'    => '/strongy|anguill/i',
            'trichomonas'=> '/trichomonas/i',
        ];
    }

    public function laboratory(): array
    {
        $rules = self::labRules();
        $empty = ['exams' => [], 'para' => [], 'total' => ['u5' => 0, 'o5' => 0, 'all' => 0]];
        return $this->safe('laboratory', function () use ($rules, $empty) {
            if (!$this->hasTable('lab_results')) return $empty;
            $z = fn() => ['u5' => 0, 'o5' => 0, 'all' => 0, 'pos' => 0, 'neg' => 0];
            $ex = [];
            foreach (array_keys($rules) as $k) $ex[$k] = $z();
            $ex['other'] = $z();
            $para = [];
            foreach (array_merge(array_keys(self::stoolParasites()), ['other']) as $k) $para[$k] = ['a0_4' => 0, 'a5_15' => 0, 'a16' => 0];
            $tot = ['u5' => 0, 'o5' => 0, 'all' => 0];
            $speciesKeys = ['smear_pf', 'smear_pm', 'smear_pv', 'smear_pk'];
            foreach ($this->rows("SELECT a.act, lr.pos_neg_result res, lr.comment, p.sex, TIMESTAMPDIFF(YEAR, p.age, lr.date) age
                                    FROM lab_results lr
                                    JOIN acts a ON a.act_id = lr.exam_id
                                    LEFT JOIN patients p ON p.patient_id = lr.client_id
                                   WHERE lr.date >= ? AND lr.date < ? AND (lr.pos_neg_result IS NULL OR lr.pos_neg_result <> 4)" . $this->notDeleted('lab_results', 'lr'),
                                 [$this->from, $this->next]) as $r) {
                $name = (string) $r['act'];
                $comment = (string) $r['comment'];
                $age = $r['age'] === null ? null : (int) $r['age'];
                $band = ($age !== null && $age < 5) ? 'u5' : 'o5';
                /* a smear whose result type is 2 ("other") is a positive: the laboratory writes
                   plasmodium positives as species/density notes (P.FALC.TROPHO++) under that type,
                   while every negative smear is type 3 - so no comment parsing is needed here. */
                $isPos = (int) $r['res'] === 1
                      || ((int) $r['res'] === 2 && preg_match($rules['smear'][0], $name));
                $isNeg = (int) $r['res'] === 3;
                $tot['all']++; $tot[$band]++;
                $hit = false;
                foreach ($rules as $k => [$re, $posRe]) {
                    if (in_array($k, $speciesKeys, true)) continue;
                    if (!preg_match($re, $name)) continue;
                    // a vaginal / urethral swab: the female / male patient tells which line
                    $hit = true;
                    $ex[$k]['all']++; $ex[$k][$band]++;
                    if ($isPos) $ex[$k]['pos']++;
                    if ($isNeg) $ex[$k]['neg']++;
                    if ($k === 'smear' && $isPos) {
                        /* in Rwanda every positive smear is P. falciparum - and in this register no
                           positive smear has ever named another species - so the falciparum line
                           carries every positive, keeping it equal to the parent row's positives.
                           An explicit vivax/malariae/knowlesi note would still land on its own line. */
                        $ex['smear_pf']['all']++; $ex['smear_pf'][$band]++; $ex['smear_pf']['pos']++;
                        foreach (['smear_pm', 'smear_pv', 'smear_pk'] as $sk) if (preg_match($rules[$sk][1], $comment)) { $ex[$sk]['all']++; $ex[$sk][$band]++; $ex[$sk]['pos']++; }
                    }
                    if ($k === 'stool' && ($isPos || ((int) $r['res'] === 2 && $comment !== ''))) {
                        $ab = $age === null ? 'a16' : ($age <= 4 ? 'a0_4' : ($age <= 15 ? 'a5_15' : 'a16'));
                        $found = false;
                        foreach (self::stoolParasites() as $pk => $pre) if (preg_match($pre, $comment)) { $para[$pk][$ab]++; $found = true; }
                        if (!$found && $isPos) $para['other'][$ab]++;
                    }
                    if (in_array($k, ['swab_fresh', 'swab_gram'], true)) {
                        $line = (strtoupper((string) $r['sex']) === 'M' || (string) $r['sex'] === '1') ? 'ureth' : 'vag';
                        $kk = $k . '_' . $line;
                        $ex[$kk] = $ex[$kk] ?? $z();
                        $ex[$kk]['all']++; $ex[$kk][$band]++;
                        if ($isPos) $ex[$kk]['pos']++;
                        if ($isNeg) $ex[$kk]['neg']++;
                        if (preg_match('/diplo/i', $comment)) { $d = 'diplo_' . $line; $ex[$d] = $ex[$d] ?? $z(); $ex[$d]['all']++; $ex[$d][$band]++; $ex[$d]['pos']++; }
                    }
                    break;   // first matching rule wins (rules are ordered from the most specific)
                }
                if (!$hit) { $ex['other']['all']++; $ex['other'][$band]++; if ($isPos) $ex['other']['pos']++; if ($isNeg) $ex['other']['neg']++; }
            }
            return ['exams' => $ex, 'para' => $para, 'total' => $tot];
        }, $empty);
    }

    /* ----------------------------------------------------------- XII. financial */
    /** Form row => insurance names (upper case, as in the insurances table) */
    public static function financeRows(): array
    {
        return [
            1 => ['Mituelle RSSB', ['MUSA', 'CBHI', 'MUTUELLE']],
            2 => ['RAMA-RSSB', ['RSSB', 'RAMA']],
            3 => ['MMI', ['MMI']],
            4 => ['SOLAS', ['SORAS', 'SOLAS']],
            5 => ['RADIANT', ['RADIANT']],
            6 => ['SAHAM', ['SAHAM', 'SANLAM']],
            7 => ['UAP Rwanda', ['UAP', 'OLD MUTUAL']],
            8 => ['Britam Insurance', ['BRITAM']],
            9 => ['Prime Insurance', ['PRIME']],
            10 => ['Mituelle UR', ['UR']],
            11 => ['FARG', ['FARG']],
        ];
    }

    public function finance(): array
    {
        $empty = array_fill(1, 16, 0.0) + ['total' => 0.0];
        return $this->safe('finance', function () use ($empty) {
            $map = [];
            foreach (self::financeRows() as $row => [, $names]) foreach ($names as $n) $map[$n] = $row;
            $out = $empty;
            $extra = $this->hasColumn('orders', 'status') ? ' AND (o.status IS NULL OR o.status <> 1)' : '';
            foreach ($this->rows("SELECT UPPER(TRIM(COALESCE(i.insurance, ''))) ins, COALESCE(ip.percentage, 0) pct, o.insured,
                                         SUM(o.quantity * o.unityp) amount
                                    FROM orders o
                                    JOIN patients p ON p.patient_id = o.client_id
                                    LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
                                    LEFT JOIN insurances i ON i.id = ip.insu_id
                                   WHERE o.date >= ? AND o.date < ? AND o.item <> 288" . $this->notDeleted('orders', 'o') . $extra . "
                                   GROUP BY ins, pct, o.insured", [$this->from, $this->next]) as $r) {
                $amount = (float) $r['amount'];
                if ($amount == 0.0) continue;
                $ins = $r['ins'];
                if ($ins === 'PRIVE' || $ins === 'PRIVATE' || $ins === '' || (int) $r['insured'] !== 1) {
                    $out[13] += $amount;                         // paid in full by the patient
                    continue;
                }
                $pct = max(0, min(100, (int) $r['pct']));       // the patient's co-payment share (5 %, 10 %, 15 % ...)
                $row = $map[$ins] ?? 16;                         // INDIGENT, PRISONER, UBF, EDEN CARE ... = other revenues
                $out[$row] += $amount * (100 - $pct) / 100;
                $out[12] += $amount * $pct / 100;
            }
            foreach ($out as $k => $v) if ($k !== 'total') $out['total'] += $v;
            return $out;
        }, $empty);
    }
}
