<?php
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/PaymentModel.php';

try {
    $db = Database::getInstance()->getConnection();
    $paymentModel = new PaymentModel();

    echo "=== Updating All Invoice Payment Statuses ===\n\n";

    // Get all invoices
    $invoices = $db->query("SELECT id, invoice_no, total_invoice_value FROM export_invoices")->fetchAll();

    foreach ($invoices as $invoice) {
        echo "Processing {$invoice['invoice_no']}...\n";

        // Update payment status
        $paymentModel->updateInvoicePaymentStatus($invoice['id']);

        // Show result
        $stmt = $db->prepare("SELECT total_paid, balance_due, payment_status FROM export_invoices WHERE id = ?");
        $stmt->execute([$invoice['id']]);
        $updated = $stmt->fetch();

        echo "  Total: ₹" . number_format($invoice['total_invoice_value'], 2) . "\n";
        echo "  Paid: ₹" . number_format($updated['total_paid'], 2) . "\n";
        echo "  Balance: ₹" . number_format($updated['balance_due'], 2) . "\n";
        echo "  Status: {$updated['payment_status']}\n\n";
    }

    echo "✅ All invoices updated!\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
