<?php

require_once __DIR__ . '/TestHelper.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/SupplierModel.php';

TestHelper::setTestSuite('SupplierModel Tests');

try {
    $db = Database::getInstance()->getConnection();
    $model = new SupplierModel();
    $uniqueId = TestHelper::generateUniqueId();

    // Test 1: Create supplier
    echo "\n--- Test 1: Create Supplier ---\n";
    $supplierData = [
        'name' => "TEST-SUPPLIER-$uniqueId",
        'email' => "supplier$uniqueId@test.com",
        'phone' => '9876543210',
        'address_line1' => 'Supplier Address Line 1',
        'city' => 'Supplier City',
        'country' => 'Supplier Country'
    ];

    $created = $model->create($supplierData);
    TestHelper::assertTrue($created, "Supplier created successfully");
    $supplierId = $db->lastInsertId();
    TestHelper::assertGreaterThan(0, $supplierId, "Supplier ID: $supplierId");

    // Test 2: Get supplier by ID
    echo "\n--- Test 2: Get Supplier by ID ---\n";
    $supplier = $model->getById($supplierId);
    TestHelper::assertNotNull($supplier, "Supplier retrieved by ID");
    TestHelper::assertEquals($supplierData['name'], $supplier['name'], "Supplier name matches");

    // Test 3: Update supplier
    echo "\n--- Test 3: Update Supplier ---\n";
    $updateData = [
        'name' => "TEST-SUPPLIER-UPDATED-$uniqueId",
        'email' => "updated_supplier$uniqueId@test.com",
        'phone' => '1234567890',
        'address_line1' => 'Updated Supplier Address',
        'city' => 'Updated City',
        'country' => 'Updated Country'
    ];

    $updated = $model->update($supplierId, $updateData);
    TestHelper::assertTrue($updated, "Supplier updated successfully");

    // Test 4: List all suppliers
    echo "\n--- Test 4: List All Suppliers ---\n";
    $suppliers = $model->getAll();
    TestHelper::assertNotEmpty($suppliers, "Suppliers list is not empty");

    // Cleanup
    echo "\n--- Cleanup ---\n";
    $db->exec("DELETE FROM suppliers WHERE id = $supplierId");
    echo TestHelper::YELLOW . "[CLEANUP] Test supplier deleted" . TestHelper::RESET . "\n";

    echo "\n" . TestHelper::GREEN . "✓ All SupplierModel tests passed!" . TestHelper::RESET . "\n";

} catch (Exception $e) {
    echo "\n" . TestHelper::RED . "✗ Test failed: " . $e->getMessage() . TestHelper::RESET . "\n";
    echo TestHelper::RED . $e->getTraceAsString() . TestHelper::RESET . "\n";
    exit(1);
}
