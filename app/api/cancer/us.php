<?php
/** POST breast US request (action=request) or report (action=report) */
require_once __DIR__ . '/_api.php';
cancer_api(null, function ($c, $in, $a) {
    if ($a === 'report') {
        return $c->usReportSave($in);
    }

    return $c->usRequestSave($in);
});
