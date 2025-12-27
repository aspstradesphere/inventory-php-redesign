<?php
require_once __DIR__ . '/src/Database.php';

try {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->query("SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE COLUMN_NAME = 'address_line1' AND TABLE_SCHEMA = 'inventory_app'");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tables as $table) {
        echo "--- Table: $table ---\n";
        $stmtDesc = $db->query("DESCRIBE `$table` ");
        foreach ($stmtDesc->fetchAll(PDO::FETCH_ASSOC) as $row) {
            echo "{$row['Field']} | {$row['Type']} | {$row['Null']} | {$row['Default']} | {$row['Extra']}\n";
        }
        echo "\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
