<?php

/**
 * Test Configuration
 * Central configuration for all test suites
 */

return [
    // Test database configuration
    'database' => [
        'type' => 'mysql', // or 'sqlite'
        'host' => 'localhost',
        'name' => 'inventory_test', // Use separate test database if needed
        'user' => 'root',
        'password' => '',
    ],

    // Test output configuration
    'output' => [
        'console_colors' => true,
        'verbose' => true,
        'report_dir' => __DIR__ . '/reports',
        'html_report' => true,
    ],

    // Test data configuration
    'test_data' => [
        'cleanup_after_tests' => true,
        'use_transactions' => false, // Set to true to rollback after each test
    ],

    // Test suite configuration
    'test_suites' => [
        'unit' => [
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
        'integration' => [
            'test_integration_workflows.php',
            'test_api_endpoints.php',
        ],
    ],

    // Timeout settings (in seconds)
    'timeout' => [
        'per_test' => 30,
        'total' => 300,
    ],
];
