<?php
require_once __DIR__ . '/src/Database.php';

$db = Database::getInstance()->getConnection();

echo "Checking quotation_lines table structure:\n";
echo "==========================================\n\n";

$stmt = $db->query("DESCRIBE quotation_lines");
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($columns as $col) {
    echo $col['Field'] . " - " . $col['Type'] . "\n";
}

echo "\n\nSample data from quotation_lines:\n";
echo "==================================\n\n";

$stmt = $db->query("SELECT * FROM quotation_lines LIMIT 1");
$sample = $stmt->fetch(PDO::FETCH_ASSOC);

if ($sample) {
    print_r(array_keys($sample));
} else {
    echo "No data in table\n";
}
