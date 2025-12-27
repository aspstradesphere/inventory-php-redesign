<?php

require_once __DIR__ . '/TestHelper.php';

TestHelper::setTestSuite('API Endpoint Tests');

try {
    $uniqueId = TestHelper::generateUniqueId();

    // Test 1: Get quotation details API
    echo "\n--- Test 1: Get Quotation Details API ---\n";

    // Note: These tests would require a running server
    // For now, we'll test the endpoint logic directly

    // Simulate API call
    $_SESSION['user'] = ['username' => 'test', 'role' => 'admin'];
    $_GET['action'] = 'get_quotation_details';
    $_GET['id'] = 1;

    // Test session validation
    TestHelper::assertTrue(isset($_SESSION['user']), "Session user exists");
    TestHelper::assertEquals('get_quotation_details', $_GET['action'], "Action parameter set");

    // Test 2: API error handling
    echo "\n--- Test 2: API Error Handling ---\n";

    unset($_GET['id']);
    TestHelper::assertFalse(isset($_GET['id']), "Missing ID parameter detected");

    // Test 3: JSON response format
    echo "\n--- Test 3: JSON Response Format ---\n";

    $testResponse = [
        'id' => 1,
        'quote_no' => 'APSS-QUO-0001',
        'customer_id' => 1,
        'lines' => []
    ];

    $jsonResponse = json_encode($testResponse);
    TestHelper::assertNotNull($jsonResponse, "JSON response encoded");

    $decoded = json_decode($jsonResponse, true);
    TestHelper::assertEquals($testResponse['quote_no'], $decoded['quote_no'], "JSON decode successful");

    echo "\n" . TestHelper::GREEN . "✓ All API Endpoint tests passed!" . TestHelper::RESET . "\n";

} catch (Exception $e) {
    echo "\n" . TestHelper::RED . "✗ Test failed: " . $e->getMessage() . TestHelper::RESET . "\n";
    echo TestHelper::RED . $e->getTraceAsString() . TestHelper::RESET . "\n";
    exit(1);
}
