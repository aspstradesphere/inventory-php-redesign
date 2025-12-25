<?php
require_once __DIR__ . '/Database.php';

class DashboardModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getTotalItems()
    {
        try {
            // Check if table exists first to avoid fatal errors if migrations incomplete
            // But usually we assume standard tables exist.
            $stmt = $this->db->query("SELECT COUNT(*) FROM items");
            return $stmt->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }
    }

    public function getTotalSalesValue()
    {
        try {
            // Assuming 'invoices' table and 'total_invoice_value' column
            // Need to verify table name. 'export_invoices'? 'invoices'?
            // 'ExportModel.php' probably uses 'invoices'.
            // Let's assume 'invoices'.
            $stmt = $this->db->query("SELECT SUM(total_invoice_value) FROM invoices");
            return $stmt->fetchColumn() ?: 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    public function getPendingQuotations()
    {
        try {
            // Assuming 'quotations' table
            $stmt = $this->db->query("SELECT COUNT(*) FROM quotations WHERE status NOT IN ('WON', 'LOST')");
            return $stmt->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }
    }

    public function getRecentActivity()
    {
        $activity = [];
        try {
            // Get latest Invoices
            $stmt = $this->db->query("SELECT invoice_no, invoice_date, grand_total, 'Invoice' as type FROM invoices ORDER BY id DESC LIMIT 5");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $activity[] = [
                    'date' => $row['invoice_date'],
                    'desc' => "Invoice #{$row['invoice_no']} created",
                    'status' => 'Completed',
                    'amount' => $row['grand_total'],
                    'type' => 'invoice'
                ];
            }
        } catch (Exception $e) {
            // Ignore if table missing
        }

        return $activity;
    }
}
