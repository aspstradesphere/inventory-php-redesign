<?php
require_once __DIR__ . '/../src/StockModel.php';
require_once __DIR__ . '/../src/InventoryReservationModel.php';
require_once __DIR__ . '/../src/ItemModel.php';

$stockModel = new StockModel();
$reservationModel = new InventoryReservationModel();
$itemModel = new ItemModel();

// Get all items with stock information
$items = $itemModel->getAllItems();
$stockData = [];

foreach ($items as $item) {
    $breakdown = $reservationModel->getStockBreakdown($item['id']);
    $stockData[] = [
        'id' => $item['id'],
        'code' => $item['code'],
        'name' => $item['name'],
        'unit' => $item['unit'],
        'total' => $breakdown['total'],
        'hold' => $breakdown['hold'],
        'freeze' => $breakdown['freeze'],
        'available' => $breakdown['available']
    ];
}

// Get selected item details if requested
$selectedItemId = $_GET['item_id'] ?? null;
$reservations = [];
if ($selectedItemId) {
    $reservations = $reservationModel->getReservationsByItem($selectedItemId);
}
?>

<style>
    .stock-card {
        transition: transform 0.2s;
    }

    .stock-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    .stat-card {
        border-left: 4px solid;
    }

    .stat-card.total {
        border-left-color: #6c757d;
    }

    .stat-card.hold {
        border-left-color: #ffc107;
    }

    .stat-card.freeze {
        border-left-color: #0dcaf0;
    }

    .stat-card.available {
        border-left-color: #198754;
    }
</style>

<div class="row mb-3">
    <div class="col-md-12">
        <div class="d-flex justify-content-between align-items-center">
            <h4 class="mb-0"><i class="bi bi-boxes"></i> Inventory Management</h4>
            <div class="btn-group" role="group">
                <a href="index.php?page=stock" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-arrow-left-right"></i> Stock Movements
                </a>
                <a href="index.php?page=items" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-list-ul"></i> Manage Items
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Summary Cards -->
<div class="row mb-4">
    <?php
    $totalItems = count($stockData);
    $totalStock = array_sum(array_column($stockData, 'total'));
    $totalHold = array_sum(array_column($stockData, 'hold'));
    $totalFreeze = array_sum(array_column($stockData, 'freeze'));
    $totalAvailable = array_sum(array_column($stockData, 'available'));
    ?>

    <div class="col-md-3">
        <div class="card stat-card total">
            <div class="card-body">
                <h6 class="text-muted mb-2">Total Items</h6>
                <h3 class="mb-0"><?= $totalItems ?></h3>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card stat-card hold">
            <div class="card-body">
                <h6 class="text-muted mb-2"><i class="bi bi-pause-circle"></i> On Hold</h6>
                <h3 class="mb-0 text-warning"><?= number_format($totalHold, 2) ?></h3>
                <small class="text-muted">Reserved for quotations</small>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card stat-card freeze">
            <div class="card-body">
                <h6 class="text-muted mb-2"><i class="bi bi-lock-fill"></i> Frozen</h6>
                <h3 class="mb-0 text-info"><?= number_format($totalFreeze, 2) ?></h3>
                <small class="text-muted">Ready to ship</small>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card stat-card available">
            <div class="card-body">
                <h6 class="text-muted mb-2"><i class="bi bi-check-circle"></i> Available</h6>
                <h3 class="mb-0 text-success"><?= number_format($totalAvailable, 2) ?></h3>
                <small class="text-muted">Can be quoted</small>
            </div>
        </div>
    </div>
</div>

