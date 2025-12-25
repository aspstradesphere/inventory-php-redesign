<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/src/Database.php';

try {
    $db = Database::getInstance()->getConnection();
    echo "Database Driver: " . $db->getAttribute(PDO::ATTR_DRIVER_NAME) . "\n";
    // SQLITE does not support CONNECTION_STATUS in the same way, but let's try
    try {
        echo "Connection Status: " . $db->getAttribute(PDO::ATTR_CONNECTION_STATUS) . "\n";
    } catch (Exception $e) {
        echo "Connection Status: N/A (or not supported)\n";
    }

    // Check tables
    $sql = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
        ? "SELECT name FROM sqlite_master WHERE type='table'"
        : "SHOW TABLES";

    $stmt = $db->query($sql);
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables: " . implode(", ", $tables);

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
