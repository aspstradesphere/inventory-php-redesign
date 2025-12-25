<?php
require_once __DIR__ . '/src/ShippingModel.php';

if (!isset($_GET['id'])) {
    header('Location: index.php?page=shipments');
    exit;
}

$model = new ShippingModel();

try {
    $model->closeDeal($_GET['id']);
    header('Location: index.php?page=shipments');
    exit;
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>Error closing deal: " . htmlspecialchars($e->getMessage()) . "</div>";
    echo "<a href='index.php?page=shipments' class='btn btn-primary'>Back to Shipments</a>";
}
