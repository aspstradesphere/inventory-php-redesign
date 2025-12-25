<?php
if (!isset($_SESSION['admin_unlocked']) || $_SESSION['admin_unlocked'] !== true) {
    echo "<script>window.location.href='index.php?page=dashboard';</script>";
    exit;
}

$message = '';
if (isset($_SESSION['flash_message'])) {
    $message = '<div class="alert alert-success">' . $_SESSION['flash_message'] . '</div>';
    unset($_SESSION['flash_message']);
}
if (isset($_SESSION['flash_error'])) {
    $message = '<div class="alert alert-danger">' . $_SESSION['flash_error'] . '</div>';
    unset($_SESSION['flash_error']);
}
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-shield-lock"></i> Admin Panel</h2>
    </div>

    <?= $message ?>

    <div class="row">
        <div class="col-md-6">
            <div class="card border-danger">
                <div class="card-header bg-danger text-white">
                    <i class="bi bi-exclamation-triangle-fill"></i> Danger Zone
                </div>
                <div class="card-body">
                    <h5 class="card-title">Flush Database</h5>
                    <p class="card-text">
                        This action will <strong>permanently delete ALL data</strong> from the database.
                        This includes all items, customers, suppliers, invoices, quotations, and settings.
                        <br>
                        <strong>This action cannot be undone.</strong>
                    </p>
                    <form method="POST" action="index.php?action=flush_data"
                        onsubmit="return confirm('CRITICAL WARNING:\n\nYou are about to DELETE ALL DATA from the database.\n\nAre you absolutely sure you want to proceed?');">
                        <button type="submit" class="btn btn-danger w-100">
                            <i class="bi bi-trash3-fill"></i> FLUSH ALL DATA
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-info-circle"></i> System Info
                </div>
                <div class="card-body">
                    <p><strong>PHP Version:</strong> <?= phpversion() ?></p>
                    <p><strong>Server Software:</strong> <?= $_SERVER['SERVER_SOFTWARE'] ?></p>
                    <p><strong>Database:</strong> MySQL</p>
                </div>
            </div>
        </div>
    </div>
</div>