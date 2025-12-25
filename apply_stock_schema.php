<?php
/**
 * Apply Stock Reservations Schema
 * Run this script to create the stock_reservations table
 */

require_once __DIR__ . '/src/Database.php';

try {
    $db = Database::getInstance()->getConnection();

    echo "Applying stock reservations schema...\n";

    // Read and execute the SQL file
    $sql = file_get_contents(__DIR__ . '/sql/stock_reservations.sql');

    $db->exec($sql);

    echo "✓ Stock reservations table created successfully!\n";
    echo "\nNext steps:\n";
    echo "1. Run migrate_reservations.php to create reservations for existing quotations\n";
    echo "2. Test the quotation module with stock availability checks\n";

} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
