<?php

/**
 * api/invoices/getFactures.php
 *
 * Returns, for each period, the total billed amount per insurance category
 * (with the same TM/ambulance adjustments you had in HTML),
 * plus a grand-total for that period.
 *
 * Now each metric appears twice side-by-side:
 *   - raw: as a number
 *   - *_formatted: as a “### FRW” string
 *
 * @package Medisoft\APIs\invoices
 */

session_start();
header('Content-Type: application/json');

// DEV error reporting (disable in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../config/db.php';

/** Send JSON and exit */
function sendResponse(string $status, $data): void
{
    echo json_encode(['status' => $status, 'data' => $data]);
    exit;
}

try {
    // 1) Gather periods
    $periods = $pdo
        ->query("SELECT DISTINCT period FROM orders ORDER BY period DESC")
        ->fetchAll(PDO::FETCH_COLUMN);

    $out = [];

    $orderStmt = $pdo->prepare("
        SELECT o.type,o.quantity,o.unityp,o.insured,o.item,c.insurance,c.categorie
          FROM orders o
          JOIN clients c ON o.client_id = c.client_id
         WHERE o.period = :period
    ");

    foreach ($periods as $period) {
        // initialize
        $tm = $tm_amb = $tm_tot = 0;
        $musa = $rssb_rama = $mmi = $mediplan = $sanlam = $prime = $radiant =
            $compassion = $indigents = $prive = $save_the_children = $misur =
            $prisoner = $ubf = $eden_care = 0;

        $orderStmt->execute(['period' => $period]);
        while ($r = $orderStmt->fetch(PDO::FETCH_ASSOC)) {
            $ins = $r['insurance'];
            $cat = (int)$r['categorie'];
            $type = $r['type'];
            $qty = (float)$r['quantity'];
            $up  = (float)$r['unityp'];
            $amt = $qty * $up;

            switch ($ins) {
                case 'MUSA':
                    if ($type === 'TM' && $r['insured'] == 0 && $r['item'] === 'MUSA-TM') {
                        $tm += 200;
                    }
                    if ($type === 'ambulance' && $r['insured'] == 1 && $cat > 1) {
                        $tm_amb += $amt;
                    }
                    if ($r['insured'] == 1) {
                        $musa += $amt;
                    }
                    break;
                case 'RSSB':
                case 'RAMA':
                    $rssb_rama += $amt;
                    break;
                case 'MMI':
                    if ($r['insured'] == 1) $mmi += $amt;
                    break;
                case 'MEDIPLAN':
                    $mediplan += $amt;
                    break;
                case 'SANLAM':
                    $sanlam += $amt;
                    break;
                case 'PRIME':
                    $prime += $amt;
                    break;
                case 'RADIANT':
                    $radiant += $amt;
                    break;
                case 'COMPASSION':
                    $compassion += $amt;
                    break;
                case 'INDIGENT':
                case 'INDIGENTS':
                    $indigents += $amt;
                    break;
                case 'PRIVE':
                    $prive += $amt;
                    break;
                case 'ALIGHT/UNHCR':
                    $save_the_children += $amt;
                    break;
                case 'MIS.UR':
                case 'UR':
                    $misur += $amt;
                    break;
                case 'PRISONER':
                    $prisoner += $amt;
                    break;
                case 'UBF':
                    $ubf += $amt;
                    break;
                case 'EDEN CARE':
                    $eden_care += $amt;
                    break;
                case 'GBV':
                    $gbv += $amt;
                    break;
            }
        }

        // apply % adjustments
        $rssb_rama   *= 0.85;
        $mmi         *= 0.85;
        $mediplan    *= 0.90;
        $sanlam      *= 0.90;
        $radiant     *= 0.90;
        // TM totals
        $tm_tot      = $tm + ($tm_amb * 0.10);
        $tm_amb     *= 0.10;

        // grand total
        $grand = array_sum([
            $musa,
            $rssb_rama,
            $mmi,
            $mediplan,
            $sanlam,
            $prime,
            $radiant,
            $compassion,
            $indigents,
            $prive,
            $save_the_children,
            $misur,
            $prisoner,
            $ubf,
            $eden_care,
            $gbv,
        ]);

        // push results
        $out[] = [
            'period'                => $period,
            'tm'                    => number_format($tm, 0) . ' FRW',
            'tm_amb'                => number_format($tm_amb, 0) . ' FRW',
            'tm_total'              => number_format($tm_tot, 0) . ' FRW',
            'musa'                  => number_format($musa, 0) . ' FRW',
            'rssb_rama'             => number_format($rssb_rama, 0) . ' FRW',
            'mmi'                   => number_format($mmi, 0) . ' FRW',
            'mediplan'              => number_format($mediplan, 0) . ' FRW',
            'sanlam'                => number_format($sanlam, 0) . ' FRW',
            'prime'                 => number_format($prime, 0) . ' FRW',
            'radiant'               => number_format($radiant, 0) . ' FRW',
            'compassion'            => number_format($compassion, 0) . ' FRW',
            'indigents'             => number_format($indigents, 0) . ' FRW',
            'prive'                 => number_format($prive, 0) . ' FRW',
            'save_children'         => number_format($save_the_children, 0) . ' FRW',
            'misur'                 => number_format($misur, 0) . ' FRW',
            'prisoner'              => number_format($prisoner, 0) . ' FRW',
            'ubf'                   => number_format($ubf, 0) . ' FRW',
            'eden_care'             => number_format($eden_care, 0) . ' FRW',
            'gbv'                   => number_format($gbv, 0) . ' FRW',
            'grand_total'           => number_format($grand, 0) . ' FRW',
        ];
    }

    sendResponse('success', $out);
} catch (PDOException $e) {
    sendResponse('error', 'Database error: ' . $e->getMessage());
}
