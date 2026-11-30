<?php

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Produces the two-part Generic PrEP register used by Medisoft.
 *
 * The clinical workflow remains the source of truth.  This controller only
 * flattens its recorded values into the columns in the revised generic form.
 */
class PrepReportController
{
    private const GENERAL_HEADERS = [
        'Registration date',
        'Registration number',
        'Monthly serial number',
        'Entry point (Code A)',
        'Names (first and last name)',
        'Unique Identification Code (UIC)',
        'Current residence address (P/D/S/C/V)',
        'Phone #1 / Phone #2',
        'Date of birth / age',
        'Sex',
        'Marital status',
        'Who the client lives with (Code B)',
        'Education level',
        'Occupation category (Code C)',
        'Baseline weight (kg)',
        'Comment',
    ];

    private const VISIT_HEADERS = [
        'Initiation / Follow up',
        'Visit date',
        'Unique Identification Code (UIC)',
        'Visit type',
        'Follow-up option',
        'Current PrEP option',
        'New PrEP option',
        'Reason for switching',
        'Reason for bridging',
        'Bridging period (days)',
        'Reason for discontinuation',
        'Population group(s)',
        'Current age (years)',
        'Current weight (kg)',
        'Previous HIV test result',
        'HIV test result',
        'Sexual intercourse in past 6 months',
        'High-risk sexual behaviours (Code F)',
        'Shared injection material in past 6 months',
        'STI symptoms screening (Code G)',
        'Recent exposure to HIV',
        'Acute HIV infection symptoms',
        'PrEP on request',
        'Chronic disease',
        'Pregnancy status',
        'Use of modern FP method',
        'FP method',
        'Currently breastfeeding',
        'Selected PrEP option (Code D)',
        'Willingness to take PrEP as prescribed',
        'History of renal dysfunction',
        'Creatinine clearance / date',
        'Oral PrEP hepatitis B result',
        'CAB-LA liver dysfunction history',
        'Jaundice',
        'CAB-LA hepatitis B result',
        'CAB-LA hepatitis C result',
        'Buttock implants or fillers',
        'Cabotegravir hypersensitivity',
        'Lenacapavir hypersensitivity',
        'LEN contraindicated medicines (Code H)',
        'DVR hypersensitivity',
        'Other intra-vaginal device',
        'Vaginal trauma / severe ulcerative STI',
        'PrEP initiation date',
        'Visit number (Code I)',
        'Other services provided at initiation',
        'PrEP adherence (Code J)',
        'Reason for non-adherence (Code K)',
        'Side effects / adverse events (Code L)',
        'Eligibility status',
        'Next appointment / visit date / month number',
        'Ineligibility or discontinuation reason (Code E)',
        'New regimen after PrEP change',
        'Other services provided at follow-up (Code M)',
        'Client outcome (Code N)',
        'Comment',
    ];

    public function index()
    {
        HivDatabase::json($this->buildReport());
    }

    public function export()
    {
        $report = $this->buildReport();
        $autoload = dirname(__DIR__, 3) . '/vendor/autoload.php';
        if (!is_file($autoload)) {
            HivDatabase::fail('The Excel export library is not available.', 500);
        }
        require_once $autoload;

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('Medisoft HIV Care')
            ->setTitle('Generic PrEP Register')
            ->setSubject('Generic PrEP Form report');

        $generalSheet = $spreadsheet->getActiveSheet();
        $generalSheet->setTitle('Part1_General details');
        $this->writeSheet($generalSheet, 'Generic PrEP Form - General details', self::GENERAL_HEADERS, $report['generalRows']);

        $visitSheet = $spreadsheet->createSheet();
        $visitSheet->setTitle('Enrollment& follow up');
        $this->writeSheet($visitSheet, 'Generic PrEP Form - Enrollment and follow up', self::VISIT_HEADERS, $report['visitRows']);

        $filename = 'Generic-PrEP-Form_' . date('Y-m-d') . '.xlsx';
        header_remove('Content-Type');
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        (new Xlsx($spreadsheet))->save('php://output');
        exit;
    }

