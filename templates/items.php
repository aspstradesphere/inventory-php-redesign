<?php
require_once __DIR__ . '/../src/ItemModel.php';

$itemModel = new ItemModel();

// Handle deletion
if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['id'])) {
    $result = $itemModel->deleteItem($_POST['id']);
    if ($result === true) {
        echo "<div class='alert alert-success'>Item deleted successfully.</div>";
    } else {
        $errorMsg = is_string($result) ? $result : "Failed to delete item.";
        echo "<div class='alert alert-danger'>" . htmlspecialchars($errorMsg) . "</div>";
    }
}

$items = $itemModel->getAllItems();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Item Master</h4>
        <p class="text-muted small">Manage your products and services</p>
    </div>
    <a href="index.php?page=item_form" class="btn btn-primary"><i class="bi bi-plus"></i> Add New Item</a>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Unit</th>
                        <th>Price (Buy/Sell)</th>
                        <th>Stock</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No items found. Click "Add New Item" to
                                create one.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td class="fw-bold text-primary"><?= e($item['code']) ?></td>
                                <td>
                                    <?= e($item['name']) ?>
                                    <div class="small text-muted"><?= e($item['description']) ?></div>
                                </td>
                                <td><span class="badge bg-secondary"><?= e($item['unit']) ?></span></td>
                                <td>
                                    <div class="small">Buy: ₹<?= number_format($item['default_purchase_price'], 2) ?></div>
                                    <div class="small fw-bold">Sell: ₹<?= number_format($item['default_sale_price'], 2) ?></div>
                                </td>
                                <td>
                                    <!-- Placeholder for real stock calc -->
                                    <span class="badge bg-success">In Stock</span>
                                </td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <a href="index.php?page=item_form&id=<?= $item['id'] ?>"
                                            class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i> Edit</a>
                                        <form method="POST" onsubmit="return confirm('Are you sure?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i
                                                    class="bi bi-trash"></i> Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>