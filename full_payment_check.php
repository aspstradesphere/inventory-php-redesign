<?php
require_once __DIR__ . '/src/Database.php';

try {
    $db = Database::getInstance()->getConnection();

    echo "=== Checking All Tables ===\n\n";

    // Check all invoices
    echo "All Invoices:\n";
    $result = $db->query("SELECT id, invoice_no, total_invoice_value, total_paid, balance_due, payment_status FROM export_invoices");
    while ($row = $result->fetch()) {
        echo "  ID: {$row['id']}, No: {$row['invoice_no']}, Total: {$row['total_invoice_value']}, Paid: {$row['total_paid']}, Balance: {$row['balance_due']}, Status: {$row['payment_status']}\n";
    }

    echo "\nAll Payments:\n";
    $result = $db->query("SELECT * FROM payments");
    $payments = $result->fetchAll();
    if (empty($payments)) {
        echo "  NO PAYMENTS IN DATABASE!\n";
    } else {
        foreach ($payments as $p) {
            echo "  ID: {$p['id']}, Invoice: {$p['invoice_id']}, Amount: {$p['amount']}, Date: {$p['payment_date']}, Method: {$p['payment_method']}\n";
        }
    }

    echo "\n=== Testing Payment Creation ===\n";

    // Try to create a test payment
    $testInvoiceId = $db->query("SELECT id FROM export_invoices LIMIT 1")->fetchColumn();

    if ($testInvoiceId) {
        echo "Creating test payment for invoice ID: $testInvoiceId\n";

        $sql = "INSERT INTO payments (invoice_id, payment_date, amount, payment_method, reference_number, notes) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($sql);
        $result = $stmt->execute([$testInvoiceId, date('Y-m-d'), 1000.00, 'cash', 'TEST-001', 'Test payment']);

        if ($result) {
            echo "✅ Test payment created successfully!\n";
            echo "Payment ID: " . $db->lastInsertId() . "\n";
        } else {
            echo "❌ Failed to create test payment\n";
            print_r($stmt->errorInfo());
        }
    }

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    print_r($e);
}
