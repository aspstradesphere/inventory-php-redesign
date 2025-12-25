<?php
require_once __DIR__ . '/src/Database.php';

$db = Database::getInstance()->getConnection();

$sql = "CREATE TABLE IF NOT EXISTS company_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(255) NOT NULL DEFAULT 'APSS TradeSphere LLP',
    llpin VARCHAR(50) DEFAULT 'ACR-3640',
    address TEXT,
    gstin VARCHAR(50),
    email VARCHAR(150),
    phone VARCHAR(50),
    seal_image_path VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

try {
    $db->exec($sql);
    echo "✓ Company settings table created successfully\n";

    // Insert default data
    $insertSql = "INSERT INTO company_settings (company_name, llpin, address, email) 
                  VALUES (?, ?, ?, ?)
                  ON DUPLICATE KEY UPDATE id=id";

    $stmt = $db->prepare($insertSql);
    $stmt->execute([
        'APSS TradeSphere LLP',
        'ACR-3640',
        'Registered Office: Karta, Muzaffarpur, Bihar',
        'sales@apsstradesphere.com'
    ]);

    echo "✓ Default company settings inserted\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
