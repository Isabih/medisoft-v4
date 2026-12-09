<?php
// Offline + read-only checks of the HMIS send integration. Usage (from the Medisoft folder): php hmis/tests/test_kit.php
// Add --offline to skip the one check that calls the HMIS server.
$kit = dirname(__DIR__);
$offline = in_array('--offline', $argv, true);
require $kit . '/api/hmis_config.php';
require $kit . '/api/HmisClient.php';
require $kit . '/api/HmisPayloadBuilder.php';
$pass = 0; $fail = 0;
function check(string $name, bool $ok, string $info = '') { global $pass, $fail; $ok ? $pass++ : $fail++; echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($info ? "  ($info)" : '') . PHP_EOL; }

// 1. Builder reproduces the payloads that passed the live dry run.
$b = new HmisPayloadBuilder($kit . '/mapping/hmis_mapping.json');
$in = json_decode(file_get_contents($kit . '/docs/examples/1_medisoft_report_values.json'), true);
$r = $b->build('XaZQokuZaTR', '202610', $in['values']);
$opd = json_decode(file_get_contents($kit . '/docs/examples/2_payload_opd.json'), true);
$mal = json_decode(file_get_contents($kit . '/docs/examples/3_payload_malaria.json'), true);
check('no local errors on example values', $r['errors'] === [], json_encode($r['errors']));
check('OPD payload == tested payload', $r['payloads']['Qx2g5JtPbJP'] == $opd);
check('Malaria payload == tested payload', $r['payloads']['bJ4j4VX9jah'] == $mal);

// 2. Rules.
$r = $b->build('XaZQokuZaTR', '202610', ['opd.new_cases.lt_5_years_male' => -5, 'nope.key' => 1, 'opd.old_cases.lt_5_years_male' => null]);
check('negative value rejected locally', ($r['errors'][0]['key'] ?? '') === 'opd.new_cases.lt_5_years_male');
check('unknown key rejected', ($r['errors'][1]['error'] ?? '') === 'Unknown mapping key');
check('null is not sent', !isset($r['payloads']['Qx2g5JtPbJP']));
$staffKey = null;
foreach (json_decode(file_get_contents(HMIS_MAPPING_FILE), true)['datasets'] as $d) if ($d['code'] === 'staffing') $staffKey = $d['fields'][0]['key'];
$r = $b->build('XaZQokuZaTR', '202611', [$staffKey => 2]);
check('quarterly skipped outside quarter end', isset($r['skipped']['staffing']) && !$r['payloads']);
$r = $b->build('XaZQokuZaTR', '202612', [$staffKey => 2]);
check('quarterly period in December = 2026Q4', ($r['payloads']['Eb94c0LrXWN']['period'] ?? '') === '2026Q4');

// 2b. Value-shape rules added during integration review.
$r = $b->build('XaZQokuZaTR', '202610', ['opd.new_cases.lt_5_years_male' => true, 'opd.new_cases.lt_5_years_female' => [1]]);
check('boolean rejected (not sent as "1")', ($r['errors'][0]['error'] ?? '') === 'Must be a number' && !$r['payloads']);
check('array rejected without PHP warning', ($r['errors'][1]['error'] ?? '') === 'Must be a number');
$r = $b->build('XaZQokuZaTR', '202610', ['opd.new_cases.lt_5_years_male' => ' 12 ', 'opd.new_cases.lt_5_years_female' => 0]);
check('numeric string trimmed, zero kept', ($r['payloads']['Qx2g5JtPbJP']['dataValues'][0]['value'] ?? '') === '12'
    && ($r['payloads']['Qx2g5JtPbJP']['dataValues'][1]['value'] ?? '') === '0');
$noKey = null;
foreach (json_decode(file_get_contents(HMIS_MAPPING_FILE), true)['datasets'] as $d) foreach ($d['fields'] as $f) if (!$noKey && $f['inMedisoftReport'] === 'no' && $d['periodType'] === 'Monthly') $noKey = $f['key'];
$r = $b->build('XaZQokuZaTR', '202610', [$noKey => 4]);
check("'no' field sent with a warning", count($r['warnings']) === 1 && $r['payloads']);
try { $b->build('XaZQokuZaTR', '202613', []); check('month 13 rejected', false); } catch (InvalidArgumentException) { check('month 13 rejected', true); }

// 3. Token encryption round trip (same calls as HmisTokenVault).
$key = random_bytes(32); $iv = random_bytes(12); $tag = '';
$c = openssl_encrypt('d2p_EXAMPLEONLYnotarealtoken123', 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'hmis:7');
check('decrypt round trip', openssl_decrypt($c, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'hmis:7') === 'd2p_EXAMPLEONLYnotarealtoken123');
check('wrong user id cannot decrypt', openssl_decrypt($c, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'hmis:8') === false);

// 4. Report figures -> mapping keys (HmisReportValues) against stub models with known figures (tests/stubs).
require_once $kit . '/api/HmisReportValues.php';
$keys = HmisReportValues::allKeys();
$mapStatus = [];
foreach (json_decode(file_get_contents(HMIS_MAPPING_FILE), true)['datasets'] as $d) foreach ($d['fields'] as $f) $mapStatus[$f['key']] = $f['inMedisoftReport'];
$badKeys = array_filter($keys, fn($k) => ($mapStatus[$k] ?? '') !== 'yes');
check('every report key exists in the mapping and is a "yes" field', !$badKeys && count($keys) === count(array_unique($keys)), implode(', ', $badKeys));