<!-- Main Inventory Table -->
<div class="row">
    <div class="col-md-12">
        <div class="card stock-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Inventory with Reservations</h5>
                <div class="input-group input-group-sm" style="width: 300px;">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" id="inventorySearch" class="form-control" placeholder="Search items...">
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="inventoryTable">
                        <thead class="table-light">
                            <tr>
                                <th>Item Code</th>
                                <th>Item Name</th>
                                <th>Unit</th>
                                <th class="text-end">Total Stock</th>
                                <th class="text-end bg-warning-subtle">On Hold</th>
                                <th class="text-end bg-info-subtle">Frozen</th>
                                <th class="text-end bg-success-subtle">Available</th>
                                <th class="text-center">Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($stockData)): ?>
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">No inventory data available.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($stockData as $item): ?>
                                    <tr>
                                        <td class="fw-bold"><?= e($item['code']) ?></td>
                                        <td><?= e($item['name']) ?></td>
                                        <td><small class="text-muted"><?= e($item['unit']) ?></small></td>
                                        <td class="text-end"><?= number_format($item['total'], 2) ?></td>
                                        <td class="text-end bg-warning-subtle">
                                            <?php if ($item['hold'] > 0): ?>
                                                <span class="badge bg-warning text-dark">
                                                    <i class="bi bi-pause-circle"></i> <?= number_format($item['hold'], 2) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end bg-info-subtle">
                                            <?php if ($item['freeze'] > 0): ?>
                                                <span class="badge bg-info">
                                                    <i class="bi bi-lock-fill"></i> <?= number_format($item['freeze'], 2) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end bg-success-subtle">
                                            <strong class="text-success"><?= number_format($item['available'], 2) ?></strong>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($item['available'] <= 0): ?>
                                                <span class="badge bg-danger">Out of Stock</span>
                                            <?php elseif ($item['available'] < $item['total'] * 0.2): ?>
                                                <span class="badge bg-warning text-dark">Low Stock</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">In Stock</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($item['hold'] > 0 || $item['freeze'] > 0): ?>
                                                <a href="?page=inventory&item_id=<?= $item['id'] ?>"
                                                    class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-eye"></i> View Reservations
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small">No reservations</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Reservation Details Modal/Section -->
<?php if ($selectedItemId && !empty($reservations)): ?>
    <?php
    $selectedItem = array_filter($stockData, fn($i) => $i['id'] == $selectedItemId);
    $selectedItem = reset($selectedItem);
    ?>
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card border-primary">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-info-circle"></i>
                        Reservation Details: <?= e($selectedItem['code']) ?> - <?= e($selectedItem['name']) ?>
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <strong>Total Stock:</strong> <?= number_format($selectedItem['total'], 2) ?>
                        </div>
                        <div class="col-md-3">
                            <strong class="text-warning">On Hold:</strong> <?= number_format($selectedItem['hold'], 2) ?>
                        </div>
                        <div class="col-md-3">
                            <strong class="text-info">Frozen:</strong> <?= number_format($selectedItem['freeze'], 2) ?>
                        </div>
                        <div class="col-md-3">
                            <strong class="text-success">Available:</strong>
                            <?= number_format($selectedItem['available'], 2) ?>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>Quotation</th>
                                    <th>Customer</th>
                                    <th>Date</th>
                                    <th>Quote Status</th>
                                    <th class="text-end">Quantity</th>
                                    <th>Reservation Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reservations as $res): ?>
                                    <tr class="<?= $res['reservation_status'] === 'HOLD' ? 'table-warning' : 'table-info' ?>">
                                        <td>
                                            <a href="index.php?page=quotation_form&id=<?= $res['header_id'] ?? '' ?>"
                                                class="text-decoration-none">
                                                <i class="bi bi-file-text"></i> <?= e($res['quote_no']) ?>
                                            </a>
                                        </td>
                                        <td><?= e($res['customer_name']) ?></td>
                                        <td><?= date('d-M-Y', strtotime($res['quote_date'])) ?></td>
                                        <td>
                                            <?php
                                            $badge = 'secondary';
                                            if ($res['quote_status'] === 'FINAL')
                                                $badge = 'info';
                                            if ($res['quote_status'] === 'WON')
                                                $badge = 'success';
                                            if ($res['quote_status'] === 'LOST')
                                                $badge = 'danger';
                                            ?>
                                            <span class="badge bg-<?= $badge ?>"><?= e($res['quote_status']) ?></span>
                                        </td>
                                        <td class="text-end fw-bold"><?= number_format($res['quantity'], 2) ?></td>
                                        <td>
                                            <?php if ($res['reservation_status'] === 'HOLD'): ?>
                                                <span class="badge bg-warning text-dark">
                                                    <i class="bi bi-pause-circle"></i> HOLD
                                                </span>
                                            <?php elseif ($res['reservation_status'] === 'FREEZE'): ?>
                                                <span class="badge bg-info">
                                                    <i class="bi bi-lock-fill"></i> FROZEN
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <a href="?page=inventory" class="btn btn-sm btn-secondary">
                        <i class="bi bi-arrow-left"></i> Back to Inventory
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
    // Search functionality
    document.getElementById('inventorySearch').addEventListener('keyup', function () {
        const searchText = this.value.toLowerCase();
        const rows = document.querySelectorAll('#inventoryTable tbody tr');

        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchText) ? '' : 'none';
        });
    });
</script>