    private function buildReport(): array
    {
        [$fromDate, $toDate] = $this->dateRange();
        $records = $this->recordsForPeriod($fromDate, $toDate);
        $generalByClient = [];
        $visitRows = [];

        foreach ($records as $record) {
            $data = $record['data'];
            $clientKey = $this->firstValue([
                $record['patient_code'] ?? '',
                $data['prepUic'] ?? '',
                $data['upid'] ?? '',
                $record['client_id'] ?? '',
                $record['id'] ?? '',
            ]);
            $generalRow = $this->generalRow($record, $data);
            if (!isset($generalByClient[$clientKey]) || $generalRow[0] < $generalByClient[$clientKey][0]) {
                $generalByClient[$clientKey] = $generalRow;
            }
            $visitRows[] = $this->visitRow($record, $data);
        }

        $generalRows = array_values($generalByClient);
        usort($generalRows, fn(array $a, array $b) => strcmp((string) $a[0], (string) $b[0]) ?: strcmp((string) $a[5], (string) $b[5]));
        usort($visitRows, fn(array $a, array $b) => strcmp((string) $a[1], (string) $b[1]) ?: strcmp((string) $a[2], (string) $b[2]));

        return [
            'ok' => true,
            'template' => 'Generic-PrEP-Form_Nov-04-2026_Revised_for Medisoft.xlsx',
            'period' => ['fromDate' => $fromDate, 'toDate' => $toDate],
            'generatedAt' => date('c'),
            'generalHeaders' => self::GENERAL_HEADERS,
            'visitHeaders' => self::VISIT_HEADERS,
            'generalRows' => $generalRows,
            'visitRows' => $visitRows,
            'summary' => [
                'clients' => count($generalRows),
                'visits' => count($visitRows),
            ],
        ];
    }

