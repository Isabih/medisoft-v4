<?php
class ConsultationController
{
    public function store()
    {
        $data = HivDatabase::input();
        $store = HivDatabase::read();
        $clientId = hiv_text($data, 'clientId');
        if ($clientId === '') HivDatabase::fail('Client is required.');
        $index = HivDatabase::findClientIndex($store, $clientId);
        if ($index < 0) HivDatabase::fail('Client was not found.', 404);

        $date = hiv_date($data['date'] ?? null);
        $consultation = [
            'id' => hiv_next_id('CON', $store['consultations']),
            'clientId' => $clientId,
            'visitDate' => $date,
            'weight' => hiv_text($data, 'weight'),
            'height' => hiv_text($data, 'height'),
            'bmi' => hiv_text($data, 'bmi'),
            'adherence' => hiv_text($data, 'adherence', 'Not assessed'),
            'sideEffects' => hiv_text($data, 'sideEffects'),
            'opportunisticInfections' => hiv_text($data, 'opportunisticInfections'),
            'clinicalNotes' => hiv_text($data, 'clinicalNotes'),
            'nextAppointmentDate' => hiv_date($data['nextAppointmentDate'] ?? null, hiv_plus_days($date, 30))
        ];

        $store['consultations'][] = $consultation;
        $store['clients'][$index] = array_merge($store['clients'][$index], [
            'lastVisitDate' => $date,
            'weight' => $consultation['weight'],
            'height' => $consultation['height'],
            'bmi' => $consultation['bmi'],
            'adherence' => $consultation['adherence'],
            'nextAppointmentDate' => $consultation['nextAppointmentDate']
        ]);
        $store['events'][] = [
            'id' => hiv_next_id('EV', $store['events']),
            'clientId' => $clientId,
            'type' => 'consultation',
            'date' => $date,
            'summary' => 'Consultation follow-up',
            'details' => $consultation
        ];

        HivDatabase::write($store);
        HivDatabase::json(['ok' => true, 'message' => 'Consultation saved.', 'consultation' => $consultation]);
    }
}
