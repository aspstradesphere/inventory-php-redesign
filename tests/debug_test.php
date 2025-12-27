<?php

// Capture all output
ob_start();

require_once __DIR__ . '/TestHelper.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/ItemModel.php';

TestHelper::setTestSuite('ItemModel Tests');

try {
    $db = Database::getInstance()->getConnection();
    $model = new ItemModel();
    $uniqueId = TestHelper::generateUniqueId();

    // Test 1: Auto-generate item code
    echo "\n--- Test 1: Auto-generate Item Code ---\n";
    $nextCode = $model->getNextCode();
    TestHelper::assertNotNull($nextCode, "Next item code generated");
    TestHelper::assertContains('ITEM-', $nextCode, "Item code contains prefix");

    // Test 2: Create item
    echo "\n--- Test 2: Create Item ---\n";
    $itemData = [
        'code' => "ITEM-$uniqueId",
        'name' => "Test Item $uniqueId",
        'unit' => 'PCS',
        'description' => 'Test item for automated testing',
        'category' => 'TEST'
    ];

    $itemId = $model->createItem($itemData);
    TestHelper::assertGreaterThan(0, $itemId, "Item created with ID: $itemId");

    echo "\n✓ All tests completed successfully!\n";

} catch (Exception $e) {
    echo "\n✗ Test failed: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}

$output = ob_get_clean();
file_put_contents(__DIR__ . '/debug_output.txt', $output);
echo $output;
