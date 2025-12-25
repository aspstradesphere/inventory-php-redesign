<?php
require_once __DIR__ . '/../src/ItemModel.php';

$itemModel = new ItemModel();
$item = null;
$error = null;
$success = null;

if (isset($_GET['id'])) {
    $item = $itemModel->getItemById($_GET['id']);
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'code' => $_POST['code'],
        'name' => $_POST['name'],
        'description' => $_POST['description'],
        'unit' => $_POST['unit'],
        'hs_code' => $_POST['hs_code'],
        'default_purchase_price' => $_POST['default_purchase_price'],
        'default_sale_price' => $_POST['default_sale_price'],
        'gst_rate' => $_POST['gst_rate']
    ];

    if (isset($_POST['id']) && !empty($_POST['id'])) {
        // Update
        if ($itemModel->updateItem($_POST['id'], $data)) {
            $success = "Item updated successfully.";
            $item = $itemModel->getItemById($_POST['id']); // Refresh
        } else {
            $error = "Failed to update item.";
        }
    } else {
        // Create
        try {
            if ($itemModel->createItem($data)) {
                $success = "Item created successfully.";
                redirect('items');
            } else {
                $error = "Failed to create item.";
            }
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
} else {
    // Pre-fill code for new item
    if (!$item) {
        $item = [
            'id' => null,
            'code' => $itemModel->getNextCode(),
            'name' => '',
            'description' => '',
            'unit' => 'PCS',
            'hs_code' => '',
            'default_purchase_price' => 0,
            'default_sale_price' => 0,
            'gst_rate' => 0
        ];
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0"><?= !empty($item['id']) ? 'Edit Item' : 'New Item' ?></h4>
            <a href="index.php?page=items" class="btn btn-outline-secondary">Back to List</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body p-4">
                <form method="POST">
                    <?php if (!empty($item['id'])): ?>
                        <input type="hidden" name="id" value="<?= $item['id'] ?>">
                    <?php endif; ?>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Item Code <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control" required
                                value="<?= e($item['code'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">HS Code</label>
                            <input type="text" name="hs_code" class="form-control"
                                value="<?= e($item['hs_code'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Item Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required
                            value="<?= e($item['name'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description"
                            class="form-control rows-3"><?= e($item['description'] ?? '') ?></textarea>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Unit <span class="text-danger">*</span></label>
                            <select name="unit" class="form-select" required>
                                <option value="PCS" <?= ($item['unit'] ?? '') == 'PCS' ? 'selected' : '' ?>>Pieces (PCS)
                                </option>
                                <option value="KG" <?= ($item['unit'] ?? '') == 'KG' ? 'selected' : '' ?>>Kilograms (KG)
                                </option>
                                <option value="BOX" <?= ($item['unit'] ?? '') == 'BOX' ? 'selected' : '' ?>>Box</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">GST Rate (%)</label>
                            <input type="number" step="0.01" name="gst_rate" class="form-control"
                                value="<?= e($item['gst_rate'] ?? '0.00') ?>">
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Default Purchase Price</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" name="default_purchase_price" class="form-control"
                                    value="<?= e($item['default_purchase_price'] ?? '0.00') ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Default Selling Price</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" name="default_sale_price" class="form-control"
                                    value="<?= e($item['default_sale_price'] ?? '0.00') ?>">
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit"
                            class="btn btn-primary"><?= $item ? 'Update Item' : 'Create Item' ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>