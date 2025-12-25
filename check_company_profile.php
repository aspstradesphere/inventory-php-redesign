<?php
require_once __DIR__ . '/src/Database.php';

$db = Database::getInstance()->getConnection();
$stmt = $db->query("SELECT * FROM company_profile LIMIT 1");
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

echo "Company Profile Data:\n";
echo "====================\n\n";

if ($profile) {
    foreach ($profile as $key => $value) {
        echo "$key: " . ($value ?? 'NULL') . "\n";
    }
} else {
    echo "No company profile found!\n";
}
