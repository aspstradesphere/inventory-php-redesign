<?php
require_once __DIR__ . '/../src/PurchaseModel.php';

$model = new PurchaseModel();
$id = $_GET['id'] ?? null;

if (!$id) {
    header("Location: index.php?page=purchase_costing");
    exit;
}

$po = $model->getPurchaseById($id);
if (!$po) {
    echo "<div class='alert alert-danger'>Purchase Order not found.</div>";
    return;
}

// Fixed Cost Categories
$cost_categories = [
    'Inbound Transport',
    'Packaging',
    'Printing',
    'Quality Check',
    'Other'
];

$db = Database::getInstance()->getConnection();
$success_msg = null;
$error_msg = null;

// Handle Cost Addition (Save)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_cost'])) {
    try {
        $name = $_POST['cost_name'] ?? '';
        $amount = floatval($_POST['cost_amount'] ?? 0);
        $alloc = $_POST['cost_alloc'] ?? 'BY_VALUE';

        if ($name && $amount > 0) {
            $stmt = $db->prepare("INSERT INTO purchase_costs (header_id, cost_name, cost_type, amount, allocation) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$id, $name, 'OTHER', $amount, $alloc]);

            // Recalculate Header Totals
            $model->recalculateTotals($id);

            $success_msg = "Cost added successfully!";
        }
    } catch (Exception $e) {
        $error_msg = "Error adding cost: " . $e->getMessage();
    }
}

// Handle Cost Deletion
if (isset($_GET['delete_cost'])) {
    try {
        $delId = $_GET['delete_cost'];
        $stmt = $db->prepare("DELETE FROM purchase_costs WHERE id = ? AND header_id = ?");
        $stmt->execute([$delId, $id]);

        // Recalculate Header Totals
        $model->recalculateTotals($id);

        echo "<script>window.location.href='index.php?page=purchase_costing_form&id=$id';</script>";
        exit;
    } catch (Exception $e) {
        $error_msg = "Error deleting cost: " . $e->getMessage();
    }
}

// Fetch existing costs
$existing_costs = $model->getPurchaseCosts($id);

// Identify unique cost names
$applied_cost_names = [];
foreach ($existing_costs as $c) {
    if (!in_array($c['cost_name'], $applied_cost_names)) {
        $applied_cost_names[] = $c['cost_name'];
    }
}

// Calculate totals
$total_goods_calc = 0;
foreach ($po['lines'] as $line) {
    $total_goods_calc += $line['quantity'] * $line['unit_price'];
}

