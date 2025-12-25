<?php
require_once __DIR__ . '/src/Database.php';

try {
    $db = Database::getInstance()->getConnection();

    echo "Checking export_invoices table for payment columns...\n\n";

    // Check if payment columns exist
    $result = $db->query("SHOW COLUMNS FROM export_invoices LIKE 'payment_status'");
    if ($result->rowCount() == 0) {
        echo "❌ Payment columns missing! Adding them now...\n\n";

        $db->exec("ALTER TABLE export_invoices 
                   ADD COLUMN payment_status ENUM('unpaid', 'partial', 'paid') DEFAULT 'unpaid',
                   ADD COLUMN total_paid DECIMAL(15,2) DEFAULT 0,
                   ADD COLUMN balance_due DECIMAL(15,2) DEFAULT 0");

        echo "✓ Payment columns added\n\n";

        // Initialize balance_due for existing invoices
        $db->exec("UPDATE export_invoices 
                   SET balance_due = total_invoice_value 
                   WHERE balance_due = 0 OR balance_due IS NULL");

        echo "✓ Initialized balance_due for existing invoices\n";
    } else {
        echo "✓ Payment columns already exist\n";
    }

    // Show current structure
    echo "\nCurrent payment-related columns:\n";
    $result = $db->query("DESCRIBE export_invoices");
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        if (
            strpos($row['Field'], 'payment') !== false ||
            strpos($row['Field'], 'paid') !== false ||
            strpos($row['Field'], 'balance') !== false
        ) {
            echo "  ✓ {$row['Field']}: {$row['Type']}\n";
        }
    }

    echo "\n✅ Export invoices table is ready for payment tracking!\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
