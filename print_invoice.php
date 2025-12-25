<?php
/**
 * Generate and display invoice as printable HTML
 */

require_once __DIR__ . '/src/InvoicePDFGenerator.php';

if (!isset($_GET['id'])) {
    die('Invoice ID required');
}

$invoiceId = $_GET['id'];

try {
    $generator = new InvoicePDFGenerator();
    $html = $generator->generateInvoiceHTML($invoiceId);
    echo $html;
} catch (Exception $e) {
    echo "<h2>Error</h2>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
}
