<?php
/**
 * app/logics/musa_insurance_billing.php
 *
 * The Settings > Insurance Billing rule (settings/insurance-billing.php), in
 * ONE place, for both sides of Billing Details:
 *   - app/api/make_tot_invoice.php  the summary cards (ASSURANCE / TM / TOTAL TO BE PAID)
 *   - app/api/make_receipt.php      the receipt panel, whose TM amount is what
 *                                   PAYER posts and saves as the TM-MUSA order
 * so the patient is always charged what the summary shows.
 *
 * Stored on the address row both endpoints already read (address_id = 1):
 *   address.percentage              1 = Percentage mode, anything else = Ticket Moderateur
 *   address.musa_patient_percentage the patient's share in Percentage mode (the insurer
 *                                   pays the rest); 10 when the column doesn't exist yet,
 *                                   the share Billing used to hardcode.
 * Percentage mode only applies to MUSA patients whose patients.insurance_id is 1, 2
 * or 3 (insurance_patients: MUSA categories 1-3), and only to orders.insured = 1
 * lines; category 1 (insurance_id 1) pays a 0% share of them.
 * orders.client_id = patients.patient_id (as in ClientController::readById).
 * Ticket Moderateur mode is untouched: the existing TM-MUSA order stays the TM.
 */

if (!function_exists('musa_insurance_billing')) {

  /**
   * @param array $address the address row (SELECT *) the caller already fetched
   * @return array{patient_share:int, percentage_mode:bool}
   */
  function musa_insurance_billing(PDO $pdo, array $address, $client_id, $insu)
  {
    $patient_share = isset($address['musa_patient_percentage'])
      ? max(0, min(100, (int) $address['musa_patient_percentage']))
      : 10;

    $stmt = $pdo->prepare("SELECT insurance_id FROM patients WHERE patient_id = :client_id LIMIT 1");
    $stmt->execute(['client_id' => $client_id]);
    $category = (int) $stmt->fetchColumn();
    $eligible = in_array($category, [1, 2, 3], true);

    // MUSA category 1 is fully covered: the patient pays nothing on insured lines
    // (not-insured lines are still billed in full by the callers).
    if ($category === 1) {
      $patient_share = 0;
    }

    return [
      'patient_share'   => $patient_share,
      'percentage_mode' => ($insu === 'MUSA' && $address['percentage'] == 1 && $eligible),
    ];
  }

  /** The patient's part of one insured line in Percentage mode (no division, valid for 0-100). */
  function musa_patient_line_share($lineTotal, $patient_share)
  {
    return round($lineTotal * ($patient_share / 100), 2);
  }
}
