<?php
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/ExportModel.php';

$model = new ExportModel();
$invoice = $model->getInvoiceById(3);

echo "Invoice Data:\n";
echo "=============\n\n";
echo "Invoice No: " . $invoice['invoice_no'] . "\n";
echo "Customer ID: " . $invoice['customer_id'] . "\n";
echo "Lines count: " . (isset($invoice['lines']) ? count($invoice['lines']) : 'NO LINES!') . "\n\n";

if (isset($invoice['lines']) && count($invoice['lines']) > 0) {
    echo "Line Items:\n";
    foreach ($invoice['lines'] as $line) {
        echo "  - " . $line['description'] . " | Qty: " . $line['quantity'] . " | Price: " . $line['unit_price'] . "\n";
    }
} else {
    echo "ERROR: No lines found!\n";
}

echo "\n\nFull JSON:\n";
echo json_encode($invoice, JSON_PRETTY_PRINT);
