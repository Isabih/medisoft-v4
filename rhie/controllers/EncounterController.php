<?php

require_once __DIR__ . '/../models/EncounterModel.php';
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
class EncounterController
{
  private $db;
  private $model;

  public function __construct()
  {
    $database = new Database();
    $this->db = $database->connect();
    $this->model = new EncounterModel($this->db);
  }

  private function generateUuid()
  {
    return sprintf(
      '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
      mt_rand(0, 0xffff),
      mt_rand(0, 0xffff),
      mt_rand(0, 0xffff),
      mt_rand(0, 0x0fff) | 0x4000,
      mt_rand(0, 0x3fff) | 0x8000,
      mt_rand(0, 0xffff),
      mt_rand(0, 0xffff),
      mt_rand(0, 0xffff)
    );
  }

  public function generateEncountersVisit($startDate = '2026-01-10')
  {
    $sql = "SELECT c.date, c.time, c.client_id, u.upid
            FROM clientts c
            JOIN upid_patients u ON c.client_id = u.patient_id
            WHERE c.rhie_status = 0 AND c.date BETWEEN ? AND CURRENT_DATE() AND c.deleted = 0
            ORDER BY c.date, c.client_id, c.time";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$startDate]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($orders as $order) {
      $key = $order['client_id'] . '_' . $order['date'];
      $grouped[$key][] = $order;
    }

    foreach ($grouped as $group) {
      $first = $group[0];
      $client_id = $first['client_id'];
      $upid = $first['upid'];
      $date = $first['date'];
      $time = $first['time'];

      if (!$this->model->checkMainEncounterExists($upid, $client_id, $date, 'VISIT_ENCOUNTER')) {
        $this->model->insertMainEncounter([
          $this->generateUuid(),
          'VISIT_ENCOUNTER',
          $upid,
          $client_id,
          $date,
          $time,
          2,
          date('Y-m-d H:i:s')
        ]);
      }

      // foreach ($group as $order) {
      //   $this->model->insertEncounter([
      //     $this->generateUuid(),
      //     'visit',
      //     $upid,
      //     $client_id,
      //     $order['client_id'],
      //     'clientts',
      //     $order['date'],
      //     $order['time'],
      //     2,
      //     date('Y-m-d H:i:s')
      //   ]);
      //   $this->model->markVisitAsUploaded($order['client_id']);
      // }
    }

