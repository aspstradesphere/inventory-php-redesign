<?php

require_once __DIR__ . '/../src/Database.php';

$db = Database::getInstance()->getConnection();

// Get suppliers table schema
$result = $db->query("PRAGMA table_info(suppliers)");
$columns = $result->fetchAll(PDO::FETCH_ASSOC);

echo "Suppliers table columns:\n";
foreach ($columns as $col) {
    echo "  - {$col['name']} ({$col['type']})\n";
}
