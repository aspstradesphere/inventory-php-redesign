<?php

require_once __DIR__ . '/TestHelper.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/DashboardModel.php';

TestHelper::setTestSuite('DashboardModel Tests');

try {
    $db = Database::getInstance()->getConnection();
    $model = new DashboardModel();

    // Test 1: Get dashboard statistics
    echo "\n--- Test 1: Get Dashboard Statistics ---\n";
    $stats = $model->getDashboardStats();
    TestHelper::assertNotNull($stats, "Dashboard stats retrieved");
    TestHelper::assertArrayHasKey('total_items', $stats, "Has total_items key");
    TestHelper::assertArrayHasKey('total_customers', $stats, "Has total_customers key");
    TestHelper::assertArrayHasKey('total_suppliers', $stats, "Has total_suppliers key");

    // Test 2: Get recent activity
    echo "\n--- Test 2: Get Recent Activity ---\n";
    $activity = $model->getRecentActivity();
    TestHelper::assertNotNull($activity, "Recent activity retrieved");

    // Test 3: Get low stock items
    echo "\n--- Test 3: Get Low Stock Items ---\n";
    $lowStock = $model->getLowStockItems();
    TestHelper::assertNotNull($lowStock, "Low stock items retrieved");

    echo "\n" . TestHelper::GREEN . "✓ All DashboardModel tests passed!" . TestHelper::RESET . "\n";

} catch (Exception $e) {
    echo "\n" . TestHelper::RED . "✗ Test failed: " . $e->getMessage() . TestHelper::RESET . "\n";
    echo TestHelper::RED . $e->getTraceAsString() . TestHelper::RESET . "\n";
    exit(1);
}
