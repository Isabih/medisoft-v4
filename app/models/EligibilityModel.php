<?php

class EligibilityModel
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function getEligibilityByDate($date) {}
}