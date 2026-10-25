<?php

/**
 * Maps a FULL_E_TRANSFER Encounter payload into flat fields for the MoH
 * External Transfer Form preview (same layout receivers see on eBuzima).
 */
final class RhieExternalTransferFormView
{
    /**
     * @param array<string, mixed>|null $payload
     * @return array<string, mixed>
     */
    public static function fromPayload(?array $payload): array
    {
        $empty = self::emptyForm();
        if ($payload === null || ($payload['resourceType'] ?? '') !== 'Encounter') {
            return $empty;
        }

        $ext = self::indexExtensions($payload['extension'] ?? []);
        $td = self::indexExtensions($ext['transfer-details']['extension'] ?? []);

        $demographics = self::indexNested($ext['patient-demographics']['extension'] ?? $td['patient-demographics']['extension'] ?? []);
        $address = self::indexNested($ext['patient-address']['extension'] ?? $td['patient-address']['extension'] ?? []);
        $caregiver = self::indexNested($ext['caregiver-info']['extension'] ?? $td['caregiver-info']['extension'] ?? []);
        $clinician = self::indexNested($ext['receiving-clinician-contact']['extension'] ?? []);
        $clinical = self::indexNested($ext['clinical-presentation']['extension'] ?? []);

        $province = self::extString($ext, 'receiving-province')
            ?: self::extString($td, 'receiving-province')
            ?: ($address['province'] ?? '');
        $district = self::extString($ext, 'receiving-district')
            ?: self::extString($td, 'receiving-district')
            ?: '';

        $clinicianName = $clinician['name'] ?? '';
        $clinicianPhone = $clinician['phone'] ?? '';
        $clinicianLine = trim($clinicianName . ($clinicianPhone !== '' ? ' / ' . $clinicianPhone : ''));

        $transferTypeCode = strtolower((string) (
            $ext['transfer-type']['valueCodeableConcept']['coding'][0]['code']
            ?? $td['transfer-type']['valueCodeableConcept']['coding'][0]['code']
            ?? ''
        ));
        if ($transferTypeCode === '' && isset($payload['class']['display'])) {
            $transferTypeCode = strtolower((string) $payload['class']['display']);
        }

        $age = $demographics['age'] ?? '';
        $dob = $demographics['dob'] ?? $demographics['date-of-birth'] ?? '';
        $ageDob = $age !== '' && $dob !== ''
            ? $age . ', ' . $dob
            : ($age !== '' ? $age : $dob);

        $patientPhone = trim((string) ($demographics['phone'] ?? $demographics['telephone'] ?? $demographics['phone-number'] ?? ''));
        if ($patientPhone === '') {
            $patientPhone = self::extString($ext, 'patient-phone');
        }

        $diagnosisDisplays = [];
        foreach ($payload['diagnosis'] ?? [] as $diag) {
            $d = trim((string) ($diag['condition']['display'] ?? ''));
            if ($d !== '') {
                $diagnosisDisplays[] = $d;
            }
        }

        $presentation = $clinical['presentation'] ?? '';
        $immediate = $clinical['immediate-condition'] ?? '';
        if ($presentation === '' && $immediate === '') {
            $flatClinical = self::extString($ext, 'clinical-presentation')
                ?: self::extString($td, 'clinical-presentation');
            $presentation = $flatClinical;
        }

        $vitals = self::extString($ext, 'vital-signs') ?: self::extString($td, 'vital-signs');
        $procedures = self::extString($ext, 'procedures-treatments')
            ?: self::extString($td, 'procedures-treatments');
        $labs = self::extString($ext, 'lab-results') ?: self::extString($td, 'lab-results');

        $insuranceDisplay = (string) (
            $ext['insurance-type']['valueCodeableConcept']['coding'][0]['display']
            ?? $ext['insurance-details']['extension'][0]['valueCodeableConcept']['coding'][0]['display']
            ?? ''
        );
        $insuranceCode = strtoupper((string) (
            $ext['insurance-type']['valueCodeableConcept']['coding'][0]['code']
            ?? ''
        ));
        $transportDisplay = (string) (
            $ext['transport-type']['valueCodeableConcept']['coding'][0]['display']
            ?? ''
        );
        $transportCode = strtoupper((string) (
            $ext['transport-type']['valueCodeableConcept']['coding'][0]['code']
            ?? ''
        ));
        if ($transportDisplay === '' || $transportCode === '') {
            foreach (($td['transport']['extension'] ?? []) as $tExt) {
                if (($tExt['url'] ?? '') === 'transport-type' || str_ends_with((string) ($tExt['url'] ?? ''), 'transport-type')) {
                    $transportDisplay = $transportDisplay !== '' ? $transportDisplay
                        : (string) ($tExt['valueCodeableConcept']['coding'][0]['display'] ?? '');
                    $transportCode = $transportCode !== '' ? $transportCode
                        : strtoupper((string) ($tExt['valueCodeableConcept']['coding'][0]['code'] ?? ''));
                }
            }
        }

        $practitioner = self::indexNested($td['practitioner-info']['extension'] ?? []);
        $doctorExt = self::indexNested($ext['doctor-details']['extension'] ?? []);

        return [
            'province' => $province,
            'district' => $district,
            'hospital' => (string) ($payload['hospitalization']['destination']['display']
                ?? $payload['serviceProvider']['display']
                ?? ''),
            'referring_facility' => (string) ($payload['hospitalization']['origin']['display'] ?? ''),
            'referring_unit' => self::extString($ext, 'referring-department'),
            'receiving_clinician_line' => $clinicianLine,
            'receiving_clinician_name' => $clinicianName,
            'receiving_clinician_phone' => $clinicianPhone,
            'client_name' => (string) ($payload['subject']['display'] ?? $demographics['name'] ?? ''),
            'upid' => self::subjectUpid($payload) ?: ($demographics['serial-number'] ?? ''),
            'patient_phone' => $patientPhone,
            'age_dob' => $ageDob,
            'sex' => (string) ($demographics['gender'] ?? ''),
            'caregiver_name' => (string) ($caregiver['name'] ?? ''),
            'caregiver_phone' => (string) ($caregiver['phone'] ?? ''),
            'patient_district' => (string) ($address['district'] ?? ''),
            'patient_sector' => (string) ($address['sector'] ?? ''),
            'patient_cell' => (string) ($address['cell'] ?? ''),
            'patient_village' => (string) ($address['village'] ?? ''),
            'admission_datetime' => self::fmtDateTime(
                self::extDateTime($ext, 'admission-datetime')
                ?: (string) ($payload['period']['start'] ?? '')
            ),
            'decision_datetime' => self::fmtDateTime(
                self::extDateTime($ext, 'decision-to-transfer-datetime')
                ?: (string) ($payload['period']['start'] ?? '')
            ),
            'calling_time' => self::fmtDateTime(
                self::extDateTime($ext, 'calling-time')
                ?: ($clinician['calling-time'] ?? self::extDateTime($ext, 'ambulance-call-time'))
            ),
            'receiving_facility' => (string) ($payload['hospitalization']['destination']['display'] ?? ''),
            'receiving_service' => (string) (
                $payload['serviceType']['coding'][0]['display']
                ?? self::extString($ext, 'receiving-department')
                ?? ''
            ),
            'staff_contacted' => $clinicianName,
            'staff_phone' => $clinicianPhone,
            'transfer_type' => $transferTypeCode,
            'is_emergency' => in_array($transferTypeCode, ['emergency', 'emer'], true),
            'is_non_emergency' => in_array($transferTypeCode, ['non-emergency', 'non_emergency', 'routine', 'not-emergency', 'normal_transfer'], true)
                || str_contains($transferTypeCode, 'non')
                || str_contains($transferTypeCode, 'normal'),
            'is_follow_up' => in_array($transferTypeCode, ['follow-up', 'follow_up', 'followup'], true),
            'ambulance_call_time' => self::fmtDateTime(self::extDateTime($ext, 'ambulance-call-time')),
            'departure_time' => self::fmtDateTime(
                self::extDateTime($ext, 'departure-time')
                ?: (string) ($payload['period']['end'] ?? '')
            ),
            'reason' => (string) ($payload['reasonCode'][0]['text'] ?? ''),
            'clinical_presentation' => trim($presentation . ($immediate !== '' && $immediate !== $presentation ? '. ' . $immediate : '')),
            'vital_signs' => $vitals,
            'diagnosis' => implode(', ', $diagnosisDisplays),
            'procedures_treatments' => $procedures,
            'lab_results' => $labs,
            'others' => '',
            'transport_type' => $transportDisplay,
            'transport_code' => $transportCode,
            'insurance' => $insuranceDisplay,
            'insurance_code' => $insuranceCode,
            'provider_name' => (string) ($practitioner['name'] ?? $doctorExt['name'] ?? $payload['participant'][0]['individual']['display'] ?? ''),
            'provider_qualification' => (string) ($practitioner['qualification'] ?? $doctorExt['qualification'] ?? ''),
            'provider_phone' => (string) ($practitioner['phone'] ?? $doctorExt['phone'] ?? ''),
            'provider_license' => (string) ($practitioner['license-number'] ?? ''),
            'provider_date' => self::fmtDate(
                self::extDateTime($ext, 'decision-to-transfer-datetime')
                ?: (string) ($payload['period']['start'] ?? '')
            ),
            'provider_time' => '',
            'qr_code' => (string) ($td['qr-code']['valueString'] ?? ''),
            'transfer_id' => (string) ($td['transfer-id']['valueString'] ?? ''),
        ];
    }

