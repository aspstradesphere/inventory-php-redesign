<?php
// reproduce_api_issue.php

// We need an ID to test with. Note: You might need to check the DB for a valid ID first.
// For now we'll try to list quotations to get an ID.

require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/QuotationModel.php';

try {
    $model = new QuotationModel();
    $quotes = $model->getAllQuotations();

    if (empty($quotes)) {
        echo "No quotations found in DB to test with.\n";
        exit(1);
    }

    $testId = $quotes[0]['id'];
    echo "Testing with Quotation ID: " . $testId . "\n";

    // simulate the API call
    // We can't easily simulate HTTP request without curl, but we can include the file
    // and capture output buffer.

    $_GET['id'] = $testId;

    ob_start();
    include __DIR__ . '/api_get_quotation.php';
    $output = ob_get_clean();

    echo "--- OUTPUT START ---\n";
    echo $output;
    echo "\n--- OUTPUT END ---\n";

    $json = json_decode($output);
    if ($json === null) {
        echo "FAIL: Output is NOT valid JSON.\n";
        echo "JSON Error: " . json_last_error_msg() . "\n";
    } else {
        echo "SUCCESS: Output is valid JSON.\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
