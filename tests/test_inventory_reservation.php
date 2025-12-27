<?php

require_once __DIR__ . '/TestHelper.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/InventoryReservationModel.php';
require_once __DIR__ . '/../src/QuotationModel.php';
require_once __DIR__ . '/../src/ItemModel.php';

TestHelper::setTestSuite('InventoryReservationModel Tests');

try {
    $db = Database::getInstance()->getConnection();
    $model = new InventoryReservationModel();
    $quotationModel = new QuotationModel();
    $uniqueId = TestHelper::generateUniqueId();

    // Setup: Create Item with Stock
    $itemId = TestHelper::createTestItem($db, $uniqueId);
    TestHelper::addStockToItem($db, $itemId, 100);

    // Setup: Create Customer
    $customerId = TestHelper::createTestCustomer($db, $uniqueId);

    // Test 1: Reservation on Quotation Creation (using QuotationModel which calls Reserve internally)
    echo "\n--- Test 1: Verify Reservation on Quotation Creation ---\n";
    $quoteData = [
        'quote_no' => "Q-$uniqueId",
        'quote_date' => date('Y-m-d'),
        'valid_until' => date('Y-m-d', strtotime('+30 days')),
        'customer_id' => $customerId,
        'currency_code' => 'USD',
        'exchange_rate' => 1.0,
        'status' => 'DRAFT'
    ];
    $lines = [
        [
            'line_no' => 1,
            'item_id' => $itemId,
            'quantity' => 10,
            'unit_price' => 100.00,
            'amount' => 1000.00
        ]
    ];

    $quoteId = $quotationModel->createQuotation($quoteData, $lines);
    TestHelper::assertGreaterThan(0, $quoteId, "Quotation created with ID: $quoteId");

    // Verify reservation exists
    $reservations = $model->getReservationsByItem($itemId);
    TestHelper::assertNotEmpty($reservations, "Reservations found for item");
    TestHelper::assertEquals(10, $reservations[0]['quantity'], "Reserved quantity is 10");
    TestHelper::assertEquals('HOLD', $reservations[0]['reservation_status'], "Reservation status is HOLD");

    // Test 2: Check Available Stock
    echo "\n--- Test 2: Check Available Stock ---\n";
    $available = $model->getAvailableStock($itemId);
    // Total 100, Reserved 10 (HOLD) -> Available 90
    TestHelper::assertEquals(90, $available, "Available stock is 90 (100 - 10)");

    // Test 3: Freeze Reservation (Win Quote)
    echo "\n--- Test 3: Freeze Reservation ---\n";
    $model->freezeReservationsByQuote($quoteId);

    $reservations = $model->getReservationsByItem($itemId);
    TestHelper::assertEquals('FREEZE', $reservations[0]['reservation_status'], "Status updated to FREEZE");

    $available = $model->getAvailableStock($itemId);
    TestHelper::assertEquals(90, $available, "Available stock remains 90 (FREEZE is also reserved)");

    // Test 4: Release Reservation (Lost Quote)
    echo "\n--- Test 4: Release Reservation ---\n";
    $model->releaseReservationsByQuote($quoteId);

    $reservations = $model->getReservationsByQuotation($quoteId);
    TestHelper::assertEquals('RELEASED', $reservations[0]['reservation_status'], "Status updated to RELEASED");

    $available = $model->getAvailableStock($itemId);
    TestHelper::assertEquals(100, $available, "Available stock restored to 100");

    // Cleanup
    echo "\n--- Cleanup ---\n";
    TestHelper::cleanupTestData($db, $uniqueId);

    echo "\n" . TestHelper::GREEN . "✓ All InventoryReservationModel tests passed!" . TestHelper::RESET . "\n";

} catch (Throwable $e) {
    echo "\n" . TestHelper::RED . "✗ Test failed: " . $e->getMessage() . TestHelper::RESET . "\n";
    echo TestHelper::RED . $e->getTraceAsString() . TestHelper::RESET . "\n";
    exit(1);
}
