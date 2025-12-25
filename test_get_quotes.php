<?php
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/QuotationModel.php';

$model = new QuotationModel();
$quotes = $model->getAllQuotations();

echo "Found " . count($quotes) . " quotations\n\n";

if (count($quotes) > 0) {
    echo "First quotation:\n";
    print_r($quotes[0]);
} else {
    echo "No quotations found. Checking database directly...\n\n";
    $db = Database::getInstance()->getConnection();
    $stmt = $db->query('SELECT COUNT(*) as count FROM quotations');
    $result = $stmt->fetch();
    echo "Total quotations in database: " . $result['count'] . "\n";
}
