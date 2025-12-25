<?php
require_once __DIR__ . '/../src/SalesModel.php';

$model = new SalesModel();
$invoices = $model->getAllInvoices();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Invoices</h4>
        <p class="text-muted small">Manage sales and export documentation</p>
    </div>
    <!-- Placeholder action -->
    <button class="btn btn-primary" disabled><i class="bi bi-plus"></i> New Invoice (Coming Soon)</button>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Invoice No</th>
                        <th>Customer</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($invoices)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No invoices found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($invoices as $row): ?>
                            <tr>
                                <td><?= e($row['invoice_date']) ?></td>
                                <td class="fw-bold text-primary"><?= e($row['invoice_no']) ?></td>
                                <td><?= e($row['customer_name']) ?></td>
                                <td><span class="badge bg-info"><?= e($row['channel']) ?></span></td>
                                <td><?= e($row['currency_code']) ?>         <?= number_format($row['total_invoice_value'], 2) ?></td>
                                <td>
                                    <?php if ($row['status'] == 'OPEN'): ?>
                                        <span class="badge bg-success">Open</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?= e($row['status']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-secondary">View</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>