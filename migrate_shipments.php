<?php
require_once __DIR__ . '/src/Database.php';

try {
    $db = Database::getInstance()->getConnection();

    echo "Dropping old shipments table...\n";
    $db->exec('DROP TABLE IF EXISTS shipments');
    echo "✓ Old table dropped\n\n";

    echo "Creating new shipments table...\n";
    $sql = file_get_contents(__DIR__ . '/sql/create_shipments.sql');
    $db->exec($sql);
    echo "✓ New shipments table created\n";
    echo "✓ Invoice status enum updated\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
