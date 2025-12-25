<?php
require_once __DIR__ . '/src/Database.php';

try {
    $db = Database::getInstance()->getConnection();

    echo "Checking export_invoices table structure...\n\n";

    $result = $db->query("DESCRIBE export_invoices");
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo "{$row['Field']}: {$row['Type']} {$row['Key']}\n";
    }

    echo "\n\nNow creating payments table with matching data type...\n\n";

    // Get the exact data type of export_invoices.id
    $result = $db->query("SELECT DATA_TYPE, COLUMN_TYPE 
                          FROM information_schema.COLUMNS 
                          WHERE TABLE_SCHEMA = 'inventory_app' 
                          AND TABLE_NAME = 'export_invoices' 
                          AND COLUMN_NAME = 'id'");
    $idType = $result->fetch();
    echo "export_invoices.id type: {$idType['COLUMN_TYPE']}\n\n";

    // Create payments table with matching type
    $sql = "CREATE TABLE IF NOT EXISTS payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        invoice_id {$idType['COLUMN_TYPE']} NOT NULL,
        payment_date DATE NOT NULL,
        amount DECIMAL(15,2) NOT NULL,
        payment_method ENUM('cash', 'bank_transfer', 'cheque', 'card', 'upi', 'other') DEFAULT 'cash',
        reference_number VARCHAR(100),
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        created_by VARCHAR(100),
        INDEX idx_invoice (invoice_id),
        FOREIGN KEY (invoice_id) REFERENCES export_invoices(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $db->exec($sql);
    echo "✅ Payments table created successfully!\n\n";

    // Verify
    echo "Payments table structure:\n";
    $result = $db->query("DESCRIBE payments");
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo "  {$row['Field']}: {$row['Type']}\n";
    }

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
