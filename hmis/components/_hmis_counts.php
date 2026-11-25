<?php
/* hmis/components/_hmis_counts.php - 25 Nov 2026.
   The diagnosis rows of the HMIS monthly form (E priority problems, F eye/ear/oral, III malaria,
   IV injuries) are counted with the same rule as "HMIS indicators by diagnosis"
   (manager/hmis_indicators.php): each form row = an HMIS indicator = the Medisoft diagnoses mapped to it
   in app/models/hmis/HmisIndicatorModel.php; every recorded diagnosis in the month counts once;
   age in whole years on the day of the diagnosis. Change a mapping there and both pages follow. */

if (!function_exists('hmis_form_counts')) {
    /** All indicator counts for the selected month (loaded once per page) */
    function hmis_form_counts(): array
    {
        static $counts = null;
        if ($counts !== null) return $counts;
        $counts = [];

        $month = $_POST['period'] ?? $_GET['month'] ?? '';
        $month = trim((string) $month, "\"' ");
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = date('Y-m');
        $from = $month . '-01';
        $to = date('Y-m-t', strtotime($from));

        try {
            require_once __DIR__ . '/../../link2.php';
            require_once __DIR__ . '/../../app/models/hmis/HmisIndicatorModel.php';
            $db = (new Database())->connect();
            if ($db instanceof PDO) {
                $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $counts = (new HmisIndicatorModel($db))->getFormCounts($from, $to);
            }
        } catch (Throwable $e) {
            error_log('[hmis form counts] ' . $e->getMessage());
        }
        return $counts;
    }

    /** One figure: hmis_n('Pneumonia', 'u5_m'). Fields: u5_m u5_f o5_m o5_f u5 o5 a0_19_m a0_19_f a20_39_m a20_39_f a40_m a40_f m f total */
    function hmis_n(string $indicator, string $field): int
    {
        $c = hmis_form_counts();
        return (int) ($c[$indicator][$field] ?? 0);
    }

    /** Sum of one field over several indicators (totals rows) */
    function hmis_sum(array $indicators, string $field): int
    {
        $t = 0;
        foreach ($indicators as $i) $t += hmis_n($i, $field);
        return $t;
    }

    /** The other sections (outpatients B-D, hospitalizations, surgery, maternity, PNC, vaccination, FP,
        laboratory, finance): app/models/hmis/HmisFormModel.php, one call per section, cached for the page */
    function hmis_section(string $name): array
    {
        static $model = false, $cache = [];
        if (array_key_exists($name, $cache)) return $cache[$name];
        if ($model === false) {
            $model = null;
            $month = $_POST['period'] ?? $_GET['month'] ?? '';
            $month = trim((string) $month, "\"' ");
            if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = date('Y-m');
            try {
                require_once __DIR__ . '/../../link2.php';
                require_once __DIR__ . '/../../app/models/hmis/HmisFormModel.php';
                $db = (new Database())->connect();
                if ($db instanceof PDO) $model = new HmisFormModel($db, $month);
            } catch (Throwable $e) {
                error_log('[hmis form model] ' . $e->getMessage());
            }
        }
        $cache[$name] = ($model && method_exists($model, $name)) ? (array) $model->$name() : [];
        return $cache[$name];
    }

    /** Whole number for a cell */
    function hmis_v($v): string
    {
        return (string) (int) $v;
    }
}