    private static function fmtDateTime(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        $value = str_replace('T', ' ', $value);
        $value = preg_replace('/([+-]\d{2}:\d{2}|Z)$/', '', $value) ?? $value;

        return trim(substr($value, 0, 19));
    }

    private static function fmtDate(string $value): string
    {
        $dt = self::fmtDateTime($value);

        return $dt !== '' ? substr($dt, 0, 10) : '';
    }

    /**
     * @return array<string, string>
     */
    private static function emptyForm(): array
    {
        return [
            'province' => '', 'district' => '', 'hospital' => '', 'referring_facility' => '',
            'referring_unit' => '', 'receiving_clinician_line' => '', 'receiving_clinician_name' => '',
            'receiving_clinician_phone' => '', 'client_name' => '', 'upid' => '', 'patient_phone' => '',
            'age_dob' => '', 'sex' => '', 'caregiver_name' => '', 'caregiver_phone' => '',
            'patient_district' => '', 'patient_sector' => '', 'patient_cell' => '', 'patient_village' => '',
            'admission_datetime' => '', 'decision_datetime' => '', 'calling_time' => '',
            'receiving_facility' => '', 'receiving_service' => '', 'staff_contacted' => '',
            'staff_phone' => '', 'transfer_type' => '', 'is_emergency' => false,
            'is_non_emergency' => false, 'is_follow_up' => false, 'ambulance_call_time' => '',
            'departure_time' => '', 'reason' => '', 'clinical_presentation' => '',
            'vital_signs' => '', 'diagnosis' => '', 'procedures_treatments' => '',
            'lab_results' => '', 'others' => '', 'transport_type' => '', 'transport_code' => '',
            'insurance' => '', 'insurance_code' => '',
            'provider_name' => '', 'provider_qualification' => '', 'provider_phone' => '',
            'provider_license' => '', 'provider_date' => '', 'provider_time' => '',
            'qr_code' => '', 'transfer_id' => '',
        ];
    }

