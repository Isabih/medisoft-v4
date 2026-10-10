<?php

require_once dirname(__DIR__, 2) . '/config/hie_link.php';

$facilities = getAllFacilities();

$dashboard = [];

foreach ($facilities as $facility) {

  try {

    $pdo = getFacilityPDOConnection($facility['id']);

    if (!$pdo) {
      continue;
    }

    $visitSql = "SELECT

    SUM(CASE WHEN DATE(date)=CURDATE()
      THEN 1 ELSE 0 END) today_visits,

    SUM(CASE WHEN DATE(date)=DATE_SUB(CURDATE(), INTERVAL 1 DAY)
      THEN 1 ELSE 0 END) yesterday_visits,

    SUM(CASE WHEN YEARWEEK(date,1)=YEARWEEK(CURDATE(),1)
      THEN 1 ELSE 0 END) week_visits,

    SUM(CASE WHEN YEAR(date)=YEAR(CURDATE())
      AND MONTH(date)=MONTH(CURDATE())
      THEN 1 ELSE 0 END) month_visits,

    SUM(CASE WHEN YEAR(date)=YEAR(CURDATE())
      THEN 1 ELSE 0 END) year_visits,

    COUNT(*) total_visits

    FROM encounter_main
    WHERE type='E_TRANSFER'
    AND rhie_status IN (0,2,3);
        ";

    $visitStats = $pdo->query($visitSql)->fetch();

    $encounterSql = " SELECT COUNT(*) total_encounters
      FROM encounter_patients
      WHERE rhie_status IN (0,2,3);
        ";

    $encounters = $pdo->query($encounterSql)->fetch();

    $dashboard[] = [

      'facility_name'        => $facility['fosaid'],
      'database_name'        => $facility['db_name'],

      'today_visits'         => $visitStats['today_visits'] ?? 0,
      'yesterday_visits'     => $visitStats['yesterday_visits'] ?? 0,
      'week_visits'          => $visitStats['week_visits'] ?? 0,
      'month_visits'         => $visitStats['month_visits'] ?? 0,
      'year_visits'          => $visitStats['year_visits'] ?? 0,

      'total_visits'         => $visitStats['total_visits'] ?? 0,
      'total_encounters'     => $encounters['total_encounters'] ?? 0
    ];
  } catch (Throwable $e) {

    $dashboard[] = [
      'facility_name' => $facility['fosaid'],
      'database_name' => $facility['db_name'],
      'error' => $e->getMessage()
    ];
  }
}
