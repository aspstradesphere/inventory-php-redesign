<?php
require_once __DIR__ . '/src/Database.php';

try {
    $db = Database::getInstance()->getConnection();

    echo "Fixing payments table - renaming customer_id to invoice_id...\n\n";

    // First, drop the foreign key constraint on customer_id
    echo "Step 1: Dropping foreign key constraint...\n";
    $result = $db->query("
        SELECT CONSTRAINT_NAME 
        FROM information_schema.KEY_COLUMN_USAGE 
        WHERE TABLE_SCHEMA = 'inventory_app' 
        AND TABLE_NAME = 'payments' 
        AND COLUMN_NAME = 'customer_id'
    ");

    $constraints = $result->fetchAll(PDO::FETCH_COLUMN);
    foreach ($constraints as $constraint) {
        if ($constraint !== 'PRIMARY') {
            echo "  Dropping constraint: $constraint\n";
            $db->exec("ALTER TABLE payments DROP FOREIGN KEY `$constraint`");
        }
    }

    // Rename the column
    echo "\nStep 2: Renaming customer_id to invoice_id...\n";
    $db->exec("ALTER TABLE payments CHANGE COLUMN customer_id invoice_id INT NOT NULL");
    echo "  ✓ Column renamed\n";

    // Add the correct foreign key
    echo "\nStep 3: Adding foreign key to export_invoices...\n";
    $db->exec("ALTER TABLE payments ADD FOREIGN KEY (invoice_id) REFERENCES export_invoices(id) ON DELETE CASCADE");
    echo "  ✓ Foreign key added\n";

    // Verify the structure
    echo "\nVerifying table structure:\n";
    $result = $db->query("DESCRIBE payments");
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo "  ✓ {$row['Field']} ({$row['Type']})\n";
    }

    echo "\n✅ Payments table fixed successfully!\n";
    echo "\nYou can now test the payment tracking feature.\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "\nFull error details:\n";
    print_r($e);
    exit(1);
}
