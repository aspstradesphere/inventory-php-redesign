<?php

require_once __DIR__ . '/TestHelper.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/ExportModel.php';
require_once __DIR__ . '/../src/QuotationModel.php';

TestHelper::setTestSuite('ExportModel Tests');

try {
    $db = Database::getInstance()->getConnection();
    $model = new ExportModel();
    $uniqueId = TestHelper::generateUniqueId();

    // Setup test data
    $customerId = TestHelper::createTestCustomer($db, $uniqueId);
    $itemId = TestHelper::createTestItem($db, $uniqueId);
    TestHelper::addStockToItem($db, $itemId, 100);

    // Test 1: Create export invoice
    echo "\n--- Test 1: Create Export Invoice ---\n";
    $invoiceData = [
        'invoice_no' => "INV-$uniqueId",
        'invoice_date' => date('Y-m-d'),
        'customer_id' => $customerId,
        'channel' => 'EXPORT',
        'currency_code' => 'USD',
        'exchange_rate' => 1.0,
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
                'unit_price' => 100.00
            ]
        ]
    ];

    $lines = $invoiceData['lines'];
    unset($invoiceData['lines']);
    $invoiceId = $model->createInvoice($invoiceData, $lines);
    TestHelper::assertGreaterThan(0, $invoiceId, "Export invoice created with ID: $invoiceId");

    // Test 2: Get invoice by ID
    echo "\n--- Test 2: Get Invoice by ID ---\n";
    $invoice = $model->getInvoiceById($invoiceId);
    TestHelper::assertNotNull($invoice, "Invoice retrieved");
    TestHelper::assertEquals($invoiceData['invoice_no'], $invoice['invoice_no'], "Invoice number matches");
    TestHelper::assertEquals(1, count($invoice['lines']), "Invoice has 1 line");

    // Test 3: Update invoice
    echo "\n--- Test 3: Update Invoice ---\n";
    $invoiceData['id'] = $invoiceId;
    $invoiceData['payment_terms'] = 'NET 60';

    // For update, we need to pass lines even if unchanged (or updated ones)
    // The model expects lines array.
    // Let's reuse the original lines but maybe we should update them?
    // In this test we only updated payment_terms in header.
    // So we pass original lines.
    $updatedLines = $lines;

    $updated = $model->updateInvoice($invoiceData['id'], $invoiceData, $updatedLines);
    TestHelper::assertTrue($updated, "Invoice updated");

    $updatedInvoice = $model->getInvoiceById($invoiceId);
    TestHelper::assertEquals('NET 60', $updatedInvoice['payment_terms'], "Payment terms updated");

    // Test 4: List all invoices
    echo "\n--- Test 4: List All Invoices ---\n";
    $invoices = $model->getAllInvoices();
    TestHelper::assertNotEmpty($invoices, "Invoices list not empty");

    // Cleanup
    echo "\n--- Cleanup ---\n";
    TestHelper::cleanupTestData($db, $uniqueId);

    echo "\n" . TestHelper::GREEN . "✓ All ExportModel tests passed!" . TestHelper::RESET . "\n";

} catch (Throwable $e) {
    echo "\n" . TestHelper::RED . "✗ Test failed: " . $e->getMessage() . TestHelper::RESET . "\n";
    echo TestHelper::RED . $e->getTraceAsString() . TestHelper::RESET . "\n";
    exit(1);
}
