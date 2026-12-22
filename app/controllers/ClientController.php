<?php
class Client
{
  private $link;
  private $table = "patients";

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
    $sql = "SELECT * FROM " . $this->table . "ORDER BY client_id DESC LIMIT 50";
    $stmt = $this->link->query($sql);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function readNotComplete($service, $date, $search = '')
  {
    if (empty($date)) {
      $date = date('Y-m-d');
    }
    $sql = "SELECT 
      p.nida, 
      p.patient_id AS client_id, 
      p.beneficiary, 
      p.insurance_code, 
      p.age, 
      CASE WHEN p.sex = 1 THEN 'M' ELSE 'F' END AS sex, 
      p.tel, 
      i.insurance, 
      u.upid, 
      s.service, 
      c.token_start,
      CASE WHEN p.prisoner = 1 THEN 'Yes' ELSE 'NO' END AS prisoner, 
      CASE WHEN p.disability = 1 THEN 'Yes' ELSE 'No' END AS disability
      FROM clientts c
      LEFT JOIN patients p ON c.client_id = p.patient_id
      LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
      LEFT JOIN insurances i ON ip.insu_id = i.id
      LEFT JOIN services s ON c.service_id = s.id
      JOIN upid_patients u ON p.patient_id = u.patient_id
      WHERE s.id = :service AND c.date = :date AND c.token_end IS NULL
    ";

    if (!empty($search)) {
      $sql .= " AND (p.beneficiary LIKE :search1 OR p.nida LIKE :search2 OR p.patient_id LIKE :search3)";
    }

    $sql .= " ORDER BY c.token_start ASC LIMIT 50";

    $stmt = $this->link->prepare($sql);
    $stmt->bindParam(':service', $service, PDO::PARAM_INT);
    $stmt->bindParam(':date', $date, PDO::PARAM_STR);

    // if (!empty($search)) {
    //   $searchTerm = "%$search%";
    //   $stmt->bindParam(':search', $searchTerm, PDO::PARAM_STR);
    // }
    if (!empty($search)) {
      $searchTerm = "%$search%";
      $stmt->bindValue(':search1', $searchTerm, PDO::PARAM_STR);
      $stmt->bindValue(':search2', $searchTerm, PDO::PARAM_STR);
      // FIXED: was bound as PDO::PARAM_INT, which coerces this "%...%"
      // wildcard string to an integer (0) under native prepares (this
      // connection sets PDO::ATTR_EMULATE_PREPARES => false), silently
      // breaking "search by patient ID" - p.patient_id LIKE :search3 needs
      // the same PARAM_STR type as the other two OR conditions.
      $stmt->bindValue(':search3', $searchTerm, PDO::PARAM_STR);
    }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }


