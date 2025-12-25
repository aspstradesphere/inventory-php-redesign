<?php
require_once __DIR__ . '/../src/PurchaseModel.php';
require_once __DIR__ . '/../src/SupplierModel.php';
require_once __DIR__ . '/../src/ItemModel.php';

$purchaseModel = new PurchaseModel();
$supplierModel = new SupplierModel();
$itemModel = new ItemModel();

$suppliers = $supplierModel->getAll();
$items = $itemModel->getAllItems();

$error = null;
$success = null;

$purchase = null;
if (isset($_GET['id'])) {
    $purchase = $purchaseModel->getPurchaseById($_GET['id']);
    // Load costs
    $purchase['costs'] = $purchaseModel->getPurchaseCosts($_GET['id']);
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Basic validation
    if (empty($_POST['doc_no']) || empty($_POST['supplier_id'])) {
        $error = "Document No and Supplier are required.";
    } else {
        $header = [
            'doc_no' => $_POST['doc_no'],
            'doc_date' => $_POST['doc_date'],
            'supplier_id' => $_POST['supplier_id'],
            'reference_no' => $_POST['reference_no'],
            'currency_code' => $_POST['currency_code'],
            'total_invoice_value' => $_POST['grand_total']
        ];

        $header['total_goods_value'] = $_POST['total_goods_value'] ?? 0;
        $header['other_charges'] = $_POST['total_other_charges'] ?? 0;
        $header['costs'] = [];

        if (isset($_POST['cost_name'])) {
            for ($i = 0; $i < count($_POST['cost_name']); $i++) {
                if (!empty($_POST['cost_name'][$i])) {
                    $header['costs'][] = [
                        'cost_name' => $_POST['cost_name'][$i],
                        'cost_type' => $_POST['cost_type'][$i],
                        'amount' => $_POST['cost_amount'][$i],
                        'allocation' => $_POST['cost_allocation'][$i]
                    ];
                }
            }
        }

        $lines = [];
        if (isset($_POST['item_id'])) {
            for ($i = 0; $i < count($_POST['item_id']); $i++) {
                $lines[] = [
                    'item_id' => $_POST['item_id'][$i],
                    'description' => $_POST['description'][$i],
                    'quantity' => $_POST['quantity'][$i],
                    'unit_price' => $_POST['unit_price'][$i],
                    'unit' => $_POST['unit'][$i]
                ];
            }
        }

        try {
            if (isset($_POST['id']) && !empty($_POST['id'])) {
                if ($purchaseModel->updatePurchase($_POST['id'], $header, $lines)) {
                    $success = "Purchase Order updated successfully.";
                    $purchase = $purchaseModel->getPurchaseById($_POST['id']);
                    // Reload costs for view
                    $purchase['costs'] = $purchaseModel->getPurchaseCosts($_POST['id']);
                }
            } else {
                if ($purchaseModel->createPurchase($header, $lines)) {
                    $success = "Purchase Order created successfully.";
                    redirect('purchases');
                }
            }
        } catch (Exception $e) {
            $error = "Failed to save: " . $e->getMessage();
        }
    }
}

$nextDocNo = $purchase ? $purchase['doc_no'] : $purchaseModel->getNextDocNo();
?>

