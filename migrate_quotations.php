<?php
require_once __DIR__ . '/src/Database.php';

$db = Database::getInstance()->getConnection();

echo "Running quotations table migration...\n";
echo str_repeat("=", 80) . "\n";

function columnExists($db, $table, $column)
{
    $stmt = $db->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    return $stmt->rowCount() > 0;
}

try {
    // Add exchange_rate column if not exists
    if (!columnExists($db, 'quotations', 'exchange_rate')) {
        $db->exec("ALTER TABLE quotations ADD COLUMN exchange_rate DECIMAL(18, 6) DEFAULT 1 AFTER currency_code");
        echo "✓ Added exchange_rate column\n";
    } else {
        echo "- exchange_rate column already exists\n";
    }

    // Add final_destination column if not exists
    if (!columnExists($db, 'quotations', 'final_destination')) {
        $db->exec("ALTER TABLE quotations ADD COLUMN final_destination VARCHAR(100) AFTER port_of_discharge");
        echo "✓ Added final_destination column\n";
    } else {
        echo "- final_destination column already exists\n";
    }

    // Add remarks column if not exists  
    if (!columnExists($db, 'quotations', 'remarks')) {
        $db->exec("ALTER TABLE quotations ADD COLUMN remarks VARCHAR(255) AFTER total_quote_value");
        echo "✓ Added remarks column\n";
    } else {
        echo "- remarks column already exists\n";
    }

    echo str_repeat("=", 80) . "\n";
    echo "Migration completed successfully!\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