    private function recordsForPeriod(string $fromDate, string $toDate): array
    {
        $pdo = HivDatabase::pdo();
        $exists = $pdo->query("SHOW TABLES LIKE 'hivcare_workflow_records'")->fetchColumn();
        if (!$exists) {
            return [];
        }

        $sql = "SELECT w.id, w.client_id, w.record_date, w.status, w.patient_name, w.data_json,
                       p.patient_code, p.national_id, p.full_name, p.sex, p.date_of_birth,
                       p.phone, p.district, p.address, p.entry_point
                FROM hivcare_workflow_records w
                LEFT JOIN hiv_patients p ON p.id = w.client_id
                WHERE w.workflow_type = 'prep-management'
                  AND w.record_date BETWEEN :from_date AND :to_date
                ORDER BY w.record_date ASC, w.id ASC";
        $statement = $pdo->prepare($sql);
        $statement->execute(['from_date' => $fromDate, 'to_date' => $toDate]);

        $records = [];
        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
            $data = json_decode((string) ($row['data_json'] ?? ''), true);
            $row['data'] = is_array($data) ? $data : [];
            $records[] = $row;
        }
        return $records;
    }

    private function generalRow(array $record, array $data): array
    {
        $registrationDate = $this->dateValue($this->value($data, ['prepRegistrationDate', 'registrationDate', 'recordDate']) ?: ($record['record_date'] ?? ''));
        $dob = $this->dateValue($this->value($data, ['prepDateOfBirth', 'dob']) ?: ($record['date_of_birth'] ?? ''));
        $phoneOne = $this->value($data, ['prepPhonePrimary', 'phone']) ?: ($record['phone'] ?? '');
        $phoneTwo = $this->value($data, ['prepPhoneSecondary', 'secondaryPhone']);
        $address = $this->firstValue([
            $this->value($data, ['prepResidenceAddress']),
            $this->addressFromData($data, $record),
            $record['address'] ?? '',
        ]);

        return [
            $registrationDate,
            $this->firstValue([$this->value($data, ['prepRegistrationNumber']), $record['patient_code'] ?? '', $record['client_id'] ?? '']),
            $this->value($data, ['prepMonthlySerialNumber']),
            $this->firstValue([$this->value($data, ['prepEntryPoint', 'entryPoint']), $record['entry_point'] ?? '']),
            $this->firstValue([$this->value($data, ['prepClientName', 'fullName']), $record['full_name'] ?? '', $record['patient_name'] ?? '']),
            $this->firstValue([$this->value($data, ['prepUic', 'upid']), $record['patient_code'] ?? '', $record['national_id'] ?? '']),
            $address,
            trim($phoneOne . ($phoneTwo !== '' ? ' / ' . $phoneTwo : '')),
            trim($dob . ($dob !== '' && ($age = $this->ageAt($dob, $registrationDate)) !== null ? ' / ' . $age : '')),
            $this->sexCode($this->firstValue([$this->value($data, ['prepSex', 'sex']), $record['sex'] ?? ''])),
            $this->value($data, ['prepMaritalStatus', 'marital']),
            $this->value($data, ['prepLivesWith']),
            $this->value($data, ['prepEducationLevel']),
            $this->value($data, ['prepOccupationCategory']),
            $this->value($data, ['prepBaselineWeight', 'weight']),
            $this->value($data, ['prepGeneralComment', 'notes']),
        ];
    }

    private function visitRow(array $record, array $data): array
    {
        $visitDate = $this->dateValue($this->value($data, ['prepVisitDate', 'visitDate', 'followupVisitDate']) ?: ($record['record_date'] ?? ''));
        $dob = $this->dateValue($this->value($data, ['prepDateOfBirth', 'dob']) ?: ($record['date_of_birth'] ?? ''));
        $currentAge = $this->value($data, ['prepCurrentAge']);
        if ($currentAge === '') {
            $currentAge = $this->ageAt($dob, $visitDate) ?? '';
        }
        $crcl = $this->value($data, ['prepCreatinineClearance', 'calculatedCrCl']);
        $crclDate = $this->dateValue($this->value($data, ['prepCreatinineClearanceDate']));
        $nextAppointment = $this->dateValue($this->value($data, ['nextAppointmentDate']));
        $nextVisit = $this->dateValue($this->value($data, ['prepNextVisitDate']));
        $appointmentInfo = trim(implode(' / ', array_filter([
            $nextAppointment,
            $nextVisit,
            $this->value($data, ['prepMonthNumber', 'followupPeriod']),
        ], fn($value) => $value !== '')));

        return [
            $this->firstValue([$this->value($data, ['prepVisitPhase']), $this->phaseFor($data)]),
            $visitDate,
            $this->firstValue([$this->value($data, ['prepUic', 'upid']), $record['patient_code'] ?? '', $record['national_id'] ?? '']),
            $this->value($data, ['prepVisitType', 'visitType']),
            $this->value($data, ['prepFollowupOption', 'followupType']),
            $this->value($data, ['prepCurrentOption']),
            $this->value($data, ['prepNewOption']),
            $this->value($data, ['prepSwitchReason']),
            $this->value($data, ['prepBridgingReason']),
            $this->value($data, ['prepBridgingPeriodDays']),
            $this->value($data, ['prepDiscontinuationReason']),
            $this->value($data, ['prepPopulationGroups', 'eligibilityCategory']),
            $currentAge,
            $this->value($data, ['prepCurrentWeight', 'followupWeight', 'weight']),
            $this->value($data, ['prepPreviousHivResult', 'hivStatusConfirmed']),
            $this->value($data, ['prepHivTestResult', 'finalHivResult', 'repeatHivResult']),
            $this->value($data, ['sexualIntercourse6Months']),
            $this->value($data, ['prepHighRiskSexualBehaviours']),
            $this->value($data, ['prepInjectionMaterialSharing', 'historyInjectionMaterialSharing']),
            $this->value($data, ['prepStiSymptomsScreening', 'stiResult']),
            $this->value($data, ['prepRecentHivExposure']),
            $this->value($data, ['prepAcuteHivSymptoms']),
            $this->value($data, ['prepOnRequest']),
            $this->value($data, ['prepChronicDisease']),
            $this->value($data, ['prepPregnancyStatus', 'currentlyPregnant', 'pregnancyTest']),
            $this->value($data, ['prepModernFpUse']),
            $this->value($data, ['prepFpMethod']),
            $this->value($data, ['prepBreastfeeding']),
            $this->value($data, ['prepSelectedOption', 'prepRegimen']),
            $this->value($data, ['prepWillingness', 'willingnessAdherence']),
            $this->value($data, ['prepOralRenalDysfunction', 'historyRenalDysfunction']),
            trim($crcl . ($crclDate !== '' ? ' / ' . $crclDate : '')),
            $this->value($data, ['prepOralHepatitisB', 'hbsAgResult']),
            $this->value($data, ['prepCabLiverDysfunction', 'cabotegravirHistoryLiverDisease']),
            $this->value($data, ['prepCabJaundice']),
            $this->value($data, ['prepCabHepatitisB']),
            $this->value($data, ['prepCabHepatitisC']),
            $this->value($data, ['prepCabButtockImplants']),
            $this->value($data, ['prepCabHypersensitivity', 'cabotegravirHistoryHypersensitivity']),
            $this->value($data, ['prepLenHypersensitivity', 'lenacapavirAllergyHistory']),
            $this->value($data, ['prepLenContraindicatedMedicines']),
            $this->value($data, ['prepDvrHypersensitivity', 'dapivirineHypersensitivityHistory']),
            $this->value($data, ['prepIntraVaginalDevice', 'intraVaginalDevice']),
            $this->value($data, ['prepDvrVaginalTrauma', 'dapivirineVaginalTrauma']),
            $this->dateValue($this->value($data, ['prepInitiationDate'])),
            $this->value($data, ['prepVisitNumber']),
            $this->value($data, ['prepOtherServicesInitiation']),
            $this->value($data, ['prepAdherence', 'adherenceLevel']),
            $this->value($data, ['prepNonAdherenceReasons', 'missedDosesReason']),
            $this->value($data, ['prepAdverseEvents', 'sideEffectsDetail', 'sideEffectsReported']),
            $this->value($data, ['prepEligibilityStatus', 'eligibilityDecision', 'screeningResult']),
            $appointmentInfo,
            $this->value($data, ['prepIneligibilityReason', 'exitReason']),
            $this->value($data, ['prepNewRegimen']),
            $this->value($data, ['prepOtherServicesFollowup']),
            $this->value($data, ['prepClientOutcome', 'prepStatus', 'followupDecision']),
            $this->value($data, ['prepVisitComment', 'followupClinicalNotes', 'initiationNotes', 'eligibilityNotes']),
        ];
    }

    private function writeSheet(Worksheet $sheet, string $title, array $headers, array $rows): void
    {
        $sheet->setCellValue('A1', $title);
        $sheet->mergeCellsByColumnAndRow(1, 1, count($headers), 1);
        $sheet->fromArray([$headers], null, 'A2');
        if ($rows) {
            $sheet->fromArray($rows, null, 'A3');
        }

        $lastColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E78']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle("A2:{$lastColumn}2")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->freezePane('A3');
        $sheet->setAutoFilter("A2:{$lastColumn}" . max(2, count($rows) + 2));
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getRowDimension(2)->setRowHeight(48);
        foreach (range(1, count($headers)) as $columnIndex) {
            $column = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnIndex);
            $sheet->getColumnDimension($column)->setWidth(min(32, max(14, strlen($headers[$columnIndex - 1]) + 2)));
        }
    }

    private function dateRange(): array
    {
        $fromDate = $this->validDate($_GET['fromDate'] ?? '') ? (string) $_GET['fromDate'] : date('Y-m-01');
        $toDate = $this->validDate($_GET['toDate'] ?? '') ? (string) $_GET['toDate'] : date('Y-m-t');
        return $fromDate <= $toDate ? [$fromDate, $toDate] : [$toDate, $fromDate];
    }

    private function validDate($value): bool
    {
        $value = trim((string) $value);
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value;
    }

    private function value(array $data, array $keys): string
    {
        foreach ($keys as $key) {
            if (!array_key_exists($key, $data)) {
                continue;
            }
            $value = $data[$key];
            if (is_array($value)) {
                $value = implode(', ', array_filter(array_map('strval', $value), fn($item) => $item !== ''));
            }
            if (trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }
        return '';
    }

    private function firstValue(array $values): string
    {
        foreach ($values as $value) {
            if (is_array($value)) {
                $value = implode(', ', $value);
            }
            if (trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }
        return '';
    }

    private function dateValue($value): string
    {
        $value = trim((string) $value);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $format) {
            $date = DateTime::createFromFormat('!' . $format, $value);
            if ($date && $date->format($format) === $value) {
                return $date->format('d/m/Y');
            }
        }
        return $value;
    }

    private function ageAt(string $dob, string $atDate): ?int
    {
        foreach (['d/m/Y', 'Y-m-d'] as $format) {
            $birthDate = DateTime::createFromFormat('!' . $format, $dob);
            if (!$birthDate) {
                continue;
            }
            foreach (['d/m/Y', 'Y-m-d'] as $atFormat) {
                $reference = DateTime::createFromFormat('!' . $atFormat, $atDate);
                if ($reference) {
                    return $birthDate->diff($reference)->y;
                }
            }
        }
        return null;
    }

    private function addressFromData(array $data, array $record): string
    {
        $parts = [
            $this->value($data, ['prepResidenceProvince', 'province']),
            $this->firstValue([$this->value($data, ['prepResidenceDistrict', 'district']), $record['district'] ?? '']),
            $this->value($data, ['prepResidenceSector', 'sector']),
            $this->value($data, ['prepResidenceCell', 'cell']),
            $this->value($data, ['prepResidenceVillage', 'village']),
        ];
        $parts = array_values(array_filter($parts, fn($part) => $part !== ''));
        return $parts ? implode(' / ', $parts) : '';
    }

    private function sexCode(string $sex): string
    {
        $sex = strtoupper(trim($sex));
        return $sex === '' ? '' : ($sex[0] === 'F' ? 'F' : ($sex[0] === 'M' ? 'M' : $sex));
    }

    private function phaseFor(array $data): string
    {
        $visitType = strtolower($this->value($data, ['prepVisitType', 'visitType']));
        if (str_contains($visitType, 'new') || str_contains($visitType, 'initiat')) {
            return 'Initiation';
        }
        return 'Follow up';
    }
}
