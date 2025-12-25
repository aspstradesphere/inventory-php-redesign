<?php

class StockModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAllMovements()
    {
        $sql = "SELECT sm.*, i.name as item_name, i.code as item_code 
                FROM stock_movements sm 
                JOIN items i ON sm.item_id = i.id 
                ORDER BY sm.movement_date DESC, sm.id DESC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function addMovement($data)
    {
        $sql = "INSERT INTO stock_movements (item_id, movement_date, movement_type, quantity, unit_price, reference_type, notes) 
                VALUES (:item_id, :movement_date, :movement_type, :quantity, :unit_price, :reference_type, :notes)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':item_id' => $data['item_id'],
            ':movement_date' => $data['movement_date'],
            ':movement_type' => $data['movement_type'],
            ':quantity' => $data['quantity'],
            ':unit_price' => $data['unit_price'] ?? 0,
            ':reference_type' => $data['reference_type'] ?? 'MANUAL',
            ':notes' => $data['notes']
        ]);
    }

    public function getStockLevel($item_id)
    {
        $sql = "SELECT 
                    SUM(CASE WHEN movement_type = 'IN' THEN quantity ELSE 0 END) - 
                    SUM(CASE WHEN movement_type = 'OUT' THEN quantity ELSE 0 END) + 
                    SUM(CASE WHEN movement_type = 'ADJ' THEN quantity ELSE 0 END) 
                as current_stock 
                FROM stock_movements 
                WHERE item_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$item_id]);
        return $stmt->fetchColumn() ?: 0;
    }

    /**
     * Get detailed stock breakdown including reservations
     */
    public function getStockBreakdown($item_id)
    {
        require_once __DIR__ . '/InventoryReservationModel.php';
        $reservationModel = new InventoryReservationModel();
        return $reservationModel->getStockBreakdown($item_id);
    }

    /**
     * Get stock summary for all items
     */
    public function getStockSummary()
    {
        require_once __DIR__ . '/ItemModel.php';
        require_once __DIR__ . '/InventoryReservationModel.php';

        $itemModel = new ItemModel();
        $reservationModel = new InventoryReservationModel();

        $items = $itemModel->getAllItems();
        $summary = [];

        foreach ($items as $item) {
            $breakdown = $reservationModel->getStockBreakdown($item['id']);
            $summary[] = array_merge($item, $breakdown);
        }

        return $summary;
    }
}
