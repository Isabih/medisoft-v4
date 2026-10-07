<?php
/**
 * app/logics/musa_insurance_billing.php - the MUSA "Percentage" billing rule,
 * in one place, for every endpoint that bills it:
 *   app/api/make_tot_invoice.php  Billing Details summary
 *   app/api/make_receipt.php      receipt + the TM amount PAYER charges
 *
 * Configured in Settings > Insurance Billing (settings/insurance-coverage.php):
 *   address.percentage = 1           Percentage mode (else Ticket Moderateur)
 *   address.musa_patient_percentage  % of an insured order the patient pays
 *
 * Only applies to MUSA patients (patients.insurance_id -> insurance_patients
 * rows 1-3) on orders with insured = 1; callers decide that, as before.
 *
 * The callers pass different order sets on purpose - same rule, different scope:
 *   make_tot_invoice.php  every non-deleted order of the visit date (the
 *                         invoice: what the insurer and patient owe for the visit)
 *   make_receipt.php      only status = 'finished' orders (not yet paid: what
 *                         PAYER collects now). Paying sets them to status = 1,
 *                         so a later payment for orders added afterwards only
 *                         charges those.
 */

/** The orders types the Percentage rule covers - the insured types the Billing summary bills. */
const MUSA_PERCENTAGE_ORDER_TYPES = ['consultation', 'consommable', 'med', 'laboratoire', 'soins', 'hospitalisation'];

/**
 * Patient percentage from the address row. 10 - the value that used to be
 * hardcoded - until db/migrations/2026_10_07_address_musa_patient_percentage.sql
 * has added the column.
 */
function musa_patient_percentage(array $address): int
{
  return isset($address['musa_patient_percentage']) ? (int) $address['musa_patient_percentage'] : 10;
}

/** Patient's share of one order line (quantity x unit price), rounded like every other line total. */
function musa_patient_share($lineTotal, int $patientPercentage): float
{
  return round($lineTotal * ($patientPercentage / 100), 2);
}

/**
 * Patient's total share of a list of insured orders rows (each with type,
 * quantity, unityp). Rows of other types (TM, ambulance) are not covered by
 * this rule and are skipped.
 */
function musa_patient_share_total(array $orders, int $patientPercentage): float
{
  $total = 0;
  foreach ($orders as $order) {
    if (in_array($order['type'], MUSA_PERCENTAGE_ORDER_TYPES, true)) {
      $total += musa_patient_share($order['quantity'] * $order['unityp'], $patientPercentage);
    }
  }
  return $total;
}
