<?php
require_once __DIR__ . '/../src/ExportModel.php';

$model = new ExportModel();
$invoices = $model->getAllInvoices();
?>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Invoices</h5>
                <div class="d-flex gap-2">
                    <div class="input-group input-group-sm" style="width: 250px;">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" id="invSearchInput" class="form-control"
                            placeholder="Search Invoice or Customer...">
                    </div>
                    <a href="index.php?page=export_invoice_form" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-lg"></i> New Invoice
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle" id="invTable">
                        <thead class="table-light">
                            <tr>
                                <th>Invoice #</th>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Channel</th>
                                <th>Total Amount</th>
                                <th>Payment Status</th>
                                <th>Supply Type</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($invoices)): ?>
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">No Invoices found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($invoices as $inv): ?>
                                    <tr>
                                        <td class="fw-bold">
                                            <a href="index.php?page=export_invoice_form&id=<?= $inv['id'] ?>"
                                                class="text-decoration-none">
                                                <?= e($inv['invoice_no']) ?>
                                            </a>
                                        </td>
                                        <td><?= date('d-M-Y', strtotime($inv['invoice_date'])) ?></td>
                                        <td><?= e($inv['customer_name'] ?? 'Unknown') ?></td>
                                        <td><?= e($inv['channel']) ?></td>
                                        <td>
                                            <?= formatCurrency($inv['total_invoice_value'], $inv['currency_code']) ?>
                                        </td>
                                        <td>
                                            <?php
                                            $paymentStatus = $inv['payment_status'] ?? 'unpaid';
                                            $badgeClass = 'secondary';
                                            $statusText = 'Unpaid';
                                            if ($paymentStatus === 'paid') {
                                                $badgeClass = 'success';
                                                $statusText = 'Paid';
                                            } elseif ($paymentStatus === 'partial') {
                                                $badgeClass = 'warning';
                                                $statusText = 'Partial';
                                            }
                                            ?>
                                            <span class="badge bg-<?= $badgeClass ?>"><?= $statusText ?></span>
                                            <?php if ($paymentStatus !== 'paid'): ?>
                                                <br><small
                                                    class="text-muted">₹<?= number_format($inv['balance_due'] ?? $inv['total_invoice_value'], 2) ?>
                                                    due</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-info text-dark"><?= e($inv['supply_type']) ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $inv['status'] === 'OPEN' ? 'success' : 'secondary' ?>">
                                                <?= e($inv['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <!-- View/Edit -->
                                                <a href="index.php?page=export_invoice_form&id=<?= $inv['id'] ?>"
                                                    class="btn btn-sm btn-outline-primary" title="View/Edit">
                                                    <i class="bi bi-eye"></i>
                                                </a>

                                                <!-- Print Invoice -->
                                                <a href="print_invoice.php?id=<?= $inv['id'] ?>" target="_blank"
                                                    class="btn btn-sm btn-outline-secondary" title="Print Invoice">
                                                    <i class="bi bi-printer"></i>
                                                </a>

                                                <!-- Email Invoice (placeholder for now) -->
                                                <button onclick="alert('Email functionality coming soon!')"
                                                    class="btn btn-sm btn-outline-success" title="Send Email">
                                                    <i class="bi bi-envelope"></i>
                                                </button>

                                                <!-- Create Shipment (if no shipment exists) -->
                                                <?php
                                                require_once __DIR__ . '/../src/ShippingModel.php';
                                                $shipModel = new ShippingModel();
                                                $hasShipment = $shipModel->getShipmentByInvoiceId($inv['id']);
                                                if (!$hasShipment && $inv['status'] !== 'CANCELLED'):
                                                    ?>
                                                    <a href="index.php?page=shipment_form&invoice_id=<?= $inv['id'] ?>"
                                                        class="btn btn-sm btn-outline-info" title="Create Shipment">
                                                        <i class="bi bi-truck"></i>
                                                    </a>
                                                <?php endif; ?>

                                                <!-- Record Payment (if not fully paid) -->
                                                <?php
                                                $paymentStatus = $inv['payment_status'] ?? 'unpaid';
                                                if ($paymentStatus !== 'paid'):
                                                    ?>
                                                    <a href="index.php?page=payment_form&invoice_id=<?= $inv['id'] ?>"
                                                        class="btn btn-sm btn-outline-warning" title="Record Payment">
                                                        <i class="bi bi-cash-coin"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <script>
                    document.getElementById('invSearchInput').addEventListener('keyup', function () {
                        const searchText = this.value.toLowerCase();
                        const rows = document.querySelectorAll('#invTable tbody tr');

                        rows.forEach(row => {
                            const text = row.textContent.toLowerCase();
                            if (text.includes(searchText)) {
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