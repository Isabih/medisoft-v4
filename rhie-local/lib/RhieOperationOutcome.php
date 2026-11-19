<?php

/**
 * Parse FHIR OperationOutcome (and plain error bodies) from HIE responses.
 */
final class RhieOperationOutcome
{
    /**
     * @return array{summary: string, issues: array<int, array<string, mixed>>}
     */
    public static function parse($body): array
    {
        if (is_string($body)) {
            $decoded = json_decode($body, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return [
                    'summary' => trim($body) !== '' ? trim($body) : 'Unknown HIE error',
                    'issues'  => [],
                ];
            }
            $body = $decoded;
        }

        if (!is_array($body)) {
            return ['summary' => 'Unknown HIE error', 'issues' => []];
        }

        if (($body['resourceType'] ?? '') === 'OperationOutcome') {
            $issues = [];
            $parts  = [];

            foreach ($body['issue'] ?? [] as $issue) {
                $issues[] = $issue;
                $severity = $issue['severity'] ?? 'error';
                $code     = $issue['code'] ?? '';
                $detail   = $issue['details']['text']
                    ?? $issue['diagnostics']
                    ?? $issue['location'][0]
                    ?? $code;

                $parts[] = trim("{$severity}: {$detail}");
            }

            return [
                'summary' => $parts !== [] ? implode('; ', $parts) : 'OperationOutcome',
                'issues'  => $issues,
            ];
        }

        if (isset($body['message'])) {
            return [
                'summary' => (string) $body['message'],
                'issues'  => [],
            ];
        }

        if (isset($body['issue']) && is_array($body['issue'])) {
            return self::parse(['resourceType' => 'OperationOutcome', 'issue' => $body['issue']]);
        }

        return [
            'summary' => json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: 'Unknown HIE error',
            'issues'  => [],
        ];
    }
}
