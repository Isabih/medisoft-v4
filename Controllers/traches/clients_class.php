<?php
class Client
{
  private $link;
  private $table = "clients";

  public function __construct(PDO $db)
  {
    $this->link = $db;
  }

  // Create a new client record
  public function create($data)
  {
    if ($this->checkDuplicate($data)) {
      return "Duplicate record found!";
    }

    $sql = "INSERT INTO " . $this->table . " (client_id, district, section, sector, cellule, nida, insurance, insurance_code, num_affiliation, categorie, famille, chef, beneficiary, serie, adherent, department_aff, age, sex, tel, police, date, mois, time, user, village, cache, prisoner, disability, online)
                VALUES (:client_id, :district, :section, :sector, :cellule, :nida, :insurance, :insurance_code, :num_affiliation, :categorie, :famille, :chef, :beneficiary, :serie, :adherent, :department_aff, :age, :sex, :tel, :police, :date, :mois, NOW(), :user, :village, :cache, :prisoner, :disability, :online)";

    $stmt = $this->link->prepare($sql);
    return $stmt->execute($data);
  }

  // Read all clients
  public function read()
  {
    $sql = "SELECT * FROM " . $this->table;
    $stmt = $this->link->query($sql);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  // Update client record
  public function update($client_id, $data)
  {
    $sql = "UPDATE " . $this->table . " SET 
                district=:district, section=:section, sector=:sector, cellule=:cellule, nida=:nida, insurance=:insurance, 
                insurance_code=:insurance_code, num_affiliation=:num_affiliation, categorie=:categorie, famille=:famille, 
                chef=:chef, beneficiary=:beneficiary, serie=:serie, adherent=:adherent, department_aff=:department_aff, 
                age=:age, sex=:sex, tel=:tel, police=:police, date=:date, mois=:mois, user=:user, village=:village, 
                cache=:cache, prisoner=:prisoner, disability=:disability, online=:online WHERE client_id=:client_id";

    $stmt = $this->link->prepare($sql);
    $data['client_id'] = $client_id;
    return $stmt->execute($data);
  }

  // Delete client record
  public function delete($client_id)
  {
    $sql = "DELETE FROM " . $this->table . " WHERE client_id = :client_id";
    $stmt = $this->link->prepare($sql);
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
    return $stmt->execute();
  }

  // Check for duplicate records
  private function checkDuplicate($data)
  {
    $sql = "SELECT COUNT(*) FROM " . $this->table . " WHERE nida = :nida OR beneficiary = :beneficiary OR (age = :age AND famille = :famille)";
    $stmt = $this->link->prepare($sql);
    $stmt->execute([
      ':nida' => $data['nida'],
      ':beneficiary' => $data['beneficiary'],
      ':age' => $data['age'],
      ':famille' => $data['famille']
    ]);
    return $stmt->fetchColumn() > 0;
  }
}
