<?php
require_once __DIR__ . '/../src/PaymentModel.php';

$paymentModel = new PaymentModel();

// Get outstanding invoices
$outstandingInvoices = $paymentModel->getOutstandingInvoices();
$summary = $paymentModel->getPaymentSummary();
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h4 class="mb-0"><i class="bi bi-exclamation-circle"></i> Outstanding Payments</h4>
    </div>
</div>

<!-- Summary Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card border-danger">
            <div class="card-body">
                <h6 class="text-muted mb-2">Total Outstanding</h6>
                <h3 class="mb-0 text-danger">₹<?= number_format($summary['total_outstanding'], 2) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-warning">
            <div class="card-body">
                <h6 class="text-muted mb-2">Unpaid Invoices</h6>
                <h3 class="mb-0 text-warning"><?= $summary['unpaid_count'] ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-info">
            <div class="card-body">
                <h6 class="text-muted mb-2">Partial Payments</h6>
                <h3 class="mb-0 text-info"><?= $summary['partial_count'] ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-success">
            <div class="card-body">
                <h6 class="text-muted mb-2">Paid Invoices</h6>
                <h3 class="mb-0 text-success"><?= $summary['paid_count'] ?></h3>
            </div>
        </div>
    </div>
</div>

<!-- Outstanding Invoices Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Invoices Pending Payment</h5>
    </div>
    <div class="card-body p-0">
        <?php if (empty($outstandingInvoices)): ?>
            <div class="p-4 text-center text-muted">
                <i class="bi bi-check-circle fs-1"></i>
                <p class="mt-2">All invoices are paid! 🎉</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Invoice No</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Contact</th>
                            <th class="text-end">Total Amount</th>
                            <th class="text-end">Paid</th>
                            <th class="text-end">Balance Due</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($outstandingInvoices as $invoice): ?>
                            <tr>
                                <td class="fw-bold"><?= e($invoice['invoice_no']) ?></td>
                                <td><?= date('d-M-Y', strtotime($invoice['invoice_date'])) ?></td>
                                <td><?= e($invoice['customer_name']) ?></td>
                                <td>
                                    <small><?= e($invoice['customer_email']) ?></small><br>
                                    <small class="text-muted"><?= e($invoice['customer_phone']) ?></small>
                                </td>
                                <td class="text-end">₹<?= number_format($invoice['total_invoice_value'], 2) ?></td>
                                <td class="text-end text-success">₹<?= number_format($invoice['total_paid'] ?? 0, 2) ?></td>
                                <td class="text-end text-danger fw-bold">
                                    ₹<?= number_format($invoice['balance_due'] ?? $invoice['total_invoice_value'], 2) ?></td>
                                <td>
                                    <?php if ($invoice['payment_status'] === 'unpaid'): ?>
                                        <span class="badge bg-danger">Unpaid</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Partial</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="index.php?page=payment_form&invoice_id=<?= $invoice['id'] ?>"
                                        class="btn btn-sm btn-primary">
                                        <i class="bi bi-cash"></i> Record Payment
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>