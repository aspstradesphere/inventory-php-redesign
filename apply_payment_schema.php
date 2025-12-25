<?php
require_once __DIR__ . '/src/Database.php';

try {
    $db = Database::getInstance()->getConnection();

    echo "Creating payment tracking schema...\n\n";

    // Create payments table
    $sql1 = "CREATE TABLE IF NOT EXISTS payments (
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

    $db->exec($sql1);
    echo "✓ Payments table created\n";

    // Check if columns already exist before adding
    $checkColumns = $db->query("SHOW COLUMNS FROM export_invoices LIKE 'payment_status'");
    if ($checkColumns->rowCount() == 0) {
        $sql2 = "ALTER TABLE export_invoices 
                 ADD COLUMN payment_status ENUM('unpaid', 'partial', 'paid') DEFAULT 'unpaid',
                 ADD COLUMN total_paid DECIMAL(15,2) DEFAULT 0,
                 ADD COLUMN balance_due DECIMAL(15,2) DEFAULT 0";
        $db->exec($sql2);
        echo "✓ Payment columns added to export_invoices\n";
    } else {
        echo "✓ Payment columns already exist in export_invoices\n";
    }

    // Update balance_due for existing invoices
    $sql3 = "UPDATE export_invoices 
             SET balance_due = total_invoice_value - COALESCE(total_paid, 0)
             WHERE balance_due = 0";
    $db->exec($sql3);
    echo "✓ Balance due updated for existing invoices\n";

    echo "\n✅ Payment tracking schema created successfully!\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
