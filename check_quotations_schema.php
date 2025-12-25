<?php
require_once __DIR__ . '/src/Database.php';

$db = Database::getInstance()->getConnection();
$stmt = $db->query('DESCRIBE quotations');

echo "Columns in quotations table:\n";
while ($row = $stmt->fetch()) {
    echo "- " . $row['Field'] . "\n";
}
