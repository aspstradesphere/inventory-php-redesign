<?php

/**
 * Comprehensive Test Runner
 * Executes all test suites and generates detailed reports
 */

require_once __DIR__ . '/TestHelper.php';

// Configuration
$config = require __DIR__ . '/test_config.php';

// Test suites to run
$testSuites = [
    'Unit Tests' => [
        'test_customer_model.php',
        'test_supplier_model.php',
        'test_item_model.php',
        'test_stock_model.php',
        'test_purchase_model.php',
        'test_quotation_model.php',
        'test_export_model.php',
        'test_payment_model.php',
        'test_shipping_model.php',
        'test_inventory_reservation.php',
        'test_dashboard_model.php',
    ],
    'Integration Tests' => [
        'test_integration_workflows.php',
        'test_api_endpoints.php',
    ],
];

// Start test execution
$startTime = microtime(true);
$totalTests = 0;
$totalPassed = 0;
$totalFailed = 0;
$totalSkipped = 0;
$suiteResults = [];

echo TestHelper::BOLD . TestHelper::BLUE . "\n";
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║     COMPREHENSIVE TEST SUITE - INVENTORY APPLICATION       ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n";
echo TestHelper::RESET . "\n";

echo "Start Time: " . date('Y-m-d H:i:s') . "\n";
echo "PHP Version: " . phpversion() . "\n\n";

// Run each test suite
foreach ($testSuites as $suiteName => $tests) {
    echo TestHelper::BOLD . TestHelper::BLUE . "\n┌─ $suiteName ─┐\n" . TestHelper::RESET;

    foreach ($tests as $testFile) {
        $testPath = __DIR__ . '/' . $testFile;

        if (!file_exists($testPath)) {
            echo TestHelper::YELLOW . "[SKIP] $testFile (file not found)" . TestHelper::RESET . "\n";
            continue;
        }

        echo TestHelper::BOLD . "\nRunning: $testFile" . TestHelper::RESET . "\n";
        echo str_repeat('-', 60) . "\n";

        // Reset test helper for each test file
        TestHelper::reset();

        // Execute test file
        $output = '';
        $exitCode = 0;

        ob_start();
        try {
            include $testPath;
        } catch (Exception $e) {
            echo TestHelper::RED . "FATAL ERROR: " . $e->getMessage() . TestHelper::RESET . "\n";
            $exitCode = 1;
        }
        $output = ob_get_clean();

        echo $output;

        // Collect statistics
        $stats = TestHelper::getStats();
        $totalTests += $stats['total'];
        $totalPassed += $stats['passed'];
        $totalFailed += $stats['failed'];
        $totalSkipped += $stats['skipped'];

        $suiteResults[$testFile] = [
            'passed' => $stats['passed'],
            'failed' => $stats['failed'],
            'skipped' => $stats['skipped'],
            'total' => $stats['total'],
            'exit_code' => $exitCode,
            'results' => TestHelper::getResults()
        ];

        echo str_repeat('-', 60) . "\n";
    }
}

// Calculate execution time
$endTime = microtime(true);
$executionTime = round($endTime - $startTime, 2);

// Print summary
echo TestHelper::BOLD . TestHelper::BLUE . "\n";
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║                    FINAL TEST SUMMARY                      ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n";
echo TestHelper::RESET . "\n";

echo "Total Tests Run: " . TestHelper::BOLD . $totalTests . TestHelper::RESET . "\n";
echo TestHelper::GREEN . "Passed: $totalPassed" . TestHelper::RESET . "\n";
echo TestHelper::RED . "Failed: $totalFailed" . TestHelper::RESET . "\n";
echo TestHelper::YELLOW . "Skipped: $totalSkipped" . TestHelper::RESET . "\n";
echo "Execution Time: {$executionTime}s\n";
echo "End Time: " . date('Y-m-d H:i:s') . "\n\n";

// Success/Failure indicator
if ($totalFailed == 0) {
    echo TestHelper::GREEN . TestHelper::BOLD;
    echo "╔════════════════════════════════════════════════════════════╗\n";
    echo "║                  ✓ ALL TESTS PASSED!                       ║\n";
    echo "╚════════════════════════════════════════════════════════════╝\n";
    echo TestHelper::RESET . "\n";
    $exitStatus = 0;
} else {
    echo TestHelper::RED . TestHelper::BOLD;
    echo "╔════════════════════════════════════════════════════════════╗\n";
    echo "║                  ✗ SOME TESTS FAILED                       ║\n";
    echo "╚════════════════════════════════════════════════════════════╝\n";
    echo TestHelper::RESET . "\n";
    $exitStatus = 1;
}

// Generate HTML report if enabled
if ($config['output']['html_report']) {
    generateHTMLReport($suiteResults, $totalTests, $totalPassed, $totalFailed, $totalSkipped, $executionTime);
}

exit($exitStatus);

/**
 * Generate HTML test report
 */
