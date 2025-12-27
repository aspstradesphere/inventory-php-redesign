<?php

class ExportModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAllInvoices()
    {
        $sql = "SELECT ei.*, c.name as customer_name,
                ei.payment_status, ei.total_paid, ei.balance_due
                FROM export_invoices ei 
                JOIN customers c ON ei.customer_id = c.id 
                ORDER BY ei.invoice_date DESC, ei.invoice_no DESC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function getNextInvoiceNo()
    {
        $stmt = $this->db->query("SELECT invoice_no FROM export_invoices ORDER BY id DESC LIMIT 1");
        $last = $stmt->fetch();

        if ($last && preg_match('/EXP-(\d+)/', $last['invoice_no'], $matches)) {
            $nextNum = intval($matches[1]) + 1;
            return 'EXP-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
        }

        return 'EXP-0001';
    }

    public function getInvoiceById($id)
    {
        $stmt = $this->db->prepare("SELECT ei.*, c.name as customer_name 
                                    FROM export_invoices ei 
                                    LEFT JOIN customers c ON ei.customer_id = c.id 
                                    WHERE ei.id = ?");
        $stmt->execute([$id]);
        $header = $stmt->fetch();

        if ($header) {
            $stmtLines = $this->db->prepare("SELECT eil.*, i.name as item_name, i.code as item_code 
                                             FROM export_invoice_lines eil 
                                             LEFT JOIN items i ON eil.item_id = i.id 
                                             WHERE invoice_id = ? ORDER BY line_no ASC");
            $stmtLines->execute([$id]);
            $header['lines'] = $stmtLines->fetchAll();
        }
        return $header;
    }

    public function getInvoiceByNo($invoiceNo)
    {
        $stmt = $this->db->prepare("SELECT id FROM export_invoices WHERE invoice_no = ?");
        $stmt->execute([$invoiceNo]);
        $id = $stmt->fetchColumn();
        return $id ? $this->getInvoiceById($id) : null;
    }

    public function getCustomerName($id)
    {
        $stmt = $this->db->prepare("SELECT name FROM customers WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetchColumn();
    }

    public function getAllCustomers()
    {
        $stmt = $this->db->query("SELECT * FROM customers WHERE is_active = 1 ORDER BY name ASC");
        return $stmt->fetchAll();
    }

    public function createInvoice($data, $lines)
    {
        try {
            $this->db->beginTransaction();

            // 1. Insert Header
            $sqlHeader = "INSERT INTO export_invoices (
                invoice_no, invoice_date, customer_id, channel, marketplace, 
                marketplace_order_id, buyer_reference, consignee, notify_party, 
                port_of_loading, port_of_discharge, final_destination, incoterm, 
                payment_terms,
                currency_code, exchange_rate, 
                total_goods_value, freight_amount, insurance_amount, other_charges, 
                total_invoice_value, supply_type, place_of_supply, 
                total_taxable_value, total_igst, total_cgst, total_sgst, 
                total_invoice_value_with_tax, remarks, status,
                payment_status, total_paid, balance_due
            ) VALUES (
                :invoice_no, :invoice_date, :customer_id, :channel, :marketplace, 
                :marketplace_order_id, :buyer_reference, :consignee, :notify_party, 
                :port_of_loading, :port_of_discharge, :final_destination, :incoterm, 
                :payment_terms,
                :currency_code, :exchange_rate, 
                :total_goods_value, :freight_amount, :insurance_amount, :other_charges, 
                :total_invoice_value, :supply_type, :place_of_supply, 
                :total_taxable_value, :total_igst, :total_cgst, :total_sgst, 
                :total_invoice_value_with_tax, :remarks, 'OPEN',
                'unpaid', 0, :balance_due
            )";

            $stmt = $this->db->prepare($sqlHeader);
            $stmt->execute([
                ':invoice_no' => $data['invoice_no'],
                ':invoice_date' => $data['invoice_date'],
                ':customer_id' => $data['customer_id'],
                ':channel' => $data['channel'],
                ':marketplace' => $data['marketplace'] ?? null,
                ':marketplace_order_id' => $data['marketplace_order_id'] ?? null,
                ':buyer_reference' => $data['buyer_reference'] ?? null,
                ':consignee' => $data['consignee'] ?? null,
                ':notify_party' => $data['notify_party'] ?? null,
                ':port_of_loading' => $data['port_of_loading'] ?? null,
                ':port_of_discharge' => $data['port_of_discharge'] ?? null,
                ':final_destination' => $data['final_destination'] ?? null,
                ':incoterm' => $data['incoterm'] ?? null,
                ':payment_terms' => $data['payment_terms'] ?? null,
                ':currency_code' => $data['currency_code'] ?? 'USD',
                ':exchange_rate' => $data['exchange_rate'] ?? 1,
                ':total_goods_value' => $data['total_goods_value'] ?? 0,
                ':freight_amount' => $data['freight_amount'] ?? 0,
                ':insurance_amount' => $data['insurance_amount'] ?? 0,
                ':other_charges' => $data['other_charges'] ?? 0,
                ':total_invoice_value' => $data['total_invoice_value'] ?? 0,
                ':supply_type' => $data['supply_type'],
                ':place_of_supply' => $data['place_of_supply'] ?? null,
                ':total_taxable_value' => $data['total_taxable_value'] ?? 0,
                ':total_igst' => $data['total_igst'] ?? 0,
                ':total_cgst' => $data['total_cgst'] ?? 0,
                ':total_sgst' => $data['total_sgst'] ?? 0,
                ':total_invoice_value_with_tax' => $data['total_invoice_value_with_tax'] ?? 0,
                ':remarks' => $data['remarks'] ?? null,
                ':balance_due' => $data['total_invoice_value'] ?? 0
            ]);
            $invoiceId = $this->db->lastInsertId();

            // 2. Insert Lines
            $sqlLine = "INSERT INTO export_invoice_lines (
                invoice_id, line_no, item_id, description, hs_code, 
                quantity, unit, unit_price, allocated_charge, 
                package_type, packages, marks_numbers, net_weight, gross_weight, 
                taxable_value, igst_rate, igst_amount, cgst_rate, cgst_amount, 
                sgst_rate, sgst_amount
            ) VALUES (
                :invoice_id, :line_no, :item_id, :description, :hs_code, 
                :quantity, :unit, :unit_price, :allocated_charge, 
                :package_type, :packages, :marks_numbers, :net_weight, :gross_weight, 
                :taxable_value, :igst_rate, :igst_amount, :cgst_rate, :cgst_amount, 
                :sgst_rate, :sgst_amount
            )";
            $stmtLine = $this->db->prepare($sqlLine);

            $sqlStock = "INSERT INTO stock_movements (
                item_id, movement_date, movement_type, quantity, unit_price, 
                reference_type, reference_id, notes
            ) VALUES (
                :item_id, :movement_date, 'OUT', :quantity, :unit_price, 
                'INVOICE', :reference_id, :notes
            )";
            $stmtStock = $this->db->prepare($sqlStock);

            $lineNo = 1;
            foreach ($lines as $line) {
                if (empty($line['item_id']) && empty($line['description']))
                    continue;

                $stmtLine->execute([
                    ':invoice_id' => $invoiceId,
                    ':line_no' => $lineNo++,
                    ':item_id' => !empty($line['item_id']) ? $line['item_id'] : null,
                    ':description' => $line['description'],
                    ':hs_code' => $line['hs_code'] ?? null,
                    ':quantity' => $line['quantity'],
                    ':unit' => $line['unit'] ?? 'PCS',
                    ':unit_price' => $line['unit_price'],
                    ':allocated_charge' => $line['allocated_charge'] ?? 0,
                    ':package_type' => $line['package_type'] ?? null,
                    ':packages' => $line['packages'] ?? 0,
                    ':marks_numbers' => $line['marks_numbers'] ?? null,
                    ':net_weight' => $line['net_weight'] ?? 0,
                    ':gross_weight' => $line['gross_weight'] ?? 0,
                    ':taxable_value' => $line['taxable_value'] ?? 0,
                    ':igst_rate' => $line['igst_rate'] ?? 0,
                    ':igst_amount' => $line['igst_amount'] ?? 0,
                    ':cgst_rate' => $line['cgst_rate'] ?? 0,
                    ':cgst_amount' => $line['cgst_amount'] ?? 0,
                    ':sgst_rate' => $line['sgst_rate'] ?? 0,
                    ':sgst_amount' => $line['sgst_amount'] ?? 0
                ]);

                // Stock Movement (Only if Item ID is present)
                if (!empty($line['item_id'])) {
                    $stmtStock->execute([
                        ':item_id' => $line['item_id'],
                        ':movement_date' => $data['invoice_date'],
                        ':quantity' => abs($line['quantity']), // Ensure positive for OUT logic if needed, but 'quantity' in movement is usually magnitude. Wait, OUT usually implies reducing. DB schema says movement_type='OUT', quantity.
                        ':unit_price' => $line['unit_price'],
                        ':reference_id' => $invoiceId,
                        ':notes' => "Invoice: " . $data['invoice_no']
                    ]);
                }
            }

            $this->db->commit();
            return $invoiceId;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updateInvoice($id, $data, $lines)
    {
        try {
            $this->db->beginTransaction();

            // 1. Update Header
            $sqlHeader = "UPDATE export_invoices SET
                invoice_date = :invoice_date,
                customer_id = :customer_id,
                channel = :channel,
                marketplace = :marketplace,
                marketplace_order_id = :marketplace_order_id,
                buyer_reference = :buyer_reference,
                consignee = :consignee,
                notify_party = :notify_party,
                port_of_loading = :port_of_loading,
                port_of_discharge = :port_of_discharge,
                final_destination = :final_destination,
                incoterm = :incoterm,
                payment_terms = :payment_terms,
                currency_code = :currency_code,
                exchange_rate = :exchange_rate,
                total_goods_value = :total_goods_value,
                freight_amount = :freight_amount,
                insurance_amount = :insurance_amount,
                other_charges = :other_charges,
                total_invoice_value = :total_invoice_value,
                supply_type = :supply_type,
                place_of_supply = :place_of_supply,
                total_taxable_value = :total_taxable_value,
                total_igst = :total_igst,
                total_cgst = :total_cgst,
                total_sgst = :total_sgst,
                total_invoice_value_with_tax = :total_invoice_value_with_tax,
                remarks = :remarks
            WHERE id = :id";

            $stmt = $this->db->prepare($sqlHeader);
            $stmt->execute([
                ':id' => $id,
                ':invoice_date' => $data['invoice_date'],
                ':customer_id' => $data['customer_id'],
                ':channel' => $data['channel'],
                ':marketplace' => $data['marketplace'] ?? null,
                ':marketplace_order_id' => $data['marketplace_order_id'] ?? null,
                ':buyer_reference' => $data['buyer_reference'] ?? null,
                ':consignee' => $data['consignee'] ?? null,
                ':notify_party' => $data['notify_party'] ?? null,
                ':port_of_loading' => $data['port_of_loading'] ?? null,
                ':port_of_discharge' => $data['port_of_discharge'] ?? null,
                ':final_destination' => $data['final_destination'] ?? null,
                ':incoterm' => $data['incoterm'] ?? null,
                ':payment_terms' => $data['payment_terms'] ?? null,
                ':currency_code' => $data['currency_code'] ?? 'USD',
                ':exchange_rate' => $data['exchange_rate'] ?? 1,
                ':total_goods_value' => $data['total_goods_value'] ?? 0,
                ':freight_amount' => $data['freight_amount'] ?? 0,
                ':insurance_amount' => $data['insurance_amount'] ?? 0,
                ':other_charges' => $data['other_charges'] ?? 0,
                ':total_invoice_value' => $data['total_invoice_value'] ?? 0,
                ':supply_type' => $data['supply_type'],
                ':place_of_supply' => $data['place_of_supply'] ?? null,
                ':total_taxable_value' => $data['total_taxable_value'] ?? 0,
                ':total_igst' => $data['total_igst'] ?? 0,
                ':total_cgst' => $data['total_cgst'] ?? 0,
                ':total_sgst' => $data['total_sgst'] ?? 0,
                ':total_invoice_value_with_tax' => $data['total_invoice_value_with_tax'] ?? 0,
                ':remarks' => $data['remarks'] ?? null
            ]);

            // 2. Delete existing lines
            $this->db->prepare("DELETE FROM export_invoice_lines WHERE invoice_id = ?")->execute([$id]);

            // 3. Insert new lines
            $sqlLine = "INSERT INTO export_invoice_lines (
                invoice_id, line_no, item_id, description, hs_code, 
                quantity, unit, unit_price, allocated_charge, 
                package_type, packages, marks_numbers, net_weight, gross_weight, 
                taxable_value, igst_rate, igst_amount, cgst_rate, cgst_amount, 
                sgst_rate, sgst_amount
            ) VALUES (
                :invoice_id, :line_no, :item_id, :description, :hs_code, 
                :quantity, :unit, :unit_price, :allocated_charge, 
                :package_type, :packages, :marks_numbers, :net_weight, :gross_weight, 
                :taxable_value, :igst_rate, :igst_amount, :cgst_rate, :cgst_amount, 
                :sgst_rate, :sgst_amount
            )";
            $stmtLine = $this->db->prepare($sqlLine);

            $lineNo = 1;
            foreach ($lines as $line) {
                if (empty($line['item_id']) && empty($line['description']))
                    continue;

                $stmtLine->execute([
                    ':invoice_id' => $id,
                    ':line_no' => $lineNo++,
                    ':item_id' => !empty($line['item_id']) ? $line['item_id'] : null,
                    ':description' => $line['description'],
                    ':hs_code' => $line['hs_code'] ?? null,
                    ':quantity' => $line['quantity'],
                    ':unit' => $line['unit'] ?? 'PCS',
                    ':unit_price' => $line['unit_price'],
                    ':allocated_charge' => $line['allocated_charge'] ?? 0,
                    ':package_type' => $line['package_type'] ?? null,
                    ':packages' => $line['packages'] ?? 0,
                    ':marks_numbers' => $line['marks_numbers'] ?? null,
                    ':net_weight' => $line['net_weight'] ?? 0,
                    ':gross_weight' => $line['gross_weight'] ?? 0,
                    ':taxable_value' => $line['taxable_value'] ?? 0,
                    ':igst_rate' => $line['igst_rate'] ?? 0,
                    ':igst_amount' => $line['igst_amount'] ?? 0,
                    ':cgst_rate' => $line['cgst_rate'] ?? 0,
                    ':cgst_amount' => $line['cgst_amount'] ?? 0,
                    ':sgst_rate' => $line['sgst_rate'] ?? 0,
                    ':sgst_amount' => $line['sgst_amount'] ?? 0
                ]);
            }

            $this->db->commit();
            return true;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
