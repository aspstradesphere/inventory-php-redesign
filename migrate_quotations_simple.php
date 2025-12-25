<?php
require_once __DIR__ . '/src/Database.php';

$db = Database::getInstance()->getConnection();

echo "Running quotations table migration...\n";

try {
    // Try to add columns, ignore errors if they already exist
    try {
        $db->exec("ALTER TABLE quotations ADD COLUMN exchange_rate DECIMAL(18, 6) DEFAULT 1 AFTER currency_code");
        echo "✓ Added exchange_rate column\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') !== false) {
            echo "- exchange_rate already exists\n";
        } else {
            throw $e;
        }
    }

    try {
        $db->exec("ALTER TABLE quotations ADD COLUMN final_destination VARCHAR(100) AFTER port_of_discharge");
        echo "✓ Added final_destination column\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') !== false) {
            echo "- final_destination already exists\n";
        } else {
            throw $e;
        }
    }

    try {
        $db->exec("ALTER TABLE quotations ADD COLUMN remarks VARCHAR(255) AFTER total_quote_value");
        echo "✓ Added remarks column\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') !== false) {
            echo "- remarks already exists\n";
        } else {
            throw $e;
        }
    }

    echo "\nMigration completed!\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
