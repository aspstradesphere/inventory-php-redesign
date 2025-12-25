<?php
require_once __DIR__ . '/../src/ShippingModel.php';
require_once __DIR__ . '/../src/ExportModel.php';

$model = new ShippingModel();
$exportModel = new ExportModel();

$error = null;
$success = null;
$shipment = null;
$invoice = null;

// Check if editing existing shipment
if (isset($_GET['id'])) {
    $shipment = $model->getShipmentById($_GET['id']);
    if ($shipment) {
        $invoice = $exportModel->getInvoiceById($shipment['invoice_id']);
    }
} elseif (isset($_GET['invoice_id'])) {
    // Creating new shipment from invoice
    $invoice = $exportModel->getInvoiceById($_GET['invoice_id']);

    // Check if shipment already exists for this invoice
    $existing = $model->getShipmentByInvoiceId($_GET['invoice_id']);
    if ($existing) {
        echo "<script>window.location.href='index.php?page=shipment_form&id=" . $existing['id'] . "';</script>";
        exit;
    }
}

if (!$invoice) {
    echo "<div class='alert alert-danger'>Invoice not found</div>";
    return;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'invoice_id' => $_POST['invoice_id'],
        'shipment_date' => $_POST['shipment_date'],
        'carrier_name' => $_POST['carrier_name'],
        'tracking_number' => $_POST['tracking_number'],
        'awb_bl_number' => $_POST['awb_bl_number'],
        'bl_date' => $_POST['bl_date'] ?: null,
        'container_number' => $_POST['container_number'],
        'seal_number' => $_POST['seal_number'],
        'container_type' => $_POST['container_type'],
        'actual_freight_cost' => $_POST['actual_freight_cost'] ?: 0,
        'actual_insurance_cost' => $_POST['actual_insurance_cost'] ?: 0,
        'other_shipping_charges' => $_POST['other_shipping_charges'] ?: 0,
        'estimated_delivery_date' => $_POST['estimated_delivery_date'] ?: null,
        'actual_delivery_date' => $_POST['actual_delivery_date'] ?: null,
        'status' => $_POST['status'],
        'remarks' => $_POST['remarks']
    ];

    try {
        if (isset($_GET['id'])) {
            // Update existing shipment
            if ($model->updateShipment($_GET['id'], $data)) {
                echo "<script>window.location.href='index.php?page=shipments';</script>";
                exit;
            }
        } else {
            // Create new shipment
            if ($model->createShipment($data)) {
                echo "<script>window.location.href='index.php?page=shipments';</script>";
                exit;
            }
        }
    } catch (Exception $e) {
        $error = "Error saving shipment: " . $e->getMessage();
    }
}
?>

