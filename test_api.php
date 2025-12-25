<?php
// Test script to match what JS sees
$url = "http://localhost:8000/public/api_get_quotation.php?id=";

// Find a FINAL quotation id first
// Find a FINAL quotation id first
if (!class_exists('Database')) {
    require_once __DIR__ . '/src/Database.php';
}
require_once __DIR__ . '/src/Database_MySQL.php';
require_once __DIR__ . '/src/QuotationModel.php';

$model = new QuotationModel();
$quotes = $model->getFinalQuotations();
if (empty($quotes)) {
    echo "No FINAL quotations found to test.\n";
    exit;
}

$id = $quotes[0]['id'];
echo "Testing with Quotation ID: $id\n";

$json = file_get_contents($url . $id);
$data = json_decode($json, true);

echo "Header ID: " . $data['id'] . "\n";
echo "Lines Count: " . count($data['lines']) . "\n";
if (!empty($data['lines'])) {
    $line = $data['lines'][0];
    echo "First Line Data:\n";
    print_r($line);
} else {
    echo "No lines found.\n";
}