    /**
     * @param list<array<string, mixed>> $extensions
     * @return array<string, array<string, mixed>>
     */
    private static function indexExtensions(array $extensions): array
    {
        $out = [];
        foreach ($extensions as $ext) {
            $url = (string) ($ext['url'] ?? '');
            if ($url === '') {
                continue;
            }
            $short = basename(parse_url($url, PHP_URL_PATH) ?: $url);
            if ($short === '' || $short === '/') {
                $short = $url;
            }
            $out[$short] = $ext;
            $out[$url] = $ext;
        }

        return $out;
    }

    /**
     * @param list<array<string, mixed>> $nested
     * @return array<string, string>
     */
    private static function indexNested(array $nested): array
    {
        $out = [];
        foreach ($nested as $item) {
            $url = (string) ($item['url'] ?? '');
            if ($url === '') {
                continue;
            }
            $short = basename(parse_url($url, PHP_URL_PATH) ?: $url);
            $value = null;
            if (isset($item['valueString'])) {
                $value = (string) $item['valueString'];
            } elseif (isset($item['valueDateTime'])) {
                $value = (string) $item['valueDateTime'];
            } elseif (isset($item['valueInteger'])) {
                $value = (string) $item['valueInteger'];
            }
            if ($value === null) {
                continue;
            }
            $out[$url] = $value;
            if ($short !== '' && $short !== '/') {
                $out[$short] = $value;
            }
        }

        return $out;
    }

    /**
     * @param array<string, array<string, mixed>> $ext
     */
    private static function extString(array $ext, string $key): string
    {
        return trim((string) ($ext[$key]['valueString'] ?? ''));
    }

    /**
     * @param array<string, array<string, mixed>> $ext
     */
    private static function extDateTime(array $ext, string $key): string
    {
        return trim((string) ($ext[$key]['valueDateTime'] ?? ''));
    }

    /**
     * @param array<string, mixed> $payload
     */
    private static function subjectUpid(array $payload): string
    {
        $ref = (string) ($payload['subject']['reference'] ?? '');
        if (str_starts_with($ref, 'Patient/')) {
            return substr($ref, strlen('Patient/'));
        }

        return trim((string) ($payload['subject']['identifier']['value'] ?? ''));
    }
}
