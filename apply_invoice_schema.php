<?php
require_once __DIR__ . '/src/Database.php';

echo "Applying Invoice Enhancements Schema...\n\n";

$db = Database::getInstance()->getConnection();

try {
    // Read and execute SQL file
    $sql = file_get_contents(__DIR__ . '/sql/invoice_enhancements.sql');

    // Split by semicolon and execute each statement
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    foreach ($statements as $statement) {
        if (empty($statement))
            continue;

        echo "Executing: " . substr($statement, 0, 50) . "...\n";
        $db->exec($statement);
        echo "✓ Success\n\n";
    }

    echo "✅ All schema changes applied successfully!\n";

} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
