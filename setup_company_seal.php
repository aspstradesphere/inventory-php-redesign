<?php
require_once __DIR__ . '/src/Database.php';

$db = Database::getInstance()->getConnection();

try {
    // Add seal_image_path column
    $db->exec("ALTER TABLE company_profile ADD COLUMN seal_image_path VARCHAR(255) AFTER email");
    echo "✓ Added seal_image_path column to company_profile\n";

    // Update with the seal path
    $stmt = $db->prepare("UPDATE company_profile SET seal_image_path = ? WHERE id = 1");
    $stmt->execute(['uploads/company/company_seal.png']);
    echo "✓ Updated company_profile with seal image path\n";

    echo "\nNow copy your seal image to: public/uploads/company/company_seal.png\n";

} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Column already exists, just updating the path...\n";
        $stmt = $db->prepare("UPDATE company_profile SET seal_image_path = ? WHERE id = 1");
        $stmt->execute(['uploads/company/company_seal.png']);
        echo "✓ Updated company_profile with seal image path\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
