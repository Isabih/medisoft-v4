<?php
// transfert/api/get_clinitian_post.php

error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

require_once '../controllers/ReferralController.php';

$referral = new ReferralController();
$referral->getUsers();
