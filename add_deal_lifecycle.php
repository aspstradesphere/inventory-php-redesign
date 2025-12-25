<?php
require_once __DIR__ . '/src/Database.php';

try {
    $db = Database::getInstance()->getConnection();

    echo "Adding deal lifecycle tracking...\n\n";

    // Check and add deal_status to quotations
    echo "1. Checking deal_status column in quotations...\n";
    $result = $db->query("SHOW COLUMNS FROM quotations LIKE 'deal_status'");
    if ($result->rowCount() == 0) {
        echo "   Adding deal_status column...\n";
        $db->exec("ALTER TABLE quotations 
                   ADD COLUMN deal_status ENUM(
                       'DRAFT', 'SHARED', 'FINAL', 'WON', 'INVOICED', 'PARTIAL_PAID', 'CLOSED', 'LOST'
                   ) DEFAULT 'DRAFT'");
        echo "   ✓ Column added\n";
    } else {
        echo "   ✓ Column already exists\n";
    }

    // Check and add invoice_id to quotations
    echo "\n2. Checking invoice_id in quotations...\n";
    $result = $db->query("SHOW COLUMNS FROM quotations LIKE 'invoice_id'");
    if ($result->rowCount() == 0) {
        echo "   Adding invoice_id column...\n";
        $db->exec("ALTER TABLE quotations ADD COLUMN invoice_id INT NULL");
        echo "   ✓ Column added\n";
    } else {
        echo "   ✓ Column already exists\n";
    }

    // Check and add quotation_id to export_invoices
    echo "\n3. Checking quotation_id in export_invoices...\n";
    $result = $db->query("SHOW COLUMNS FROM export_invoices LIKE 'quotation_id'");
    if ($result->rowCount() == 0) {
        echo "   Adding quotation_id column...\n";
        $db->exec("ALTER TABLE export_invoices ADD COLUMN quotation_id INT NULL");
        echo "   ✓ Column added\n";
    } else {
        echo "   ✓ Column already exists\n";
    }

    // Initialize deal_status for existing quotations
    echo "\n4. Initializing deal_status for existing quotations...\n";
    $db->exec("UPDATE quotations SET deal_status = 
               CASE 
                   WHEN status = 'SHARED' THEN 'SHARED'
                   WHEN status = 'FINAL' THEN 'FINAL'
                   WHEN status = 'WON' THEN 'WON'
                   WHEN status = 'LOST' THEN 'LOST'
                   ELSE 'DRAFT'
               END
               WHERE deal_status = 'DRAFT' OR deal_status IS NULL");
    echo "   ✓ Initialized\n";

    echo "\n✅ Deal lifecycle tracking enabled!\n\n";
    echo "Deal Status Flow:\n";
    echo "  DRAFT → SHARED → FINAL → WON → INVOICED → PARTIAL_PAID → CLOSED\n";
    echo "                            ↓\n";
    echo "                          LOST\n\n";
    echo "When payment is complete, quotation will be marked as CLOSED.\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
