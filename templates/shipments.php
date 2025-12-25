<?php
require_once __DIR__ . '/../src/ShippingModel.php';

$model = new ShippingModel();
$shipments = $model->getAllShipments();
$stats = $model->getShipmentStats();

// Filter by status if provided
$filterStatus = $_GET['status'] ?? 'all';
if ($filterStatus !== 'all') {
    $shipments = array_filter($shipments, function ($s) use ($filterStatus) {
        return strtolower($s['status']) === strtolower($filterStatus);
    });
}
?>

<div class="row">
    <div class="col-md-12">
        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-2">
                <div class="card text-center">
                    <div class="card-body">
                        <h3 class="mb-0"><?= $stats['total'] ?></h3>
                        <small class="text-muted">Total</small>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card text-center border-warning">
                    <div class="card-body">
                        <h3 class="mb-0 text-warning"><?= $stats['preparing'] ?></h3>
                        <small class="text-muted">Preparing</small>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card text-center border-primary">
                    <div class="card-body">
                        <h3 class="mb-0 text-primary"><?= $stats['shipped'] ?></h3>
                        <small class="text-muted">Shipped</small>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card text-center border-info">
                    <div class="card-body">
                        <h3 class="mb-0 text-info"><?= $stats['in_transit'] ?></h3>
                        <small class="text-muted">In Transit</small>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card text-center border-success">
                    <div class="card-body">
                        <h3 class="mb-0 text-success"><?= $stats['delivered'] ?></h3>
                        <small class="text-muted">Delivered</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Shipments Table -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Shipments</h5>
                <div class="d-flex gap-2">
                    <!-- Status Filter -->
                    <select class="form-select form-select-sm" style="width: 150px;"
                        onchange="window.location.href='index.php?page=shipments&status=' + this.value">
                        <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>>All Status</option>
                        <option value="preparing" <?= $filterStatus === 'preparing' ? 'selected' : '' ?>>Preparing</option>
                        <option value="shipped" <?= $filterStatus === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                        <option value="in_transit" <?= $filterStatus === 'in_transit' ? 'selected' : '' ?>>In Transit
                        </option>
                        <option value="delivered" <?= $filterStatus === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                    </select>

                    <!-- Search -->
                    <div class="input-group input-group-sm" style="width: 250px;">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" id="searchInput" class="form-control"
                            placeholder="Search invoice or customer...">
                    </div>

                    <!-- Create Shipment Button -->
                    <div class="dropdown">
                        <button class="btn btn-sm btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-plus-lg"></i> New Shipment
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" style="max-height: 300px; overflow-y: auto;">
                            <?php
                            $invoicesWithoutShipments = $model->getInvoicesWithoutShipments();
                            if (empty($invoicesWithoutShipments)):
                                ?>
                                <li><span class="dropdown-item text-muted">No invoices available</span></li>
                            <?php else: ?>
                                <?php foreach ($invoicesWithoutShipments as $inv): ?>
                                    <li>
                                        <a class="dropdown-item"
                                            href="index.php?page=shipment_form&invoice_id=<?= $inv['id'] ?>">
                                            <strong><?= e($inv['invoice_no']) ?></strong><br>
                                            <small class="text-muted"><?= e($inv['customer_name']) ?> -
                                                <?= date('d-M-Y', strtotime($inv['invoice_date'])) ?></small>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle" id="shipmentsTable">
                        <thead class="table-light">
                            <tr>
                                <th>Invoice #</th>
                                <th>Customer</th>
                                <th>Shipment Date</th>
                                <th>Carrier</th>
                                <th>Tracking #</th>
                                <th>Est. Delivery</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($shipments)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">No shipments found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($shipments as $ship): ?>
                                    <tr>
                                        <td class="fw-bold">
                                            <a href="index.php?page=export_invoice_form&id=<?= $ship['invoice_id'] ?>"
                                                class="text-decoration-none">
                                                <?= e($ship['invoice_no']) ?>
                                            </a>
                                        </td>
                                        <td><?= e($ship['customer_name']) ?></td>
                                        <td><?= date('d-M-Y', strtotime($ship['shipment_date'])) ?></td>
                                        <td><?= e($ship['carrier_name']) ?></td>
                                        <td>
                                            <?php if ($ship['tracking_number']): ?>
                                                <code><?= e($ship['tracking_number']) ?></code>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($ship['estimated_delivery_date']): ?>
                                                <?= date('d-M-Y', strtotime($ship['estimated_delivery_date'])) ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php
                                            $statusColors = [
                                                'PREPARING' => 'warning',
                                                'SHIPPED' => 'primary',
                                                'IN_TRANSIT' => 'info',
                                                'DELIVERED' => 'success',
                                                'CANCELLED' => 'secondary'
                                            ];
                                            $color = $statusColors[$ship['status']] ?? 'secondary';
                                            ?>
                                            <span class="badge bg-<?= $color ?>"><?= e($ship['status']) ?></span>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <!-- View/Edit -->
                                                <a href="index.php?page=shipment_form&id=<?= $ship['id'] ?>"
                                                    class="btn btn-sm btn-outline-primary" title="View/Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>

                                                <!-- Close Deal (only if not already closed) -->
                                                <?php if ($ship['status'] !== 'CANCELLED'): ?>
                                                    <button onclick="closeDeal(<?= $ship['id'] ?>, '<?= e($ship['invoice_no']) ?>')"
                                                        class="btn btn-sm btn-outline-success" title="Close Deal">
                                                        <i class="bi bi-check-circle"></i>
                                                    </button>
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
                    // Search functionality
                    document.getElementById('searchInput').addEventListener('keyup', function () {
                        const searchText = this.value.toLowerCase();
                        const rows = document.querySelectorAll('#shipmentsTable tbody tr');

                        rows.forEach(row => {
                            const text = row.textContent.toLowerCase();
                            if (text.includes(searchText)) {
                                row.style.display = '';
                            } else {
                                row.style.display = 'none';
                            }
                        });
                    });

                    // Close deal function
                    function closeDeal(shipmentId, invoiceNo) {
                        if (confirm(`Close deal for invoice ${invoiceNo}?\n\nThis will mark the invoice as CLOSED and the shipment as DELIVERED.`)) {
                            window.location.href = `close_deal.php?id=${shipmentId}`;
                        }
                    }
                </script>
            </div>
        </div>
    </div>
</div>