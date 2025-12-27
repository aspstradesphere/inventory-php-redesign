<?php
require 'src/Database.php';
$db = Database::getInstance()->getConnection();
$stmt = $db->query("DESCRIBE stock_movements");
while ($row = $stmt->fetch()) {
    echo $row['Field'] . "\n";
}
