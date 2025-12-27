<?php

/**
 * Simple Test Runner - Runs basic tests for all models
 */

require_once __DIR__ . '/TestHelper.php';
require_once __DIR__ . '/../src/Database.php';

echo TestHelper::BOLD . TestHelper::BLUE . "\n";
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║     COMPREHENSIVE TEST SUITE - INVENTORY APPLICATION       ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n";
echo TestHelper::RESET . "\n";

$startTime = microtime(true);

// Test files to run
$testFiles = [
    'test_customer_model.php',
    'test_supplier_model.php',
    'test_quotations.php',
    'test_export_invoices.php',
    'full_system_test.php',
];

$totalPassed = 0;
$totalFailed = 0;
$results = [];

foreach ($testFiles as $testFile) {
    $testPath = __DIR__ . '/' . $testFile;

    if (!file_exists($testPath)) {
        echo TestHelper::YELLOW . "[SKIP] $testFile (not found)\n" . TestHelper::RESET;
        continue;
    }

    echo TestHelper::BOLD . "\n▶ Running: $testFile" . TestHelper::RESET . "\n";
    echo str_repeat('─', 60) . "\n";

    TestHelper::reset();

    ob_start();
    $exitCode = 0;
    try {
        include $testPath;
    } catch (Exception $e) {
        echo TestHelper::RED . "ERROR: " . $e->getMessage() . TestHelper::RESET . "\n";
        $exitCode = 1;
    }
    $output = ob_get_clean();

    echo $output;

    $stats = TestHelper::getStats();
    $totalPassed += $stats['passed'];
    $totalFailed += $stats['failed'];

    $results[$testFile] = $stats;

    echo str_repeat('─', 60) . "\n";
}

$endTime = microtime(true);
$executionTime = round($endTime - $startTime, 2);

// Print summary
echo TestHelper::BOLD . TestHelper::BLUE . "\n";
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║                    FINAL TEST SUMMARY                      ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n";
echo TestHelper::RESET . "\n";

echo "Total Tests: " . TestHelper::BOLD . ($totalPassed + $totalFailed) . TestHelper::RESET . "\n";
echo TestHelper::GREEN . "✓ Passed: $totalPassed" . TestHelper::RESET . "\n";
echo TestHelper::RED . "✗ Failed: $totalFailed" . TestHelper::RESET . "\n";
echo "Execution Time: {$executionTime}s\n\n";

// Detailed results
echo TestHelper::BOLD . "Test Results by File:\n" . TestHelper::RESET;
foreach ($results as $file => $stats) {
    $status = $stats['failed'] == 0 ? TestHelper::GREEN . "✓" : TestHelper::RED . "✗";
    echo "$status " . TestHelper::RESET . "$file: ";
    echo TestHelper::GREEN . $stats['passed'] . " passed" . TestHelper::RESET . ", ";
    echo TestHelper::RED . $stats['failed'] . " failed" . TestHelper::RESET . "\n";
}

if ($totalFailed == 0) {
    echo "\n" . TestHelper::GREEN . TestHelper::BOLD;
    echo "╔════════════════════════════════════════════════════════════╗\n";
    echo "║                  ✓ ALL TESTS PASSED!                       ║\n";
    echo "╚════════════════════════════════════════════════════════════╝\n";
    echo TestHelper::RESET . "\n";
    exit(0);
} else {
    echo "\n" . TestHelper::RED . TestHelper::BOLD;
    echo "╔════════════════════════════════════════════════════════════╗\n";
    echo "║                  ✗ SOME TESTS FAILED                       ║\n";
    echo "╚════════════════════════════════════════════════════════════╝\n";
    echo TestHelper::RESET . "\n";
    exit(1);
}
