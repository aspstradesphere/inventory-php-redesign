<?php

require_once __DIR__ . '/../src/Database.php';

try {
    $db = Database::getInstance()->getConnection();

    // Get all tables
    $result = $db->query("SHOW TABLES");
    $tables = $result->fetchAll(PDO::FETCH_COLUMN);

    echo "Tables in database:\n";
    foreach ($tables as $table) {
        echo "  - $table\n";
    }

    // Check if suppliers table exists
    if (in_array('suppliers', $tables)) {
        echo "\nSuppliers table schema:\n";
        $result = $db->query("DESCRIBE suppliers");
        $columns = $result->fetchAll(PDO::FETCH_ASSOC);
        foreach ($columns as $col) {
            echo "  - {$col['Field']} ({$col['Type']})\n";
        }
    } else {
        echo "\nWARNING: suppliers table does NOT exist!\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