// sqlite stands in for MySQL: information_schema.tables + DATABASE() are enough for HmisReportValues::hasTable()
$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->sqliteCreateFunction('DATABASE', fn() => 'main', 0);
$pdo->exec("ATTACH DATABASE ':memory:' AS information_schema");
$pdo->exec("CREATE TABLE information_schema.tables (table_schema TEXT, table_name TEXT)");
$pdo->exec("INSERT INTO information_schema.tables VALUES ('main', 'referral'), ('main', 'ipd_admission')");
$rv = (new HmisReportValues($pdo, '2026-10', __DIR__ . '/stubs'))->compute();
$v = $rv['values'];
// stub: indicator #k (1-based, list order in stubs/HmisIndicatorModel.php) has m_0_4 = 100k+1 ... f_40 = 100k+8
check('OPD disease row uses >= 5 years, by sex', ($v['opd.pneumonia.ge_5_years_male'] ?? null) === 302 + 303 + 304 && ($v['opd.pneumonia.ge_5_years_female'] ?? null) === 306 + 307 + 308);
check('OPD disease rows send no under-5 cell', !array_filter(array_keys($v), fn($k) => str_starts_with($k, 'opd.pneumonia.lt_')));
check('gynecological problems: female only', isset($v['opd.gynecological_problems.ge_5_years_female']) && !isset($v['opd.gynecological_problems.ge_5_years_male']));
check('eye/ear/oral 0-19 band = 0-4 + 5-19', ($v['opd.dental_caries_opdnew.0_to_19_years_female'] ?? null) === 2505 + 2506 && ($v['opd.dental_caries_opdnew.ge_40y_male'] ?? null) === 2504);
check('malaria in pregnancy: >= 5 years cell only', isset($v['malaria.opd_malaria_simple_in_pregnancy.ge_5_years']) && !isset($v['malaria.opd_malaria_simple_in_pregnancy.lt_5_years']));
$mal = 0; foreach ([29, 30, 31, 32, 33, 34, 35, 36] as $k) $mal += $k * 100 + 1;
check('malaria cases in OPD = all 8 malaria indicators (u5 male)', ($v['malaria.opd_malaria_cases_received_in_opd.lt_5_years_male'] ?? null) === $mal);
check('severe malaria under 5', ($v['malaria.opd_severe_malaria_referred_to_hospital.lt_5_years'] ?? null) === 3601 + 3605);
check('injuries: burns >= 5', ($v['ncd_injuries.emergency_fire_burns_thermo_electrical_chemical.ge_5_years'] ?? null) === (3802 + 3803 + 3804 + 3806 + 3807 + 3808));
check('"check" rows not sent (diarrhoea)', !array_filter(array_keys($v), fn($k) => str_contains($k, 'diarrh')));
check('new / old cases', ($v['opd.new_cases.ge_5_years_female'] ?? null) === 1287 && ($v['opd.old_cases.lt_5_years_male'] ?? null) === 1);
check('zone, hors zone, referrals', ($v['opd.new_cases_from_the_catchment_area_zone'] ?? null) === 1298 && ($v['opd.new_cases_hors_zone'] ?? null) === 603 && ($v['opd.referred_to_other_levels'] ?? null) === 12);
check('counter-referrals never sent', !isset($v['opd.counter_referrals_received']));
check('hospitalisation by age + totals', ($v['hosp.hospitalized_admissions_during_the_month.1_to_4_years'] ?? null) === 5 && ($v['hosp.hospital_admissions_during_the_month'] ?? null) === 16 && ($v['hosp.died_hospitalized_patient_hc'] ?? null) === 1);
check('all produced keys are known to the builder', count($v) === count($keys));
$built = $b->build('XaZQokuZaTR', '202610', $v);
check('report figures build without local errors', $built['errors'] === [] && $built['warnings'] === [], json_encode($built['errors']));
$ds = array_keys($built['payloads']); sort($ds);
check('report figures -> OPD, malaria, injuries, hospitalisation datasets', $ds === ['Hw7dH152CGc', 'Qx2g5JtPbJP', 'bJ4j4VX9jah', 'tDXSm2SYx1t'], implode(',', $ds));

$pdo->exec("DELETE FROM information_schema.tables");
$rv = (new HmisReportValues($pdo, '2026-10', __DIR__ . '/stubs'))->compute();
check('no IPD table: hospitalisation left out, with a note', !array_filter(array_keys($rv['values']), fn($k) => str_starts_with($k, 'hosp.')) && preg_grep('/IPD/', $rv['notes']));
check('no referral table: referrals left out', !isset($rv['values']['opd.referred_to_other_levels']) && isset($rv['values']['opd.new_cases_hors_zone']));
$GLOBALS['stub_no_visits'] = true;
$rv = (new HmisReportValues($pdo, '2026-11', __DIR__ . '/stubs'))->compute();
check('no consultations found: new/old cases and zone NOT sent as zeros', !isset($rv['values']['opd.new_cases.lt_5_years_male']) && !isset($rv['values']['opd.new_cases_hors_zone']));
unset($GLOBALS['stub_no_visits']);
try { new HmisReportValues($pdo, '2026-13'); check('month 13 refused', false); } catch (InvalidArgumentException) { check('month 13 refused', true); }

// 5. Live, read-only: an invalid token must come back as AUTH, not followed to the login page.
if (!$offline) {
$me = (new HmisClient(HMIS_BASE_URL, 'd2p_INVALIDtokenForTestingOnly0000000000'))->me();
check('invalid token classified AUTH', $me['kind'] === 'AUTH', 'http ' . var_export($me['http'], true) . ' ' . ($me['error'] ?? ''));
}

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
