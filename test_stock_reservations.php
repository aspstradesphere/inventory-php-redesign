<?php
/**
 * Test Stock Reservation System
 * This script tests the inventory reservation functionality
 */

require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/InventoryReservationModel.php';
require_once __DIR__ . '/src/StockModel.php';
require_once __DIR__ . '/src/ItemModel.php';

$reservationModel = new InventoryReservationModel();
$stockModel = new StockModel();
$itemModel = new ItemModel();

echo "=== Stock Reservation System Test ===\n\n";

// Test 1: Get stock breakdown for all items
echo "Test 1: Stock Breakdown for All Items\n";
echo str_repeat("-", 80) . "\n";

$items = $itemModel->getAllItems();
foreach ($items as $item) {
    $breakdown = $reservationModel->getStockBreakdown($item['id']);

    echo sprintf(
        "%-20s | Total: %8.2f | Hold: %8.2f | Freeze: %8.2f | Available: %8.2f\n",
        $item['code'],
        $breakdown['total'],
        $breakdown['hold'],
        $breakdown['freeze'],
        $breakdown['available']
    );
}

echo "\n";

// Test 2: Check reservations for items with active reservations
echo "Test 2: Active Reservations Details\n";
echo str_repeat("-", 80) . "\n";

foreach ($items as $item) {
    $reservations = $reservationModel->getReservationsByItem($item['id']);

    if (!empty($reservations)) {
        echo "\nItem: {$item['code']} - {$item['name']}\n";
        foreach ($reservations as $res) {
            echo sprintf(
                "  - Quote: %-15s | Customer: %-20s | Qty: %8.2f | Status: %-8s\n",
                $res['quote_no'],
                substr($res['customer_name'], 0, 20),
                $res['quantity'],
                $res['reservation_status']
            );
        }
    }
}

echo "\n";

// Test 3: Validate stock availability
echo "Test 3: Stock Availability Validation\n";
echo str_repeat("-", 80) . "\n";

// Simulate a quotation with various quantities
$testItems = [
    ['item_id' => 1, 'quantity' => 5],
    ['item_id' => 2, 'quantity' => 100],  // This should fail if stock is low
];

$errors = $reservationModel->validateStockAvailability($testItems);

if (empty($errors)) {
    echo "✓ All test items have sufficient stock\n";
} else {
    echo "✗ Stock validation errors found:\n";
    foreach ($errors as $error) {
        echo sprintf(
            "  - %s (%s): Requested %s, Available %s, Shortage: %s\n",
            $error['item_name'],
            $error['item_code'],
            $error['requested'],
            $error['available'],
            $error['shortage']
        );
    }
}

echo "\n";

// Test 4: Summary statistics
echo "Test 4: System Summary\n";
echo str_repeat("-", 80) . "\n";

$db = Database::getInstance()->getConnection();

$stats = $db->query("
    SELECT 
        COUNT(DISTINCT quotation_line_id) as total_reservations,
        SUM(CASE WHEN reservation_status = 'HOLD' THEN 1 ELSE 0 END) as hold_count,
        SUM(CASE WHEN reservation_status = 'FREEZE' THEN 1 ELSE 0 END) as freeze_count,
        SUM(CASE WHEN reservation_status = 'RELEASED' THEN 1 ELSE 0 END) as released_count,
        SUM(CASE WHEN reservation_status = 'HOLD' THEN quantity ELSE 0 END) as hold_qty,
        SUM(CASE WHEN reservation_status = 'FREEZE' THEN quantity ELSE 0 END) as freeze_qty
    FROM stock_reservations
")->fetch();

echo "Total Reservations: {$stats['total_reservations']}\n";
echo "  - HOLD: {$stats['hold_count']} reservations ({$stats['hold_qty']} units)\n";
echo "  - FREEZE: {$stats['freeze_count']} reservations ({$stats['freeze_qty']} units)\n";
echo "  - RELEASED: {$stats['released_count']} reservations\n";

echo "\n=== Test Complete ===\n";
