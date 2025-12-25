<?php
require_once __DIR__ . '/src/Database.php';

try {
    $db = Database::getInstance()->getConnection();
    echo "Connection Successful!";

    // Check if tables exist
    $stmt = $db->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "\nTables found: " . implode(", ", $tables);

    if (empty($tables)) {
        echo "\nWARNING: Database exists but has no tables. You need to run the setup SQL.";
    }
} catch (Exception $e) {
    echo "Connection Failed: " . $e->getMessage();
}
