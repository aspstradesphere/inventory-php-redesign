<?php
require_once __DIR__ . '/../src/QuotationModel.php';

$model = new QuotationModel();

// Handle status change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_status') {
    try {
        $quoteId = $_POST['quote_id'];
        $newStatus = $_POST['new_status'];
        $model->updateStatus($quoteId, $newStatus);
        header('Location: index.php?page=quotations&msg=Status updated successfully');
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$quotes = $model->getAllQuotations();
?>

<style>
    /* Wider dropdown menus for status changes - More specific selectors */
    .dropdown-menu,
    .btn-group .dropdown-menu,
    div[role="group"] .dropdown-menu {
        min-width: 220px !important;
        width: auto !important;
    }

    .dropdown-menu .dropdown-item {
        white-space: nowrap !important;
        padding: 0.5rem 1rem !important;
    }
</style>




<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Quotations</h5>
                <div class="d-flex gap-2">
                    <?php if (isset($_GET['msg'])): ?>
                        <div class="alert alert-success alert-dismissible fade show mb-0 py-1 px-2" role="alert">
                            <?= e($_GET['msg']) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show mb-0 py-1 px-2" role="alert">
                            <?= e($error) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    <div class="input-group input-group-sm" style="width: 250px;">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" id="quoteSearchInput" class="form-control"
                            placeholder="Search Quote or Customer...">
                    </div>
                    <a href="index.php?page=quotation_form" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-lg"></i> New Quote
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle" id="quoteTable">
                        <thead class="table-light">
                            <tr>
                                <th>Quote #</th>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Status</th>
                                <th style="width: 180px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($quotes)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">No Quotations found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($quotes as $q): ?>
                                    <tr>
                                        <td class="fw-bold">
                                            <a href="index.php?page=quotation_form&id=<?= $q['id'] ?>"
                                                class="text-decoration-none">
                                                <?= e($q['quote_no']) ?>
                                            </a>
                                        </td>
                                        <td><?= date('d-M-Y', strtotime($q['quote_date'])) ?></td>
                                        <td><?= e($q['customer_name'] ?? 'Unknown') ?></td>
                                        <td>
                                            <?php
                                            $badge = 'secondary';
                                            if ($q['status'] === 'FINAL')
                                                $badge = 'info';
                                            if ($q['status'] === 'WON')
                                                $badge = 'success';
                                            if ($q['status'] === 'LOST')
                                                $badge = 'danger';
                                            ?>
                                            <span class="badge bg-<?= $badge ?>"><?= e($q['status']) ?></span>
                                        </td>
                                        <td>
                                            <?php
                                            // Define valid status transitions
                                            $transitions = [
                                                'SHARED' => ['FINAL', 'LOST'],
                                                'FINAL' => ['WON', 'LOST'],
                                                'WON' => [],
                                                'LOST' => []
                                            ];
                                            $availableStatuses = $transitions[$q['status']] ?? [];
                                            ?>

                                            <?php if (!empty($availableStatuses)): ?>
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle"
                                                        data-bs-toggle="dropdown" aria-expanded="false" title="Change Status">
                                                        <i class="bi bi-arrow-repeat"></i>
                                                    </button>
                                                    <ul class="dropdown-menu">
                                                        <?php foreach ($availableStatuses as $status): ?>
                                                            <li>
                                                                <form method="POST" style="display: inline;">
                                                                    <input type="hidden" name="action" value="change_status">
                                                                    <input type="hidden" name="quote_id" value="<?= $q['id'] ?>">
                                                                    <input type="hidden" name="new_status" value="<?= $status ?>">
                                                                    <button type="submit" class="dropdown-item"
                                                                        onclick="return confirm('Change status to <?= $status ?>?')">
                                                                        <?php
                                                                        $icon = 'circle';
                                                                        if ($status === 'FINAL')
                                                                            $icon = 'check-circle';
                                                                        if ($status === 'WON')
                                                                            $icon = 'trophy';
                                                                        if ($status === 'LOST')
                                                                            $icon = 'x-circle';
                                                                        ?>
                                                                        <i class="bi bi-<?= $icon ?>"></i> Mark as <?= $status ?>
                                                                    </button>
                                                                </form>
                                                            </li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                </div>
                                            <?php endif; ?>

                                            <?php if ($q['status'] === 'WON'): ?>
                                                <a href="index.php?page=export_invoice_form&from_quote=<?= $q['id'] ?>"
                                                    class="btn btn-sm btn-success" title="Generate Invoice">
                                                    <i class="bi bi-file-earmark-text"></i> Generate Invoice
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
                document.getElementById('quoteSearchInput').addEventListener('keyup', function () {
                    const searchText = this.value.toLowerCase();
                    const rows = document.querySelectorAll('#quoteTable tbody tr');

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