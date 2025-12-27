<?php

require_once __DIR__ . '/TestHelper.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/ShippingModel.php';
require_once __DIR__ . '/../src/ExportModel.php';

TestHelper::setTestSuite('ShippingModel Tests');

try {
    $db = Database::getInstance()->getConnection();
    $model = new ShippingModel();
    $exportModel = new ExportModel();
    $uniqueId = TestHelper::generateUniqueId();

    // Setup: Create an invoice
    $customerId = TestHelper::createTestCustomer($db, $uniqueId);
    $itemId = TestHelper::createTestItem($db, $uniqueId);
    TestHelper::addStockToItem($db, $itemId, 100);

    $invoiceData = [
        'invoice_no' => "INV-SHIP-$uniqueId",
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
                'description' => 'Test Item',
                'quantity' => 10,
                'unit_price' => 100.00
            ]
        ]
    ];
    $lines = $invoiceData['lines'];
    unset($invoiceData['lines']);
    $invoiceId = $exportModel->createInvoice($invoiceData, $lines);

    // Test 1: Create shipment
    echo "\n--- Test 1: Create Shipment ---\n";
    $shipmentData = [
        'invoice_id' => $invoiceId,
        'tracking_number' => "SHIP-$uniqueId",
        'shipment_date' => date('Y-m-d'),
        'carrier_name' => 'DHL',
        'status' => 'PREPARING',
        'origin' => 'Mumbai',
        'destination' => 'New York',
        'estimated_delivery_date' => date('Y-m-d', strtotime('+7 days'))
    ];

    $shipmentId = $model->createShipment($shipmentData);
    TestHelper::assertGreaterThan(0, $shipmentId, "Shipment created with ID: $shipmentId");

    // Test 2: Get shipment by ID
    echo "\n--- Test 2: Get Shipment by ID ---\n";
    $shipment = $model->getShipmentById($shipmentId);
    TestHelper::assertNotNull($shipment, "Shipment retrieved");
    TestHelper::assertEquals($shipmentData['tracking_number'], $shipment['tracking_number'], "Tracking number matches");

    // Test 3: Update shipment status
    echo "\n--- Test 3: Update Shipment Status ---\n";
    $model->updateShipment($shipmentId, [
        'status' => 'IN_TRANSIT',
        'shipment_date' => date('Y-m-d')
    ]);

    $updatedShipment = $model->getShipmentById($shipmentId);
    TestHelper::assertEquals('IN_TRANSIT', $updatedShipment['status'], "Status updated to IN_TRANSIT");

    // Test 4: List all shipments
    echo "\n--- Test 4: List All Shipments ---\n";
    $shipments = $model->getAllShipments();
    TestHelper::assertNotEmpty($shipments, "Shipments list not empty");

    // Cleanup
    echo "\n--- Cleanup ---\n";
    TestHelper::cleanupTestData($db, $uniqueId);

    echo "\n" . TestHelper::GREEN . "✓ All ShippingModel tests passed!" . TestHelper::RESET . "\n";

} catch (Exception $e) {
    echo "\n" . TestHelper::RED . "✗ Test failed: " . $e->getMessage() . TestHelper::RESET . "\n";
    echo TestHelper::RED . $e->getTraceAsString() . TestHelper::RESET . "\n";
    exit(1);
}
