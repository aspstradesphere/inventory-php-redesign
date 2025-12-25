<?php
require_once 'src/Database.php';

try {
    $db = Database::getInstance()->getConnection();
    $sql = file_get_contents('sql/setup.sql');

    // Split by semicolon to execute one by one (PDO exec sometimes handles multi-query differently depending on driver)
    // But basic exec() usually handles multiple if supported. Let's try direct exec first.
    $db->exec($sql);

    echo "Database setup updated successfully.\n";
} catch (Exception $e) {
    echo "Error updating database: " . $e->getMessage() . "\n";
    exit(1);
}
