<?php
require_once __DIR__ . '/src/Database.php';

$db = Database::getInstance()->getConnection();
$stmt = $db->query('DESCRIBE quotation_lines');

echo "Columns in quotation_lines table:\n";
while ($row = $stmt->fetch()) {
    echo "- " . $row['Field'] . "\n";
}
