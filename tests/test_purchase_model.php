<?php

require_once __DIR__ . '/TestHelper.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/PurchaseModel.php';

TestHelper::setTestSuite('PurchaseModel Tests');

try {
    $db = Database::getInstance()->getConnection();
    $model = new PurchaseModel();
    $uniqueId = TestHelper::generateUniqueId();

    // Setup test data
    $supplierId = TestHelper::createTestSupplier($db, $uniqueId);
    $itemId1 = TestHelper::createTestItem($db, $uniqueId, 'A');
    $itemId2 = TestHelper::createTestItem($db, $uniqueId, 'B');

    // Test 1: Create simple purchase order
    echo "\n--- Test 1: Create Purchase Order ---\n";
    $purchaseData = [
        'doc_no' => "PO-$uniqueId",
        'doc_date' => date('Y-m-d'),
        'supplier_id' => $supplierId,
        'status' => 'OPEN',
        'currency_code' => 'USD',
        'exchange_rate' => 1.0,
        'total_invoice_value' => 2000.00,
        'lines' => [
            [
                'line_no' => 1,
                'item_id' => $itemId1,
                'quantity' => 10,
                'unit_price' => 100.00
            ],
            [
                'line_no' => 2,
                'item_id' => $itemId2,
                'quantity' => 20,
                'unit_price' => 50.00
            ]
        ]
    ];

    // Split data into header and lines
    $header = $purchaseData;
    $lines = $purchaseData['lines'];
    unset($header['lines']);

    $purchaseId = $model->createPurchase($header, $lines);
    TestHelper::assertGreaterThan(0, $purchaseId, "Purchase order created with ID: $purchaseId");

    // Test 2: Get purchase by ID
    echo "\n--- Test 2: Get Purchase by ID ---\n";
    $purchase = $model->getPurchaseById($purchaseId);
    TestHelper::assertNotNull($purchase, "Purchase retrieved");
    TestHelper::assertEquals($purchaseData['doc_no'], $purchase['doc_no'], "Doc number matches");
    TestHelper::assertEquals(2, count($purchase['lines']), "Purchase has 2 lines");

    // Test 3: Verify line items
    echo "\n--- Test 3: Verify Line Items ---\n";
    $line1 = $purchase['lines'][0];
    $line2 = $purchase['lines'][1];

    TestHelper::assertEquals($itemId1, $line1['item_id'], "Line 1 item ID matches");
    TestHelper::assertEquals(10, $line1['quantity'], "Line 1 quantity matches");
    TestHelper::assertEquals(100.00, $line1['unit_price'], "Line 1 unit price matches");
    TestHelper::assertEquals(100.00, $line1['unit_price'], "Line 1 unit price matches");
    $line1Total = $line1['quantity'] * $line1['unit_price'];
    TestHelper::assertEquals(1000.00, $line1Total, "Line 1 total is 1000");

    TestHelper::assertEquals($itemId2, $line2['item_id'], "Line 2 item ID matches");
    TestHelper::assertEquals(20, $line2['quantity'], "Line 2 quantity matches");
    TestHelper::assertEquals(50.00, $line2['unit_price'], "Line 2 unit price matches");
    TestHelper::assertEquals(50.00, $line2['unit_price'], "Line 2 unit price matches");
    $line2Total = $line2['quantity'] * $line2['unit_price'];
    TestHelper::assertEquals(1000.00, $line2Total, "Line 2 total is 1000");

    // Test 4: Add purchase costs
    echo "\n--- Test 4: Add Purchase Costs ---\n";
    $purchaseWithCosts = [
        'doc_no' => "PO-COST-$uniqueId",
        'doc_date' => date('Y-m-d'),
        'supplier_id' => $supplierId,
        'status' => 'OPEN',
        'currency_code' => 'USD',
        'exchange_rate' => 1.0,
        'lines' => [
            [
                'line_no' => 1,
                'item_id' => $itemId1,
                'quantity' => 100,
                'unit_price' => 50.00
            ]
        ],
        'costs' => [
            [
                'cost_name' => 'Transport',
                'cost_type' => 'INBOUND_TRANSPORT',
                'amount' => 500,
                'allocation' => 'BY_QTY'
            ],
            [
                'cost_name' => 'Insurance',
                'cost_type' => 'OTHER',
                'amount' => 100,
                'allocation' => 'BY_VALUE'
            ]
        ]
    ];

    $header2 = $purchaseWithCosts;
    $lines2 = $purchaseWithCosts['lines'];
    unset($header2['lines']);

    $purchaseId2 = $model->createPurchase($header2, $lines2);
    TestHelper::assertGreaterThan(0, $purchaseId2, "Purchase with costs created");

    // Test 5: Verify cost allocation
    echo "\n--- Test 5: Verify Cost Allocation ---\n";
    $purchaseWithCostsData = $model->getPurchaseById($purchaseId2);
    $costs = $model->getPurchaseCosts($purchaseId2);

    TestHelper::assertEquals(2, count($costs), "2 costs added");
    TestHelper::assertEquals(5000, $purchaseWithCostsData['total_goods_value'], "Goods value is 5000 (100*50)");
    TestHelper::assertEquals(600, $purchaseWithCostsData['other_charges'], "Other charges is 600 (500+100)");
    TestHelper::assertEquals(5600, $purchaseWithCostsData['total_invoice_value'], "Total is 5600");

    // Test 6: Verify landed cost calculation
    echo "\n--- Test 6: Landed Cost Calculation ---\n";
    $line = $purchaseWithCostsData['lines'][0];
    // Goods: 5000, Transport: 500 (BY_QTY), Insurance: 100 (BY_VALUE)
    // Transport per unit: 500/100 = 5
    // Insurance per unit: 100/100 = 1
    // Landed cost per unit: 50 + 5 + 1 = 56
    TestHelper::assertEquals(56.00, $line['landed_cost'], "Landed cost calculated correctly");

    // Test 7: Update purchase
    echo "\n--- Test 7: Update Purchase ---\n";
    $updateData = [
        'id' => $purchaseId,
        'doc_no' => "PO-$uniqueId",
        'doc_date' => date('Y-m-d'),
        'supplier_id' => $supplierId,
        'status' => 'CANCELLED',
        'currency_code' => 'USD',
        'exchange_rate' => 1.0,
        'lines' => [
            [
                'line_no' => 1,
                'item_id' => $itemId1,
                'quantity' => 15, // Changed from 10
                'unit_price' => 100.00
            ]
        ]
    ];

    $updateHeader = $updateData;
    $updateLines = $updateData['lines'];
    unset($updateHeader['lines']);

    $updated = $model->updatePurchase($purchaseId, $updateHeader, $updateLines);
    TestHelper::assertTrue($updated, "Purchase updated");

    $updatedPurchase = $model->getPurchaseById($purchaseId);
    TestHelper::assertEquals('CANCELLED', $updatedPurchase['status'], "Status updated to CANCELLED");
    TestHelper::assertEquals(1, count($updatedPurchase['lines']), "Lines updated (now 1 line)");
    TestHelper::assertEquals(15, $updatedPurchase['lines'][0]['quantity'], "Quantity updated to 15");

    // Test 8: List all purchases
    echo "\n--- Test 8: List All Purchases ---\n";
    $purchases = $model->getAllPurchases();
    TestHelper::assertNotEmpty($purchases, "Purchases list not empty");

    $found = 0;
    foreach ($purchases as $p) {
        if ($p['id'] == $purchaseId || $p['id'] == $purchaseId2) {
            $found++;
        }
    }
    TestHelper::assertEquals(2, $found, "Both test purchases found in list");

    // Test 9: Delete purchase
    echo "\n--- Test 9: Delete Purchase ---\n";
    $deleted = $model->deletePurchase($purchaseId);
    TestHelper::assertTrue($deleted, "Purchase deleted");

    $deletedPurchase = $model->getPurchaseById($purchaseId);
    TestHelper::assertFalse($deletedPurchase, "Deleted purchase not found");

    // Cleanup
    echo "\n--- Cleanup ---\n";
    TestHelper::cleanupTestData($db, $uniqueId);

    echo "\n" . TestHelper::GREEN . "✓ All PurchaseModel tests passed!" . TestHelper::RESET . "\n";

} catch (Exception $e) {
    echo "\n" . TestHelper::RED . "✗ Test failed: " . $e->getMessage() . TestHelper::RESET . "\n";
    echo TestHelper::RED . $e->getTraceAsString() . TestHelper::RESET . "\n";
    exit(1);
}
