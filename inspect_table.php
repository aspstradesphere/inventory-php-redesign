<?php
require_once __DIR__ . '/src/Database.php';
$db = Database::getInstance()->getConnection();
$stmt = $db->query("DESCRIBE purchase_costs");
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($columns);
