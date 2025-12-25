<?php
require_once __DIR__ . '/../src/DashboardModel.php';
$dashboard = new DashboardModel();

$totalItems = $dashboard->getTotalItems();
$totalSales = $dashboard->getTotalSalesValue();
$pendingQuotes = $dashboard->getPendingQuotations();
$activities = $dashboard->getRecentActivity();
?>

<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card h-100">
            <div class="card-body">
                <h6 class="card-subtitle mb-2 text-muted">Total Items</h6>
                <h3 class="card-title fw-bold"><?= number_format($totalItems) ?></h3>
                <p class="card-text text-success small"><i class="bi bi-box"></i> Items in database</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="card h-100">
            <div class="card-body">
                <h6 class="card-subtitle mb-2 text-muted">Total Sales</h6>
                <h3 class="card-title fw-bold">₹<?= number_format($totalSales, 2) ?></h3>
                <p class="card-text text-success small"><i class="bi bi-graph-up"></i> All time revenue</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="card h-100">
            <div class="card-body">
                <h6 class="card-subtitle mb-2 text-muted">Pending Quotations</h6>
                <h3 class="card-title fw-bold"><?= number_format($pendingQuotes) ?></h3>
                <p class="card-text text-warning small">Active quotes</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8 mb-4">
        <div class="card">
            <div class="card-header bg-white">
                <h6 class="mb-0">Recent Activity (Invoices)</h6>
            </div>
            <div class="card-body">
                <?php if (empty($activities)): ?>
                    <p class="text-muted text-center py-3">No recent activity found.</p>
                <?php else: ?>
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Description</th>
                                <th>Status</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activities as $act): ?>
                                <tr>
                                    <td><?= htmlspecialchars($act['date']) ?></td>
                                    <td><?= htmlspecialchars($act['desc']) ?></td>
                                    <td><span class="badge bg-success"><?= htmlspecialchars($act['status']) ?></span></td>
                                    <td><?= htmlspecialchars(number_format($act['amount'], 2)) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-header bg-white">
                <h6 class="mb-0">Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="index.php?page=item_form" class="btn btn-primary btn-sm">Add New Item</a>
                    <a href="index.php?page=inventory" class="btn btn-outline-secondary btn-sm">Inventory</a>
                    <a href="index.php?page=purchase_form" class="btn btn-outline-secondary btn-sm">Record Purchase</a>
                </div>
            </div>
        </div>
    </div>
</div>