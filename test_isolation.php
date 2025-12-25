<?php
require_once 'src/Database.php';
require_once 'src/PurchaseModel.php';

$db = Database::getInstance()->getConnection();
$model = new PurchaseModel();

// 1. Create a Test Supplier
$curr = time();
$supplier_sql = "INSERT INTO suppliers (name, contact_person, phone) VALUES ('Test Sup $curr', 'Test', '111')";
$db->exec($supplier_sql);
$sup_id = $db->lastInsertId();

// 2. Create Two Items
$db->exec("INSERT INTO items (code, name, unit) VALUES ('I1-$curr', 'Item 1', 'PCS')");
$i1_id = $db->lastInsertId();
$db->exec("INSERT INTO items (code, name, unit) VALUES ('I2-$curr', 'Item 2', 'KG')");
$i2_id = $db->lastInsertId();

// 3. Create PO A
$db->exec("INSERT INTO purchase_headers (doc_no, doc_date, supplier_id, status) VALUES ('PO-A-$curr', '2024-01-01', $sup_id, 'received')");
$poA_id = $db->lastInsertId();
// Add Line to PO A
$db->exec("INSERT INTO purchase_lines (header_id, item_id, quantity, unit_price) VALUES ($poA_id, $i1_id, 10, 100)");
// Add Cost to PO A
$db->exec("INSERT INTO purchase_costs (header_id, cost_name, amount, allocation) VALUES ($poA_id, 'Expensive Freight', 500, 'BY_QTY')");

// 4. Create PO B
$db->exec("INSERT INTO purchase_headers (doc_no, doc_date, supplier_id, status) VALUES ('PO-B-$curr', '2024-01-02', $sup_id, 'received')");
$poB_id = $db->lastInsertId();
// Add Line to PO B
$db->exec("INSERT INTO purchase_lines (header_id, item_id, quantity, unit_price) VALUES ($poB_id, $i2_id, 5, 200)");

// 5. Verify Isolation
$poA_data = $model->getPurchaseById($poA_id);
$poA_costs = $model->getPurchaseCosts($poA_id);

$poB_data = $model->getPurchaseById($poB_id);
$poB_costs = $model->getPurchaseCosts($poB_id);

echo "TEST RESULTS:\n";
echo "PO A (ID $poA_id) Lines: " . count($poA_data['lines']) . " (Expected 1)\n";
echo "PO A (ID $poA_id) Costs: " . count($poA_costs) . " (Expected 1)\n";

echo "PO B (ID $poB_id) Lines: " . count($poB_data['lines']) . " (Expected 1)\n";
echo "PO B (ID $poB_id) Costs: " . count($poB_costs) . " (Expected 0)\n";

// Check Leakage
$leak_lines = false;
foreach ($poA_data['lines'] as $l) {
    if ($l['header_id'] != $poA_id)
        $leak_lines = true;
}
if ($leak_lines)
    echo "FAIL: PO A has lines from other PO!\n";

$leak_costs = false;
foreach ($poB_costs as $c) {
    if ($c['header_id'] != $poB_id)
        $leak_costs = true;
}
if ($leak_costs)
    echo "FAIL: PO B has costs from other PO!\n"; // Should be empty anyway

if (!$leak_lines && !$leak_costs && count($poB_costs) === 0 && count($poA_costs) === 1) {
    echo "SUCCESS: Data is strictly isolated.\n";
} else {
    echo "FAILURE: Isolation broken.\n";
}
