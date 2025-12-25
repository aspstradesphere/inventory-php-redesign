<?php
/**
 * Simple Invoice PDF Generator
 * Uses PHP's built-in capabilities for now
 * Can be enhanced with TCPDF later
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/ExportModel.php';

class InvoicePDFGenerator
{
    private $db;
    private $model;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
        $this->model = new ExportModel();
    }

    /**
     * Generate HTML for invoice (can be converted to PDF)
     */
    public function generateInvoiceHTML($invoiceId)
    {
        $invoice = $this->model->getInvoiceById($invoiceId);
        if (!$invoice) {
            throw new Exception("Invoice not found");
        }

        $lines = $invoice['lines'];
        $customer = $this->getCustomerDetails($invoice['customer_id']);
        $company = $this->getCompanySettings();

        ob_start();
        ?>
        <!DOCTYPE html>
        <html>

        <head>
            <meta charset="UTF-8">
            <title>Invoice <?= htmlspecialchars($invoice['invoice_no']) ?></title>
            <style>
                @media print {
                    .no-print {
                        display: none;
                    }
                }

                body {
                    font-family: Arial, sans-serif;
                    margin: 0;
                    padding: 20px;
                    font-size: 12px;
                }

                .invoice-container {
                    max-width: 210mm;
                    margin: 0 auto;
                    border: 1px solid #ddd;
                    padding: 20px;
                }

                .header {
                    text-align: center;
                    margin-bottom: 20px;
                    border-bottom: 2px solid #333;
                    padding-bottom: 10px;
                }

                .company-name {
                    font-size: 24px;
                    font-weight: bold;
                    color: #003399;
                    margin-bottom: 5px;
                }

                .company-seal {
                    max-width: 120px;
                    max-height: 80px;
                    margin-top: 10px;
                }

                .llpin {
                    font-size: 14px;
                    font-weight: bold;
                    margin: 5px 0;
                }

                .address {
                    font-size: 11px;
                    margin: 5px 0;
                }

                .invoice-title {
                    text-align: center;
                    font-size: 18px;
                    font-weight: bold;
                    margin: 15px 0;
                    text-decoration: underline;
                }

                .info-section {
                    display: table;
                    width: 100%;
                    margin-bottom: 15px;
                }

                .info-left,
                .info-right {
                    display: table-cell;
                    width: 50%;
                    vertical-align: top;
                }

                .info-box {
                    border: 1px solid #333;
                    padding: 10px;
                    margin: 5px;
                }

                .info-label {
                    font-weight: bold;
                    display: inline-block;
                    width: 120px;
                }

                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin: 15px 0;
                }

                th,
                td {
                    border: 1px solid #333;
                    padding: 8px;
                    text-align: left;
                }

                th {
                    background-color: #f0f0f0;
                    font-weight: bold;
                }

                .text-right {
                    text-align: right;
                }

                .text-center {
                    text-align: center;
                }

                .total-row {
                    font-weight: bold;
                    background-color: #f9f9f9;
                }

                .footer {
                    margin-top: 30px;
                    border-top: 1px solid #333;
                    padding-top: 10px;
                }

                .signature-section {
                    margin-top: 50px;
                    text-align: right;
                }

                .print-button {
                    position: fixed;
                    top: 10px;
                    right: 10px;
                    padding: 10px 20px;
                    background: #007bff;
                    color: white;
                    border: none;
                    cursor: pointer;
                    font-size: 14px;
                }
            </style>
        </head>

        <body>
            <button class="print-button no-print" onclick="window.print()">🖨️ Print Invoice</button>

            <div class="invoice-container">
                <!-- Header -->
                <div class="header">

                    <div class="company-name"><?= htmlspecialchars($company['company_name'] ?? 'APSS TradeSphere LLP') ?></div>
                    <div class="llpin">LLPIN: <?= htmlspecialchars($company['llpin'] ?? 'ACR-3640') ?></div>
                    <?php if ($company && !empty($company['gstin'])): ?>
                        <div class="address">GSTIN: <?= htmlspecialchars($company['gstin']) ?></div>
                    <?php endif; ?>
                    <div class="address">
                        <?= htmlspecialchars($company['address'] ?? 'Registered Office: Karta, Muzaffarpur, Bihar') ?>
                    </div>
                    <?php if ($company && $company['gstin']): ?>
                        <div class="address">GSTIN: <?= htmlspecialchars($company['gstin']) ?></div>
                    <?php endif; ?>
                    <div class="address">Email: <?= htmlspecialchars($company['email'] ?? 'sales@apsstradesphere.com') ?></div>
                </div>

                <div class="invoice-title">INVOICE</div>

                <!-- Invoice & Customer Info -->
                <div class="info-section">
                    <div class="info-left">
                        <div class="info-box">
                            <div><span class="info-label">Invoice No:</span>
                                <strong><?= htmlspecialchars($invoice['invoice_no']) ?></strong>
                            </div>
                            <div><span class="info-label">Date:</span> <?= date('d-M-Y', strtotime($invoice['invoice_date'])) ?>
                            </div>
                            <div><span class="info-label">Channel:</span>
                                <?= htmlspecialchars($invoice['marketplace'] ?? $invoice['channel']) ?></div>
                            <?php if ($invoice['marketplace_order_id']): ?>
                                <div><span class="info-label">Order ID:</span>
                                    <?= htmlspecialchars($invoice['marketplace_order_id']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="info-right">
                        <div class="info-box">
                            <div><strong>Bill To:</strong></div>
                            <div><?= htmlspecialchars($customer['name'] ?? 'N/A') ?></div>
                            <?php if ($customer && !empty($customer['address'])): ?>
                                <div><?= nl2br(htmlspecialchars($customer['address'])) ?></div>
                            <?php endif; ?>
                            <?php if ($customer && $customer['email']): ?>
                                <div>Email: <?= htmlspecialchars($customer['email']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Shipping Info -->
                <?php if ($invoice['port_of_loading'] || $invoice['port_of_discharge'] || $invoice['final_destination']): ?>
                    <div class="info-box">
                        <strong>Shipping Details:</strong><br>
                        <?php if ($invoice['port_of_loading']): ?>
                            Port of Loading: <?= htmlspecialchars($invoice['port_of_loading']) ?><br>
                        <?php endif; ?>
                        <?php if ($invoice['port_of_discharge']): ?>
                            Port of Discharge: <?= htmlspecialchars($invoice['port_of_discharge']) ?><br>
                        <?php endif; ?>
                        <?php if ($invoice['final_destination']): ?>
                            Final Destination: <?= htmlspecialchars($invoice['final_destination']) ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Items Table -->
                <table>
                    <thead>
                        <tr>
                            <th style="width: 5%">Sr.</th>
                            <th style="width: 30%">Description of Goods</th>
                            <th style="width: 10%">HS Code</th>
                            <th style="width: 8%">Qty</th>
                            <th style="width: 8%">Unit</th>
                            <th style="width: 10%">Unit Price</th>
                            <th style="width: 8%">Pkgs</th>
                            <th style="width: 10%">Net Wt (kg)</th>
                            <th style="width: 11%">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $srNo = 1;
                        foreach ($lines as $line):
                            $lineTotal = $line['quantity'] * $line['unit_price'];
                            ?>
                            <tr>
                                <td class="text-center"><?= $srNo++ ?></td>
                                <td><?= htmlspecialchars($line['description']) ?></td>
                                <td class="text-center"><?= htmlspecialchars($line['hs_code']) ?></td>
                                <td class="text-right"><?= number_format($line['quantity'], 2) ?></td>
                                <td class="text-center"><?= htmlspecialchars($line['unit']) ?></td>
                                <td class="text-right"><?= number_format($line['unit_price'], 2) ?></td>
                                <td class="text-center"><?= $line['packages'] ?? '-' ?></td>
                                <td class="text-right"><?= number_format($line['net_weight'], 2) ?></td>
                                <td class="text-right"><?= number_format($lineTotal, 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="total-row">
                            <td colspan="8" class="text-right">Goods Value:</td>
                            <td class="text-right"><?= number_format($invoice['total_goods_value'], 2) ?></td>
                        </tr>
                        <?php if ($invoice['other_charges'] > 0): ?>
                            <tr>
                                <td colspan="8" class="text-right">Freight & Insurance:</td>
                                <td class="text-right"><?= number_format($invoice['other_charges'], 2) ?></td>
                            </tr>
                        <?php endif; ?>
                        <?php if ($invoice['supply_type'] === 'EXPORT_WP'): ?>
                            <tr>
                                <td colspan="8" class="text-right">IGST:</td>
                                <td class="text-right"><?= number_format(array_sum(array_column($lines, 'igst_amount')), 2) ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr class="total-row" style="font-size: 14px;">
                            <td colspan="8" class="text-right">TOTAL INVOICE VALUE
                                (<?= htmlspecialchars($invoice['currency_code']) ?>):</td>
                            <td class="text-right"><?= number_format($invoice['total_invoice_value'], 2) ?></td>
                        </tr>
                    </tfoot>
                </table>

                <!-- Remarks -->
                <?php if ($invoice['remarks']): ?>
                    <div class="info-box">
                        <strong>Remarks:</strong> <?= htmlspecialchars($invoice['remarks']) ?>
                    </div>
                <?php endif; ?>

                <!-- Footer -->
                <div class="footer">
                    <div><strong>Supply Type:</strong>
                        <?= $invoice['supply_type'] === 'EXPORT_WP' ? 'Export With Payment (IGST)' : 'Export Without Payment (LUT)' ?>
                    </div>
                    <div><strong>Currency:</strong> <?= htmlspecialchars($invoice['currency_code']) ?> @
                        <?= number_format($invoice['exchange_rate'], 2) ?> INR
                    </div>
                </div>

                <!-- Signature with Company Seal -->
                <div class="signature-section">
                    <div>For <strong><?= htmlspecialchars($company['company_name'] ?? 'APSS TradeSphere LLP') ?></strong></div>
                    <?php if ($company && !empty($company['seal_image_path']) && file_exists($company['seal_image_path'])): ?>
                        <img src="<?= htmlspecialchars($company['seal_image_path']) ?>" class="company-seal" alt="Company Seal">
                    <?php endif; ?>
                    <div style="margin-top: 20px; border-top: 1px solid #333; display: inline-block; padding-top: 5px;">
                        Authorized Signatory
                    </div>
                </div>
            </div>
        </body>

        </html>
        <?php
        return ob_get_clean();
    }

    private function getCustomerDetails($customerId)
    {
        $stmt = $this->db->prepare("SELECT * FROM customers WHERE id = ?");
        $stmt->execute([$customerId]);
        return $stmt->fetch();
    }

    private function getCompanySettings()
    {
        $stmt = $this->db->query("SELECT * FROM company_profile LIMIT 1");
        return $stmt->fetch();
    }
}