<form method="POST" id="purchaseForm">
    <?php if ($purchase): ?>
        <input type="hidden" name="id" value="<?= $purchase['id'] ?>">
    <?php endif; ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0"><?= $purchase ? 'Edit Purchase' : 'New Purchase (Inward)' ?></h4>
        <a href="index.php?page=purchases" class="btn btn-outline-secondary">Back</a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-header bg-light fw-bold">Header Details</div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-3">
                    <label class="form-label">Doc No <span class="text-danger">*</span></label>
                    <input type="text" name="doc_no" class="form-control"
                        value="<?= e($purchase['doc_no'] ?? $nextDocNo) ?>" readonly>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Date <span class="text-danger">*</span></label>
                    <input type="date" name="doc_date" class="form-control"
                        value="<?= e($purchase['doc_date'] ?? date('Y-m-d')) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Supplier <span class="text-danger">*</span></label>
                    <select name="supplier_id" class="form-select" required>
                        <option value="">Select Supplier...</option>
                        <?php foreach ($suppliers as $sup): ?>
                            <option value="<?= $sup['id'] ?>" <?= ($purchase && $purchase['supplier_id'] == $sup['id']) ? 'selected' : '' ?>>
                                <?= e($sup['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Currency</label>
                    <select name="currency_code" class="form-select">
                        <option value="INR" <?= ($purchase && $purchase['currency_code'] == 'INR') ? 'selected' : '' ?>>INR
                        </option>
                        <option value="USD" <?= ($purchase && $purchase['currency_code'] == 'USD') ? 'selected' : '' ?>>USD
                        </option>
                        <option value="EUR" <?= ($purchase && $purchase['currency_code'] == 'EUR') ? 'selected' : '' ?>>EUR
                        </option>
                    </select>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label">Reference No (Invoice No)</label>
                    <input type="text" name="reference_no" class="form-control"
                        value="<?= e($purchase['reference_no'] ?? '') ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-light fw-bold">Line Items</div>
        <div class="card-body p-0">
            <table class="table table-bordered mb-0" id="linesTable">
                <thead class="table-light">
                    <tr>
                        <th style="width: 30%">Item</th>
                        <th>Description</th>
                        <th style="width: 10%">Qty</th>
                        <th style="width: 10%">Unit</th>
                        <th style="width: 15%">Price</th>
                        <th style="width: 15%">Total</th>
                        <th style="width: 5%"></th>
                    </tr>
                </thead>
                <tbody id="linesBody">
                    <!-- Lines generated by JS -->
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5" class="text-end fw-bold">Grand Total</td>
                        <td colspan="2">
                            <input type="number" name="grand_total" id="grand_total" class="form-control fw-bold"
                                readonly value="0.00">
                        </td>
                    </tr>
                </tfoot>
            </table>
            <!-- Missing fields for JS calculation -->
             <input type="hidden" name="total_goods_value" id="total_goods_value" value="<?= e($purchase['total_goods_value'] ?? 0) ?>">
             <input type="hidden" name="total_other_charges" id="total_other_charges" value="<?= e($purchase['other_charges'] ?? 0) ?>">
            
            <div class="p-3">
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="addLine()"><i
                        class="bi bi-plus"></i> Add Line</button>
            </div>
        </div>
    </div>

    <div class="d-grid mt-4">
        <button type="submit" class="btn btn-success btn-lg">Save Purchase & Update Stock</button>
    </div>
</form>

</script>

<script>
    const items = <?= json_encode($items) ?>;
    const existingLines = <?= json_encode($purchase['lines'] ?? []) ?>;
    const existingCosts = <?= json_encode($purchase['costs'] ?? []) ?>;

    // Initialize on load
    document.addEventListener('DOMContentLoaded', () => {
        if (existingLines.length > 0) {
            existingLines.forEach(line => addLine(line));
        } else {
            addLine(); // Add 1 empty line
        }

        if (existingCosts.length > 0) {
            existingCosts.forEach(cost => addCost(cost));
        }
        
        // Initial calc
        calcGoodsTotal();
        calcCosts();
    });

    function addLine(data = null) {
        const tbody = document.getElementById('linesBody');
        const row = document.createElement('tr');

        let itemOptions = '<option value="">Select Item</option>';
        items.forEach(item => {
            const selected = data && data.item_id == item.id ? 'selected' : '';
            itemOptions += `<option value="${item.id}" data-price="${item.default_purchase_price}" data-unit="${item.unit}" data-desc="${item.name}" ${selected}>${item.code} - ${item.name}</option>`;
        });

        row.innerHTML = `
        <td>
            <select name="item_id[]" class="form-select item-select" onchange="itemChanged(this)" required>
                ${itemOptions}
            </select>
        </td>
        <td><input type="text" name="description[]" class="form-control" value="${data ? data.description : ''}"></td>
        <td><input type="number" name="quantity[]" step="0.001" class="form-control qty-input" oninput="calcRow(this)" required value="${data ? data.quantity : ''}"></td>
        <td><input type="text" name="unit[]" class="form-control unit-input" readonly value="${data ? data.unit : ''}"></td>
        <td><input type="number" name="unit_price[]" step="0.01" class="form-control price-input" oninput="calcRow(this)" required value="${data ? data.unit_price : ''}"></td>
        <td><input type="number" class="form-control total-input" readonly value="${data ? (parseFloat(data.quantity) * parseFloat(data.unit_price)).toFixed(2) : ''}"></td>
        <td class="text-center"><button type="button" class="btn btn-sm btn-danger" onclick="removeRow(this)">&times;</button></td>
    `;
        tbody.appendChild(row);
    }

    function itemChanged(select) {
        const row = select.closest('tr');
        const option = select.options[select.selectedIndex];

        // Auto fill defaults
        if (option.value) {
            row.querySelector('[name="description[]"]').value = option.dataset.desc;
            row.querySelector('[name="unit[]"]').value = option.dataset.unit;
            row.querySelector('[name="unit_price[]"]').value = option.dataset.price;
            calcRow(select);
        }
    }

    function calcRow(el) {
        const row = el.closest('tr');
        const qty = parseFloat(row.querySelector('.qty-input').value) || 0;
        const price = parseFloat(row.querySelector('.price-input').value) || 0;
        const total = qty * price;

        row.querySelector('.total-input').value = total.toFixed(2);
        calcGoodsTotal();
    }

    function calcGoodsTotal() {
        let total = 0;
        document.querySelectorAll('.total-input').forEach(input => {
            total += parseFloat(input.value) || 0;
        });
        const goodsInput = document.getElementById('total_goods_value');
        if(goodsInput) goodsInput.value = total.toFixed(2);
        
        calcGrandTotal();
    }

    // Costing Logic
    function addCost(data = null) {
        // Only if costs table exists - check if cost table is rendered, otherwise skip
        const tbody = document.getElementById('costsBody');
        if(!tbody) return; 

        const row = document.createElement('tr');

        row.innerHTML = `
        <td><input type="text" name="cost_name[]" class="form-control" required placeholder="e.g. Freight" value="${data ? data.cost_name : ''}"></td>
        <td>
            <select name="cost_type[]" class="form-select">
                <option value="INBOUND_TRANSPORT" ${data && data.cost_type == 'INBOUND_TRANSPORT' ? 'selected' : ''}>Inbound Transport</option>
                <option value="PACKAGING" ${data && data.cost_type == 'PACKAGING' ? 'selected' : ''}>Packaging</option>
                <option value="PRINTING" ${data && data.cost_type == 'PRINTING' ? 'selected' : ''}>Printing</option>
                <option value="QC" ${data && data.cost_type == 'QC' ? 'selected' : ''}>QC</option>
                <option value="OTHER" ${data && data.cost_type == 'OTHER' ? 'selected' : ''}>Other</option>
            </select>
        </td>
        <td>
            <select name="cost_allocation[]" class="form-select">
                <option value="BY_VALUE" ${data && data.allocation == 'BY_VALUE' ? 'selected' : ''}>By Value</option>
                <option value="BY_QTY" ${data && data.allocation == 'BY_QTY' ? 'selected' : ''}>By Quantity</option>
                <option value="NONE" ${data && data.allocation == 'NONE' ? 'selected' : ''}>None</option>
            </select>
        </td>
        <td><input type="number" name="cost_amount[]" step="0.01" class="form-control cost-input" oninput="calcCosts()" required value="${data ? data.amount : ''}"></td>
        <td class="text-center"><button type="button" class="btn btn-sm btn-danger" onclick="removeRow(this, true)">&times;</button></td>
    `;
        tbody.appendChild(row);
    }

    function calcCosts() {
        let total = 0;
        document.querySelectorAll('.cost-input').forEach(input => {
            total += parseFloat(input.value) || 0;
        });
        const costsInput = document.getElementById('total_other_charges');
        if(costsInput) costsInput.value = total.toFixed(2);
        
        calcGrandTotal();
    }

    function removeRow(btn, isCost = false) {
        btn.closest('tr').remove();
        if (isCost) calcCosts();
        else calcGoodsTotal();
    }

    function calcGrandTotal() {
        const goods = parseFloat(document.getElementById('total_goods_value').value) || 0;
        const costs = parseFloat(document.getElementById('total_other_charges').value) || 0;
        const grand = goods + costs;

        document.getElementById('grand_total').value = grand.toFixed(2);
    }
</script>
```