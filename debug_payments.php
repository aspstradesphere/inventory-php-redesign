<?php
require_once __DIR__ . '/src/Database.php';

try {
    $db = Database::getInstance()->getConnection();

    echo "Debugging payment tracking issue...\n\n";

    // Check invoice EXP-0002
    echo "=== Invoice EXP-0002 Details ===\n";
    $stmt = $db->query("SELECT * FROM export_invoices WHERE invoice_no = 'EXP-0002'");
    $invoice = $stmt->fetch();

    if ($invoice) {
        echo "ID: {$invoice['id']}\n";
        echo "Invoice No: {$invoice['invoice_no']}\n";
        echo "Total Invoice Value: {$invoice['total_invoice_value']}\n";
        echo "Total Paid: {$invoice['total_paid']}\n";
        echo "Balance Due: {$invoice['balance_due']}\n";
        echo "Payment Status: {$invoice['payment_status']}\n\n";

        // Check payments for this invoice
        echo "=== Payments for this invoice ===\n";
        $stmt = $db->prepare("SELECT * FROM payments WHERE invoice_id = ?");
        $stmt->execute([$invoice['id']]);
        $payments = $stmt->fetchAll();

        if (empty($payments)) {
            echo "No payments found!\n";
        } else {
            foreach ($payments as $payment) {
                echo "Payment ID: {$payment['id']}\n";
                echo "  Amount: ₹{$payment['amount']}\n";
                echo "  Date: {$payment['payment_date']}\n";
                echo "  Method: {$payment['payment_method']}\n";
                echo "  Reference: {$payment['reference_number']}\n\n";
            }

            // Calculate total
            $total = array_sum(array_column($payments, 'amount'));
            echo "Total Payments: ₹$total\n\n";

            // Now update the status
            echo "Updating payment status...\n";
            require_once __DIR__ . '/src/PaymentModel.php';
            $paymentModel = new PaymentModel();
            $paymentModel->updateInvoicePaymentStatus($invoice['id']);

            // Check again
            $stmt = $db->query("SELECT * FROM export_invoices WHERE invoice_no = 'EXP-0002'");
            $updated = $stmt->fetch();
            echo "After update:\n";
            echo "  Total Paid: {$updated['total_paid']}\n";
            echo "  Balance Due: {$updated['balance_due']}\n";
            echo "  Status: {$updated['payment_status']}\n";
        }
    } else {
        echo "Invoice EXP-0002 not found!\n";
    }

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
