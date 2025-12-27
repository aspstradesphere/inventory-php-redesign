<?php
require_once __DIR__ . '/src/Database.php';

try {
    $db = Database::getInstance()->getConnection();

    echo "--- Triggers ---\n";
    $stmt = $db->query("SELECT TRIGGER_NAME, EVENT_OBJECT_TABLE, ACTION_STATEMENT FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = 'inventory_app'");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        echo "Trigger: {$row['TRIGGER_NAME']} on {$row['EVENT_OBJECT_TABLE']}\n";
    }

    echo "\n--- Tables with address_line1 ---\n";
    $stmt = $db->query("SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE COLUMN_NAME = 'address_line1' AND TABLE_SCHEMA = 'inventory_app'");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        echo "Table: {$row['TABLE_NAME']}\n";
    }

    echo "\n--- Purchase Headers Schema ---\n";
    $stmt = $db->query("DESCRIBE purchase_headers");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        echo "{$row['Field']} | {$row['Type']} | {$row['Null']} | {$row['Default']} | {$col['Extra']}\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
