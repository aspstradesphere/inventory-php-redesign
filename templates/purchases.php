<?php
require_once __DIR__ . '/../src/PurchaseModel.php';

$model = new PurchaseModel();
$purchases = $model->getAllPurchases();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Purchase Orders</h4>
        <p class="text-muted small">Manage incoming stock and suppliers</p>
    </div>
    <a href="index.php?page=purchase_form" class="btn btn-primary"><i class="bi bi-plus"></i> New Purchase</a>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Doc No</th>
                        <th>Supplier</th>
                        <th>Items</th>
                        <th>Status</th>
                        <th>Amount</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($purchases)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No purchase orders found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($purchases as $row): ?>
                            <tr>
                                <td><?= e($row['doc_date']) ?></td>
                                <td class="fw-bold text-primary"><?= e($row['doc_no']) ?></td>
                                <td><?= e($row['supplier_name']) ?></td>
                                <td>
                                    <small class="text-muted"><?= e($row['item_summary'] ?? 'No items') ?></small>
                                    <?php if(!empty($row['total_quantity'])): ?>
                                        <br><span class="badge bg-light text-dark">Qty: <?= number_format($row['total_quantity'], 2) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['status'] == 'OPEN'): ?>
                                        <span class="badge bg-success">Open</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?= e($row['status']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($row['currency_code']) ?>         <?= number_format($row['total_invoice_value'], 2) ?></td>
                                <td>
                                    <a href="index.php?page=purchase_form&id=<?= $row['id'] ?>"
                                        class="btn btn-sm btn-outline-primary">Edit</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>