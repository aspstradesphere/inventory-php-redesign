<?php
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/QuotationModel.php';

$model = new QuotationModel();

echo "Testing getNextQuoteNo() function...\n\n";

// Get next quote number
$nextNo = $model->getNextQuoteNo();
echo "Next Quote Number: $nextNo\n\n";

// Check existing quotations
$db = Database::getInstance()->getConnection();
$stmt = $db->query("SELECT quote_no FROM quotations ORDER BY id DESC LIMIT 5");
$existing = $stmt->fetchAll();

echo "Last 5 quotations in database:\n";
foreach ($existing as $q) {
    echo "- " . $q['quote_no'] . "\n";
}
