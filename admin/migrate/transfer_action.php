<?php
require_once "transfer_posologie.php";

$transfer = new PosologieTransfer();
echo $transfer->transfer();
