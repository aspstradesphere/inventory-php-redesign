<?php

class ExportInvoiceModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getInvoiceById($id)
    {
        $sql = "SELECT ei.*, c.name as customer_name 
                FROM export_invoices ei
                LEFT JOIN customers c ON ei.customer_id = c.id
                WHERE ei.id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getAllInvoices()
    {
        $sql = "SELECT ei.*, c.name as customer_name 
                FROM export_invoices ei
                LEFT JOIN customers c ON ei.customer_id = c.id
                ORDER BY ei.invoice_date DESC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }
}
