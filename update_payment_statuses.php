<?php
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/PaymentModel.php';

try {
    $db = Database::getInstance()->getConnection();
    $paymentModel = new PaymentModel();

    echo "Updating payment status for all invoices with payments...\n\n";

    // Get all invoices that have payments
    $result = $db->query("SELECT DISTINCT invoice_id FROM payments");
    $invoiceIds = $result->fetchAll(PDO::FETCH_COLUMN);

    if (empty($invoiceIds)) {
        echo "No payments found in the system.\n";
        exit(0);
    }

    echo "Found " . count($invoiceIds) . " invoice(s) with payments\n\n";

    foreach ($invoiceIds as $invoiceId) {
        echo "Updating invoice ID: $invoiceId\n";
        $paymentModel->updateInvoicePaymentStatus($invoiceId);

        // Show the result
        $stmt = $db->prepare("SELECT invoice_no, total_invoice_value, total_paid, balance_due, payment_status 
                              FROM export_invoices WHERE id = ?");
        $stmt->execute([$invoiceId]);
        $invoice = $stmt->fetch();

        echo "  Invoice: {$invoice['invoice_no']}\n";
        echo "  Total: ₹" . number_format($invoice['total_invoice_value'], 2) . "\n";
        echo "  Paid: ₹" . number_format($invoice['total_paid'], 2) . "\n";
        echo "  Balance: ₹" . number_format($invoice['balance_due'], 2) . "\n";
        echo "  Status: {$invoice['payment_status']}\n\n";
    }

    echo "✅ All payment statuses updated successfully!\n";
    echo "\nYou can now test the payment tracking feature.\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
