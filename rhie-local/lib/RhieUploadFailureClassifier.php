<?php

/**
 * Classifies upload failures for Phase 2.5 reporting.
 */
final class RhieUploadFailureClassifier
{
    /**
     * @return array{category: string, reason: string}
     */
    public static function classify(array $result): array
    {
        $stage = $result['stage'] ?? '';
        $http  = (int) ($result['http_status'] ?? 0);

        if ($stage === 'fetch') {
            return [
                'category' => 'Business Rule',
                'reason'   => implode('; ', $result['errors'] ?? []) ?: 'Patient not eligible',
            ];
        }

        if ($stage === 'build' || $stage === 'validate') {
            return [
                'category' => 'Validation',
                'reason'   => implode('; ', $result['errors'] ?? []) ?: 'Payload validation failed',
            ];
        }

        if (!empty($result['http']['curl_error'])) {
            return [
                'category' => 'Network',
                'reason'   => 'Transport error: ' . $result['http']['curl_error'],
            ];
        }

        if ($http === 401 || $http === 403) {
            return [
                'category' => 'Authentication',
                'reason'   => implode('; ', $result['errors'] ?? []) ?: "HTTP {$http}",
            ];
        }

        if ($http === 409) {
            return [
                'category' => 'Business Rule',
                'reason'   => implode('; ', $result['errors'] ?? []) ?: 'Conflict — patient may already exist on HIE',
            ];
        }

        if ($http === 400 || $http === 422) {
            return [
                'category' => 'FHIR',
                'reason'   => implode('; ', $result['errors'] ?? []) ?: 'FHIR validation rejected by HIE',
            ];
        }

        if ($http >= 500) {
            return [
                'category' => 'Server',
                'reason'   => implode('; ', $result['errors'] ?? []) ?: "HTTP {$http}",
            ];
        }

        if ($http === 0) {
            return [
                'category' => 'Network',
                'reason'   => implode('; ', $result['errors'] ?? []) ?: 'No HTTP response (timeout or connection failure)',
            ];
        }

        $response = $result['response'] ?? null;
        if (is_array($response) && ($response['resourceType'] ?? '') === 'OperationOutcome') {
            return [
                'category' => 'FHIR',
                'reason'   => $result['http']['operation_outcome']['summary']
                    ?? implode('; ', $result['errors'] ?? []),
            ];
        }

        return [
            'category' => 'FHIR',
            'reason'   => implode('; ', $result['errors'] ?? []) ?: "HTTP {$http}",
        ];
    }
}
