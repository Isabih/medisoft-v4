<?php
// app/models/tarif/ProductModel.php
require_once __DIR__ . '/../../../link2.php';

class ProductModel
{

  private $db;

  public function __construct()
  {
    $database = new Database();
    $this->db = $database->connect();
  }

  public function getProducts($search = '')
  {
    $sql = "SELECT * FROM products 
                WHERE description LIKE :search 
                ORDER BY description ASC";

    $stmt = $this->db->prepare($sql);
    $stmt->execute(['search' => "%$search%"]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function addProduct($data)
  {
    $sql = "INSERT INTO products 
        (description, type, full_desc, code, unit_price, date, insured)
        VALUES (:description, :type, :full_desc, :code, :unit_price, :date, :insured)";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute($data);
  }

  public function updatePrice($id, $price)
  {
    $pv = $price + ($price * 0.2);

    $sql = "UPDATE products 
                SET unit_price = :pv, date = CURDATE(), verified = 0
                WHERE prod_id = :id";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute([
      'pv' => $pv,
      'id' => $id
    ]);
  }

  public function deleteProduct($id)
  {
    $stmt = $this->db->prepare("DELETE FROM products WHERE prod_id = ?");
    return $stmt->execute([$id]);
  }
}
