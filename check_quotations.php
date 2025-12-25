<?php
require_once __DIR__ . '/src/Database.php';

$db = Database::getInstance()->getConnection();

// Check quotations table
echo "=== QUOTATIONS ===\n";
$stmt = $db->query('SELECT id, quote_no, quote_date, customer_id, status, created_at FROM quotations ORDER BY id DESC LIMIT 5');
while ($row = $stmt->fetch()) {
    echo "ID: {$row['id']}, Quote#: {$row['quote_no']}, Date: {$row['quote_date']}, Customer: {$row['customer_id']}, Status: {$row['status']}, Created: {$row['created_at']}\n";
}

echo "\n=== QUOTATION LINES ===\n";
$stmt = $db->query('SELECT id, header_id, item_id, quantity, margin_percent, cost_per_unit, price_per_unit FROM quotation_lines ORDER BY id DESC LIMIT 5');
while ($row = $stmt->fetch()) {
    echo "ID: {$row['id']}, Header: {$row['header_id']}, Item: {$row['item_id']}, Qty: {$row['quantity']}, Margin: {$row['margin_percent']}%, Cost: {$row['cost_per_unit']}, Price: {$row['price_per_unit']}\n";
}
