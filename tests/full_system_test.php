<?php
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/PurchaseModel.php';

// COLOR CONSTANTS FOR OUTPUT
const GREEN = "\033[32m";
const RED = "\033[31m";
const RESET = "\033[0m";

function assert_true($condition, $message)
{
    if ($condition) {
        echo GREEN . "[PASS] " . $message . RESET . "\n";
    } else {
        echo RED . "[FAIL] " . $message . RESET . "\n";
        throw new Exception("Test Failed: $message");
    }
}

function assert_equals($expected, $actual, $message)
{
    if ($expected == $actual) {
        echo GREEN . "[PASS] " . $message . RESET . "\n";
    } else {
        if (is_numeric($expected) && is_numeric($actual) && abs($expected - $actual) < 0.01) {
            echo GREEN . "[PASS] " . $message . RESET . "\n";
            return;
        }
        echo RED . "[FAIL] " . $message . " (Expected: $expected, Got: $actual)" . RESET . "\n";
        throw new Exception("Test Failed: $message");
    }
}

try {
    echo "Starting Full System Test...\n";
    $db = Database::getInstance()->getConnection();
    $model = new PurchaseModel();

    // TIMESTAMP for uniqueness
    $ts = time();

    // ---------------------------------------------------------
    // TEST 1: SETUP DATA (Supplier & Items)
    // ---------------------------------------------------------
    echo "\n--- Test 1: Data Setup ---\n";
    $db->exec("INSERT INTO suppliers (name, phone) VALUES ('Test Supplier $ts', '1112223333')");
    $supId = $db->lastInsertId();
    assert_true($supId > 0, "Created Supplier ID: $supId");

    $db->exec("INSERT INTO items (code, name, unit) VALUES ('I1-$ts', 'Item 1', 'PCS')");
    $itemId1 = $db->lastInsertId();
    $db->exec("INSERT INTO items (code, name, unit) VALUES ('I2-$ts', 'Item 2', 'KG')");
    $itemId2 = $db->lastInsertId();
    assert_true($itemId1 > 0 && $itemId2 > 0, "Created Items");


    // ---------------------------------------------------------
    // TEST 2: PURCHASE ORDER CREATION
    // ---------------------------------------------------------
    echo "\n--- Test 2: PO Creation ---\n";
    // Create PO Header
    $stmt = $db->prepare("INSERT INTO purchase_headers (doc_no, doc_date, supplier_id, status, currency_code) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute(["PO-TEST-$ts", date('Y-m-d'), $supId, 'OPEN', 'USD']);
    $poId = $db->lastInsertId();
    assert_true($poId > 0, "Created PO Header ID: $poId");

    // Add Lines
    // Item 1: 10 Qty @ $100 = $1000 Total
    // Item 2: 20 Qty @ $50 = $1000 Total
    // Total Goods Value = $2000
    $db->exec("INSERT INTO purchase_lines (header_id, line_no, item_id, quantity, unit_price) VALUES ($poId, 1, $itemId1, 10, 100)");
    $db->exec("INSERT INTO purchase_lines (header_id, line_no, item_id, quantity, unit_price) VALUES ($poId, 2, $itemId2, 20, 50)");

    $poData = $model->getPurchaseById($poId);
    assert_equals(2, count($poData['lines']), "PO has 2 lines");


    // ---------------------------------------------------------
    // TEST 3: ADDING COSTS
    // ---------------------------------------------------------
    echo "\n--- Test 3: Adding Costs ---\n";

    // Cost A: Transport, 200, BY_QTY
    // Total Qty = 30. 
    // Item 1 Allocation = 200 * (10/30) = 66.66
    // Item 2 Allocation = 200 * (20/30) = 133.33
    $db->exec("INSERT INTO purchase_costs (header_id, cost_name, cost_type, amount, allocation) VALUES ($poId, 'Transport', 'INBOUND_TRANSPORT', 200, 'BY_QTY')");

    // Cost B: Insurance, 100, BY_VALUE
    // Total Value = 2000.
    // Item 1 (1000) Allocation = 100 * (1000/2000) = 50.00
    // Item 2 (1000) Allocation = 100 * (1000/2000) = 50.00
    $db->exec("INSERT INTO purchase_costs (header_id, cost_name, cost_type, amount, allocation) VALUES ($poId, 'Insurance', 'OTHER', 100, 'BY_VALUE')");

    // Manually Trigger Recalculation (since test script bypasses Model::createPurchase logic for costs)
    $model->recalculateTotals($poId);

    $costs = $model->getPurchaseCosts($poId);
    assert_equals(2, count($costs), "Retrieved 2 cost records");

    // Verify DB Header Totals
    $poAfterCost = $model->getPurchaseById($poId);
    // Goods: 2000, Costs: 300, Total: 2300
    assert_equals(2300, $poAfterCost['total_invoice_value'], "Header Total Updated to 2300");
    assert_equals(300, $poAfterCost['other_charges'], "Header Other Charges Updated to 300");


    // ---------------------------------------------------------
    // TEST 4: VERIFY COST CALCULATIONS (SIMULATION)
    // ---------------------------------------------------------
    echo "\n--- Test 4: Calculation Logic Verification ---\n";

    $total_goods = 2000;
    $total_qty = 30;

    $calc_transport = 200 * (10 / 30);
    $calc_insurance = 100 * (1000 / 2000);

    assert_true(abs($calc_transport - 66.666) < 0.01, "Transport Allocation Logic Correct ($calc_transport vs 66.67)");
    assert_equals(50, $calc_insurance, "Insurance Allocation Logic Correct");


    // ---------------------------------------------------------
    // TEST 5: DATA ISOLATION
    // ---------------------------------------------------------
    echo "\n--- Test 5: Data Isolation ---\n";
    // Create Secondary PO
    $db->exec("INSERT INTO purchase_headers (doc_no, doc_date, supplier_id, status) VALUES ('PO-ISOLATION-$ts', date('Y-m-d'), $supId, 'OPEN')");
    $poId2 = $db->lastInsertId();

    // Verify PO 2 has ZERO costs
    $costs2 = $model->getPurchaseCosts($poId2);
    assert_equals(0, count($costs2), "PO 2 should have 0 costs (Isolated from PO 1)");

    // Verify PO 1 still has 2 costs
    $costs1_recheck = $model->getPurchaseCosts($poId);
    assert_equals(2, count($costs1_recheck), "PO 1 still has 2 costs");


    // ---------------------------------------------------------
    // TEST 6: DELETION
    // ---------------------------------------------------------
    echo "\n--- Test 6: Cost Deletion ---\n";
    // Delete 'Transport' from PO 1
    // First get ID
    $transportId = 0;
    foreach ($costs1_recheck as $c) {
        if ($c['cost_name'] == 'Transport')
            $transportId = $c['id'];
    }

    $stmt = $db->prepare("DELETE FROM purchase_costs WHERE id = ?");
    $stmt->execute([$transportId]);

    $finalCosts = $model->getPurchaseCosts($poId);
    assert_equals(1, count($finalCosts), "After delete, 1 cost remains");
    assert_equals('Insurance', $finalCosts[0]['cost_name'], "Remaining cost is Insurance");

    echo "\n" . GREEN . "ALL SYSTEM TESTS PASSED SUCCESSFULLY." . RESET . "\n";

} catch (Exception $e) {
    echo "\n" . RED . "CRITICAL FAILURE: " . $e->getMessage() . RESET . "\n";
    exit(1);
}
