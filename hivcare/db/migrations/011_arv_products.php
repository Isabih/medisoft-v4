<?php
/**
 * 011 - Seed the Rwanda ARV formulary into the shared pharmacy `products`
 * table so ARV requisitions flow through the standard counter -> store
 * system (req/req_code) and the ARV pharmacy tracks real counter stock.
 *
 * Product descriptions match the ARV Stock Dashboard drug keys 1:1 - that
 * mapping is what lets dispensing decrement stock and requisition receipts
 * update the dashboard without a translation table.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/db_link.php';
$pdo = hiv_pdo();

/* description => [urg_qty/min_qty (risk threshold), unit note in full_desc] */
$arv = [
    'TDF/3TC/DTG' => [900, 'Tenofovir/Lamivudine/Dolutegravir 300/300/50mg tablet'],
    'ABC/3TC + DTG' => [220, 'Abacavir/Lamivudine + Dolutegravir'],
    'TDF/3TC/EFV' => [260, 'Tenofovir/Lamivudine/Efavirenz 300/300/600mg tablet'],
    'ABC/3TC + EFV' => [150, 'Abacavir/Lamivudine + Efavirenz'],
    'AZT/3TC/ATV/r' => [120, 'Zidovudine/Lamivudine + Atazanavir/ritonavir'],
    'AZT/3TC/LPV/r' => [100, 'Zidovudine/Lamivudine + Lopinavir/ritonavir'],
    'AZT/3TC/DTG' => [120, 'Zidovudine/Lamivudine + Dolutegravir'],
    'TDF/3TC/ATV/r' => [120, 'Tenofovir/Lamivudine + Atazanavir/ritonavir'],
    'TDF/3TC/LPV/r' => [100, 'Tenofovir/Lamivudine + Lopinavir/ritonavir'],
    'ABC/3TC/ATV/r' => [90, 'Abacavir/Lamivudine + Atazanavir/ritonavir'],
    'ABC/3TC/LPV/r' => [90, 'Abacavir/Lamivudine + Lopinavir/ritonavir'],
    'DRV/r + DTG + optimized NRTIs' => [45, 'Darunavir/ritonavir + Dolutegravir third-line pack'],
    'RAL/ETV/DRV/r' => [35, 'Raltegravir/Etravirine/Darunavir third-line pack'],
    'AZT + NVP' => [75, 'Zidovudine + Nevirapine paediatric'],
    'AZT + 3TC + NVP' => [75, 'Zidovudine/Lamivudine/Nevirapine paediatric'],
    'NVP prophylaxis' => [60, 'Nevirapine syrup for infant prophylaxis'],
    'Cotrimoxazole' => [400, 'Cotrimoxazole 960mg tablet (CPT prophylaxis)'],
];

$find = $pdo->prepare('SELECT prod_id FROM products WHERE description = ? LIMIT 1');
$ins = $pdo->prepare("INSERT INTO products (description, type, full_desc, code, unit_price, date, insured, qtty, min_qty, urg_qty, verified, ncds, rssb)
                      VALUES (?, ?, ?, '', 0, CURDATE(), 0, 0, ?, ?, 0, 0, 0)");
$added = 0;
foreach ($arv as $desc => [$min, $full]) {
    $find->execute([$desc]);
    if ($find->fetchColumn()) continue;
    $ins->execute([$desc, 'med', $full, $min, $min]);
    $added++;
    echo "seeded: $desc\n";
}
echo "done - $added products seeded\n";
