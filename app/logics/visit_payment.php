<?php
/**
 * app/logics/visit_payment.php
 *
 * The payment rules for one patient visit, used by app/api/pay_visit.php (the payment panel in the Invoice
 * step of the care modal, every consultation). They are the rules Billing Details already applies, put in
 * one place so a consultation charges exactly what the cashier's page would:
 *
 *   who pays what      app/api/make_receipt.php          (amounts, per insurance and category)
 *   MUSA percentage    app/logics/musa_insurance_billing.php  (Settings > Insurance Billing)
 *   TM ticket          TM-MUSA, 200 Frw, MUSA categories 2 and 3, Ticket Moderateur mode only
 *                      (billing/details.php: unityp 200, button disabled for category 1)
 *   receipt            Complete::insertTmAndReceipt()    (app/api/insert_tm_and_receipt.php)
 *
 * This file only DECIDES (pure functions); nothing here writes to the database.
 */

const VP_TM_TICKET_AMOUNT = 200;

/** The patient with the insurance as billing reads it: patients.insurance_id -> insurance_patients -> insurances. */
function vp_patient(PDO $pdo, int $clientId): ?array
{
    $st = $pdo->prepare("
        SELECT p.patient_id, p.beneficiary, p.tel, p.insurance_id, i.insurance, ip.categorie, ip.percentage
        FROM patients p
        LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
        LEFT JOIN insurances i ON i.id = ip.insu_id
        WHERE p.patient_id = ? LIMIT 1");
    $st->execute([$clientId]);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    return $r ?: null;
}

/** make_receipt.php's "cat": the MUSA category (1-3) for MUSA, the insurance percentage for everything else. */
function vp_cat(array $patient): float
{
    return strtoupper((string) ($patient['insurance'] ?? '')) === 'MUSA'
        ? (float) ($patient['categorie'] ?? 0)
        : (float) ($patient['percentage'] ?? 0);
}

/** Frw, whole number, rounded (Irembo and the TM order take whole francs). */
function vp_frw($v): int
{
    return (int) round((float) $v);
}

/**
 * @param array  $b   the make_receipt.php answer for this patient/date (unpaid lines)
 * @param string $insu insurance name, 'PRIVE' when the patient has none
 * @param float  $cat  vp_cat()
 * @return array{due:float,tm_post:int,amb_post:int,ticket_pending:bool,ticket_amount:int,total_tm:float,rules:string[]}
 */
function vp_plan(array $b, string $insu, float $cat): array
{
    $insu  = strtoupper(trim($insu)) ?: 'PRIVE';
    $due   = (float) ($b['total_global'] ?? 0);
    $tm    = (float) ($b['total_tm'] ?? 0);
    $amb   = (float) ($b['tm_ambulance'] ?? 0);
    $notIn = (float) ($b['total_not_insured'] ?? 0);
    $pct   = !empty($b['musa_percentage_mode']);
    $share = (int) ($b['musa_patient_percentage'] ?? 0);
    $rules = [];
    $pending = false;
    $tmPost = 0;

    if ($insu === 'PRIVE') {
        $rules[] = 'PRIVE: the patient pays every line, insured or not, and the whole ambulance.';
        $tmPost = 0;
    } elseif ($insu === 'MUSA') {
        if ($pct) {
            $rules[] = 'MUSA, percentage mode (Settings): the patient pays ' . $share . '% of the insured lines'
                     . ($cat == 1 ? ', and category 1 pays nothing on them.' : '.');
            $tmPost = vp_frw($tm);
        } elseif ($cat == 2 || $cat == 3) {
            $rules[] = 'MUSA category ' . (int) $cat . ', Ticket modérateur mode: the TM-MUSA ticket of ' . VP_TM_TICKET_AMOUNT . ' Frw applies.';
            if ($tm <= 0 && empty($b['paid'])) {   // not on the visit yet: it is added when the payment is made (never on a settled visit)
                $pending = true;
                $tm = (float) VP_TM_TICKET_AMOUNT;
                $due += VP_TM_TICKET_AMOUNT;
            }
            $tmPost = vp_frw($tm);
        } else {
            $rules[] = 'MUSA category 1: the insurance covers the insured lines, no ticket modérateur.';
            $tmPost = 0;
        }
    } else {
        $rules[] = $insu . ': the patient pays ' . rtrim(rtrim(number_format($cat, 2, '.', ''), '0'), '.') . '% of the insured total.';
        $tmPost = vp_frw($tm);
    }

    if ($amb > 0) {
        $rules[] = $insu === 'PRIVE'
            ? 'Ambulance: paid in full by the patient.'
            : ($insu === 'MUSA' ? 'Ambulance: the patient pays 10% (ticket modérateur).'
                                : 'Ambulance: the patient pays ' . rtrim(rtrim(number_format($cat, 2, '.', ''), '0'), '.') . '%.');
    }
    if ($notIn > 0) {
        $rules[] = 'Lines the insurance does not cover are paid in full by the patient.';
    }

    return [
        'due'            => round($due, 2),
        'tm_post'        => $tmPost,
        'amb_post'       => vp_frw($amb),
        'ticket_pending' => $pending,
        'ticket_amount'  => VP_TM_TICKET_AMOUNT,
        'total_tm'       => round($tm, 2),
        'rules'          => $rules,
    ];
}

/** Why the visit cannot be paid from here, or '' when it can. */
function vp_block_reason(array $b, array $plan): string
{
    $lines = count((array) ($b['orders_insured'] ?? [])) + count((array) ($b['orders_not_insured'] ?? [])) + count((array) ($b['orders_ambulance'] ?? []));
    if (!empty($b['paid'])) {
        return $lines > 0 ? 'This visit is already settled.' : 'Nothing is billed yet, so there is nothing to pay.';
    }
    if ($lines === 0) return 'Nothing is billed yet, so there is nothing to pay.';
    if ($plan['due'] < 0 || !is_finite($plan['due'])) return 'The amount due could not be read.';
    return '';
}

/** A valid Rwanda mobile number (MTN 078/079, Airtel 072/073), 07xxxxxxxx, or null. */
function vp_phone($raw): ?string
{
    $d = preg_replace('~\D~', '', (string) $raw);
    if (strpos($d, '2507') === 0 && strlen($d) === 12) $d = substr($d, 2);
    return (preg_match('~^07[2389]\d{7}$~', $d)) ? $d : null;
}
