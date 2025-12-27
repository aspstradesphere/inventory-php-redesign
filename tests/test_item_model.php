<?php

require_once __DIR__ . '/TestHelper.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/ItemModel.php';

TestHelper::setTestSuite('ItemModel Tests');

try {
    $db = Database::getInstance()->getConnection();
    $model = new ItemModel();
    $uniqueId = TestHelper::generateUniqueId();

    // Test 1: Auto-generate item code
    echo "\n--- Test 1: Auto-generate Item Code ---\n";
    $nextCode = $model->getNextCode();
    TestHelper::assertNotNull($nextCode, "Next item code generated");
    TestHelper::assertContains('ITEM-', $nextCode, "Item code contains prefix");

    // Test 2: Create item
    echo "\n--- Test 2: Create Item ---\n";
    $itemData = [
        'code' => "ITEM-$uniqueId",
        'name' => "Test Item $uniqueId",
        'unit' => 'PCS',
        'description' => 'Test item for automated testing',
        'category' => 'TEST'
    ];

    $itemId = $model->createItem($itemData);
    TestHelper::assertGreaterThan(0, $itemId, "Item created with ID: $itemId");

    // Test 3: Get item by ID
    echo "\n--- Test 3: Get Item by ID ---\n";
    $item = $model->getItemById($itemId);
    TestHelper::assertNotNull($item, "Item retrieved by ID");
    TestHelper::assertEquals($itemData['code'], $item['code'], "Item code matches");
    TestHelper::assertEquals($itemData['name'], $item['name'], "Item name matches");
    TestHelper::assertEquals($itemData['unit'], $item['unit'], "Item unit matches");

    // Test 4: Skip - getItemByCode not implemented
    echo "\n--- Test 4: Get Item by Code (SKIPPED) ---\n";
    TestHelper::skip("getItemByCode method not implemented in ItemModel");

    // Test 5: Update item
    echo "\n--- Test 5: Update Item ---\n";
    $updateData = [
        'id' => $itemId,
        'code' => $itemData['code'],
        'name' => "Updated Test Item $uniqueId",
        'unit' => 'KG',
        'description' => 'Updated description',
        'category' => 'UPDATED'
    ];

    $updated = $model->updateItem($itemId, $updateData);
    TestHelper::assertTrue($updated, "Item updated successfully");

    $updatedItem = $model->getItemById($itemId);
    TestHelper::assertEquals($updateData['name'], $updatedItem['name'], "Item name updated");
    TestHelper::assertEquals($updateData['unit'], $updatedItem['unit'], "Item unit updated");

    // Test 6: List all items
    echo "\n--- Test 6: List All Items ---\n";
    $items = $model->getAllItems();
    TestHelper::assertNotEmpty($items, "Items list is not empty");

    $found = false;
    foreach ($items as $i) {
        if ($i['id'] == $itemId) {
            $found = true;
            break;
        }
    }
    TestHelper::assertTrue($found, "Created item found in list");

    // Test 7: Get landed cost (requires purchase data)
    echo "\n--- Test 7: Get Landed Cost ---\n";
    // Create a test purchase to calculate landed cost
    require_once __DIR__ . '/../src/PurchaseModel.php';
    $purchaseModel = new PurchaseModel();
    $supplierId = TestHelper::createTestSupplier($db, $uniqueId);

    $purchaseHeader = [
        'doc_no' => "PO-$uniqueId",
        'doc_date' => date('Y-m-d'),
        'supplier_id' => $supplierId,
        'status' => 'OPEN',
        'currency_code' => 'USD',
        'exchange_rate' => 1.0
    ];

    $purchaseLines = [
        [
            'line_no' => 1,
            'item_id' => $itemId,
            'quantity' => 100,
            'unit_price' => 50.00
        ]
    ];

    $purchaseId = $purchaseModel->createPurchase($purchaseHeader, $purchaseLines);
    TestHelper::assertGreaterThan(0, $purchaseId, "Test purchase created for landed cost");

    $landedCost = $model->getAverageLandedCost($itemId);
    TestHelper::assertNotNull($landedCost, "Landed cost calculated");
    // Note: Landed cost calculation depends on purchase_lines.landed_cost being populated
    TestHelper::assertGreaterThan(0, $landedCost, "Landed cost is greater than 0");

    // Test 8: Delete item (should fail if has transactions)
    echo "\n--- Test 8: Delete Item Protection ---\n";
    $deleteResult = $model->deleteItem($itemId);
    if ($deleteResult === true) {
        TestHelper::assertTrue(false, "Should not delete item with transactions");
    } else {
        TestHelper::assertTrue(true, "Item deletion prevented (has transactions)");
    }

    // Test 9: Create item with duplicate code (should fail)
    echo "\n--- Test 9: Duplicate Code Prevention ---\n";
    $duplicateData = [
        'code' => $itemData['code'], // Same code
        'name' => "Duplicate Item",
        'unit' => 'PCS'
    ];
    $duplicateResult = $model->createItem($duplicateData);
    if ($duplicateResult) {
        TestHelper::assertTrue(false, "Should not create item with duplicate code");
    } else {
        TestHelper::assertTrue(true, "Duplicate code prevented");
    }

    // Cleanup
    echo "\n--- Cleanup ---\n";
    TestHelper::cleanupTestData($db, $uniqueId);

    echo "\n" . TestHelper::GREEN . "✓ All ItemModel tests passed!" . TestHelper::RESET . "\n";

} catch (Exception $e) {
    echo "\n" . TestHelper::RED . "✗ Test failed: " . $e->getMessage() . TestHelper::RESET . "\n";
    echo TestHelper::RED . $e->getTraceAsString() . TestHelper::RESET . "\n";
    exit(1);
}
