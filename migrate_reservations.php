<?php
/**
 * Migration Script: Create Stock Reservations for Existing Quotations
 * This script creates reservation records for all existing quotations
 */

require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/InventoryReservationModel.php';

try {
    $db = Database::getInstance()->getConnection();
    $reservationModel = new InventoryReservationModel();

    echo "Starting migration of existing quotations...\n\n";

    $db->beginTransaction();

    // Get all quotations with their lines
    $sql = "SELECT ql.id as line_id, ql.header_id, ql.item_id, ql.quantity, q.status
            FROM quotation_lines ql
            JOIN quotations q ON ql.header_id = q.id
            WHERE ql.item_id IS NOT NULL
            ORDER BY ql.header_id, ql.line_no";

    $stmt = $db->query($sql);
    $lines = $stmt->fetchAll();

    $processedQuotes = [];
    $createdReservations = 0;

    foreach ($lines as $line) {
        $quoteId = $line['header_id'];
        $lineId = $line['line_id'];
        $itemId = $line['item_id'];
        $quantity = $line['quantity'];
        $quoteStatus = $line['status'];

        // Determine reservation status based on quotation status
        $reservationStatus = 'HOLD'; // Default

        if ($quoteStatus === 'WON') {
            $reservationStatus = 'FREEZE';
        } elseif ($quoteStatus === 'LOST') {
            $reservationStatus = 'RELEASED';
        }

        // Create reservation
        $insertSql = "INSERT INTO stock_reservations (quotation_line_id, item_id, quantity, reservation_status)
                      VALUES (:line_id, :item_id, :quantity, :status)";
        $insertStmt = $db->prepare($insertSql);
        $insertStmt->execute([
            ':line_id' => $lineId,
            ':item_id' => $itemId,
            ':quantity' => $quantity,
            ':status' => $reservationStatus
        ]);

        $createdReservations++;

        if (!in_array($quoteId, $processedQuotes)) {
            $processedQuotes[] = $quoteId;
        }
    }

    $db->commit();

    echo "✓ Migration completed successfully!\n\n";
    echo "Summary:\n";
    echo "- Quotations processed: " . count($processedQuotes) . "\n";
    echo "- Reservations created: " . $createdReservations . "\n";

    // Show breakdown by status
    $statusSql = "SELECT reservation_status, COUNT(*) as count, SUM(quantity) as total_qty
                  FROM stock_reservations
                  GROUP BY reservation_status";
    $statusStmt = $db->query($statusSql);
    $statusBreakdown = $statusStmt->fetchAll();

    echo "\nReservation Status Breakdown:\n";
    foreach ($statusBreakdown as $status) {
        echo "- {$status['reservation_status']}: {$status['count']} reservations, Total Qty: {$status['total_qty']}\n";
    }

} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
