<?php

// Composes all section controllers into a single "full-report" response

require_once __DIR__ . '/IdentificationController.php';
require_once __DIR__ . '/OutpatientController.php';
require_once __DIR__ . '/PriorityDiseasesController.php';
require_once __DIR__ . '/MalariaController.php';
require_once __DIR__ . '/SurgeryController.php';
require_once __DIR__ . '/VaccinationController.php';
require_once __DIR__ . '/FamilyPlanningController.php';
require_once __DIR__ . '/LaboratoryController.php';
require_once __DIR__ . '/FinanceController.php';
require_once __DIR__ . '/StaffingController.php';

class FullReportController
{
    public function get($month = null)
    {
        $ident = new IdentificationController();
        $outp = new OutpatientController();
        $prio = new PriorityDiseasesController();
        $mal = new MalariaController();
        $surg = new SurgeryController();
        $vac = new VaccinationController();
        $fp = new FamilyPlanningController();
        $lab = new LaboratoryController();
        $fin = new FinanceController();
        $staff = new StaffingController();

        $result = [];

        $result = array_merge($result, $ident->get($month));
        $result = array_merge($result, $outp->get($month));
        $result = array_merge($result, $prio->get($month));
        $result = array_merge($result, $mal->get($month));
        $result = array_merge($result, $surg->get($month));
        $result = array_merge($result, $vac->get($month));
        $result = array_merge($result, $fp->get($month));
        $result = array_merge($result, $lab->get($month));
        $result = array_merge($result, $fin->get($month));
        $result = array_merge($result, $staff->get($month));

        return ['full_report' => $result];
    }
}
