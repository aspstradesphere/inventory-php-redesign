<?php

require_once __DIR__ . '/Database.php';

class InventoryReservationModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Reserve stock for a quotation line (HOLD status)
     */
    public function reserveStock($quotationLineId, $itemId, $quantity)
    {
        $sql = "INSERT INTO stock_reservations (quotation_line_id, item_id, quantity, reservation_status) 
                VALUES (:line_id, :item_id, :quantity, 'HOLD')";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':line_id' => $quotationLineId,
            ':item_id' => $itemId,
            ':quantity' => $quantity
        ]);
    }

    /**
     * Freeze reservations when quotation is WON
     */
    public function freezeReservationsByQuote($quoteId)
    {
        $sql = "UPDATE stock_reservations sr
                JOIN quotation_lines ql ON sr.quotation_line_id = ql.id
                SET sr.reservation_status = 'FREEZE'
                WHERE ql.header_id = ? AND sr.reservation_status = 'HOLD'";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$quoteId]);
    }

    /**
     * Release reservations when quotation is LOST
     */
    public function releaseReservationsByQuote($quoteId)
    {
        $sql = "UPDATE stock_reservations sr
                JOIN quotation_lines ql ON sr.quotation_line_id = ql.id
                SET sr.reservation_status = 'RELEASED'
                WHERE ql.header_id = ? AND sr.reservation_status IN ('HOLD', 'FREEZE')";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$quoteId]);
    }

    /**
     * Get available stock (Total - HOLD - FREEZE)
     */
    public function getAvailableStock($itemId)
    {
        require_once __DIR__ . '/StockModel.php';
        $stockModel = new StockModel();

        // Get total stock from movements
        $totalStock = $stockModel->getStockLevel($itemId);

        // Get reserved stock (HOLD + FREEZE)
        $sql = "SELECT COALESCE(SUM(quantity), 0) as reserved
                FROM stock_reservations
                WHERE item_id = ? AND reservation_status IN ('HOLD', 'FREEZE')";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$itemId]);
        $reserved = $stmt->fetchColumn();

        return max(0, $totalStock - $reserved);
    }

    /**
     * Get stock breakdown for an item
     */
    public function getStockBreakdown($itemId)
    {
        require_once __DIR__ . '/StockModel.php';
        $stockModel = new StockModel();

        $total = $stockModel->getStockLevel($itemId);

        $sql = "SELECT 
                    COALESCE(SUM(CASE WHEN reservation_status = 'HOLD' THEN quantity ELSE 0 END), 0) as hold,
                    COALESCE(SUM(CASE WHEN reservation_status = 'FREEZE' THEN quantity ELSE 0 END), 0) as freeze
                FROM stock_reservations
                WHERE item_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$itemId]);
        $row = $stmt->fetch();

        return [
            'total' => $total,
            'hold' => $row['hold'],
            'freeze' => $row['freeze'],
            'available' => max(0, $total - $row['hold'] - $row['freeze'])
        ];
    }

    /**
     * Get all reservations for an item with quotation details
     */
    public function getReservationsByItem($itemId)
    {
        $sql = "SELECT sr.*, ql.line_no, q.quote_no, q.quote_date, q.status as quote_status,
                       c.name as customer_name
                FROM stock_reservations sr
                JOIN quotation_lines ql ON sr.quotation_line_id = ql.id
                JOIN quotations q ON ql.header_id = q.id
                JOIN customers c ON q.customer_id = c.id
                WHERE sr.item_id = ? AND sr.reservation_status IN ('HOLD', 'FREEZE')
                ORDER BY sr.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$itemId]);
        return $stmt->fetchAll();
    }

    /**
     * Get all reservations for a quotation
     */
    public function getReservationsByQuotation($quoteId)
    {
        $sql = "SELECT sr.*, ql.line_no, i.code as item_code, i.name as item_name
                FROM stock_reservations sr
                JOIN quotation_lines ql ON sr.quotation_line_id = ql.id
                JOIN items i ON sr.item_id = i.id
                WHERE ql.header_id = ?
                ORDER BY ql.line_no";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$quoteId]);
        return $stmt->fetchAll();
    }

    /**
     * Update reservation quantity (when quotation is edited)
     */
    public function updateReservation($quotationLineId, $newQuantity)
    {
        $sql = "UPDATE stock_reservations 
                SET quantity = :quantity
                WHERE quotation_line_id = :line_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':quantity' => $newQuantity,
            ':line_id' => $quotationLineId
        ]);
    }

    /**
     * Delete reservations for a quotation line
     */
    public function deleteReservationByLine($quotationLineId)
    {
        $sql = "DELETE FROM stock_reservations WHERE quotation_line_id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$quotationLineId]);
    }

    /**
     * Check if sufficient stock is available for a quotation
     */
    public function validateStockAvailability($items)
    {
        $errors = [];

        foreach ($items as $item) {
            if (empty($item['item_id']) || empty($item['quantity'])) {
                continue;
            }

            $available = $this->getAvailableStock($item['item_id']);
            $requested = $item['quantity'];

            if ($requested > $available) {
                require_once __DIR__ . '/ItemModel.php';
                $itemModel = new ItemModel();
                $itemData = $itemModel->getItemById($item['item_id']);

                $errors[] = [
                    'item_id' => $item['item_id'],
                    'item_name' => $itemData['name'],
                    'item_code' => $itemData['code'],
                    'requested' => $requested,
                    'available' => $available,
                    'shortage' => $requested - $available
                ];
            }
        }

        return $errors;
    }
}