  // Read all clients waiting
  public function readLabo($service, $date, $search = '')
{
  if (empty($date)) {
    $date = date('Y-m-d');
  }

  $sql = "SELECT DISTINCT p.nida, p.patient_id AS client_id, p.beneficiary, p.insurance_code, 
    p.age, CASE WHEN p.sex = 1 THEN 'M' ELSE 'F' END AS sex, p.tel, 
    i.insurance, u.upid, s.service, lr.date
    FROM lab_results lr
    LEFT JOIN patients p ON lr.client_id = p.patient_id
    LEFT JOIN clientts cl ON cl.client_id = p.patient_id
    LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
    LEFT JOIN insurances i ON ip.insu_id = i.id
    LEFT JOIN services s ON lr.service = s.id
    JOIN upid_patients u ON p.patient_id = u.patient_id
    WHERE s.id = :service AND lr.date = :date AND cl.token_end IS NULL";

  if (!empty($search)) {
    // FIXED: was ":search" reused 3x in one query with a single bindValue()
    // call. This connection uses native prepares (PDO::ATTR_EMULATE_PREPARES
    // => false in Databasee::getConnection()), which - unlike emulated mode
    // - does NOT support binding one named placeholder to multiple positions
    // in the same statement; execute() throws SQLSTATE[HY093] "Invalid
    // parameter number" as soon as $search is non-empty. Use one placeholder
    // per occurrence, same pattern already used in readNotComplete() above.
    $sql .= " AND (p.beneficiary LIKE :search1 OR p.nida LIKE :search2 OR p.patient_id LIKE :search3)";
  }

  $sql .= " ORDER BY lr.date DESC LIMIT 50";

  $stmt = $this->link->prepare($sql);
  $stmt->bindParam(':service', $service, PDO::PARAM_INT);
  $stmt->bindParam(':date', $date, PDO::PARAM_STR);

  if (!empty($search)) {
    $searchTerm = "%$search%";
    $stmt->bindValue(':search1', $searchTerm, PDO::PARAM_STR);
    $stmt->bindValue(':search2', $searchTerm, PDO::PARAM_STR);
    $stmt->bindValue(':search3', $searchTerm, PDO::PARAM_STR);
  }

  $stmt->execute();
  return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

  // Read a client by ID
  public function readById($client_id)
  {
    $sql = "SELECT p.nida,p.patient_id AS client_id, p.beneficiary, p.insurance_code, p.age, p.chef, p.famille, 
    CASE WHEN p.sex = 1 THEN 'M' WHEN p.sex = 2 THEN 'F' ELSE NULL END AS sex, p.tel, i.id AS insu_id, i.insurance,u.upid,s.service, ip.categorie, ip.percentage,
    CASE WHEN p.prisoner = 1 THEN 'Yes' ELSE 'NO' END AS prisoner, 
    CASE WHEN p.disability = 1 THEN 'Yes' ELSE 'No' END AS disability,c.service_id,dc.district,cc.cell,sc.sector,v.village,c.user_id,p.department_aff
    FROM clientts c
    LEFT JOIN patients p ON c.client_id = p.patient_id
    LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
    LEFT JOIN insurances i ON ip.insu_id = i.id    
    LEFT JOIN districts_client dc ON p.district = dc.district_id
    LEFT JOIN sectors_client sc ON p.sector = sc.sector_id
    LEFT JOIN cells_client cc ON p.cellule= cc.cell_id
    LEFT JOIN villages v ON p.village = v.village_id
    LEFT JOIN services s ON c.service_id = s.id
    LEFT JOIN upid_patients u ON p.patient_id = u.patient_id
    WHERE p.patient_id = :code
    LIMIT 1";
    // $stmt = $this->link->prepare($sql);
    // $stmt->execute(['client_id' => $client_id]);
    $stmt = $this->link->prepare($sql);
    $searchTerm = "$client_id%";  // Allow partial matches
    $stmt->bindParam(':code', $client_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

    // Read a client by ID
  public function readByIdANC($client_id)
  {
    $sql = "SELECT 
    p.nida,
    p.patient_id AS client_id, 
    p.beneficiary, 
    p.insurance_code, 
    p.age, 
    p.chef, 
    p.famille, 
    apd.partner_name AS partner_id,
    p2.beneficiary AS partner_fullname,   -- ✅ Partner's real name from patients table
    CASE WHEN p.sex = 1 THEN 'M' WHEN p.sex = 2 THEN 'F' ELSE NULL END AS sex,
    p.tel, 
    i.id AS insu_id, 
    i.insurance,
    u.upid,
    s.service, 
    ip.categorie, 
    ip.percentage,
    CASE WHEN p.prisoner = 1 THEN 'Yes' ELSE 'NO' END AS prisoner, 
    CASE WHEN p.disability = 1 THEN 'Yes' ELSE 'No' END AS disability,
    c.service_id,
    dc.district,
    cc.cell,
    sc.sector,
    v.village,
    c.user_id

FROM clientts c
LEFT JOIN patients p ON c.client_id = p.patient_id
LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
LEFT JOIN insurances i ON ip.insu_id = i.id    
LEFT JOIN districts_client dc ON p.district = dc.district_id
LEFT JOIN sectors_client sc ON p.sector = sc.sector_id
LEFT JOIN cells_client cc ON p.cellule = cc.cell_id
LEFT JOIN villages v ON p.village = v.village_id
LEFT JOIN services s ON c.service_id = 2
LEFT JOIN upid_patients u ON p.patient_id = u.patient_id

-- ✅ Join to anc_patient_details
LEFT JOIN anc_patient_details apd ON p.patient_id = apd.patient_id

-- ✅ Self JOIN to get partner's name
LEFT JOIN patients p2 ON apd.partner_name = p2.patient_id

WHERE p.patient_id = :code
LIMIT 1";
    // $stmt = $this->link->prepare($sql);
    // $stmt->execute(['client_id' => $client_id]);
    $stmt = $this->link->prepare($sql);
    $searchTerm = "$client_id%";  // Allow partial matches
    $stmt->bindParam(':code', $client_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  // Read a client by ID
  public function readPatientById($client_id)
  {
    $sql = "SELECT p.nida,p.patient_id AS client_id, p.beneficiary, p.insurance_code, p.age, p.chef, p.famille, 
    CASE WHEN p.sex = 1 THEN 'M' ELSE 'F' END AS sex, p.tel, i.id AS insu_id, i.insurance,u.upid,s.service, ip.categorie, ip.percentage,
    CASE WHEN p.prisoner = 1 THEN 'Yes' ELSE 'NO' END AS prisoner, 
    CASE WHEN p.disability = 1 THEN 'Yes' ELSE 'No' END AS disability,c.service_id,dc.district,cc.cell,sc.sector,v.village,c.user_id
    FROM clientts c
    LEFT JOIN patients p ON c.client_id = p.patient_id
    LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
    LEFT JOIN insurances i ON ip.insu_id = i.id    
    LEFT JOIN districts_client dc ON p.district = dc.district_id
    LEFT JOIN sectors_client sc ON p.sector = sc.sector_id
    LEFT JOIN cells_client cc ON p.cellule= cc.cell_id
    LEFT JOIN villages v ON p.village = v.village_id
    LEFT JOIN services s ON c.service_id = s.id
    JOIN upid_patients u ON p.patient_id = u.patient_id
    WHERE p.patient_id LIKE :code
    LIMIT 1";
    // $stmt = $this->link->prepare($sql);
    // $stmt->execute(['client_id' => $client_id]);
    $stmt = $this->link->prepare($sql);
    $searchTerm = "$client_id%";  // Allow partial matches
    $stmt->bindParam(':code', $searchTerm, PDO::PARAM_STR);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  // JOIN clientts c ON p.patient_id = c.client_id
  // Search for clients
  public function search($query)
  {
    $search = "%" . $query . "%";
    $sql = "SELECT p.nida,p.patient_id AS client_id, p.beneficiary, p.insurance_code, p.age,  
    CASE WHEN p.sex = 1 THEN 'M' ELSE 'F' END AS sex, p.tel, i.insurance,u.upid, 
    CASE WHEN p.prisoner = 1 THEN 'Yes' ELSE 'NO' END AS prisoner, 
    CASE WHEN p.disability = 1 THEN 'Yes' ELSE 'No' END AS disability,s.service
    FROM patients p
    LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
    LEFT JOIN insurances i ON ip.insu_id = i.id    
    LEFT JOIN upid_patients u ON p.patient_id = u.patient_id
    LEFT JOIN services s ON c.service_id = s.id
    WHERE beneficiary LIKE ? OR tel LIKE ? OR nida LIKE ? OR insurance_code LIKE ? OR p.patient_id LIKE ? LIMIT 10";
    $stmt = $this->link->prepare($sql);
    $stmt->execute([$search, $search, $search, $search, $search]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function searchClients($search)
  {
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
