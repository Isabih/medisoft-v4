<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';

/* =============================================================================
   medisoft-acts.php — Fetch Medisoft laboratory acts
   -----------------------------------------------------------------------------
   GET → returns a list of Medisoft acts for mapping and autocomplete.
   ============================================================================= */

safe_endpoint(function (): void {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Fetch acts of type 'laboratoire' from the external Medisoft database
        $m = null;
        try {




            $m = @mysqli_connect(DB_HOST, DB_USER, DB_PASS);
            if ($m) {
                mysqli_select_db($m, DB_NAME);
            }
        } catch (Exception $e) {}
        
        if (!$m) {
            json_response(['ok' => false, 'error' => 'Could not connect to Medisoft DB']);
            return;
        }

        // `isActive` does not exist in every Medisoft build — this endpoint was
        // dying with "Unknown column 'isActive'", which also broke lab->act
        // mapping. Only filter on it when the column is really there.
        $hasActive = false;
        $colRes = mysqli_query($m, "SHOW COLUMNS FROM " . MEDISOFT_DB . ".acts LIKE 'isActive'");
        if ($colRes && mysqli_num_rows($colRes) > 0) { $hasActive = true; }

        $search = trim(query_param('q', ''));
        $sql = "SELECT act_id, act FROM " . MEDISOFT_DB . ".acts WHERE type='laboratoire'";
        if ($hasActive) { $sql .= " AND isActive=1"; }
        if ($search !== '') {
            $escSearch = mysqli_real_escape_string($m, $search);
            $sql .= " AND act LIKE '%$escSearch%'";
        }
        $sql .= " ORDER BY act ASC";

        $res = mysqli_query($m, $sql);
        $acts = [];
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $acts[] = [
                    'act_id' => $row['act_id'],
                    'act' => $row['act']
                ];
            }
        }

        json_response(['ok' => true, 'data' => $acts]);
    }

    require_method(['GET']);
}, 'medisoft-acts');
