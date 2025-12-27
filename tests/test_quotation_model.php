<?php

require_once __DIR__ . '/TestHelper.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/QuotationModel.php';
require_once __DIR__ . '/../src/InventoryReservationModel.php';
require_once __DIR__ . '/../src/StockModel.php';

TestHelper::setTestSuite('QuotationModel Tests');

try {
    $db = Database::getInstance()->getConnection();
    $model = new QuotationModel();
    $reservationModel = new InventoryReservationModel();
    $stockModel = new StockModel();
    $uniqueId = TestHelper::generateUniqueId();

    // Setup test data
    $customerId = TestHelper::createTestCustomer($db, $uniqueId);
    $itemId1 = TestHelper::createTestItem($db, $uniqueId, 'A');
    $itemId2 = TestHelper::createTestItem($db, $uniqueId, 'B');

    // Add stock to items
    TestHelper::addStockToItem($db, $itemId1, 100);
    TestHelper::addStockToItem($db, $itemId2, 200);

    // Test 1: Generate unique quote number
    echo "\n--- Test 1: Generate Quote Number ---\n";
    $quoteNo = $model->getNextQuoteNo();
    TestHelper::assertNotNull($quoteNo, "Quote number generated");
    TestHelper::assertContains('APSS-QUO-', $quoteNo, "Quote number has correct prefix");

    // Test 2: Create quotation
    echo "\n--- Test 2: Create Quotation ---\n";
    $quotationData = [
        'quote_no' => "APSS-QUO-$uniqueId",
        'quote_date' => date('Y-m-d'),
        'customer_id' => $customerId,
        'status' => 'SHARED',
        'currency_code' => 'USD',
        'exchange_rate' => 1.0,
        'payment_terms' => 'NET 30',
        'remarks' => 'Test quotation'
    ];

    $lines = [
        [
            'line_no' => 1,
            'item_id' => $itemId1,
            'quantity' => 10,
            'unit_price' => 100.00,
            'amount' => 1000.00
        ],
        [
            'line_no' => 2,
            'item_id' => $itemId2,
            'quantity' => 20,
            'unit_price' => 50.00,
            'amount' => 1000.00
        ]
    ];

    $quotationId = $model->createQuotation($quotationData, $lines);
    TestHelper::assertGreaterThan(0, $quotationId, "Quotation created with ID: $quotationId");

    // Test 3: Verify stock reservation created
    echo "\n--- Test 3: Stock Reservation on Creation ---\n";
    $reservations = $reservationModel->getReservationsByQuotation($quotationId);
    TestHelper::assertEquals(2, count($reservations), "2 reservations created");
    TestHelper::assertEquals('HOLD', $reservations[0]['reservation_status'], "Reservation status is HOLD");

    // Verify available stock reduced
    $availableStock1 = $reservationModel->getAvailableStock($itemId1);
    TestHelper::assertEquals(90, $availableStock1, "Available stock for item 1 reduced by 10 (100-10=90)");

    // Test 4: Get quotation by ID
    echo "\n--- Test 4: Get Quotation by ID ---\n";
    $quotation = $model->getQuotationById($quotationId);
    TestHelper::assertNotNull($quotation, "Quotation retrieved");
    TestHelper::assertEquals($quotationData['quote_no'], $quotation['quote_no'], "Quote number matches");
    TestHelper::assertEquals(2, count($quotation['lines']), "Quotation has 2 lines");

    // Test 5: Update quotation (change quantities)
    echo "\n--- Test 5: Update Quotation ---\n";
    $updatedLines = [
        [
            'line_no' => 1,
            'item_id' => $itemId1,
            'quantity' => 15, // Changed from 10
            'unit_price' => 100.00,
            'amount' => 1500.00
        ],
        [
            'line_no' => 2,
            'item_id' => $itemId2,
            'quantity' => 25, // Changed from 20
            'unit_price' => 50.00,
            'amount' => 1250.00
        ]
    ];

    $updated = $model->updateQuotation($quotationId, $quotationData, $updatedLines);
    TestHelper::assertTrue($updated, "Quotation updated");

    // Verify stock reservations updated
    $reservationsAfterUpdate = $reservationModel->getReservationsByQuotation($quotationId);
    TestHelper::assertEquals(2, count($reservationsAfterUpdate), "Still 2 reservations after update");

    $availableStockAfterUpdate = $reservationModel->getAvailableStock($itemId1);
    TestHelper::assertEquals(85, $availableStockAfterUpdate, "Available stock updated (100-15=85)");

    // Test 6: Status transition to FINAL
    echo "\n--- Test 6: Status Transition to FINAL ---\n";
    $model->updateStatus($quotationId, 'FINAL');

    $quotationFinal = $model->getQuotationById($quotationId);
    TestHelper::assertEquals('FINAL', $quotationFinal['status'], "Status changed to FINAL");

    // Reservations should still be HOLD
    $reservationsFinal = $reservationModel->getReservationsByQuotation($quotationId);
    TestHelper::assertEquals('HOLD', $reservationsFinal[0]['reservation_status'], "Reservation still HOLD after FINAL");

    // Test 7: Status transition to WON (freeze stock)
    echo "\n--- Test 7: Status Transition to WON ---\n";
    $model->updateStatus($quotationId, 'WON');

    $quotationWon = $model->getQuotationById($quotationId);
    TestHelper::assertEquals('WON', $quotationWon['status'], "Status changed to WON");

    // Reservations should be FREEZE
    $reservationsWon = $reservationModel->getReservationsByQuotation($quotationId);
    TestHelper::assertEquals('FREEZE', $reservationsWon[0]['reservation_status'], "Reservation changed to FREEZE after WON");

    // Test 8: Create another quotation and mark as LOST
    echo "\n--- Test 8: Status Transition to LOST (release stock) ---\n";
    $quotationData2 = [
        'quote_no' => "APSS-QUO-LOST-$uniqueId",
        'quote_date' => date('Y-m-d'),
        'customer_id' => $customerId,
        'status' => 'SHARED',
        'currency_code' => 'USD',
        'exchange_rate' => 1.0,
        'payment_terms' => 'NET 30',
        'remarks' => 'Test quotation for LOST'
    ];

    $lines2 = [
        [
            'line_no' => 1,
            'item_id' => $itemId1,
            'quantity' => 5,
            'unit_price' => 100.00,
            'amount' => 500.00
        ]
    ];

    $quotationId2 = $model->createQuotation($quotationData2, $lines2);
    TestHelper::assertGreaterThan(0, $quotationId2, "Second quotation created");

    // Check stock before LOST
    $stockBeforeLost = $reservationModel->getAvailableStock($itemId1);
    // 100 total - 15 (frozen from first quote) - 5 (hold from second quote) = 80
    TestHelper::assertEquals(80, $stockBeforeLost, "Available stock before LOST (100-15-5=80)");

    // Mark as LOST
    $model->updateStatus($quotationId2, 'LOST');

    $quotationLost = $model->getQuotationById($quotationId2);
    TestHelper::assertEquals('LOST', $quotationLost['status'], "Status changed to LOST");

    // Reservations should be RELEASED
    $reservationsLost = $reservationModel->getReservationsByQuotation($quotationId2);
    TestHelper::assertEquals('RELEASED', $reservationsLost[0]['reservation_status'], "Reservation changed to RELEASED after LOST");

    // Stock should be released
    $stockAfterLost = $reservationModel->getAvailableStock($itemId1);
    TestHelper::assertEquals(85, $stockAfterLost, "Stock released after LOST (100-15=85)");

    // Test 9: Insufficient stock validation
    echo "\n--- Test 9: Insufficient Stock Validation ---\n";
    try {
        $quotationDataInsufficient = [
            'quote_no' => "APSS-QUO-FAIL-$uniqueId",
            'quote_date' => date('Y-m-d'),
            'customer_id' => $customerId,
            'status' => 'SHARED',
            'currency_code' => 'USD',
            'exchange_rate' => 1.0
        ];

        $linesInsufficient = [
            [
                'line_no' => 1,
                'item_id' => $itemId1,
                'quantity' => 1000, // More than available (85)
                'unit_price' => 100.00,
                'amount' => 100000.00
            ]
        ];

        $model->createQuotation($quotationDataInsufficient, $linesInsufficient);
        TestHelper::assertTrue(false, "Should fail with insufficient stock");
    } catch (Exception $e) {
        TestHelper::assertContains('Insufficient stock', $e->getMessage(), "Insufficient stock error thrown");
    }

    // Test 10: List all quotations
    echo "\n--- Test 10: List All Quotations ---\n";
    $quotations = $model->getAllQuotations();
    TestHelper::assertNotEmpty($quotations, "Quotations list not empty");

    $found = 0;
    foreach ($quotations as $q) {
        if ($q['id'] == $quotationId || $q['id'] == $quotationId2) {
            $found++;
        }
    }
    TestHelper::assertEquals(2, $found, "Both test quotations found in list");

    // Test 11: Get FINAL quotations
    echo "\n--- Test 11: Get FINAL Quotations ---\n";
    $finalQuotations = $model->getFinalQuotations();
    TestHelper::assertNotEmpty($finalQuotations, "FINAL quotations list not empty");



    // Cleanup
    echo "\n--- Cleanup ---\n";
    TestHelper::cleanupTestData($db, $uniqueId);

    echo "\n" . TestHelper::GREEN . "✓ All QuotationModel tests passed!" . TestHelper::RESET . "\n";

} catch (Exception $e) {
    echo "\n" . TestHelper::RED . "✗ Test failed: " . $e->getMessage() . TestHelper::RESET . "\n";
    echo TestHelper::RED . $e->getTraceAsString() . TestHelper::RESET . "\n";
    exit(1);
}
