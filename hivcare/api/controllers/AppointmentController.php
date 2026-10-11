<?php
class AppointmentController
{
    public function index()
    {
        $store = HivDatabase::read();
        HivDatabase::json(['ok' => true, 'appointments' => $store['appointments']]);
    }

    public function store()
    {
        $data = HivDatabase::input();
        $store = HivDatabase::read();
        $clientId = hiv_text($data, 'clientId');
        if ($clientId === '') HivDatabase::fail('Client is required.');
        $index = HivDatabase::findClientIndex($store, $clientId);
        if ($index < 0) HivDatabase::fail('Client was not found.', 404);

        $scheduledDate = hiv_date($data['scheduledDate'] ?? null);
        $status = hiv_text($data, 'appointmentStatus', 'Scheduled');
        if ($status === 'Scheduled' && $scheduledDate < hiv_today()) {
            $status = 'Missed';
        }

        $id = hiv_text($data, 'id');
        $appointment = null;
        $apptIndex = -1;

        if ($id !== '') {
            foreach ($store['appointments'] as $i => $apt) {
                if ($apt['id'] === $id) {
                    $apptIndex = $i;
                    break;
                }
            }
        }

        if ($apptIndex >= 0) {
            $appointment = $store['appointments'][$apptIndex];
            $appointment['clientId'] = $clientId;
            $appointment['scheduledDate'] = $scheduledDate;
            $appointment['visitType'] = hiv_text($data, 'visitType', 'ART follow-up');
            $appointment['status'] = $status;
            $appointment['missedVisitTracing'] = hiv_text($data, 'missedVisitTracing');
            $appointment['outcome'] = hiv_text($data, 'outcome');
            $appointment['notes'] = hiv_text($data, 'notes');
            
            $store['appointments'][$apptIndex] = $appointment;
        } else {
            $appointment = [
                'id' => hiv_next_id('APT', $store['appointments']),
                'clientId' => $clientId,
                'scheduledDate' => $scheduledDate,
                'visitType' => hiv_text($data, 'visitType', 'ART follow-up'),
                'status' => $status,
                'missedVisitTracing' => hiv_text($data, 'missedVisitTracing'),
                'outcome' => hiv_text($data, 'outcome'),
                'notes' => hiv_text($data, 'notes')
            ];
            $store['appointments'][] = $appointment;
        }

        $store['clients'][$index]['nextAppointmentDate'] = $scheduledDate;
        $store['events'][] = [
            'id' => hiv_next_id('EV', $store['events']),
            'clientId' => $clientId,
            'type' => $status === 'Missed' ? 'missed_visit' : 'appointment',
            'date' => $scheduledDate,
            'summary' => 'Appointment: ' . $status,
            'details' => $appointment
        ];

        HivDatabase::write($store);
        HivDatabase::json(['ok' => true, 'message' => 'Appointment saved.', 'appointment' => $appointment]);
    }
}
