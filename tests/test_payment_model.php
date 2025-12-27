<?php

require_once __DIR__ . '/TestHelper.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/PaymentModel.php';
require_once __DIR__ . '/../src/ExportModel.php';

TestHelper::setTestSuite('PaymentModel Tests');

try {
    $db = Database::getInstance()->getConnection();
    $model = new PaymentModel();
    $exportModel = new ExportModel();
    $uniqueId = TestHelper::generateUniqueId();

    // Setup: Create an invoice first
    $customerId = TestHelper::createTestCustomer($db, $uniqueId);
    $itemId = TestHelper::createTestItem($db, $uniqueId);
    TestHelper::addStockToItem($db, $itemId, 100);

    $invoiceData = [
        'invoice_no' => "INV-PAY-$uniqueId",
        'invoice_date' => date('Y-m-d'),
        'customer_id' => $customerId,
        'channel' => 'EXPORT',
        'currency_code' => 'USD',
        'exchange_rate' => 1.0,
        'total_invoice_value' => 1000.00,
        'payment_terms' => 'NET 30',
        'port_of_loading' => 'Mumbai',
        'port_of_discharge' => 'New York',
        'destination' => 'USA',
        'incoterm' => 'FOB',
        'supply_type' => 'EXPORT_WO',
        'lines' => [
            [
                'line_no' => 1,
                'item_id' => $itemId,
                'description' => 'Test Item Description',
                'quantity' => 10,
                'unit_price' => 100.00 // Total: 1000
            ]
        ]
    ];

    $lines = $invoiceData['lines'];
    unset($invoiceData['lines']);
    $invoiceId = $exportModel->createInvoice($invoiceData, $lines);

    // Test 1: Record payment
    echo "\n--- Test 1: Record Payment ---\n";
    $paymentData = [
        'invoice_id' => $invoiceId,
        'payment_date' => date('Y-m-d'),
        'amount' => 500.00,
        'payment_method' => 'BANK_TRANSFER',
        'reference_no' => "REF-$uniqueId",
        'remarks' => 'Partial payment'
    ];

    $paymentId = $model->createPayment($paymentData);
    TestHelper::assertGreaterThan(0, $paymentId, "Payment recorded with ID: $paymentId");

    // Test 2: Get payments by invoice
    echo "\n--- Test 2: Get Payments by Invoice ---\n";
    $payments = $model->getPaymentsByInvoice($invoiceId);
    TestHelper::assertNotEmpty($payments, "Payments found for invoice");
    TestHelper::assertEquals(500.00, $payments[0]['amount'], "Payment amount is 500");

    // Test 3: Calculate outstanding amount
    echo "\n--- Test 3: Calculate Outstanding Amount ---\n";
    $outstanding = $model->getOutstandingAmount($invoiceId);
    TestHelper::assertEquals(500.00, $outstanding, "Outstanding is 500 (1000 - 500)");

    // Test 4: Record another payment (full settlement)
    echo "\n--- Test 4: Full Settlement ---\n";
    $paymentData2 = [
        'invoice_id' => $invoiceId,
        'payment_date' => date('Y-m-d'),
        'amount' => 500.00,
        'payment_method' => 'CASH',
        'reference_no' => "REF2-$uniqueId",
        'remarks' => 'Final payment'
    ];

    $paymentId2 = $model->createPayment($paymentData2);
    TestHelper::assertGreaterThan(0, $paymentId2, "Second payment recorded");

    $outstandingAfter = $model->getOutstandingAmount($invoiceId);
    TestHelper::assertEquals(0, $outstandingAfter, "Outstanding is 0 after full payment");

    // Cleanup
    echo "\n--- Cleanup ---\n";
    TestHelper::cleanupTestData($db, $uniqueId);

    echo "\n" . TestHelper::GREEN . "✓ All PaymentModel tests passed!" . TestHelper::RESET . "\n";

} catch (Exception $e) {
    echo "\n" . TestHelper::RED . "✗ Test failed: " . $e->getMessage() . TestHelper::RESET . "\n";
    echo TestHelper::RED . $e->getTraceAsString() . TestHelper::RESET . "\n";
    exit(1);
}