function generateHTMLReport($suiteResults, $totalTests, $totalPassed, $totalFailed, $totalSkipped, $executionTime)
{
    $reportDir = __DIR__ . '/reports';
    if (!is_dir($reportDir)) {
        mkdir($reportDir, 0777, true);
    }

    $reportFile = $reportDir . '/test_report_' . date('Y-m-d_H-i-s') . '.html';

    $html = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Report - Inventory Application</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; margin-bottom: 10px; }
        .meta { color: #666; font-size: 14px; margin-bottom: 30px; }
        .summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .summary-card { padding: 20px; border-radius: 6px; text-align: center; }
        .summary-card h3 { font-size: 14px; color: #666; margin-bottom: 10px; text-transform: uppercase; }
        .summary-card .value { font-size: 36px; font-weight: bold; }
        .card-total { background: #e3f2fd; color: #1976d2; }
        .card-passed { background: #e8f5e9; color: #388e3c; }
        .card-failed { background: #ffebee; color: #d32f2f; }
        .card-skipped { background: #fff3e0; color: #f57c00; }
        .card-time { background: #f3e5f5; color: #7b1fa2; }
        .test-suite { margin-bottom: 30px; }
        .test-suite h2 { color: #333; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #e0e0e0; }
        .test-file { margin-bottom: 20px; padding: 15px; background: #fafafa; border-radius: 4px; }
        .test-file h3 { color: #555; margin-bottom: 10px; font-size: 16px; }
        .test-stats { display: flex; gap: 15px; margin-bottom: 10px; font-size: 14px; }
        .stat { padding: 5px 10px; border-radius: 3px; }
        .stat-passed { background: #c8e6c9; color: #2e7d32; }
        .stat-failed { background: #ffcdd2; color: #c62828; }
        .stat-skipped { background: #ffe0b2; color: #e65100; }
        .test-results { margin-top: 10px; }
        .test-result { padding: 8px 12px; margin: 5px 0; border-radius: 3px; font-size: 13px; font-family: monospace; }
        .result-pass { background: #e8f5e9; border-left: 4px solid #4caf50; }
        .result-fail { background: #ffebee; border-left: 4px solid #f44336; }
        .result-skip { background: #fff3e0; border-left: 4px solid #ff9800; }
        .status-badge { display: inline-block; padding: 10px 20px; border-radius: 4px; font-weight: bold; margin-top: 20px; }
        .status-success { background: #4caf50; color: white; }
        .status-failure { background: #f44336; color: white; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📊 Test Report - Inventory Application</h1>
        <div class="meta">Generated on ' . date('Y-m-d H:i:s') . ' | PHP ' . phpversion() . '</div>
        
        <div class="summary">
            <div class="summary-card card-total">
                <h3>Total Tests</h3>
                <div class="value">' . $totalTests . '</div>
            </div>
            <div class="summary-card card-passed">
                <h3>Passed</h3>
                <div class="value">' . $totalPassed . '</div>
            </div>
            <div class="summary-card card-failed">
                <h3>Failed</h3>
                <div class="value">' . $totalFailed . '</div>
            </div>
            <div class="summary-card card-skipped">
                <h3>Skipped</h3>
                <div class="value">' . $totalSkipped . '</div>
            </div>
            <div class="summary-card card-time">
                <h3>Time</h3>
                <div class="value">' . $executionTime . 's</div>
            </div>
        </div>
        
        <div class="test-suite">
            <h2>Test Results by Suite</h2>';

    foreach ($suiteResults as $testFile => $result) {
        $html .= '<div class="test-file">
                <h3>' . htmlspecialchars($testFile) . '</h3>
                <div class="test-stats">
                    <span class="stat stat-passed">✓ ' . $result['passed'] . ' passed</span>
                    <span class="stat stat-failed">✗ ' . $result['failed'] . ' failed</span>
                    <span class="stat stat-skipped">⊘ ' . $result['skipped'] . ' skipped</span>
                </div>
                <div class="test-results">';

        foreach ($result['results'] as $testResult) {
            $statusClass = 'result-' . strtolower($testResult['status']);
            $icon = $testResult['status'] == 'PASS' ? '✓' : ($testResult['status'] == 'FAIL' ? '✗' : '⊘');
            $html .= '<div class="test-result ' . $statusClass . '">' . $icon . ' ' . htmlspecialchars($testResult['message']) . '</div>';
        }

        $html .= '</div></div>';
    }

    $html .= '</div>';

    if ($totalFailed == 0) {
        $html .= '<div class="status-badge status-success">✓ ALL TESTS PASSED</div>';
    } else {
        $html .= '<div class="status-badge status-failure">✗ SOME TESTS FAILED</div>';
    }

    $html .= '</div></body></html>';

    file_put_contents($reportFile, $html);

    echo TestHelper::BLUE . "\n📄 HTML Report generated: $reportFile\n" . TestHelper::RESET;
}
