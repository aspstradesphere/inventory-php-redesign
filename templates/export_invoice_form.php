<?php
require_once __DIR__ . '/../src/ExportModel.php';
require_once __DIR__ . '/../src/ItemModel.php';

$model = new ExportModel();
$itemModel = new ItemModel();

$customers = $model->getAllCustomers();
$items = $itemModel->getAllItems();

$error = null;
$success = null;

$invoice = null;
$fromQuote = null;
if (isset($_GET['id'])) {
    $invoice = $model->getInvoiceById($_GET['id']);
} elseif (isset($_GET['from_quote'])) {
    // Load quotation data to pre-fill invoice
    require_once __DIR__ . '/../src/QuotationModel.php';
    $quoteModel = new QuotationModel();
    // Get FINAL quotations for dropdown
    $finalQuotes = $quoteModel->getFinalQuotations();

    $fromQuote = null;
    if (isset($_GET['from_quote'])) {
        $fromQuote = $quoteModel->getQuotationById($_GET['from_quote']);
    }
} else {
    // Also need quote model for the dropdown even if not pre-filling from GET
    require_once __DIR__ . '/../src/QuotationModel.php';
    $quoteModel = new QuotationModel();
    $finalQuotes = $quoteModel->getFinalQuotations();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $header = [
        'invoice_no' => $_POST['invoice_no'],
        'invoice_date' => $_POST['invoice_date'],
        'customer_id' => $_POST['customer_id'],
        'channel' => $_POST['channel'],
        'supply_type' => $_POST['supply_type'],
        'currency_code' => $_POST['currency_code'] ?? 'USD',
        'exchange_rate' => $_POST['exchange_rate'] ?? 1,
        'port_of_loading' => $_POST['port_of_loading'],
        'port_of_discharge' => $_POST['port_of_discharge'],
        'final_destination' => $_POST['final_destination'],
        'incoterm' => $_POST['incoterm'] ?? null,
        'other_charges' => $_POST['total_other_charges'] ?? 0,
        'total_goods_value' => $_POST['total_goods_value'] ?? 0,
        'total_invoice_value' => $_POST['grand_total'] ?? 0,
        'remarks' => $_POST['remarks']
    ];

    $lines = [];
    if (isset($_POST['item_id'])) {
        for ($i = 0; $i < count($_POST['item_id']); $i++) {
            if (empty($_POST['item_id'][$i]) && empty($_POST['description'][$i]))
                continue;

            $lines[] = [
                'item_id' => $_POST['item_id'][$i],
                'description' => $_POST['description'][$i],
                'hs_code' => $_POST['hs_code'][$i],
                'quantity' => $_POST['quantity'][$i],
                'unit' => $_POST['unit'][$i] ?? 'PCS',
                'unit_price' => $_POST['unit_price'][$i],
                // FIX: Handle empty packages field - convert empty string to 0
                'packages' => !empty($_POST['packages'][$i]) ? $_POST['packages'][$i] : 0,
                'net_weight' => $_POST['net_weight'][$i],
                'gross_weight' => $_POST['gross_weight'][$i],
                'igst_rate' => $_POST['igst_rate'][$i] ?? 0,
                'igst_amount' => $_POST['igst_amount'][$i] ?? 0
            ];
        }
    }

    try {
        // Check if editing existing invoice
        if (isset($_GET['id'])) {
            // Update existing invoice
            if ($model->updateInvoice($_GET['id'], $header, $lines)) {
                echo "<script>window.location.href='index.php?page=export_invoices';</script>";
                exit;
            }
        } else {
            // Creating new invoice
            if ($model->createInvoice($header, $lines)) {
                echo "<script>window.location.href='index.php?page=export_invoices';</script>";
                exit;
            }
        }
    } catch (Exception $e) {
        $error = "Error saving invoice: " . $e->getMessage();
    }
}

$nextInvNo = $invoice ? $invoice['invoice_no'] : $model->getNextInvoiceNo();
?>

