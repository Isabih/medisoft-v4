<?php
class EncounterModel
{
  private $dbh;

  public function __construct($dbh)
  {
    $this->dbh = $dbh;
  }

  public function markObservationUploaded($med_encount_id)
  {
    $stmt = $this->dbh->prepare("UPDATE encounters SET rhie_status = 1, rhie_uploaded_at = NOW() WHERE encount_id = ?");
    $stmt->execute([$med_encount_id]);
  }

  public function markMainEncounterUploaded($main_encount_id)
  {
    $stmt = $this->dbh->prepare("UPDATE encounters SET rhie_status = 1, rhie_uploaded_at = NOW() WHERE encount_id = ?");
    $stmt->execute([$main_encount_id]);
  }
}
