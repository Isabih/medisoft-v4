<?php

declare(strict_types=1);

namespace ANC\Repository;

use ANC\Database;
use ANC\Http\ApiException;

/**
 * Appointments.
 *
 * An appointment is the `next_visit` date on a woman's LATEST recorded contact
 * — the same field the register and worklists already read, so there is no
 * separate bookings table to drift out of sync. Rescheduling updates that one
 * field on that one row.
 */
final class AppointmentRepository
{
    /**
     * Move the woman's next appointment to a new date.
     *
     * @return array{patientId:string,nextVisit:string,visitDate:string}
     */
    public static function reschedule(string $patientId, string $date): array
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || strtotime($date) === false) {
            throw ApiException::badRequest('The appointment date must be a valid date (YYYY-MM-DD).');
        }

        $visit = Database::one(
            'SELECT v.id, v.visit_date
               FROM anc_visits v
               JOIN anc_pregnancies pr ON pr.id = v.pregnancy_id AND pr.is_active = 1
              WHERE pr.patient_id = :pid
           ORDER BY v.visit_date DESC, v.contact_no DESC
              LIMIT 1',
            ['pid' => $patientId]
        );

        if ($visit === null) {
            throw ApiException::notFound(
                'No recorded contact for "' . $patientId . '" — an appointment needs a visit to attach to.'
            );
        }

        Database::run(
            'UPDATE anc_visits SET next_visit = :d WHERE id = :id',
            ['d' => $date, 'id' => (int) $visit['id']]
        );

        return [
            'patientId' => $patientId,
            'nextVisit' => $date,
            'visitDate' => (string) $visit['visit_date'],
        ];
    }
}
