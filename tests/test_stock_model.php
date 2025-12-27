<?php

require_once __DIR__ . '/TestHelper.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/StockModel.php';
require_once __DIR__ . '/../src/ItemModel.php';

TestHelper::setTestSuite('StockModel Tests');

try {
    $db = Database::getInstance()->getConnection();
    $model = new StockModel();
    $itemModel = new ItemModel();
    $uniqueId = TestHelper::generateUniqueId();

    // Create test item
    $itemId = TestHelper::createTestItem($db, $uniqueId);
    TestHelper::assertGreaterThan(0, $itemId, "Test item created");

    // Test 1: Initial stock should be zero
    echo "\n--- Test 1: Initial Stock Level ---\n";
    $stockLevel = $model->getStockLevel($itemId);
    TestHelper::assertEquals(0, $stockLevel, "Initial stock is zero");

    // Test 2: Add stock movement (IN)
    echo "\n--- Test 2: Add Stock (IN movement) ---\n";
    TestHelper::addStockToItem($db, $itemId, 100);

    $stockLevel = $model->getStockLevel($itemId);
    TestHelper::assertEquals(100, $stockLevel, "Stock level after adding 100 units");

    // Test 3: Add more stock
    echo "\n--- Test 3: Add More Stock ---\n";
    TestHelper::addStockToItem($db, $itemId, 50);

    $stockLevel = $model->getStockLevel($itemId);
    TestHelper::assertEquals(150, $stockLevel, "Stock level after adding 50 more units");

    // Test 4: Stock movement OUT
    echo "\n--- Test 4: Stock OUT Movement ---\n";
    $stmt = $db->prepare("INSERT INTO stock_movements (item_id, movement_type, quantity, reference_type, reference_id, movement_date) VALUES (?, 'OUT', ?, 'MANUAL', 0, ?)");
    $stmt->execute([$itemId, 30, date('Y-m-d')]);

    $stockLevel = $model->getStockLevel($itemId);
    TestHelper::assertEquals(120, $stockLevel, "Stock level after removing 30 units (150-30=120)");

    // Test 5: Get stock breakdown
    echo "\n--- Test 5: Get Stock Breakdown ---\n";
    $breakdown = $model->getStockBreakdown($itemId);
    TestHelper::assertNotNull($breakdown, "Stock breakdown retrieved");
    TestHelper::assertEquals(120, $breakdown['total'], "Total stock in breakdown");
    TestHelper::assertEquals(120, $breakdown['available'], "Available stock in breakdown (no reservations)");

    // Test 6: Get stock summary
    echo "\n--- Test 6: Get Stock Summary ---\n";
    $summary = $model->getStockSummary();
    TestHelper::assertNotEmpty($summary, "Stock summary not empty");

    $found = false;
    foreach ($summary as $stock) {
        if ($stock['id'] == $itemId) {
            $found = true;
            TestHelper::assertEquals(120, $stock['total'], "Item stock in summary matches");
            break;
        }
    }
    TestHelper::assertTrue($found, "Test item found in stock summary");

    // Test 7: Get all movements (history)
    echo "\n--- Test 7: Get All Movements ---\n";
    $movements = $model->getAllMovements();
    TestHelper::assertNotEmpty($movements, "Movements history retrieved");

    // Cleanup
    echo "\n--- Cleanup ---\n";
    TestHelper::cleanupTestData($db, $uniqueId);

    echo "\n" . TestHelper::GREEN . "✓ All StockModel tests passed!" . TestHelper::RESET . "\n";

} catch (Exception $e) {
    echo "\n" . TestHelper::RED . "✗ Test failed: " . $e->getMessage() . TestHelper::RESET . "\n";
    echo TestHelper::RED . $e->getTraceAsString() . TestHelper::RESET . "\n";
    exit(1);
}
