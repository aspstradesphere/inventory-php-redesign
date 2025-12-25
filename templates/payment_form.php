<?php
require_once __DIR__ . '/../src/PaymentModel.php';
require_once __DIR__ . '/../src/ExportInvoiceModel.php';

$paymentModel = new PaymentModel();
$invoiceModel = new ExportInvoiceModel();

// Get invoice_id from URL
$invoiceId = $_GET['invoice_id'] ?? null;
$invoice = null;

if ($invoiceId) {
    $invoice = $invoiceModel->getInvoiceById($invoiceId);
    if (!$invoice) {
        echo "<div class='alert alert-danger'>Invoice not found!</div>";
        exit;
    }
}

// Handle payment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $data = [
            'invoice_id' => $_POST['invoice_id'],
            'payment_date' => $_POST['payment_date'],
            'amount' => $_POST['amount'],
            'payment_method' => $_POST['payment_method'],
            'reference_number' => $_POST['reference_number'] ?? null,
            'notes' => $_POST['notes'] ?? null,
            'created_by' => 'admin' // TODO: Use actual logged-in user
        ];

        if ($paymentModel->createPayment($data)) {
            echo "<div class='alert alert-success'>Payment recorded successfully!</div>";
            echo "<script>setTimeout(() => window.location.href='index.php?page=export_invoices', 1500);</script>";
        }
    } catch (Exception $e) {
        echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
    }
}

// Get existing payments for this invoice
$existingPayments = $invoiceId ? $paymentModel->getPaymentsByInvoice($invoiceId) : [];
?>

<div class="row">
    <div class="col-md-8 offset-md-2">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0"><i class="bi bi-cash-coin"></i> Record Payment</h4>
            <a href="index.php?page=export_invoices" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Invoices
            </a>
        </div>

        <?php if ($invoice): ?>
            <!-- Invoice Summary Card -->
            <div class="card mb-4 border-primary">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Invoice Details</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Invoice No:</strong> <?= e($invoice['invoice_no']) ?></p>
                            <p><strong>Customer:</strong> <?= e($invoice['customer_name'] ?? 'N/A') ?></p>
                            <p><strong>Invoice Date:</strong> <?= date('d-M-Y', strtotime($invoice['invoice_date'])) ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Total Amount:</strong> <span class="text-primary fs-5">₹<?= number_format($invoice['total_invoice_value'], 2) ?></span></p>
                            <p><strong>Paid:</strong> <span class="text-success">₹<?= number_format($invoice['total_paid'] ?? 0, 2) ?></span></p>
                            <p><strong>Balance Due:</strong> <span class="text-danger fs-5">₹<?= number_format($invoice['balance_due'] ?? $invoice['total_invoice_value'], 2) ?></span></p>
                        </div>
                    </div>
                    
                    <?php
                    $statusBadge = 'secondary';
                    $statusText = 'Unpaid';
                    if (($invoice['payment_status'] ?? 'unpaid') === 'paid') {
                        $statusBadge = 'success';
                        $statusText = 'Paid';
                    } elseif (($invoice['payment_status'] ?? 'unpaid') === 'partial') {
                        $statusBadge = 'warning';
                        $statusText = 'Partially Paid';
                    }
                    ?>
                    <span class="badge bg-<?= $statusBadge ?> fs-6"><?= $statusText ?></span>
                </div>
            </div>

            <!-- Payment Form -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Add New Payment</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="invoice_id" value="<?= $invoice['id'] ?>">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Payment Date <span class="text-danger">*</span></label>
                                <input type="date" name="payment_date" class="form-control" 
                                       value="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Amount <span class="text-danger">*</span></label>
                                <input type="number" name="amount" class="form-control" 
                                       step="0.01" min="0.01" 
                                       max="<?= $invoice['balance_due'] ?? $invoice['total_invoice_value'] ?>"
                                       value="<?= $invoice['balance_due'] ?? $invoice['total_invoice_value'] ?>"
                                       required>
                                <small class="text-muted">Maximum: ₹<?= number_format($invoice['balance_due'] ?? $invoice['total_invoice_value'], 2) ?></small>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Payment Method <span class="text-danger">*</span></label>
                                <select name="payment_method" class="form-select" required>
                                    <option value="cash">Cash</option>
                                    <option value="bank_transfer" selected>Bank Transfer</option>
                                    <option value="cheque">Cheque</option>
                                    <option value="card">Card</option>
                                    <option value="upi">UPI</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Reference Number</label>
                                <input type="text" name="reference_number" class="form-control" 
                                       placeholder="Transaction ID, Cheque No, etc.">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="3" 
                                      placeholder="Any additional notes about this payment"></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check-circle"></i> Record Payment
                        </button>
                    </form>
                </div>
            </div>

            <!-- Payment History -->
            <?php if (!empty($existingPayments)): ?>
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">Payment History</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>Amount</th>
                                        <th>Method</th>
                                        <th>Reference</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($existingPayments as $payment): ?>
                                        <tr>
                                            <td><?= date('d-M-Y', strtotime($payment['payment_date'])) ?></td>
                                            <td class="text-success fw-bold">₹<?= number_format($payment['amount'], 2) ?></td>
                                            <td>
                                                <span class="badge bg-secondary"><?= ucfirst(str_replace('_', ' ', $payment['payment_method'])) ?></span>
                                            </td>
                                            <td><?= e($payment['reference_number']) ?></td>
                                            <td><?= e($payment['notes']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle"></i> Please select an invoice to record payment.
                <a href="index.php?page=export_invoices" class="alert-link">Go to Invoices</a>
            </div>
        <?php endif; ?>
    </div>
</div>
