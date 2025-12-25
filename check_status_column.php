<?php
require_once __DIR__ . '/src/Database.php';

$db = Database::getInstance()->getConnection();
$stmt = $db->query("SHOW COLUMNS FROM quotations WHERE Field = 'status'");

echo "Status column definition:\n";
while ($row = $stmt->fetch()) {
    echo "Type: " . $row['Type'] . "\n";
    echo "Default: " . $row['Default'] . "\n";
}
