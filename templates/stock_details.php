<?php
require_once __DIR__ . '/../src/StockModel.php';
require_once __DIR__ . '/../src/InventoryReservationModel.php';

$stockModel = new StockModel();
$reservationModel = new InventoryReservationModel();

$stockSummary = $stockModel->getStockSummary();

// Get detailed reservations if item is selected
$selectedItemId = $_GET['item_id'] ?? null;
$reservations = [];
if ($selectedItemId) {
    $reservations = $reservationModel->getReservationsByItem($selectedItemId);
}
?>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Stock Details with Reservations</h5>
                <div class="input-group input-group-sm" style="width: 250px;">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" id="stockSearchInput" class="form-control" placeholder="Search items...">
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle" id="stockTable">
                        <thead class="table-light">
                            <tr>
                                <th>Item Code</th>
                                <th>Item Name</th>
                                <th class="text-end">Total Stock</th>
                                <th class="text-end bg-warning-subtle">On Hold</th>
                                <th class="text-end bg-info-subtle">Frozen</th>
                                <th class="text-end bg-success-subtle">Available</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($stockSummary)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">No stock data available.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($stockSummary as $item): ?>
                                    <tr>
                                        <td class="fw-bold"><?= e($item['code']) ?></td>
                                        <td><?= e($item['name']) ?></td>
                                        <td class="text-end"><?= number_format($item['total'], 2) ?></td>
                                        <td class="text-end bg-warning-subtle">
                                            <?php if ($item['hold'] > 0): ?>
                                                <span
                                                    class="badge bg-warning text-dark"><?= number_format($item['hold'], 2) ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end bg-info-subtle">
                                            <?php if ($item['freeze'] > 0): ?>
                                                <span class="badge bg-info"><?= number_format($item['freeze'], 2) ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end bg-success-subtle">
                                            <strong class="text-success"><?= number_format($item['available'], 2) ?></strong>
                                        </td>
                                        <td>
                                            <?php if ($item['hold'] > 0 || $item['freeze'] > 0): ?>
                                                <a href="?page=stock_details&item_id=<?= $item['id'] ?>"
                                                    class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-eye"></i> View Details
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($selectedItemId && !empty($reservations)): ?>
                    <hr class="my-4">
                    <h6>Reservation Details</h6>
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
                                            <a href="index.php?page=quotation_form&id=<?= $res['header_id'] ?? '' ?>">
                                                <?= e($res['quote_no']) ?>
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
                    <a href="?page=stock_details" class="btn btn-sm btn-secondary">
                        <i class="bi bi-arrow-left"></i> Back to Summary
                    </a>
                <?php endif; ?>

                <script>
                    document.getElementById('stockSearchInput').addEventListener('keyup', function () {
                        const searchText = this.value.toLowerCase();
                        const rows = document.querySelectorAll('#stockTable tbody tr');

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