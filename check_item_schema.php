<?php
require_once __DIR__ . '/src/Database.php';

try {
    $db = Database::getInstance()->getConnection();
    echo "--- items Schema ---\n";
    $stmt = $db->query("DESCRIBE items");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        echo "{$row['Field']} | {$row['Type']} | {$row['Null']} | {$row['Default']} | {$row['Extra']}\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
