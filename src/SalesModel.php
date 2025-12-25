<?php

class SalesModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAllInvoices()
    {
        $sql = "SELECT ei.*, c.name as customer_name 
                FROM export_invoices ei 
                JOIN customers c ON ei.customer_id = c.id 
                ORDER BY ei.created_at DESC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }
}
