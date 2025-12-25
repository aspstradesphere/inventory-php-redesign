<?php
require_once __DIR__ . '/../src/QuotationModel.php';
require_once __DIR__ . '/../src/ItemModel.php';
require_once __DIR__ . '/../src/ExportModel.php'; // For customer list

$model = new QuotationModel();
$itemModel = new ItemModel();
$exportModel = new ExportModel(); // Helper for customers

$customers = $exportModel->getAllCustomers();
$items = $itemModel->getAllItems();

// Inject Average Cost and Stock Availability into items for JS
require_once __DIR__ . '/../src/InventoryReservationModel.php';
$reservationModel = new InventoryReservationModel();

foreach ($items as &$item) {
    $item['avg_cost'] = $itemModel->getAverageLandedCost($item['id']);
    $item['available_stock'] = $reservationModel->getAvailableStock($item['id']);
}
unset($item); // Break ref

$error = null;
$success = null;

$quote = null;
if (isset($_GET['id'])) {
    $quote = $model->getQuotationById($_GET['id']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $header = [
        'quote_no' => $_POST['quote_no'],
        'quote_date' => $_POST['quote_date'],
        'customer_id' => $_POST['customer_id'],
        'currency_code' => $_POST['currency_code'] ?? 'USD',
        'exchange_rate' => $_POST['exchange_rate'] ?? 1,
        'port_of_loading' => $_POST['port_of_loading'] ?? null,
        'port_of_discharge' => $_POST['port_of_discharge'] ?? null,
        'final_destination' => $_POST['final_destination'] ?? null,
        'incoterm' => $_POST['incoterm'] ?? null,
        'payment_terms' => $_POST['payment_terms'] ?? null,
        'other_charges' => $_POST['total_other_charges'] ?? 0,
        'total_goods_value' => $_POST['total_goods_value'] ?? 0,
        'total_quote_value' => $_POST['grand_total'] ?? 0,
        'remarks' => $_POST['remarks'] ?? null
    ];

    $lines = [];
    if (isset($_POST['item_id'])) {
        for ($i = 0; $i < count($_POST['item_id']); $i++) {
            if (empty($_POST['item_id'][$i]) && empty($_POST['description'][$i]))
                continue;

            $lines[] = [
                'item_id' => $_POST['item_id'][$i],
                'description' => $_POST['description'][$i],
                'quantity' => $_POST['quantity'][$i],
                'unit' => $_POST['unit'][$i],
                'cost_price' => $_POST['cost_price'][$i] ?? 0,
                'margin_percent' => $_POST['margin_percent'][$i] ?? 0,
                'unit_price' => $_POST['unit_price'][$i],
                'amount' => $_POST['amount'][$i]
            ];
        }
    }

    try {
        if ($quote) {
            // Update existing quotation
            if ($model->updateQuotation($quote['id'], $header, $lines)) {
                echo "<script>window.location.href='index.php?page=quotations';</script>";
                exit;
            }
        } else {
            // Create new quotation
            if ($model->createQuotation($header, $lines)) {
                echo "<script>window.location.href='index.php?page=quotations';</script>";
                exit;
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
        // Keep the form data for user to correct
    }
}

$nextQuoteNo = $quote ? $quote['quote_no'] : $model->getNextQuoteNo();
$isLocked = $quote && in_array($quote['status'], ['WON', 'LOST']);
$currentStatus = $quote['status'] ?? 'SHARED';
?>

<style>
    .tooltip-icon {
        cursor: help;
        color: #6c757d;
        font-size: 0.875rem;
    }
    .field-readonly {
        background-color: #f8f9fa !important;
        cursor: not-allowed;
    }
    .margin-warning {
        border: 2px solid #ffc107 !important;
        background-color: #fff3cd !important;
    }
    .margin-danger {
        border: 2px solid #dc3545 !important;
        background-color: #f8d7da !important;
    }
    .margin-info {
        border: 2px solid #0dcaf0 !important;
        background-color: #cff4fc !important;
    }
    .quick-margin-btn {
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
        margin: 0 0.125rem;
    }
    /* Wider dropdown menus */
    .dropdown-menu,
    .btn-group .dropdown-menu {
        min-width: 220px !important;
        width: auto !important;
    }
    
    .dropdown-menu .dropdown-item {
        white-space: nowrap !important;
    }
</style>

<form method="POST" id="quoteForm">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0 d-inline"><?= $quote ? 'Edit Quotation' : 'New Quotation' ?></h4>
            <?php if ($quote): ?>
                <?php
                $badge = 'secondary';
                if ($currentStatus === 'FINAL') $badge = 'info';
                if ($currentStatus === 'WON') $badge = 'success';
                if ($currentStatus === 'LOST') $badge = 'danger';
                ?>
                <span class="badge bg-<?= $badge ?> ms-2"><?= $currentStatus ?></span>
            <?php endif; ?>
        </div>
        <a href="index.php?page=quotations" class="btn btn-outline-secondary">Back</a>
    </div>

    <?php if ($isLocked): ?>
        <div class="alert alert-warning">
            <i class="bi bi-lock-fill"></i> This quotation is locked and cannot be edited (Status: <?= $currentStatus ?>)
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <h6 class="alert-heading"><i class="bi bi-exclamation-triangle-fill"></i> Error Saving Quotation</h6>
            <p class="mb-0" style="white-space: pre-line;"><?= htmlspecialchars($error) ?></p>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- HEADER -->
    <div class="card mb-3">
        <div class="card-header bg-light fw-bold">Quotation Details</div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-3">
                    <label class="form-label">Quote No</label>
                    <input type="text" name="quote_no" class="form-control fw-bold" value="<?= e($nextQuoteNo) ?>"
                        readonly>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Date</label>
                    <input type="date" name="quote_date" class="form-control" 
                        value="<?= $quote ? e($quote['quote_date']) : date('Y-m-d') ?>" 
                        required <?= $isLocked ? 'disabled' : '' ?>>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Customer</label>
                    <select name="customer_id" class="form-select" required <?= $isLocked ? 'disabled' : '' ?>>
                        <option value="">Select Customer...</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= ($quote && $quote['customer_id'] == $c['id']) ? 'selected' : '' ?>>
                                <?= e($c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Remarks</label>
                    <input type="text" name="remarks" class="form-control" 
                        placeholder="Optional notes" 
                        value="<?= $quote ? e($quote['remarks'] ?? '') : '' ?>"
                        <?= $isLocked ? 'disabled' : '' ?>>
                </div>
            </div>
            <div class="row">
                <div class="col-md-3">
                    <label class="form-label small">Destination Country</label>
                    <input type="text" name="final_destination" class="form-control form-control-sm"
                        value="<?= $quote ? e($quote['final_destination'] ?? '') : '' ?>"
                        <?= $isLocked ? 'disabled' : '' ?>>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Destination Port</label>
                    <input type="text" name="port_of_discharge" class="form-control form-control-sm"
                        value="<?= $quote ? e($quote['port_of_discharge'] ?? '') : '' ?>"
                        <?= $isLocked ? 'disabled' : '' ?>>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Incoterm</label>
                    <select name="incoterm" class="form-select form-select-sm" <?= $isLocked ? 'disabled' : '' ?>>
                        <option value="FOB" <?= ($quote && $quote['incoterm'] == 'FOB') ? 'selected' : '' ?>>FOB</option>
                        <option value="CIF" <?= ($quote && $quote['incoterm'] == 'CIF') ? 'selected' : '' ?>>CIF</option>
                        <option value="EXW" <?= ($quote && $quote['incoterm'] == 'EXW') ? 'selected' : '' ?>>EXW</option>
                        <option value="DDP" <?= ($quote && $quote['incoterm'] == 'DDP') ? 'selected' : '' ?>>DDP</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Currency & Exchange Rate</label>
                    <div class="input-group input-group-sm">
                        <select name="currency_code" id="currency_code" class="form-select" <?= $isLocked ? 'disabled' : '' ?>>
                            <option value="USD" <?= ($quote && $quote['currency_code'] == 'USD') ? 'selected' : '' ?>>USD</option>
                            <option value="EUR" <?= ($quote && $quote['currency_code'] == 'EUR') ? 'selected' : '' ?>>EUR</option>
                            <option value="INR" <?= ($quote && $quote['currency_code'] == 'INR') ? 'selected' : '' ?>>INR</option>
                        </select>
                        <input type="number" step="0.01" name="exchange_rate" class="form-control"
                            value="<?= $quote ? e($quote['exchange_rate']) : '1.00' ?>"
                            <?= $isLocked ? 'disabled' : '' ?>>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- LINES -->
    <div class="card">
        <div class="card-header bg-light fw-bold d-flex justify-content-between align-items-center">
            <span>Items & Cost Analysis</span>
            <div>
                <span class="text-muted small me-3">Quick Margin Presets:</span>
                <button type="button" class="btn btn-outline-primary quick-margin-btn" onclick="applyMarginToAll(10)" <?= $isLocked ? 'disabled' : '' ?>>10%</button>
                <button type="button" class="btn btn-outline-primary quick-margin-btn" onclick="applyMarginToAll(20)" <?= $isLocked ? 'disabled' : '' ?>>20%</button>
                <button type="button" class="btn btn-outline-primary quick-margin-btn" onclick="applyMarginToAll(30)" <?= $isLocked ? 'disabled' : '' ?>>30%</button>
                <button type="button" class="btn btn-outline-primary quick-margin-btn" onclick="applyMarginToAll(50)" <?= $isLocked ? 'disabled' : '' ?>>50%</button>
            </div>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 28%">Item</th>
                        <th>Description</th>
                        <th style="width: 10%">Qty</th>
                        <th style="width: 13%" class="bg-warning-subtle" title="Weighted average landed cost from purchases">
                            Landed Cost 
                            <i class="bi bi-info-circle tooltip-icon" data-bs-toggle="tooltip" data-bs-placement="top" 
                               title="Weighted average LANDED cost (factoring in freight, packaging, etc.) from purchases"></i>
                        </th>
                        <th style="width: 8%" class="bg-success-subtle">
                            Margin % 
                            <i class="bi bi-info-circle tooltip-icon" data-bs-toggle="tooltip" data-bs-placement="top" 
                               title="Profit margin percentage - auto-calculates selling price"></i>
                        </th>
                        <th style="width: 11%" class="bg-primary-subtle">
                            Sell Price 
                            <i class="bi bi-info-circle tooltip-icon" data-bs-toggle="tooltip" data-bs-placement="top" 
                               title="Selling price - auto-calculates margin when changed"></i>
                        </th>
                        <th style="width: 11%">Total</th>
                        <th style="width: 5%"></th>
                    </tr>
                </thead>
                <tbody id="linesBody">
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr class="table-warning">
                        <td colspan="6" class="text-end">
                            Total Landed Cost 
                            <i class="bi bi-info-circle tooltip-icon" data-bs-toggle="tooltip" data-bs-placement="top" 
                               title="Total landed cost of all items"></i>
                        </td>
                        <td><input type="number" id="total_cost"
                                class="form-control form-control-sm text-end bg-warning-subtle fw-bold field-readonly" readonly tabindex="-1"></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td colspan="6" class="text-end">Total Goods Value (Selling Price)</td>
                        <td><input type="number" name="total_goods_value" id="total_goods_value"
                                class="form-control form-control-sm text-end field-readonly" readonly tabindex="-1"></td>
                        <td></td>
                    </tr>
                    <tr class="table-success">
                        <td colspan="6" class="text-end">
                            Gross Profit 
                            <i class="bi bi-info-circle tooltip-icon" data-bs-toggle="tooltip" data-bs-placement="top" 
                               title="Difference between selling price and cost"></i>
                        </td>
                        <td><input type="number" id="gross_profit"
                                class="form-control form-control-sm text-end bg-success-subtle fw-bold field-readonly" readonly tabindex="-1"></td>
                        <td></td>
                    </tr>
                    <tr class="table-info">
                        <td colspan="6" class="text-end">
                            Profit Margin % 
                            <i class="bi bi-info-circle tooltip-icon" data-bs-toggle="tooltip" data-bs-placement="top" 
                               title="Overall profit margin for this quotation"></i>
                        </td>
                        <td><input type="text" id="profit_margin_pct"
                                class="form-control form-control-sm text-end bg-info-subtle fw-bold field-readonly" readonly tabindex="-1"></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td colspan="6" class="text-end">Add: Freight & Other Charges</td>
                        <td><input type="number" name="total_other_charges" id="total_other_charges"
                                class="form-control form-control-sm text-end" value="<?= $quote ? e($quote['other_charges'] ?? 0) : '0.00' ?>" 
                                oninput="recalcAll()" <?= $isLocked ? 'disabled' : '' ?>></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td colspan="6" class="text-end text-primary">Grand Total (Quote Value)</td>
                        <td><input type="number" name="grand_total" id="grand_total"
                                class="form-control form-control-sm text-end fw-bold text-primary field-readonly" readonly tabindex="-1"></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
            <div class="p-2">
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="addLine()" 
                    accesskey="a" <?= $isLocked ? 'disabled' : '' ?>>
                    + Add Item <span class="text-muted small">(Alt+A)</span>
                </button>
            </div>
        </div>
    </div>

    <?php if (!$isLocked): ?>
    <div class="d-grid mt-4 mb-5">
        <button type="submit" class="btn btn-success btn-lg" onclick="return validateForm()">Save Quotation</button>
    </div>
    <?php endif; ?>
</form>

<script>
    const items = <?= json_encode($items) ?>;
    const isLocked = <?= $isLocked ? 'true' : 'false' ?>;
    const existingQuote = <?= $quote ? json_encode($quote) : 'null' ?>;

    // Initialize Bootstrap tooltips
    document.addEventListener('DOMContentLoaded', function() {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Load existing quotation data if editing
        if (existingQuote && existingQuote.lines) {
            existingQuote.lines.forEach(line => {
                addLine(line);
            });
        } else {
            // Add one empty line for new quotation
            addLine();
        }
    });

    function addLine(existingData = null) {
        const tbody = document.getElementById('linesBody');
        const tr = document.createElement('tr');

        let opts = '<option value="">Select Item</option>';
        items.forEach(i => {
            const selected = existingData && existingData.item_id == i.id ? 'selected' : '';
            const stockInfo = i.available_stock !== undefined ? ` (Stock: ${i.available_stock})` : '';
            opts += `<option value="${i.id}" data-desc="${i.name}" data-unit="${i.unit}" data-cost="${i.avg_cost}" data-stock="${i.available_stock}" ${selected}>${i.code} - ${i.name}${stockInfo}</option>`;
        });

        const disabled = isLocked ? 'disabled' : '';
        
        tr.innerHTML = `
        <td><select name="item_id[]" class="form-select form-select-sm" onchange="itemChange(this)" ${disabled}>${opts}</select></td>
        <td><input type="text" name="description[]" class="form-control form-control-sm" value="${existingData ? existingData.description : ''}" ${disabled}></td>
        <td>
            <input type="number" name="quantity[]" class="form-control form-control-sm qty" value="${existingData ? existingData.quantity : ''}" oninput="recalcLine(this); validateStock(this)" ${disabled}>
            <small class="stock-info text-muted" style="font-size: 0.7rem;"></small>
        </td>
        <td>
            <div class="input-group input-group-sm">
                <input type="number" name="cost_price[]" class="form-control form-control-sm cost bg-warning-subtle field-readonly" value="${existingData ? existingData.cost_price : ''}" readonly tabindex="-1">
                <span class="input-group-text bg-light text-muted small">/ <span class="unit-disp">${existingData ? existingData.unit : '-'}</span></span>
            </div>
            <input type="hidden" name="unit[]" class="unit" value="${existingData ? existingData.unit : ''}">
            <input type="hidden" class="available-stock" value="">
        </td>
        <td>
            <input type="number" name="margin_percent[]" class="form-control form-control-sm margin bg-success-subtle" step="0.1" value="${existingData ? existingData.margin_percent : ''}" oninput="marginChanged(this)" ${disabled}>
            <span class="margin-warning-icon" style="display:none;"><i class="bi bi-exclamation-triangle text-warning"></i></span>
        </td>
        <td><input type="number" name="unit_price[]" class="form-control form-control-sm price bg-primary-subtle fw-bold" step="0.01" value="${existingData ? existingData.unit_price : ''}" oninput="priceChanged(this)" ${disabled}></td>
        <td><input type="number" name="amount[]" class="form-control form-control-sm line-total field-readonly" value="${existingData ? existingData.amount : ''}" readonly tabindex="-1"></td>
        <td><button type="button" class="btn btn-sm text-danger" onclick="removeLine(this)" ${disabled}>×</button></td>
    `;
        tbody.appendChild(tr);

        // If existing data and item was selected, trigger item change to populate fields
        if (existingData && existingData.item_id) {
            const select = tr.querySelector('select[name="item_id[]"]');
            itemChange(select);
            // Restore the values after itemChange
            tr.querySelector('.margin').value = existingData.margin_percent;
            tr.querySelector('.price').value = existingData.unit_price;
        }

        recalcAll();
        
        // Focus on first input if not loading existing data
        if (!existingData && !isLocked) {
            tr.querySelector('select').focus();
        }
    }

    function removeLine(btn) {
        if (confirm('Remove this line?')) {
            btn.closest('tr').remove();
            recalcAll();
        }
    }

    function itemChange(select) {
        const row = select.closest('tr');
        const opt = select.options[select.selectedIndex];
        if (opt.value) {
            row.querySelector('[name="description[]"]').value = opt.dataset.desc;
            row.querySelector('.unit').value = opt.dataset.unit;
            row.querySelector('.unit-disp').innerText = opt.dataset.unit;
            row.querySelector('.cost').value = opt.dataset.cost;
            
            // Store and display available stock
            const availableStock = parseFloat(opt.dataset.stock) || 0;
            row.querySelector('.available-stock').value = availableStock;
            row.querySelector('.stock-info').innerHTML = `<i class="bi bi-box-seam"></i> Available: <strong>${availableStock}</strong>`;
            
            // Validate current quantity
            const qtyInput = row.querySelector('.qty');
            if (qtyInput.value) {
                validateStock(qtyInput);
            }
            
            recalcLine(select);
        } else {
            row.querySelector('.stock-info').innerHTML = '';
            row.querySelector('.available-stock').value = '';
        }
    }

    function marginChanged(input) {
        const row = input.closest('tr');
        const cost = parseFloat(row.querySelector('.cost').value) || 0;
        const margin = parseFloat(input.value) || 0;

        // Visual warning for unusual margins
        input.classList.remove('margin-warning', 'margin-danger', 'margin-info');
        if (margin < 0) {
            input.classList.add('margin-danger');
        } else if (margin > 100) {
            input.classList.add('margin-info');
        } else if (margin < 5) {
            input.classList.add('margin-warning');
        }

        // Price = Cost + (Cost * Margin / 100)
        const price = cost * (1 + (margin / 100));
        row.querySelector('.price').value = price.toFixed(2);

        recalcLine(input);
    }

    function priceChanged(input) {
        const row = input.closest('tr');
        const cost = parseFloat(row.querySelector('.cost').value) || 0;
        const price = parseFloat(input.value) || 0;

        if (cost > 0) {
            // Margin = ((Price - Cost) / Cost) * 100
            const margin = ((price - cost) / cost) * 100;
            const marginInput = row.querySelector('.margin');
            marginInput.value = margin.toFixed(2);
            
            // Apply visual warnings
            marginInput.classList.remove('margin-warning', 'margin-danger', 'margin-info');
            if (margin < 0) {
                marginInput.classList.add('margin-danger');
            } else if (margin > 100) {
                marginInput.classList.add('margin-info');
            } else if (margin < 5) {
                marginInput.classList.add('margin-warning');
            }
        }

        recalcLine(input);
    }

    function recalcLine(el) {
        const row = el.closest('tr');
        const qty = parseFloat(row.querySelector('.qty').value) || 0;
        const price = parseFloat(row.querySelector('.price').value) || 0;
        const total = qty * price;

        row.querySelector('.line-total').value = total.toFixed(2);
        recalcAll();
    }

    function recalcAll() {
        let totalGoods = 0;
        let totalCost = 0;

        document.querySelectorAll('#linesBody tr').forEach(row => {
            const lineTotal = parseFloat(row.querySelector('.line-total').value) || 0;
            const qty = parseFloat(row.querySelector('.qty').value) || 0;
            const cost = parseFloat(row.querySelector('.cost').value) || 0;

            totalGoods += lineTotal;
            totalCost += (qty * cost);
        });

        const other = parseFloat(document.getElementById('total_other_charges').value) || 0;
        const grossProfit = totalGoods - totalCost;
        const profitMarginPct = totalCost > 0 ? ((grossProfit / totalCost) * 100) : 0;

        document.getElementById('total_cost').value = totalCost.toFixed(2);
        document.getElementById('total_goods_value').value = totalGoods.toFixed(2);
        document.getElementById('gross_profit').value = grossProfit.toFixed(2);
        document.getElementById('profit_margin_pct').value = profitMarginPct.toFixed(2) + '%';
        document.getElementById('grand_total').value = (totalGoods + other).toFixed(2);

        // Visual indicator for negative profit
        const profitField = document.getElementById('gross_profit');
        if (grossProfit < 0) {
            profitField.classList.remove('bg-success-subtle');
            profitField.classList.add('bg-danger-subtle', 'text-danger');
        } else {
            profitField.classList.remove('bg-danger-subtle', 'text-danger');
            profitField.classList.add('bg-success-subtle');
        }
    }

    function applyMarginToAll(margin) {
        if (!confirm(`Apply ${margin}% margin to all items?`)) return;
        
        document.querySelectorAll('#linesBody tr').forEach(row => {
            const marginInput = row.querySelector('.margin');
            if (marginInput && !marginInput.disabled) {
                marginInput.value = margin;
                marginChanged(marginInput);
            }
        });
    }

    function validateStock(qtyInput) {
        const row = qtyInput.closest('tr');
        const availableStock = parseFloat(row.querySelector('.available-stock').value) || 0;
        const requestedQty = parseFloat(qtyInput.value) || 0;
        const stockInfo = row.querySelector('.stock-info');
        
        if (requestedQty > availableStock) {
            qtyInput.classList.add('border-danger');
            stockInfo.innerHTML = `<i class="bi bi-exclamation-triangle text-danger"></i> <strong class="text-danger">Insufficient stock! Available: ${availableStock}</strong>`;
            stockInfo.classList.add('text-danger');
        } else if (requestedQty > 0) {
            qtyInput.classList.remove('border-danger');
            stockInfo.innerHTML = `<i class="bi bi-box-seam text-success"></i> Available: <strong>${availableStock}</strong>`;
            stockInfo.classList.remove('text-danger');
        }
    }

    function validateForm() {
        const customerSelect = document.querySelector('[name="customer_id"]');
        if (!customerSelect.value) {
            alert('Please select a customer');
            customerSelect.focus();
            return false;
        }

        const lineCount = document.querySelectorAll('#linesBody tr').length;
        if (lineCount === 0) {
            alert('Please add at least one line item');
            return false;
        }

        // Check if any line has data
        let hasValidLine = false;
        let stockErrors = [];
        
        document.querySelectorAll('#linesBody tr').forEach(row => {
            const qty = parseFloat(row.querySelector('.qty').value) || 0;
            const price = parseFloat(row.querySelector('.price').value) || 0;
            const availableStock = parseFloat(row.querySelector('.available-stock').value) || 0;
            const itemSelect = row.querySelector('select[name="item_id[]"]');
            const itemName = itemSelect.options[itemSelect.selectedIndex]?.text || 'Unknown item';
            
            if (qty > 0 && price > 0) {
                hasValidLine = true;
                
                // Check stock availability
                if (qty > availableStock) {
                    stockErrors.push(`${itemName}: Requested ${qty}, Available ${availableStock}`);
                }
            }
        });

        if (!hasValidLine) {
            alert('Please enter quantity and price for at least one item');
            return false;
        }

        // Check for stock errors
        if (stockErrors.length > 0) {
            alert('Insufficient stock for the following items:\n\n' + stockErrors.join('\n') + '\n\nPlease adjust quantities or remove items.');
            return false;
        }

        // Warn about negative overall margin
        const grossProfit = parseFloat(document.getElementById('gross_profit').value) || 0;
        if (grossProfit < 0) {
            return confirm('Warning: This quotation has a negative profit margin. Are you sure you want to continue?');
        }

        return true;
    }

    // Keyboard shortcut for adding line (Alt+A is handled by accesskey attribute)
</script>
