<?php
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/QuotationModel.php';
require_once __DIR__ . '/../src/ItemModel.php';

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
    echo "Starting Quotation Module Verification...\n";
    $db = Database::getInstance()->getConnection();
    $qModel = new QuotationModel();
    $iModel = new ItemModel();
    $ts = time();

    // 1. Create Item
    $db->exec("INSERT INTO items (code, name, unit, default_purchase_price) VALUES ('QITEM-$ts', 'Quote Item', 'PCS', 50)");
    $itemId = $db->lastInsertId();

    // 2. Add Stock Movements (Simulate Purchase)
    // Buy 10 @ 100
    $db->prepare("INSERT INTO stock_movements (item_id, movement_date, movement_type, quantity, unit_price) VALUES (?, CURDATE(), 'IN', 10, 100)")->execute([$itemId]);
    // Buy 10 @ 200
    $db->prepare("INSERT INTO stock_movements (item_id, movement_date, movement_type, quantity, unit_price) VALUES (?, CURDATE(), 'IN', 10, 200)")->execute([$itemId]);

    // 3. Verify Avg Cost (Should be 150)
    $avgCost = $iModel->getAverageCost($itemId);
    assert_true($avgCost == 150, "Average Cost Calculation (Expected 150, Got $avgCost)");

    // 4. Create Quotation
    // Cost 150, Margin 20% => Price 180
    $header = [
        'quote_no' => "QT-TEST-$ts",
        'quote_date' => date('Y-m-d'),
        'customer_id' => 1, // Assumes cust 1 exists from previous tests or setup
        'total_quote_value' => 1800
    ];

    $lines = [
        [
            'item_id' => $itemId,
            'description' => 'Test Desc',
            'quantity' => 10,
            'unit_price' => 180,
            'amount' => 1800,
            'cost_price' => 150,
            'margin_percent' => 20
        ]
    ];

    $qId = $qModel->createQuotation($header, $lines);
    assert_true($qId > 0, "Quotation Created ID: $qId");

    // 5. Verify Data
    $saved = $qModel->getQuotationById($qId);
    assert_true($saved['lines'][0]['margin_percent'] == 20, "Margin Percent Verified");
    assert_true($saved['lines'][0]['cost_price'] == 150, "Snapshot Cost Verified");

    echo "\n" . GREEN . "QUOTATION TESTS PASSED" . RESET . "\n";

} catch (Exception $e) {
    echo RED . "ERROR: " . $e->getMessage() . RESET . "\n";
}
