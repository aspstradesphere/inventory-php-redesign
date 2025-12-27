<?php

require_once __DIR__ . '/TestHelper.php';
require_once __DIR__ . '/../src/Database.php';

TestHelper::setTestSuite('Integration Workflow Tests');

try {
    $db = Database::getInstance()->getConnection();
    $uniqueId = TestHelper::generateUniqueId();

    // Load all required models
    require_once __DIR__ . '/../src/PurchaseModel.php';
    require_once __DIR__ . '/../src/QuotationModel.php';
    require_once __DIR__ . '/../src/ExportModel.php';
    require_once __DIR__ . '/../src/PaymentModel.php';
    require_once __DIR__ . '/../src/StockModel.php';
    require_once __DIR__ . '/../src/InventoryReservationModel.php';

    $purchaseModel = new PurchaseModel();
    $quotationModel = new QuotationModel();
    $exportModel = new ExportModel();
    $paymentModel = new PaymentModel();
    $stockModel = new StockModel();
    $reservationModel = new InventoryReservationModel();

    // ===== WORKFLOW 1: Purchase to Stock =====
    echo "\n=== Workflow 1: Purchase to Stock ===\n";

    $supplierId = TestHelper::createTestSupplier($db, $uniqueId);
    echo "Supplier created: $supplierId\n";
    $itemId = TestHelper::createTestItem($db, $uniqueId, 'WF1');
    echo "Item created: $itemId\n";

    // Create purchase order
    echo "Creating Purchase...\n";
    $purchaseData = [
        'doc_no' => "PO-WF1-$uniqueId",
        'doc_date' => date('Y-m-d'),
        'supplier_id' => $supplierId,
        'status' => 'OPEN',
        'currency_code' => 'USD',
        'exchange_rate' => 1.0,
        'total_invoice_value' => 5000.00,
        'lines' => [
            [
                'line_no' => 1,
                'item_id' => $itemId,
                'quantity' => 100,
                'unit_price' => 50.00
            ]
        ],
        'costs' => [
            [
                'cost_name' => 'Freight',
                'cost_type' => 'INBOUND_TRANSPORT',
                'amount' => 500,
                'allocation' => 'BY_QTY'
            ]
        ]
    ];

    $purchaseLines = $purchaseData['lines'];
    unset($purchaseData['lines']);
    $purchaseId = $purchaseModel->createPurchase($purchaseData, $purchaseLines);
    TestHelper::assertGreaterThan(0, $purchaseId, "Purchase order created");

    // Verify stock increased
    $stockLevel = $stockModel->getStockLevel($itemId);
    TestHelper::assertEquals(100, $stockLevel, "Stock increased to 100 after purchase");

    // ===== WORKFLOW 2: Quotation to Invoice =====
    echo "\n=== Workflow 2: Quotation to Invoice ===\n";

    $customerId = TestHelper::createTestCustomer($db, $uniqueId);

    // Create quotation
    $quotationData = [
        'quote_no' => "QUO-WF2-$uniqueId",
        'quote_date' => date('Y-m-d'),
        'customer_id' => $customerId,
        'status' => 'SHARED',
        'currency_code' => 'USD',
        'exchange_rate' => 1.0
    ];

    $lines = [
        [
            'line_no' => 1,
            'item_id' => $itemId,
            'description' => 'Test Item WF2',
            'quantity' => 30,
            'cost_price' => 50.00,
            'unit_price' => 100.00,
            'amount' => 3000.00
        ]
    ];

    echo "Creating Quotation...\n";
    try {
        $quotationId = $quotationModel->createQuotation($quotationData, $lines);
    } catch (Throwable $e) {
        echo "Error creating quotation: " . $e->getMessage() . "\n";
        echo "Data: " . json_encode($quotationData) . "\n";
        throw $e;
    }
    TestHelper::assertGreaterThan(0, $quotationId, "Quotation created");

    // Verify stock reserved
    $availableStock = $reservationModel->getAvailableStock($itemId);
    TestHelper::assertEquals(70, $availableStock, "Available stock reduced to 70 (100-30)");

    // Mark quotation as FINAL then WON
    $quotationModel->updateStatus($quotationId, 'FINAL');
    $quotationModel->updateStatus($quotationId, 'WON');

    // Verify reservation frozen
    $reservations = $reservationModel->getReservationsByQuotation($quotationId);
    TestHelper::assertEquals('FREEZE', $reservations[0]['reservation_status'], "Reservation frozen after WON");

    // Create invoice from quotation
    $quotation = $quotationModel->getQuotationById($quotationId);
    $invoiceData = [
        'invoice_no' => "INV-WF2-$uniqueId",
        'invoice_date' => date('Y-m-d'),
        'customer_id' => $quotation['customer_id'],
        'currency_code' => $quotation['currency_code'],
        'exchange_rate' => $quotation['exchange_rate'],
        'quotation_id' => $quotationId,
        'channel' => 'EXPORT',
        'payment_terms' => 'NET 30',
        'port_of_loading' => 'Mumbai',
        'port_of_discharge' => 'New York',
        'final_destination' => 'USA',
        'incoterm' => 'FOB',
        'supply_type' => 'EXPORT_WO',
        'total_invoice_value' => 3000.00 // 30 * 100
    ];
    $invoiceLines = [];
    foreach ($quotation['lines'] as $qLine) {
        $invoiceLines[] = [
            'item_id' => $qLine['item_id'],
            'description' => $qLine['item_name'] ?? 'Item Name',
            'quantity' => $qLine['quantity'],
            'unit_price' => $qLine['price_per_unit'],
            'amount' => $qLine['line_total']
        ];
    }

    $invoiceId = $exportModel->createInvoice($invoiceData, $invoiceLines);
    TestHelper::assertGreaterThan(0, $invoiceId, "Invoice created from quotation");

    // ===== WORKFLOW 3: Payment Tracking =====
    echo "\n=== Workflow 3: Payment Tracking ===\n";

    // Record partial payment
    $paymentData1 = [
        'invoice_id' => $invoiceId,
        'payment_date' => date('Y-m-d'),
        'amount' => 1500.00,
        'payment_method' => 'BANK_TRANSFER',
        'reference_no' => "PAY1-$uniqueId"
    ];

    $paymentId1 = $paymentModel->createPayment($paymentData1);
    TestHelper::assertGreaterThan(0, $paymentId1, "First payment recorded");

    $outstanding = $paymentModel->getOutstandingAmount($invoiceId);
    TestHelper::assertEquals(1500.00, $outstanding, "Outstanding is 1500 (3000 - 1500)");

    // Record final payment
    $paymentData2 = [
        'invoice_id' => $invoiceId,
        'payment_date' => date('Y-m-d'),
        'amount' => 1500.00,
        'payment_method' => 'CASH',
        'reference_no' => "PAY2-$uniqueId"
    ];

    $paymentId2 = $paymentModel->createPayment($paymentData2);
    TestHelper::assertGreaterThan(0, $paymentId2, "Final payment recorded");

    $outstandingFinal = $paymentModel->getOutstandingAmount($invoiceId);
    TestHelper::assertEquals(0, $outstandingFinal, "Invoice fully paid");

    // ===== WORKFLOW 4: Multi-Quotation Stock Management =====
    echo "\n=== Workflow 4: Multi-Quotation Stock Management ===\n";

    $itemId2 = TestHelper::createTestItem($db, $uniqueId, 'WF4');
    TestHelper::addStockToItem($db, $itemId2, 50);

    // Create first quotation
    $quotationData1 = [
        'quote_no' => "QUO-WF4-A-$uniqueId",
        'quote_date' => date('Y-m-d'),
        'customer_id' => $customerId,
        'status' => 'SHARED',
        'currency_code' => 'USD',
        'exchange_rate' => 1.0
    ];

    $lines1 = [
        [
            'line_no' => 1,
            'item_id' => $itemId2,
            'description' => 'Test Item WF4-A',
            'quantity' => 20,
            'cost_price' => 50.00,
            'unit_price' => 100.00,
            'amount' => 2000.00
        ]
    ];

    $quotationId1 = $quotationModel->createQuotation($quotationData1, $lines1);

    // Create second quotation
    $quotationData2 = [
        'quote_no' => "QUO-WF4-B-$uniqueId",
        'quote_date' => date('Y-m-d'),
        'customer_id' => $customerId,
        'status' => 'SHARED',
        'currency_code' => 'USD',
        'exchange_rate' => 1.0
    ];

    $lines2 = [
        [
            'line_no' => 1,
            'item_id' => $itemId2,
            'description' => 'Test Item WF4-B',
            'quantity' => 15,
            'cost_price' => 50.00,
            'unit_price' => 100.00,
            'amount' => 1500.00
        ]
    ];

    $quotationId2 = $quotationModel->createQuotation($quotationData2, $lines2);

    // Verify available stock
    $availableStock2 = $reservationModel->getAvailableStock($itemId2);
    TestHelper::assertEquals(15, $availableStock2, "Available stock is 15 (50 - 20 - 15)");

    // Mark first quotation as LOST (release stock)
    $quotationModel->updateStatus($quotationId1, 'LOST');

    $availableAfterLost = $reservationModel->getAvailableStock($itemId2);
    TestHelper::assertEquals(35, $availableAfterLost, "Stock released after LOST (50 - 15)");

    // Cleanup
    echo "\n--- Cleanup ---\n";
    TestHelper::cleanupTestData($db, $uniqueId);

    echo "\n" . TestHelper::GREEN . "✓ All Integration Workflow tests passed!" . TestHelper::RESET . "\n";

} catch (Exception $e) {
    echo "\n" . TestHelper::RED . "✗ Test failed: " . $e->getMessage() . TestHelper::RESET . "\n";
    echo TestHelper::RED . $e->getTraceAsString() . TestHelper::RESET . "\n";
    exit(1);
}