<form method="POST">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0"><?= $shipment ? 'Edit Shipment' : 'New Shipment' ?></h4>
        <a href="index.php?page=shipments" class="btn btn-outline-secondary">Back</a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <input type="hidden" name="invoice_id" value="<?= $invoice['id'] ?>">

    <!-- Invoice Reference -->
    <div class="card mb-3">
        <div class="card-header bg-light fw-bold">Invoice Reference</div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <label class="form-label small text-muted">Invoice Number</label>
                    <div class="fw-bold"><?= e($invoice['invoice_no']) ?></div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted">Invoice Date</label>
                    <div><?= date('d-M-Y', strtotime($invoice['invoice_date'])) ?></div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted">Customer</label>
                    <div><?= e($invoice['customer_name']) ?></div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted">Invoice Value</label>
                    <div class="fw-bold"><?= e($invoice['currency_code']) ?>
                        <?= number_format($invoice['total_invoice_value'], 2) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Shipping Information -->
    <div class="card mb-3">
        <div class="card-header bg-light fw-bold">Shipping Information</div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-3">
                    <label class="form-label">Shipment Date <span class="text-danger">*</span></label>
                    <input type="date" name="shipment_date" class="form-control"
                        value="<?= $shipment['shipment_date'] ?? date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Carrier Name</label>
                    <input type="text" name="carrier_name" class="form-control"
                        value="<?= e($shipment['carrier_name'] ?? '') ?>" placeholder="e.g. DHL, FedEx, Maersk">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tracking Number</label>
                    <input type="text" name="tracking_number" class="form-control"
                        value="<?= e($shipment['tracking_number'] ?? '') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select" required>
                        <option value="PREPARING" <?= ($shipment['status'] ?? 'PREPARING') === 'PREPARING' ? 'selected' : '' ?>>Preparing</option>
                        <option value="SHIPPED" <?= ($shipment['status'] ?? '') === 'SHIPPED' ? 'selected' : '' ?>>Shipped
                        </option>
                        <option value="IN_TRANSIT" <?= ($shipment['status'] ?? '') === 'IN_TRANSIT' ? 'selected' : '' ?>>In
                            Transit</option>
                        <option value="DELIVERED" <?= ($shipment['status'] ?? '') === 'DELIVERED' ? 'selected' : '' ?>>
                            Delivered</option>
                        <option value="CANCELLED" <?= ($shipment['status'] ?? '') === 'CANCELLED' ? 'selected' : '' ?>>
                            Cancelled</option>
                    </select>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4">
                    <label class="form-label">AWB / BL Number</label>
                    <input type="text" name="awb_bl_number" class="form-control"
                        value="<?= e($shipment['awb_bl_number'] ?? '') ?>" placeholder="Air Waybill or Bill of Lading">
                </div>
                <div class="col-md-4">
                    <label class="form-label">BL Date</label>
                    <input type="date" name="bl_date" class="form-control" value="<?= $shipment['bl_date'] ?? '' ?>">
                </div>
            </div>
        </div>
    </div>

    <!-- Container Details (for sea freight) -->
    <div class="card mb-3">
        <div class="card-header bg-light fw-bold" data-bs-toggle="collapse" data-bs-target="#containerCard"
            style="cursor:pointer">
            Container Details (Optional - Click to Expand)
        </div>
        <div class="collapse" id="containerCard">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <label class="form-label">Container Number</label>
                        <input type="text" name="container_number" class="form-control"
                            value="<?= e($shipment['container_number'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Seal Number</label>
                        <input type="text" name="seal_number" class="form-control"
                            value="<?= e($shipment['seal_number'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Container Type</label>
                        <select name="container_type" class="form-select">
                            <option value="">Select Type</option>
                            <option value="20FT" <?= ($shipment['container_type'] ?? '') === '20FT' ? 'selected' : '' ?>>
                                20FT</option>
                            <option value="40FT" <?= ($shipment['container_type'] ?? '') === '40FT' ? 'selected' : '' ?>>
                                40FT</option>
                            <option value="40HC" <?= ($shipment['container_type'] ?? '') === '40HC' ? 'selected' : '' ?>>
                                40HC (High Cube)</option>
                            <option value="45HC" <?= ($shipment['container_type'] ?? '') === '45HC' ? 'selected' : '' ?>>
                                45HC</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Costs & Delivery -->
    <div class="card mb-3">
        <div class="card-header bg-light fw-bold">Costs & Delivery</div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-4">
                    <label class="form-label">Actual Freight Cost</label>
                    <input type="number" step="0.01" name="actual_freight_cost" class="form-control"
                        value="<?= $shipment['actual_freight_cost'] ?? '0.00' ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Actual Insurance Cost</label>
                    <input type="number" step="0.01" name="actual_insurance_cost" class="form-control"
                        value="<?= $shipment['actual_insurance_cost'] ?? '0.00' ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Other Shipping Charges</label>
                    <input type="number" step="0.01" name="other_shipping_charges" class="form-control"
                        value="<?= $shipment['other_shipping_charges'] ?? '0.00' ?>">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label">Estimated Delivery Date</label>
                    <input type="date" name="estimated_delivery_date" class="form-control"
                        value="<?= $shipment['estimated_delivery_date'] ?? '' ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Actual Delivery Date</label>
                    <input type="date" name="actual_delivery_date" class="form-control"
                        value="<?= $shipment['actual_delivery_date'] ?? '' ?>">
                </div>
            </div>
        </div>
    </div>

    <!-- Remarks -->
    <div class="card mb-3">
        <div class="card-header bg-light fw-bold">Remarks</div>
        <div class="card-body">
            <textarea name="remarks" class="form-control" rows="3"
                placeholder="Any additional notes about this shipment..."><?= e($shipment['remarks'] ?? '') ?></textarea>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="d-grid gap-2 mb-5">
        <button type="submit" class="btn btn-success btn-lg">
            <i class="bi bi-save"></i> Save Shipment
        </button>
        <?php if ($shipment && $shipment['status'] !== 'CANCELLED'): ?>
            <a href="close_deal.php?id=<?= $shipment['id'] ?>" class="btn btn-outline-primary btn-lg"
                onclick="return confirm('Close deal for this shipment?\n\nThis will mark the invoice as CLOSED and shipment as DELIVERED.')">
                <i class="bi bi-check-circle"></i> Close Deal
            </a>
        <?php endif; ?>
    </div>
</form>