<?php
require 'src/Database.php';
$db = Database::getInstance()->getConnection();

function printTable($db, $table)
{
    echo "--- $table ---\n";
    try {
        $stmt = $db->query("DESCRIBE $table");
        while ($row = $stmt->fetch()) {
            printf("%-20s %-20s\n", $row['Field'], $row['Type']);
        }
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
    echo "\n";
}

printTable($db, 'purchase_headers');
printTable($db, 'purchase_lines');
printTable($db, 'purchase_costs');
printTable($db, 'stock_movements');
