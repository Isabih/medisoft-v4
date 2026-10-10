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

    $sql = "INSERT INTO " . $this->table . "(district, section, sector, cellule, nida, insurance, insurance_code, num_affiliation, categorie, famille, chef, beneficiary, serie, adherent, department_aff, age, sex, tel, police, date, mois, time, user, village, cache, prisoner, disability, online) VALUES ( :district, :section, :sector, :cellule, :nida, :insurance, :insurance_code, :num_affiliation, :categorie, :famille, :chef, :beneficiary, :serie, :adherent, :department_aff, :age, :sex, :tel, :police, :date, :mois, NOW(), :user, :village, :cache, :prisoner, :disability, :online)";
    $stmt = $this->link->prepare($sql);
    return $stmt->execute($data);
  }

  // Read all clients
  public function read()
  {
    $sql = "SELECT * FROM " . $this->table ."ORDER BY client_id DESC LIMIT 50";
    $stmt = $this->link->query($sql);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  // Read a client by ID
  public function readById($client_id)
  {
    $sql = "SELECT * FROM " . $this->table . " WHERE client_id = :client_id LIMIT 1";
    $stmt = $this->link->prepare($sql);
    $stmt->execute(['client_id' => $client_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  // Search for clients
  public function search($query)
  {
    $search = "%" . $query . "%";
    $sql = "SELECT * FROM " . $this->table . " WHERE beneficiary LIKE ? OR tel LIKE ? OR nida LIKE ? OR insurance_code LIKE ? LIMIT 10";
    $stmt = $this->link->prepare($sql);
    $stmt->execute([$search, $search, $search, $search]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function searchClients($search) {
    $query = "SELECT client_id, beneficiary, sex,nida FROM clients WHERE beneficiary LIKE :search OR client_id LIKE :search";
    
    $stmt = $this->link->prepare($query);
    $stmt->bindValue(':search', "%$search%", PDO::PARAM_STR);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  // Update client record
  public function update($client_id, $data)
  {
    $sql = "UPDATE " . $this->table . " SET district=:district, section=:section, sector=:sector, cellule=:cellule, nida=:nida, insurance=:insurance, insurance_code=:insurance_code, num_affiliation=:num_affiliation, categorie=:categorie, famille=:famille, chef=:chef, beneficiary=:beneficiary, serie=:serie, adherent=:adherent, department_aff=:department_aff, age=:age, sex=:sex, tel=:tel, police=:police, date=:date, mois=:mois, time=:time, user=:user, village=:village, cache=:cache, prisoner=:prisoner, disability=:disability, online=:online WHERE client_id=:client_id";
    $stmt = $this->link->prepare($sql);
    $data['client_id'] = $client_id;
    return $stmt->execute($data);
  }

  // Delete client record
  public function delete($client_id)
  {
    $sql = "DELETE FROM " . $this->table . " WHERE client_id = :client_id";
    $stmt = $this->link->prepare($sql);
    return $stmt->execute(['client_id' => $client_id]);
  }

  // Check for duplicate records
  private function checkDuplicate($data)
  {
    $sql = "SELECT COUNT(*) FROM " . $this->table . " WHERE nida = :nida OR famille = :famille";
    $stmt = $this->link->prepare($sql);
    $stmt->execute([
      'nida' => $data['nida'],
      'famille' => $data['famille']
    ]);
    return $stmt->fetchColumn() > 0;
  }
}
