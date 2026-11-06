<?php
require_once __DIR__ . '/../../models/historic/HistoricModel.php';

class HistoricController
{
    private HistoricModel $model;

    private array $vitalConfig = [
        1  => ['label' => 'BMI', 'low' => 18.5, 'high' => 24.9],
        2  => ['label' => 'Height (cm)', 'low' => 120, 'high' => 250],
        3  => ['label' => 'Weight (kg)', 'low' => 30, 'high' => 300],
        27 => ['label' => 'MUAC (cm)', 'low' => 11.5, 'high' => 35],
        28 => ['label' => 'Pain', 'low' => 0, 'high' => 10],
        29 => ['label' => 'Temp (°C)', 'low' => 36, 'high' => 37.5],
        20 => ['label' => 'O₂ (%)', 'low' => 95, 'high' => 100],
        11 => ['label' => 'Sys', 'low' => 90, 'high' => 140],
        12 => ['label' => 'Dia', 'low' => 60, 'high' => 90],
        30 => ['label' => 'HR', 'low' => 60, 'high' => 100]
    ];

    private array $services = [
        1 => "OPD ADULTS",
        2 => "CPN",
        3 => "IPD",
        4 => "PF",
        5 => "Maternity",
        6 => "ARV",
        7 => "OPD KIDS",
        8 => "SURGERY",
        9 => "DENTISTRY",
        10 => "NCDs",
        11 => "MENTAL HEALTH",
        12 => "BABYL",
        13 => "OPHTALMOLOGY",
        14 => "ULTRA-SOUND",
        15 => "PHYSIOTHERAPY",
        19 => "ASRH"
    ];

    public function __construct(PDO $db)
    {
        $this->model = new HistoricModel($db);
    }

    public function getHistory($code)
    {
        $patient = $this->model->getPatient($code);
        if (!$patient) return [];

        $data = [];
        $visits = $this->model->getVisits($patient['patient_id']);

        foreach ($visits as $v) {
            $vitalsRaw = $this->model->getVitals($patient['patient_id'], $v['date']);
            $vitals = [];

            foreach ($vitalsRaw as $vr) {
                $cfg = $this->vitalConfig[$vr['vital_id']] ?? null;
                if (!$cfg) continue;

                $value = (float)$vr['value'];
                $status = 'normal';

                if ($value < $cfg['low'] || $value > $cfg['high']) $status = 'abnormal';

                if (
                    ($vr['vital_id'] == 29 && ($value < 35 || $value > 39)) ||
                    ($vr['vital_id'] == 20 && $value < 90)
                ) $status = 'critical';

                $vitals[] = [
                    'label' => $cfg['label'],
                    'value' => $value,
                    'status' => $status
                ];
            }

            $data[] = [
                'date' => $v['date'],
                'vitals' => $vitals,
                'age' => $patient['age'],
                'sex' => $patient['sex'] == 1 ? 'M' : ($patient['sex'] == 2 ? 'F' : ''),
                'service' => $this->services[$v['service']] ?? 'Unknown',
                'consultation' => implode('<br>', $this->model->getConsultations($patient['patient_id'], $v['date'])),
                'diagnosis' => implode('<br>', $this->model->getDiagnosis($patient['patient_id'], $v['date'])),
                'secondDiagnosis' => implode('<br>', $this->model->getSecondDiagnosis($patient['patient_id'], $v['date'])),
                'plaint' => implode('<br>', $this->model->getPlaints($patient['patient_id'], $v['date'])),
                'labs' => implode('<br>', $this->model->getLabs($patient['patient_id'], $v['date'])),
                'medicines' => implode('<br>', $this->model->getMeds($patient['patient_id'], $v['date'])),
                'consumables' => implode('<br>', $this->model->getConsumables($patient['patient_id'], $v['date'])),
                'acts' => implode('<br>', $this->model->getActs($patient['patient_id'], $v['date'])),
                'history' => implode('<br>', $this->model->getHistoryNotes($patient['patient_id'], $v['date'])),
                'user' => $this->model->getUser($patient['patient_id'], $v['date']),

                'hospitalisation' => implode('<br>', $this->model->getHospitalisation($patient['patient_id'], $v['date']))
            ];
        }

        return $data;
    }
}