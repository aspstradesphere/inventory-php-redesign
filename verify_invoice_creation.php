<?php
// verify_invoice_creation.php
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/QuotationModel.php';
require_once __DIR__ . '/src/ExportModel.php';
require_once __DIR__ . '/src/ItemModel.php';

try {
    $db = Database::getInstance()->getConnection();
    // $db->beginTransaction(); // Models handle their own transactions

    echo "1. Creating Test Quotation...\n";
    $qModel = new QuotationModel();
    $iModel = new ItemModel();
    $eModel = new ExportModel();

    // Ensure we have an item
    $items = $iModel->getAllItems();
    if (empty($items)) {
        throw new Exception("No items in DB to test with.");
    }
    $item = $items[0];

    // Create Quote
    $quoteId = $qModel->createQuotation([
        'quote_no' => 'TEST-Q-' . time(),
        'quote_date' => date('Y-m-d'),
        'customer_id' => 1, // Assuming customer 1 exists
        'currency_code' => 'USD',
        'exchange_rate' => 84,
        'port_of_loading' => 'Test Port',
        'final_destination' => 'Test Dest',
        'total_goods_value' => 100,
        'total_quote_value' => 100
    ], [
        [
            'item_id' => $item['id'],
            'quantity' => 10,
            'unit_price' => 10,
            'amount' => 100,
            'cost_price' => 5
        ]
    ]);
    echo "   Quotation created. ID: $quoteId\n";

    // Update status to FINAL so it appears in the list
    $qModel->updateStatus($quoteId, 'FINAL');
    echo "   Quotation status set to FINAL.\n";

    // 2. Simulate Frontend fetching the quote
    echo "2. Simulating Frontend API call...\n";
    // We already verified the API output, so here we use the model directly to get the data
    // simulating what the JS would receive and put into the form.
    $quoteData = $qModel->getQuotationById($quoteId);

    // 3. Simulate Form Submission (POST)
    echo "3. Simulating Invoice Form Submission...\n";
    $invoiceHeader = [
        'invoice_no' => 'TEST-INV-' . time(),
        'invoice_date' => date('Y-m-d'),
        'customer_id' => $quoteData['customer_id'],
        'channel' => 'EXPORT',
        'supply_type' => 'EXPORT_WP',
        'currency_code' => $quoteData['currency_code'],
        'exchange_rate' => $quoteData['exchange_rate'],
        'port_of_loading' => $quoteData['port_of_loading'],
        'port_of_discharge' => 'Test Discharge',
        'final_destination' => $quoteData['final_destination'],
        'incoterm' => 'FOB',
        'other_charges' => 0,
        'total_goods_value' => $quoteData['total_goods_value'],
        'total_invoice_value' => $quoteData['total_quote_value'],
        'remarks' => 'Generated from Test Quote'
    ];

    $invoiceLines = [];
    foreach ($quoteData['lines'] as $ql) {
        $invoiceLines[] = [
            'item_id' => $ql['item_id'],
            'description' => $ql['item_name'], // In real app, JS maps this
            'hs_code' => $ql['item_code'],     // JS maps this
            'quantity' => $ql['quantity'],
            'unit' => 'PCS',
            'unit_price' => $ql['price_per_unit'],
            'packages' => 1,
            'net_weight' => 1,
            'gross_weight' => 1.1,
            'igst_rate' => 0,
            'igst_amount' => 0
        ];
    }

    $eModel->createInvoice($invoiceHeader, $invoiceLines);
    echo "   Invoice created successfully via ExportModel.\n";

    // 4. Verify in DB
    echo "4. Verifying Invoice in Database...\n";
    $inv = $eModel->getInvoiceByNo($invoiceHeader['invoice_no']);
    if (!$inv) {
        throw new Exception("Invoice not found in DB!");
    }

    echo "   SUCCESS: Invoice found. ID: " . $inv['id'] . "\n";
    echo "   Invoice Total: " . $inv['total_invoice_value'] . "\n";

    if ($inv['total_invoice_value'] == 100) {
        echo "   Verification PASSED.\n";
    } else {
        echo "   Verification FAILED: Total mismatch.\n";
    }

    // $db->rollBack(); // Cleanup manually if needed, or leave for inspection
    echo "5. End of test.\n";

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    // if (isset($db)) $db->rollBack();
}
