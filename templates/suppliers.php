<?php
require_once __DIR__ . '/../src/SupplierModel.php';

$model = new SupplierModel();
$editMode = false;
$editData = null;

// Check if we're in edit mode
if (isset($_GET['edit_id'])) {
    $editMode = true;
    $editId = (int) $_GET['edit_id'];
    $editData = $model->getById($editId);
}

// Handle Form Submission (both Add and Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'name' => $_POST['name'],
        'email' => $_POST['email'],
        'phone' => $_POST['phone'],
        'tax_number' => $_POST['tax_number'],
        'city' => $_POST['city'],
        'country' => $_POST['country']
    ];

    if (isset($_POST['edit_id']) && !empty($_POST['edit_id'])) {
        // Update existing supplier
        if ($model->update($_POST['edit_id'], $data)) {
            echo "<div class='alert alert-success'>Supplier updated successfully!</div>";
            // Reload the data
            $editData = $model->getById($_POST['edit_id']);
        } else {
            echo "<div class='alert alert-danger'>Failed to update supplier.</div>";
        }
    } else {
        // Create new supplier
        if ($model->create($data)) {
            echo "<div class='alert alert-success'>Supplier added successfully!</div>";
            // Clear form by redirecting
            echo "<script>setTimeout(() => window.location.href='index.php?page=suppliers', 1000);</script>";
        } else {
            echo "<div class='alert alert-danger'>Failed to add supplier.</div>";
        }
    }
}

$suppliers = $model->getAll();
?>


<div class="row">
    <div class="col-md-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0"><?= $editMode ? 'Edit Supplier' : 'Add New Supplier' ?></h4>
            <?php if ($editMode): ?>
                <a href="index.php?page=suppliers" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-x"></i> Cancel
                </a>
            <?php endif; ?>
        </div>
        <div class="card">
            <div class="card-body">
                <form method="POST">
                    <?php if ($editMode): ?>
                        <input type="hidden" name="edit_id" value="<?= $editData['id'] ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" 
                               value="<?= $editMode ? e($editData['name']) : '' ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tax ID (GST/VAT)</label>
                        <input type="text" name="tax_number" class="form-control"
                               value="<?= $editMode ? e($editData['tax_number']) : '' ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control"
                               value="<?= $editMode ? e($editData['email']) : '' ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control"
                               value="<?= $editMode ? e($editData['phone']) : '' ?>">
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <label class="form-label">City</label>
                            <input type="text" name="city" class="form-control"
                                   value="<?= $editMode ? e($editData['city']) : '' ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Country</label>
                            <input type="text" name="country" class="form-control"
                                   value="<?= $editMode ? e($editData['country']) : '' ?>">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <?= $editMode ? 'Update Supplier' : 'Save Supplier' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">Supplier List</h4>
        </div>
        <div class="card">
            <div class="card-body">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Tax ID</th>
                            <th>Contact</th>
                            <th>Location</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($suppliers as $row): ?>
                            <tr>
                                <td class="fw-bold"><?= e($row['name']) ?></td>
                                <td><?= e($row['tax_number']) ?></td>
                                <td>
                                    <div><?= e($row['email']) ?></div>
                                    <div class="small text-muted"><?= e($row['phone']) ?></div>
                                </td>
                                <td><?= e($row['city']) ?>, <?= e($row['country']) ?></td>
                                <td>
                                    <a href="index.php?page=suppliers&edit_id=<?= $row['id'] ?>"
                                        class="btn btn-sm btn-outline-secondary">Edit</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>