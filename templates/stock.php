<?php
require_once __DIR__ . '/../src/StockModel.php';
require_once __DIR__ . '/../src/ItemModel.php';

$stockModel = new StockModel();
$itemModel = new ItemModel();
$items = $itemModel->getAllItems();
$movements = $stockModel->getAllMovements();

// Handle Add Movement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_movement'])) {
    $data = [
        'item_id' => $_POST['item_id'],
        'movement_type' => $_POST['movement_type'],
        'quantity' => $_POST['quantity'],
        'movement_date' => $_POST['movement_date'],
        'notes' => $_POST['notes'],
    ];
    // In a real app, you'd validate this
    if ($stockModel->addMovement($data)) {
        $success = "Stock movement recorded.";
        // Refresh list
        $movements = $stockModel->getAllMovements();
    } else {
        $error = "Failed to add movement.";
    }
}
?>

<div class="row">
    <div class="col-md-8">
        <h4 class="mb-4">Stock Ledger</h4>
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Item</th>
                                <th>Type</th>
                                <th>Qty</th>
                                <th>Ref</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($movements as $mov): ?>
                                <tr>
                                    <td><?= e($mov['movement_date']) ?></td>
                                    <td>
                                        <div class="fw-bold"><?= e($mov['item_name']) ?></div>
                                        <div class="small text-muted"><?= e($mov['item_code']) ?></div>
                                    </td>
                                    <td>
                                        <?php if ($mov['movement_type'] == 'IN'): ?>
                                            <span class="badge bg-success">IN</span>
                                        <?php elseif ($mov['movement_type'] == 'OUT'): ?>
                                            <span class="badge bg-danger">OUT</span>
                                        <?php else: ?>
                                            <span class="badge bg-info">ADJ</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-bold"><?= number_format($mov['quantity'], 2) ?></td>
                                    <td class="small"><?= e($mov['reference_type']) ?></td>
                                    <td class="small text-muted"><?= e($mov['notes']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <h4 class="mb-4">Quick Adjustment</h4>
        <div class="card">
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="add_movement" value="1">

                    <div class="mb-3">
                        <label class="form-label">Date</label>
                        <input type="date" name="movement_date" class="form-control" value="<?= date('Y-m-d') ?>"
                            required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Item</label>
                        <select name="item_id" class="form-select" required>
                            <option value="">Select Item...</option>
                            <?php foreach ($items as $item): ?>
                                <option value="<?= $item['id'] ?>"><?= e($item['name']) ?> (<?= e($item['code']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row mb-3">
                        <div class="col-6">
                            <label class="form-label">Type</label>
                            <select name="movement_type" class="form-select" required>
                                <option value="IN">IN (Purchase/Return)</option>
                                <option value="OUT">OUT (Sale/Damage)</option>
                                <option value="ADJ">ADJ (Correction)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Quantity</label>
                            <input type="number" step="0.001" name="quantity" class="form-control" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <input type="text" name="notes" class="form-control" placeholder="Optional remarks">
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">Record Movement</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>