$total_costs = 0;
foreach ($existing_costs as $c) {
    $total_costs += $c['amount'];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Additional Cost: <?= e($po['doc_no']) ?></h4>
        <p class="text-muted small">Supplier: <?= e($model->getSupplierName($po['supplier_id']) ?? 'Unknown') ?> | Date:
            <?= e($po['doc_date']) ?>
        </p>
    </div>
    <a href="index.php?page=purchase_costing" class="btn btn-outline-secondary">Back to List</a>
</div>

<?php if ($success_msg): ?>
    <div class="alert alert-success alert-dismissible" id="auto-dismiss-alert">
        <?= $success_msg ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
<?php if ($error_msg): ?>
    <div class="alert alert-danger"><?= $error_msg ?></div>
<?php endif; ?>

<div class="row">
    <!-- LEFT COLUMN: Preview & Applied Costs -->
    <div class="col-md-8">

        <!-- 1. Cost Allocation Preview (Moved to Top) -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">Item Cost Allocation (Preview)</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm text-center align-middle" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th>Item</th>
                                <th>Qty</th>
                                <th>Base Unit</th>
                                <th>Base Total</th>
                                <?php foreach ($applied_cost_names as $name): ?>
                                    <th class="text-info"><?= e($name) ?></th>
                                <?php endforeach; ?>
                                <th class="bg-light">Landed Total</th>
                                <th class="bg-light fw-bold text-success">Landed Unit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            foreach ($po['lines'] as $line):
                                $base_total = $line['quantity'] * $line['unit_price'];
                                $row_allocated_total = 0;

                                $allocations = [];
                                foreach ($applied_cost_names as $name) {
                                    $allocations[$name] = 0;

                                    foreach ($existing_costs as $cost) {
                                        if ($cost['cost_name'] !== $name)
                                            continue;

                                        $amount_for_line = 0;
                                        if ($cost['allocation'] == 'BY_VALUE' && $total_goods_calc > 0) {
                                            $ratio = $base_total / $total_goods_calc;
                                            $amount_for_line = $cost['amount'] * $ratio;
                                        } elseif ($cost['allocation'] == 'BY_QTY') {
                                            $total_qty = 0;
                                            foreach ($po['lines'] as $l)
                                                $total_qty += $l['quantity'];
                                            if ($total_qty > 0) {
                                                $ratio = $line['quantity'] / $total_qty;
                                                $amount_for_line = $cost['amount'] * $ratio;
                                            }
                                        }
                                        $allocations[$name] += $amount_for_line;
                                    }
                                    $row_allocated_total += $allocations[$name];
                                }

                                $line_landed_total = $base_total + $row_allocated_total;
                                $landed_unit = $line_landed_total / $line['quantity'];
                                ?>
                                <tr>
                                    <td class="text-start text-truncate" style="max-width: 150px;"
                                        title="<?= e($line['item_name']) ?>"><?= e($line['item_name']) ?></td>
                                    <td><?= number_format($line['quantity'], 2) ?></td>
                                    <td><?= formatCurrency($line['unit_price'], $po['currency_code']) ?></td>
                                    <td><?= formatCurrency($base_total, $po['currency_code']) ?></td>

                                    <?php foreach ($applied_cost_names as $name): ?>
                                        <td><?= formatCurrency($allocations[$name], $po['currency_code']) ?></td>
                                    <?php endforeach; ?>

                                    <td class="bg-light fw-bold">
                                        <?= formatCurrency($line_landed_total, $po['currency_code']) ?>
                                    </td>
                                    <td class="bg-light fw-bold text-success">
                                        <?= formatCurrency($landed_unit, $po['currency_code']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 2. Applied Costs Summary (Moved Below Preview) -->
        <div class="card mb-4">
            <div class="card-header bg-light">
                <h6 class="mb-0 text-dark">Applied Costs</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Cost Name</th>
                                <th>Allocation Method</th>
                                <th class="text-end">Amount</th>
                                <th style="width: 50px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($existing_costs)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted small py-3">No costs applied yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($existing_costs as $cost): ?>
                                    <tr>
                                        <td class="fw-bold text-primary"><?= e($cost['cost_name']) ?></td>
                                        <td>
                                            <?php if ($cost['allocation'] == 'BY_VALUE'): ?>
                                                <span class="badge bg-info text-dark">Weighted by Value</span>
                                            <?php elseif ($cost['allocation'] == 'BY_QTY'): ?>
                                                <span class="badge bg-warning text-dark">Weighted by Quantity</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">None</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end fw-bold">
                                            <?= formatCurrency($cost['amount'], $po['currency_code']) ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="index.php?page=purchase_costing_form&id=<?= $id ?>&delete_cost=<?= $cost['id'] ?>"
                                                class="text-danger" onclick="return confirm('Remove this cost?');">
                                                <i class="bi bi-x-circle-fill"></i>
                                            </a>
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

    <!-- RIGHT COLUMN: Manage Extra Costs (Add Form Only) -->
    <div class="col-md-4">
        <div class="card shadow-sm border-primary">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Manage Extra Costs</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="add_cost" value="1">

                    <div class="mb-3">
                        <label class="form-label fw-bold">Cost Name</label>
                        <select name="cost_name" class="form-select form-select-lg" required>
                            <option value="" disabled selected>Select...</option>
                            <?php foreach ($cost_categories as $cat): ?>
                                <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Amount</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text"><?= $po['currency_code'] ?? '₹' ?></span>
                            <input type="number" step="0.01" name="cost_amount" class="form-control" placeholder="0.00"
                                required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Allocation Method</label>
                        <select name="cost_alloc" class="form-select">
                            <option value="BY_VALUE">Weighted by Value</option>
                            <option value="BY_QTY">Weighted by Quantity</option>
                            <option value="NONE">No specific allocation</option>
                        </select>
                        <div class="form-text">How should this cost be split among items?</div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">SAVE</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Auto-dismiss alert after 3 seconds
    document.addEventListener('DOMContentLoaded', function () {
        const alert = document.getElementById('auto-dismiss-alert');
        if (alert) {
            setTimeout(function () {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            }, 3000);
        }
    });
</script>