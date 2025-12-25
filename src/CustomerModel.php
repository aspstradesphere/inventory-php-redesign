<?php

class CustomerModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAll()
    {
        $stmt = $this->db->query("SELECT * FROM customers ORDER BY name ASC");
        return $stmt->fetchAll();
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM customers WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create($data)
    {
        $sql = "INSERT INTO customers (name, email, phone, address_line1, city, country) 
                VALUES (:name, :email, :phone, :address_line1, :city, :country)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':name' => $data['name'],
            ':email' => $data['email'] ?? null,
            ':phone' => $data['phone'] ?? null,
            ':address_line1' => $data['address_line1'] ?? null,
            ':city' => $data['city'] ?? null,
            ':country' => $data['country'] ?? null
        ]);
    }

    public function update($id, $data)
    {
        $sql = "UPDATE customers SET 
                name = :name, 
                email = :email, 
                phone = :phone, 
                address_line1 = :address_line1, 
                city = :city, 
                country = :country 
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id' => $id,
            ':name' => $data['name'],
            ':email' => $data['email'] ?? null,
            ':phone' => $data['phone'] ?? null,
            ':address_line1' => $data['address_line1'] ?? null,
            ':city' => $data['city'] ?? null,
            ':country' => $data['country'] ?? null
        ]);
    }
}