    echo "✔️ Inserted encounter for Patient ID {$orders['client_id']}" . PHP_EOL;
  }

  public function generateEncounters($startDate = '2026-01-10')
  {
    $sql = "SELECT o.order_id, o.date, o.time, o.client_id, u.upid
            FROM orders o
            JOIN upid_patients u ON o.client_id = u.client_id
            WHERE o.type = 'med' AND o.rhie_status = 0 AND o.date BETWEEN ? AND CURRENT_DATE() AND o.deleted = 0
            ORDER BY o.date, o.client_id, o.time";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$startDate]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($orders as $order) {
      $key = $order['client_id'] . '_' . $order['date'];
      $grouped[$key][] = $order;
    }

    foreach ($grouped as $group) {
      $first = $group[0];
      $client_id = $first['client_id'];
      $upid = $first['upid'];
      $date = $first['date'];
      $time = $first['time'];

      // if (!$this->model->checkMainEncounterExists($upid, $client_id, $date, 'encountermedicine')) {
      //   $this->model->insertMainEncounter([
      //     $this->generateUuid(),
      //     'encountermedicine',
      //     $upid,
      //     $client_id,
      //     $date,
      //     $time,
      //     2,
      //     date('Y-m-d H:i:s')
      //   ]);
      // }

      foreach ($group as $order) {
        $this->model->insertEncounter([
          $this->generateUuid(),
          'medicine',
          $upid,
          $client_id,
          $order['order_id'],
          'orders',
          $order['date'],
          $order['time'],
          2,
          date('Y-m-d H:i:s')
        ]);
        $this->model->markOrderAsUploaded($order['order_id']);
      }
    }

    echo "✔️ Inserted encounter for Medicine ID {$orders['order_id']}" . PHP_EOL;
  }

  public function generateLabEncounters($startDate = '2026-01-10')
  {
    $sql = "SELECT l.test_id, l.date, l.time, l.client_id, u.upid
            FROM lab_results l
            JOIN upid_patients u ON l.client_id = u.client_id
            WHERE l.rhie_status = 0 AND l.date BETWEEN ? AND CURRENT_DATE()
            ORDER BY l.date, l.client_id, l.time";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$startDate]);
    $labs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($labs as $lab) {
      $key = $lab['client_id'] . '_' . $lab['date'];
      $grouped[$key][] = $lab;
    }

    foreach ($grouped as $group) {
      $first = $group[0];
      $client_id = $first['client_id'];
      $upid = $first['upid'];
      $date = $first['date'];
      $time = $first['time'];

      // if (!$this->model->checkMainEncounterExists($upid, $client_id, $date, 'encounterlabo')) {
      //   $this->model->insertMainEncounter([
      //     $this->generateUuid(),
      //     'encounterlabo',
      //     $upid,
      //     $client_id,
      //     $date,
      //     $time,
      //     2,
      //     date('Y-m-d H:i:s')
      //   ]);
      // }

      foreach ($group as $lab) {
        $this->model->insertEncounter([
          $this->generateUuid(),
          'lab',
          $upid,
          $client_id,
          $lab['test_id'],
          'lab_results',
          $lab['date'],
          $lab['time'],
          2,
          date('Y-m-d H:i:s')
        ]);
        $this->model->markLabAsUploaded($lab['test_id']);
      }

      echo "✔️ Inserted encounter for lab result ID {$lab['test_id']}" . PHP_EOL;
    }
  }

  public function generateDiagEncounters($startDate = '2026-01-10')
  {
    $sql = "WITH ranked_diags AS ( 
    SELECT 
      u.upid, 
      dc.client_id, 
      dc.id AS source_id, 
      dc.date AS source_date, 
      d.english AS diagnosis,
      LENGTH(COALESCE(d.english, '')) AS diag_length, 
      ROW_NUMBER() OVER (
          PARTITION BY dc.client_id 
          ORDER BY LENGTH(COALESCE(d.english, '')) DESC
      ) AS rn 
    FROM diag_client dc 
    JOIN upid_patients u ON dc.client_id = u.patient_id 
    INNER JOIN diags d ON dc.diag_id = d.id 
    WHERE dc.rhie_status = 0 AND dc.date BETWEEN ? AND CURRENT_DATE()
    ) 
    SELECT upid, client_id, source_id,source_date, diagnosis 
    FROM ranked_diags 
    WHERE rn = 1;
    ";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$startDate]);
    $diags = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($diags as $diag) {
      $key = $diag['client_id'] . '_' . $diag['source_date'];
      $grouped[$key][] = $diag;
    }

    foreach ($grouped as $group) {
      $first = $group[0];
      $client_id = $first['client_id'];
      $upid = $first['upid'];
      $date = $first['source_date'];
      $time = date('Y-m-d H:i:s');

      if (!$this->model->checkMainEncounterExists($upid, $client_id, $date, 'consultation')) {
        $this->model->insertMainEncounter([
          $this->generateUuid(),
          'consultation',
          $upid,
          $client_id,
          $date,
          $time,
          2,
          date('Y-m-d H:i:s')
        ]);
      }

      foreach ($group as $diag) {
        $this->model->insertEncounter([
          $this->generateUuid(),
          'diagnostic',
          $upid,
          $client_id,
          $diag['source_id'],
          'diag_client',
          $diag['source_date'],
          date('Y-m-d H:i:s'),
          2,
          date('Y-m-d H:i:s')
        ]);
        $this->model->markDiagAsUploaded($client_id,$date);
      }

      echo "✔️ Inserted encounter for Diagnostic ID {$diag['source_id']}" . PHP_EOL;
    }
  }

  public function generatePlaintEvalOldEncounters($startDate = '2026-01-10')
  {
    $sql = "SELECT upid, client_id, id AS source_id, date AS source_date
    FROM (
      SELECT 
        u.upid,
        evo.client_id,
        evo.id,
        evo.date,
        ROW_NUMBER() OVER (PARTITION BY u.upid ORDER BY evo.date ASC, evo.id ASC) AS rn
      FROM evaluations_old evo
      JOIN upid_patients u ON evo.client_id = u.client_id
      WHERE evo.indicator_id = 9
        AND evo.rhie_status = 0
        AND evo.date BETWEEN ? AND CURRENT_DATE()
    ) AS filtered
    WHERE rn = 1";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$startDate]);
    $plaintes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($plaintes as $plainte) {
      $key = $plainte['client_id'] . '_' . $plainte['source_date'];
      $grouped[$key][] = $plainte;
    }

    foreach ($grouped as $group) {
      $first = $group[0];
      $client_id = $first['client_id'];
      $upid = $first['upid'];
      $date = $first['source_date'];
      $time = date('Y-m-d H:i:s');

      // if (!$this->model->checkMainEncounterExists($upid, $client_id, $date, 'consultation')) {
      //   $this->model->insertMainEncounter([
      //     $this->generateUuid(),
      //     'consultation',
      //     $upid,
      //     $client_id,
      //     $date,
      //     $time,
      //     2,
      //     date('Y-m-d H:i:s')
      //   ]);
      // }

      foreach ($group as $plainte) {
        $this->model->insertEncounter([
          $this->generateUuid(),
          'plaint_eval_old',
          $upid,
          $client_id,
          $plainte['source_id'],
          'evaluations_old',
          $plainte['source_date'],
          date('Y-m-d H:i:s'),
          2,
          date('Y-m-d H:i:s')
        ]);
        $this->model->markPlaintEvalOldAsUploaded($client_id,$date);
      }

      echo "✔️ Inserted encounter for Plaint Eval_old ID {$plainte['source_id']}" . PHP_EOL;
    }
  }

  public function generateVitalSignEncounters($startDate = '2026-01-10')
  {
    $sql = "SELECT u.upid, vs.patient_id, vs.vital_sign_id AS source_id, vs.date AS source_date
    FROM vital_sign vs 
    JOIN upid_patients u ON vs.patient_id = u.patient_id 
    WHERE vs.vital_id IN (1,2,3,8,9,11,12,20,27,28,29,30) AND vs.rhie_status = 0 AND vs.date BETWEEN ? AND CURRENT_DATE() 
    ";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$startDate]);
    $vital_signs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($vital_signs as $vital_sign) {
      $key = $vital_sign['patient_id'] . '_' . $vital_sign['source_date'];
      $grouped[$key][] = $vital_sign;
    }

    foreach ($grouped as $group) {
      $first = $group[0];
      $client_id = $first['patient_id'];
      $upid = $first['upid'];
      $date = $first['source_date'];
      $time = date('Y-m-d H:i:s');

      // if (!$this->model->checkMainEncounterExists($upid, $client_id, $date, 'encountervital')) {
      //   $this->model->insertMainEncounter([
      //     $this->generateUuid(),
      //     'encounter_vital',
      //     $upid,
      //     $client_id,
      //     $date,
      //     $time,
      //     2,
      //     date('Y-m-d H:i:s')
      //   ]);
      // }

      foreach ($group as $vital_sign) {
        $this->model->insertEncounter([
          $this->generateUuid(),
          'vital_sign',
          $upid,
          $client_id,
          $vital_sign['source_id'],
          'vital_sign',
          $vital_sign['source_date'],
          date('Y-m-d H:i:s'),
          2,
          date('Y-m-d H:i:s')
        ]);
        $this->model->markVitalSignAsUploaded($client_id,$date);
      }

      echo "✔️ Inserted encounter for Vital Sign ID {$vital_sign['source_id']}" . PHP_EOL;
    }
  }

  public function generateVitalNCDsEncounters($startDate = '2026-01-10')
  {
    $sql = "SELECT u.upid, nc.client_id, nc.id AS source_id, DATE(nc.date) AS source_date
    FROM ncds nc 
    JOIN upid_patients u ON nc.client_id = u.client_id 
    WHERE nc.vitael_id IN (1,2,3,5,11,12,13,15,17,20,21) AND nc.rhie_status = 0 AND DATE(nc.date) BETWEEN ? AND CURRENT_DATE() 
    ";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$startDate]);
    $vital_signs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($vital_signs as $vital_sign) {
      $key = $vital_sign['client_id'] . '_' . $vital_sign['source_date'];
      $grouped[$key][] = $vital_sign;
    }

    foreach ($grouped as $group) {
      $first = $group[0];
      $client_id = $first['client_id'];
      $upid = $first['upid'];
      $date = $first['source_date'];
      $time = date('Y-m-d H:i:s');

      if (!$this->model->checkMainEncounterExists($upid, $client_id, $date, 'encounterNCDsvital')) {
        $this->model->insertMainEncounter([
          $this->generateUuid(),
          'encounterNCDsvital',
          $upid,
          $client_id,
          $date,
          $time,
          2,
          date('Y-m-d H:i:s')
        ]);
      }

      foreach ($group as $vital_sign) {
        $this->model->insertEncounter([
          $this->generateUuid(),
          'vital_ncds',
          $upid,
          $client_id,
          $vital_sign['source_id'],
          'ncds',
          $vital_sign['source_date'],
          date('Y-m-d H:i:s'),
          2,
          date('Y-m-d H:i:s')
        ]);
        $this->model->markVitalNCDsAsUploaded($client_id,$date);
      }

      echo "✔️ Inserted encounter for Vital Sign NCDs ID {$vital_sign['source_id']}" . PHP_EOL;
    }
  }

  public function generatePlaintesNCDsEncounters($startDate = '2026-01-10')
  {
    $sql = "SELECT u.upid, nc.client_id, nc.id AS source_id, DATE(nc.date) AS source_date
    FROM ncds nc 
    JOIN upid_patients u ON nc.client_id = u.client_id 
    WHERE nc.vitael_id =18 AND nc.rhie_status = 0 AND DATE(nc.date) BETWEEN ? AND CURRENT_DATE() 
    ";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$startDate]);
    $vital_signs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($vital_signs as $vital_sign) {
      $key = $vital_sign['client_id'] . '_' . $vital_sign['source_date'];
      $grouped[$key][] = $vital_sign;
    }

    foreach ($grouped as $group) {
      $first = $group[0];
      $client_id = $first['client_id'];
      $upid = $first['upid'];
      $date = $first['source_date'];
      $time = date('Y-m-d H:i:s');

      if (!$this->model->checkMainEncounterExists($upid, $client_id, $date, 'encounterNCDsPlaintes')) {
        $this->model->insertMainEncounter([
          $this->generateUuid(),
          'encounterNCDsPlaintes',
          $upid,
          $client_id,
          $date,
          $time,
          2,
          date('Y-m-d H:i:s')
        ]);
      }

      foreach ($group as $vital_sign) {
        $this->model->insertEncounter([
          $this->generateUuid(),
          'plainte_ncds',
          $upid,
          $client_id,
          $vital_sign['source_id'],
          'ncds',
          $vital_sign['source_date'],
          date('Y-m-d H:i:s'),
          2,
          date('Y-m-d H:i:s')
        ]);
        $this->model->markPlainteNCDsAsUploaded($client_id,$date);
      }

      echo "✔️ Inserted encounter for Plaintes NCDs ID {$vital_sign['source_id']}" . PHP_EOL;
    }
  }

  public function generateDiagnosticNCDsEncounters($startDate = '2026-01-10')
  {
    $sql = "SELECT u.upid, nc.client_id, nc.id AS source_id, DATE(nc.date) AS source_date
    FROM ncds nc 
    JOIN upid_patients u ON nc.client_id = u.client_id 
    WHERE nc.vitael_id =19 AND nc.rhie_status = 0 AND DATE(nc.date) BETWEEN ? AND CURRENT_DATE() 
    ";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$startDate]);
    $vital_signs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($vital_signs as $vital_sign) {
      $key = $vital_sign['client_id'] . '_' . $vital_sign['source_date'];
      $grouped[$key][] = $vital_sign;
    }

    foreach ($grouped as $group) {
      $first = $group[0];
      $client_id = $first['client_id'];
      $upid = $first['upid'];
      $date = $first['source_date'];
      $time = date('Y-m-d H:i:s');

      if (!$this->model->checkMainEncounterExists($upid, $client_id, $date, 'encounterNCDsDiagnostic')) {
        $this->model->insertMainEncounter([
          $this->generateUuid(),
          'encounterNCDsDiagnostic',
          $upid,
          $client_id,
          $date,
          $time,
          2,
          date('Y-m-d H:i:s')
        ]);
      }

      foreach ($group as $vital_sign) {
        $this->model->insertEncounter([
          $this->generateUuid(),
          'diagnostic_ncds',
          $upid,
          $client_id,
          $vital_sign['source_id'],
          'ncds',
          $vital_sign['source_date'],
          date('Y-m-d H:i:s'),
          2,
          date('Y-m-d H:i:s')
        ]);
        $this->model->markDiagnosticNCDsAsUploaded($client_id,$date);
      }

      echo "✔️ Inserted encounter for Diagnostic NCDs ID {$vital_sign['source_id']}" . PHP_EOL;
    }
  }
}
