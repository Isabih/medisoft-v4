<?php
declare(strict_types=1);

final class GinjaSandboxVisitResponse
{
    public static function validate(
        int $httpStatus,
        array $response,
        string $expectedMemberNumber
    ): array {
        if ($httpStatus !== 200) {
            throw new RuntimeException(
                'Ginja sandbox did not return HTTP 200.'
            );
        }

        if (($response['status'] ?? null) !== 'SUCCESS') {
            throw new RuntimeException(
                'Ginja sandbox did not confirm success.'
            );
        }

        $visit = $response['data']['visit'] ?? null;

        if (!is_array($visit)) {
            throw new RuntimeException(
                'Ginja sandbox visit data is missing.'
            );
        }

        $id = $visit['id'] ?? null;
        $member = $visit['member_number'] ?? null;

        if (
            !is_string($id) ||
            trim($id) === '' ||
            strlen($id) > 128
        ) {
            throw new RuntimeException(
                'Invalid Ginja sandbox visit ID.'
            );
        }

        if (
            !is_string($member) ||
            $expectedMemberNumber === '' ||
            !hash_equals($expectedMemberNumber, $member)
        ) {
            throw new RuntimeException(
                'Ginja sandbox visit member mismatch.'
            );
        }

        $code = $visit['visit_code'] ?? null;

        if ($code !== null && (
            !is_string($code) ||
            trim($code) === '' ||
            strlen($code) > 100
        )) {
            throw new RuntimeException(
                'Invalid Ginja sandbox visit code.'
            );
        }

        if (
            !isset($visit['status']) ||
            !in_array($visit['status'], ['open', 'closed'], true)
        ) {
            throw new RuntimeException(
                'Ginja sandbox visit status is invalid.'
            );
        }

        return [
            'ginja_visit_id' => trim($id),
            'visit_code' => $code,
            'member_number' => $member,
            'status' => $visit['status']
        ];
    }
}