<form method="POST" id="exportForm">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0"><?= $invoice ? 'Edit Invoice' : 'New Invoice' ?></h4>
        <a href="index.php?page=export_invoices" class="btn btn-outline-secondary">Back</a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <!-- QUOTATION SELECTION -->
    <div class="card mb-4 border-primary">
        <div class="card-body bg-light">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <select id="quotationSelect" class="form-select">
                        <option value="">-- Select Final Quotation --</option>
                        <?php if (!empty($finalQuotes)): ?>
                            <?php foreach ($finalQuotes as $q): ?>
                                <option value="<?= $q['id'] ?>">
                                    <?= $q['quote_no'] ?> - <?= e($q['customer_name']) ?> (<?= $q['quote_date'] ?>) - Total:
                                    <?= $q['total_quote_value'] ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="button" class="btn btn-primary w-100" onclick="loadQuotation()">
                        <i class="bi bi-check-circle"></i> Fill Invoice Details
                    </button>
                </div>
            </div>
            <div class="form-text text-muted">Select a quotation and click 'Fill' to populate details.</div>
        </div>
    </div>

    <!-- HEADER SECTION -->
    <div class="card mb-3">
        <div class="card-header bg-light fw-bold">Invoice Details</div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-3">
                    <label class="form-label">Invoice No</label>
                    <input type="text" name="invoice_no" class="form-control fw-bold" value="<?= e($nextInvNo) ?>"
                        readonly>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Date</label>
                    <input type="date" name="invoice_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Customer</label>
                    <select name="customer_id" class="form-select" required>
                        <option value="">Select Customer...</option>
                        <?php foreach ($customers as $c): ?>
                            <?php
                            $selected = '';
                            if ($invoice && $invoice['customer_id'] == $c['id']) {
                                $selected = 'selected';
                            } elseif ($fromQuote && $fromQuote['customer_id'] == $c['id']) {
                                $selected = 'selected';
                            }
                            ?>
                            <option value="<?= $c['id'] ?>" <?= $selected ?>>
                                <?= e($c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Channel</label>
                    <select name="channel" class="form-select">
                        <option value="EXPORT">Direct Export</option>
                        <option value="AMAZON">Amazon</option>
                    </select>
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-3">
                    <label class="form-label">Marketplace</label>
                    <select name="marketplace" class="form-select">
                        <option value="EXPORT">Direct Export</option>
                        <option value="AMAZON">Amazon</option>
                        <option value="FLIPKART">Flipkart</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Marketplace Order ID</label>
                    <input type="text" name="marketplace_order_id" class="form-control" placeholder="e.g. 123-456-789">
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-3">
                    <label class="form-label">Supply Type (GST)</label>
                    <select name="supply_type" id="supply_type" class="form-select" onchange="recalcAll()">
                        <option value="EXPORT_WP">Export With Payment (IGST)</option>
                        <option value="EXPORT_WO">Export W/O Payment (LUT)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Currency</label>
                    <select name="currency_code" class="form-select">
                        <?php
                        $currency = $invoice['currency_code'] ?? $fromQuote['currency_code'] ?? 'USD';
                        ?>
                        <option value="USD" <?= $currency == 'USD' ? 'selected' : '' ?>>USD ($)</option>
                        <option value="EUR" <?= $currency == 'EUR' ? 'selected' : '' ?>>EUR (€)</option>
                        <option value="GBP" <?= $currency == 'GBP' ? 'selected' : '' ?>>GBP (£)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Incoterm</label>
                    <select name="incoterm" class="form-select">
                        <option value="">Select...</option>
                        <?php
                        $incoterm = $invoice['incoterm'] ?? $fromQuote['incoterm'] ?? '';
                        ?>
                        <option value="FOB" <?= $incoterm == 'FOB' ? 'selected' : '' ?>>FOB</option>
                        <option value="CIF" <?= $incoterm == 'CIF' ? 'selected' : '' ?>>CIF</option>
                        <option value="EXW" <?= $incoterm == 'EXW' ? 'selected' : '' ?>>EXW</option>
                        <option value="DDP" <?= $incoterm == 'DDP' ? 'selected' : '' ?>>DDP</option>
                        <option value="DAP" <?= $incoterm == 'DAP' ? 'selected' : '' ?>>DAP</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Exch. Rate (INR)</label>
                    <input type="number" step="0.01" name="exchange_rate" id="exch_rate" class="form-control"
                        value="<?= $invoice['exchange_rate'] ?? $fromQuote['exchange_rate'] ?? '84.00' ?>"
                        oninput="recalcAll()">
                </div>
            </div>
        </div>
    </div>

    <!-- LOGISTICS SECTION -->
    <div class="card mb-3">
        <div class="card-header bg-light fw-bold" data-bs-toggle="collapse" data-bs-target="#logisticsCard"
            style="cursor:pointer">
            Logistics & Shipping (Click to Expand)
        </div>
        <div class="collapse show" id="logisticsCard">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <label class="form-label small">Port of Loading</label>
                        <input type="text" name="port_of_loading" class="form-control form-control-sm"
                            placeholder="e.g. Mumbai Air"
                            value="<?= e($invoice['port_of_loading'] ?? $fromQuote['port_of_loading'] ?? '') ?>">
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="form-label small">Port of Discharge</label>
                        <input type="text" name="port_of_discharge" class="form-control form-control-sm"
                            placeholder="e.g. New York"
                            value="<?= e($invoice['port_of_discharge'] ?? $fromQuote['port_of_discharge'] ?? '') ?>">
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="form-label small">Final Destination</label>
                        <input type="text" name="final_destination" class="form-control form-control-sm"
                            value="<?= e($invoice['final_destination'] ?? $fromQuote['final_destination'] ?? '') ?>">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label small">Remarks</label>
                        <input type="text" name="remarks" class="form-control form-control-sm"
                            value="<?= e($invoice['remarks'] ?? $fromQuote['remarks'] ?? '') ?>">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- LINES SECTION -->
    <div class="card">
        <div class="card-header bg-light fw-bold">Items & Calculation</div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-bordered table-sm mb-0" id="linesTable" style="font-size: 0.9rem;">
                <thead class="table-light">
                    <tr>
                        <th style="width: 20%">Item</th>
                        <th>Desc</th>
                        <th style="width: 8%">HS Code</th>
                        <th style="width: 8%">Qty</th>
                        <th style="width: 8%">Price</th>
                        <th style="width: 7%">Pkgs</th>
                        <th style="width: 7%">Net Wt</th>
                        <th style="width: 7%">Gr. Wt</th>
                        <th style="width: 8%">GST %</th>
                        <th style="width: 8%">Total</th>
                        <th style="width: 3%"></th>
                    </tr>
                </thead>
                <tbody id="linesBody">
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="9" class="text-end">Goods Value</td>
                        <td><input type="number" name="total_goods_value" id="total_goods_value"
                                class="form-control form-control-sm text-end" readonly></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td colspan="9" class="text-end">Add: Freight & Insurance</td>
                        <td><input type="number" name="total_other_charges" id="total_other_charges"
                                class="form-control form-control-sm text-end" value="0.00" oninput="recalcAll()"></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td colspan="9" class="text-end">IGST Tax</td>
                        <td><input type="number" name="total_igst" id="total_igst"
                                class="form-control form-control-sm text-end" readonly></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td colspan="9" class="text-end text-primary">Final Invoice Total</td>
                        <td><input type="number" name="grand_total" id="grand_total"
                                class="form-control form-control-sm text-end fw-bold text-primary" readonly></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
            <div class="p-2" id="addItemButtonContainer">
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="addLine()">+ Add Item</button>
            </div>
        </div>
    </div>

    <div class="d-grid mt-4 mb-5">
        <button type="submit" class="btn btn-success btn-lg">Save Invoice</button>
    </div>
</form>

<script>
    const items = <?= json_encode($items) ?>;
    const fromQuote = <?= $fromQuote ? json_encode($fromQuote) : 'null' ?>;
    const invoice = <?= $invoice ? json_encode($invoice) : 'null' ?>;

    function addLine(lockItems = false) {
        const tbody = document.getElementById('linesBody');
        const tr = document.createElement('tr');

        let opts = '<option value="">Select Item</option>';
        items.forEach(i => {
            opts += `<option value="${i.id}" data-desc="${i.name}" data-price="${i.default_sale_price}" data-unit="${i.unit}" data-hscode="${i.hs_code || ''}" data-gst="${i.gst_rate}">${i.code} - ${i.name}</option>`;
        });

        // If lockItems is true (from quotation), make item selection readonly
        const itemSelectHtml = lockItems
            ? `<input type="text" name="item_display[]" class="form-control form-control-sm" readonly>
               <input type="hidden" name="item_id[]">`
            : `<select name="item_id[]" class="form-select form-select-sm" onchange="itemChange(this)">${opts}</select>`;

        tr.innerHTML = `
        <td>${itemSelectHtml}</td>
        <td><input type="text" name="description[]" class="form-control form-control-sm" ${lockItems ? 'readonly' : ''}></td>
        <td><input type="text" name="hs_code[]" class="form-control form-control-sm"></td>
        <td><input type="number" name="quantity[]" class="form-control form-control-sm qty" step="0.01" oninput="recalcAll()"></td>
        <td><input type="number" name="unit_price[]" class="form-control form-control-sm price" step="0.01" oninput="recalcAll()"></td>
        <td><input type="number" name="packages[]" class="form-control form-control-sm"></td>
        <td><input type="number" name="net_weight[]" class="form-control form-control-sm" step="0.01"></td>
        <td><input type="number" name="gross_weight[]" class="form-control form-control-sm" step="0.01"></td>
        <td><input type="number" name="igst_rate[]" class="form-control form-control-sm gst-rate" value="0" readonly></td>
        <td><input type="number" class="form-control form-control-sm line-total" readonly>
            <input type="hidden" name="igst_amount[]" class="limit-igst"></td>
        <td>${lockItems ? '' : '<button type="button" class="btn btn-sm text-danger" onclick="this.closest(\'tr\').remove(); recalcAll()">x</button>'}</td>
    `;
        tbody.appendChild(tr);
    }


    function itemChange(select) {
        const row = select.closest('tr');
        const opt = select.options[select.selectedIndex];
        if (opt.value) {
            row.querySelector('[name="description[]"]').value = opt.dataset.desc;
            row.querySelector('[name="hs_code[]"]').value = opt.dataset.hscode;
            row.querySelector('[name="unit_price[]"]').value = opt.dataset.price;
            row.querySelector('.gst-rate').value = opt.dataset.gst;
        }
        recalcAll();
    }

    function recalcAll() {
        let supplyType = document.getElementById('supply_type').value;
        let totalGoods = 0;
        let totalIGST = 0;

        document.querySelectorAll('#linesBody tr').forEach(row => {
            const qty = parseFloat(row.querySelector('.qty').value) || 0;
            const price = parseFloat(row.querySelector('.price').value) || 0;
            const lineVal = qty * price;

            row.querySelector('.line-total').value = lineVal.toFixed(2);
            totalGoods += lineVal;

            // Tax Logic
            let gstRate = parseFloat(row.querySelector('.gst-rate').value) || 0;
            if (supplyType === 'EXPORT_WO') gstRate = 0; // LUT = No Tax

            const igstAmt = lineVal * (gstRate / 100);
            row.querySelector('.limit-igst').value = igstAmt.toFixed(2);
            totalIGST += igstAmt;
        });

        const otherCharges = parseFloat(document.getElementById('total_other_charges').value) || 0;

        document.getElementById('total_goods_value').value = totalGoods.toFixed(2);
        document.getElementById('total_igst').value = totalIGST.toFixed(2);
        document.getElementById('grand_total').value = (totalGoods + otherCharges + totalIGST).toFixed(2);
    }

    // Init - Load existing invoice lines OR quotation lines
    if (invoice && invoice.lines && invoice.lines.length > 0) {
        // ... (existing invoice load logic remains handled by PHP pre-load usually, but here we invoke addLine similarly)
        // Actually, existing logic used PHP array injection. 
        // We will keep existing logic but add the new AJAX function.
        invoice.lines.forEach(line => {
            populateLine(line);
        });
        recalcAll();
    } else if (fromQuote && fromQuote.lines && fromQuote.lines.length > 0) {
        fromQuote.lines.forEach(line => {
            populateLine(line, true);
        });
        document.getElementById('addItemButtonContainer').style.display = 'none';
        recalcAll();
    } else {
        addLine();
    }

    async function loadQuotation() {
        const quoteId = document.getElementById('quotationSelect').value;
        if (!quoteId) {
            alert("Please select a quotation first.");
            return;
        }

        if (!confirm("This will overwrite all current invoice data. Continue?")) {
            return;
        }

        try {
            // Add timestamp to prevent caching
            // Use the main index.php controller to avoid standalone file issues
            const response = await fetch(`index.php?action=get_quotation_details&id=${quoteId}&t=${new Date().getTime()}`);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const text = await response.text();
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error("JSON Parse Error:", text);
                alert("Server Error! Raw response:\n" + text.substring(0, 300));
                throw new Error("Invalid server response.");
            }

            if (data.error) {
                alert(data.error);
                return;
            }

            // Populate Header Fields
            if (data.customer_id) document.querySelector('[name="customer_id"]').value = data.customer_id;
            if (data.currency_code) document.querySelector('[name="currency_code"]').value = data.currency_code;
            if (data.exchange_rate) document.querySelector('[name="exchange_rate"]').value = data.exchange_rate;

            // Logistics
            if (data.port_of_loading) document.querySelector('[name="port_of_loading"]').value = data.port_of_loading;
            if (data.port_of_discharge) document.querySelector('[name="port_of_discharge"]').value = data.port_of_discharge;
            if (data.final_destination) document.querySelector('[name="final_destination"]').value = data.final_destination;
            if (data.incoterm) document.querySelector('[name="incoterm"]').value = data.incoterm;
            if (data.remarks) document.querySelector('[name="remarks"]').value = data.remarks;

            // Clear current lines
            document.getElementById('linesBody').innerHTML = '';

            // Populate Lines
            if (data.lines && data.lines.length > 0) {
                data.lines.forEach(line => {
                    // Map quotation line fields to invoice line fields
                    // Quotation usually has: header_id, line_no, item_id, quantity, cost_per_unit, margin_percent, price_per_unit, line_total
                    // Invoice needs: item_id, description, quantity, unit, unit_price

                    const item = items.find(i => i.id == line.item_id);
                    const mappedLine = {
                        item_id: line.item_id,
                        description: item ? item.name : '', // Default to item name if logic missing
                        item_display: item ? `${item.code} - ${item.name}` : '',
                        hs_code: item ? item.hs_code : '',
                        quantity: line.quantity,
                        unit: item ? item.unit : 'PCS',
                        unit_price: line.price_per_unit,
                        gst_rate: item ? item.gst_rate : 0
                    };

                    populateLine(mappedLine, false); // Allow editing invoice derived from quote? User said "automatic select ... and fill". Usually editable is better unless restricted. I'll make it editable for now.
                });
            } else {
                addLine();
            }

            recalcAll();
            alert("Invoice populated from Quotation " + data.quote_no + ".\n\nNote: Net/Gross weights are not stored in Quotations and must be entered manually.");

        } catch (e) {
            console.error(e);
            alert("Failed to load quotation details: " + e.message);
        }
    }

    function populateLine(line, lockItems = false) {
        addLine(lockItems);
        const lastRow = document.querySelector('#linesBody tr:last-child');

        if (line.item_id) {
            const itemInput = lastRow.querySelector('[name="item_id[]"]');
            if (itemInput) itemInput.value = line.item_id;

            // If locked (from PHP load), visual input might need setting
            const displayInput = lastRow.querySelector('[name="item_display[]"]');
            if (displayInput && line.item_display) {
                displayInput.value = line.item_display;
            } else if (displayInput && line.item_id) {
                const item = items.find(i => i.id == line.item_id);
                if (item) displayInput.value = `${item.code} - ${item.name}`;
            }
        }

        if (line.description) lastRow.querySelector('[name="description[]"]').value = line.description;
        if (line.hs_code) lastRow.querySelector('[name="hs_code[]"]').value = line.hs_code;
        if (line.quantity) lastRow.querySelector('[name="quantity[]"]').value = line.quantity;
        if (line.unit_price) lastRow.querySelector('[name="unit_price[]"]').value = line.unit_price;
        if (line.packages) lastRow.querySelector('[name="packages[]"]').value = line.packages;
        if (line.net_weight) lastRow.querySelector('[name="net_weight[]"]').value = line.net_weight;
        if (line.gross_weight) lastRow.querySelector('[name="gross_weight[]"]').value = line.gross_weight;

        // GST Rate check logic
        const gstInput = lastRow.querySelector('.gst-rate');
        if (gstInput) {
            if (line.igst_rate) gstInput.value = line.igst_rate;
            else if (line.gst_rate) gstInput.value = line.gst_rate;
        }
    }
</script>
```