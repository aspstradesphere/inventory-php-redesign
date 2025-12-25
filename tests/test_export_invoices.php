<?php
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/ExportModel.php';

const GREEN = "\033[32m";
const RED = "\033[31m";
const RESET = "\033[0m";

function assert_true($condition, $message)
{
    echo ($condition ? GREEN . "[PASS] " : RED . "[FAIL] ") . $message . RESET . "\n";
    if (!$condition)
        exit(1);
}

try {
    echo "Starting Export Invoice Module Test...\n";
    $db = Database::getInstance()->getConnection();
    $model = new ExportModel();
    $ts = time();

    // 1. Setup Data
    $db->exec("INSERT INTO customers (name, tax_number) VALUES ('Test Buyer $ts', 'TAX123')");
    $custId = $db->lastInsertId();

    $db->exec("INSERT INTO items (code, name, unit, gst_rate, default_sale_price) VALUES ('EITEM-$ts', 'Export Item', 'PCS', 18.00, 100.00)");
    $itemId = $db->lastInsertId();

    // 2. Create Invoice Data
    $header = [
        'invoice_no' => "EXP-TEST-$ts",
        'invoice_date' => date('Y-m-d'),
        'customer_id' => $custId,
        'channel' => 'EXPORT',
        'supply_type' => 'EXPORT_WP', // With Payment (Should charge IGST)
        'total_goods_value' => 1000,
        'freight_amount' => 200,
        'insurance_amount' => 0,
        'other_charges' => 200,
        'total_invoice_value' => 1380 // 1000 + 180 Tax + 200 Freight
    ];

    $lines = [
        [
            'item_id' => $itemId,
            'description' => 'Export Item Desc',
            'quantity' => 10,
            'unit_price' => 100, // Total 1000
            'igst_rate' => 18,
            'igst_amount' => 180,
            'packages' => 5,
            'net_weight' => 50,
            'gross_weight' => 55
        ]
    ];

    // 3. Execute Create
    $invoiceId = $model->createInvoice($header, $lines);
    assert_true($invoiceId > 0, "Invoice Created ID: $invoiceId");

    // 4. Verify Fetch
    $fetched = $model->getInvoiceById($invoiceId);
    assert_true($fetched['invoice_no'] === "EXP-TEST-$ts", "Invoice No Verified");
    assert_true(count($fetched['lines']) === 1, "Lines Verified");
    assert_true($fetched['lines'][0]['net_weight'] == 50, "Line Weight Verified");

    // 5. Verify Stock Movement
    $stmtStock = $db->prepare("SELECT * FROM stock_movements WHERE reference_id = ? AND reference_type = 'INVOICE' AND movement_type = 'OUT'");
    $stmtStock->execute([$invoiceId]);
    $stock = $stmtStock->fetch();
    assert_true($stock !== false, "Stock Movement 'OUT' Verified");
    assert_true($stock['quantity'] == 10, "Stock Quantity Correct");

    echo "\n" . GREEN . "EXPORT MODULE TESTS PASSED" . RESET . "\n";

} catch (Exception $e) {
    echo RED . "ERROR: " . $e->getMessage() . RESET . "\n";
}
