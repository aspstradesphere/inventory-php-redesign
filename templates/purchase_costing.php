<?php
// Purchase Costing Template
// This will list Purchase Orders and allow the user to add extra costs (Freight, Customs, etc.)

require_once __DIR__ . '/../src/PurchaseModel.php';

$model = new PurchaseModel();
$purchases = $model->getAllPurchases();

?>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Additional Cost</h5>
                <div class="input-group input-group-sm" style="width: 250px;">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" id="poSearchInput" class="form-control" placeholder="Search PO or Supplier...">
                </div>
            </div>
            <div class="card-body">
                <p class="text-muted small">Select a Purchase Order to allocate additional costs.</p>

                <div class="table-responsive">
                    <table class="table table-hover align-middle" id="poTable">
                        <thead class="table-light">
                            <tr>
                                <th>PO Number</th>
                                <th>Date</th>
                                <th>Supplier</th>
                                <th>Total Amount</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($purchases)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">No Purchase Orders found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($purchases as $po): ?>
                                    <tr>
                                        <td class="fw-bold"><?= e($po['doc_no']) ?></td>
                                        <td><?= e($po['doc_date']) ?></td>
                                        <td>
                                            <?= e($po['supplier_name'] ?? 'Unknown') ?>
                                        </td>
                                        <td><?= formatCurrency($po['total_invoice_value'], $po['currency_code']) ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $po['status'] === 'received' ? 'success' : 'warning' ?>">
                                                <?= ucfirst($po['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="index.php?page=purchase_costing_form&id=<?= $po['id'] ?>"
                                                class="btn btn-sm btn-primary">
                                                <i class="bi bi-calculator"></i> Costing
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <script>
                    document.getElementById('poSearchInput').addEventListener('keyup', function () {
                        const searchText = this.value.toLowerCase();
                        const rows = document.querySelectorAll('#poTable tbody tr');

                        rows.forEach(row => {
                            const poNum = row.cells[0].textContent.toLowerCase();
                            const supplier = row.cells[2].textContent.toLowerCase();

                            if (poNum.includes(searchText) || supplier.includes(searchText)) {
                                row.style.display = '';
                            } else {
                                row.style.display = 'none';
                            }
                        });
                    });
                </script>
            </div>
        </div>
    </div>
</div>