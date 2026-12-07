<?php
/** POST cervical encounter or follow-up (?action=followup or body.followup=1) */
require_once __DIR__ . '/_api.php';
cancer_api(null, function ($c, $in, $a) {
    if ($a === 'followup' || !empty($in['followup'])) {
        $in['followup'] = 1;
    }

    return $c->cervicalSave($in);
});
