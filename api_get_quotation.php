<?php
// Output buffering to prevent whitespace/warnings breaking JSON
ob_start();
error_reporting(0); // Suppress warnings/notices to ensure clean JSON

require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/QuotationModel.php';

// Clean any previous output (whitespace/warnings)
ob_clean();

// Simple API endpoint to get quotation details
header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['error' => 'Missing ID']);
    exit;
}

try {
    $model = new QuotationModel();
    $quotation = $model->getQuotationById($_GET['id']);

    if (!$quotation) {
        echo json_encode(['error' => 'Quotation not found']);
        exit;
    }

    echo json_encode($quotation);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
