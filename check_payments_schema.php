<?php
require_once __DIR__ . '/src/Database.php';

try {
    $db = Database::getInstance()->getConnection();

    echo "Checking payments table schema...\n\n";

    // Check if table exists
    $result = $db->query("SHOW TABLES LIKE 'payments'");
    if ($result->rowCount() == 0) {
        echo "❌ Payments table does not exist!\n";
        echo "Creating payments table...\n";

        $sql = "CREATE TABLE payments (
            id INT PRIMARY KEY AUTO_INCREMENT,
            invoice_id INT NOT NULL,
            payment_date DATE NOT NULL,
            amount DECIMAL(15,2) NOT NULL,
            payment_method ENUM('cash', 'bank_transfer', 'cheque', 'card', 'upi', 'other') DEFAULT 'cash',
            reference_number VARCHAR(100),
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            created_by VARCHAR(100),
            FOREIGN KEY (invoice_id) REFERENCES export_invoices(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

        $db->exec($sql);
        echo "✅ Payments table created successfully!\n";
    } else {
        echo "✓ Payments table exists\n";

        // Show current structure
        echo "\nCurrent table structure:\n";
        $result = $db->query("DESCRIBE payments");
        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            echo "  - {$row['Field']} ({$row['Type']})\n";
        }

        // Check if invoice_id column exists
        $result = $db->query("SHOW COLUMNS FROM payments LIKE 'invoice_id'");
        if ($result->rowCount() == 0) {
            echo "\n❌ Missing invoice_id column!\n";
            echo "This needs to be fixed manually or table needs to be recreated.\n";
        } else {
            echo "\n✅ invoice_id column exists!\n";
        }
    }

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
