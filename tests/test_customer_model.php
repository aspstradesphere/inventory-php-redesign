<?php

require_once __DIR__ . '/TestHelper.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/CustomerModel.php';

TestHelper::setTestSuite('CustomerModel Tests');

try {
    $db = Database::getInstance()->getConnection();
    $model = new CustomerModel();
    $uniqueId = TestHelper::generateUniqueId();

    // Test 1: Create customer
    echo "\n--- Test 1: Create Customer ---\n";
    $customerData = [
        'name' => "TEST-CUSTOMER-$uniqueId",
        'email' => "customer$uniqueId@test.com",
        'phone' => '1234567890',
        'address_line1' => 'Test Address Line 1',
        'city' => 'Test City',
        'country' => 'Test Country'
    ];

    $created = $model->create($customerData);
    TestHelper::assertTrue($created, "Customer created successfully");
    $customerId = $db->lastInsertId();
    TestHelper::assertGreaterThan(0, $customerId, "Customer ID: $customerId");

    // Test 2: Get customer by ID
    echo "\n--- Test 2: Get Customer by ID ---\n";
    $customer = $model->getById($customerId);
    TestHelper::assertNotNull($customer, "Customer retrieved by ID");
    TestHelper::assertEquals($customerData['name'], $customer['name'], "Customer name matches");

    // Test 3: Update customer
    echo "\n--- Test 3: Update Customer ---\n";
    $updateData = [
        'name' => "TEST-CUSTOMER-UPDATED-$uniqueId",
        'email' => "updated$uniqueId@test.com",
        'phone' => '9876543210',
        'address_line1' => 'Updated Address',
        'city' => 'Updated City',
        'country' => 'Updated Country'
    ];

    $updated = $model->update($customerId, $updateData);
    TestHelper::assertTrue($updated, "Customer updated successfully");

    // Test 4: List all customers
    echo "\n--- Test 4: List All Customers ---\n";
    $customers = $model->getAll();
    TestHelper::assertNotEmpty($customers, "Customers list is not empty");

    // Cleanup
    echo "\n--- Cleanup ---\n";
    $db->exec("DELETE FROM customers WHERE id = $customerId");
    echo TestHelper::YELLOW . "[CLEANUP] Test customer deleted" . TestHelper::RESET . "\n";

    echo "\n" . TestHelper::GREEN . "✓ All CustomerModel tests passed!" . TestHelper::RESET . "\n";

} catch (Exception $e) {
    echo "\n" . TestHelper::RED . "✗ Test failed: " . $e->getMessage() . TestHelper::RESET . "\n";
    echo TestHelper::RED . $e->getTraceAsString() . TestHelper::RESET . "\n";
    exit(1);
}
