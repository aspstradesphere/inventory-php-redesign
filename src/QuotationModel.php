<?php

class QuotationModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAllQuotations()
    {
        $sql = "SELECT q.*, c.name as customer_name 
                FROM quotations q 
                JOIN customers c ON q.customer_id = c.id 
                ORDER BY q.quote_date DESC, q.quote_no DESC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function getNextQuoteNo()
    {
        $stmt = $this->db->query("SELECT quote_no FROM quotations ORDER BY id DESC LIMIT 1");
        $last = $stmt->fetch();

        if ($last && preg_match('/APSS-QUO-(\d+)/', $last['quote_no'], $matches)) {
            $nextNum = intval($matches[1]) + 1;
            return 'APSS-QUO-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
        }

        return 'APSS-QUO-0001';
    }

    public function getQuotationById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM quotations WHERE id = ?");
        $stmt->execute([$id]);
        $header = $stmt->fetch();

        if ($header) {
            $stmtLines = $this->db->prepare("SELECT ql.*, i.name as item_name, i.code as item_code 
                                             FROM quotation_lines ql 
                                             LEFT JOIN items i ON ql.item_id = i.id 
                                             WHERE header_id = ? ORDER BY line_no ASC");
            $stmtLines->execute([$id]);
            $header['lines'] = $stmtLines->fetchAll();
        }
        return $header;
    }

    public function createQuotation($data, $lines)
    {
        try {
            $this->db->beginTransaction();
            // Validate stock availability
            require_once __DIR__ . '/InventoryReservationModel.php';
            $reservationModel = new InventoryReservationModel();

            $stockErrors = $reservationModel->validateStockAvailability($lines);
            if (!empty($stockErrors)) {
                $errorMsg = "Insufficient stock for items: ";
                foreach ($stockErrors as $error) {
                    $errorMsg .= "{$error['item_code']} (Req: {$error['requested']}, Avail: {$error['available']}); ";
                }
                throw new Exception($errorMsg);
            }



            // Insert Header
            $sqlHeader = "INSERT INTO quotations (
                quote_no, quote_date, customer_id, currency_code, exchange_rate,
                port_of_loading, port_of_discharge, final_destination, incoterm, payment_terms,
                total_goods_value, other_charges, total_quote_value, remarks, status
            ) VALUES (
                :quote_no, :quote_date, :customer_id, :currency_code, :exchange_rate,
                :port_of_loading, :port_of_discharge, :final_destination, :incoterm, :payment_terms,
                :total_goods_value, :other_charges, :total_quote_value, :remarks, 'SHARED'
            )";

            $stmt = $this->db->prepare($sqlHeader);
            $stmt->execute([
                ':quote_no' => $data['quote_no'],
                ':quote_date' => $data['quote_date'],
                ':customer_id' => $data['customer_id'],
                ':currency_code' => $data['currency_code'] ?? 'USD',
                ':exchange_rate' => $data['exchange_rate'] ?? 1,
                ':port_of_loading' => $data['port_of_loading'] ?? null,
                ':port_of_discharge' => $data['port_of_discharge'] ?? null,
                ':final_destination' => $data['final_destination'] ?? null,
                ':incoterm' => $data['incoterm'] ?? null,
                ':payment_terms' => $data['payment_terms'] ?? null,
                ':total_goods_value' => $data['total_goods_value'] ?? 0,
                ':other_charges' => $data['other_charges'] ?? 0,
                ':total_quote_value' => $data['total_quote_value'] ?? 0,
                ':remarks' => $data['remarks'] ?? null
            ]);
            $quoteId = $this->db->lastInsertId();

            // Insert Lines and Create Stock Reservations
            require_once __DIR__ . '/InventoryReservationModel.php';
            $reservationModel = new InventoryReservationModel();

            $sqlLine = "INSERT INTO quotation_lines (
                header_id, line_no, item_id, quantity,
                cost_per_unit, margin_percent, price_per_unit, line_total
            ) VALUES (
                :header_id, :line_no, :item_id, :quantity,
                :cost_per_unit, :margin_percent, :price_per_unit, :line_total
            )";
            $stmtLine = $this->db->prepare($sqlLine);

            $lineNo = 1;
            foreach ($lines as $line) {
                if (empty($line['item_id']) && empty($line['description']))
                    continue;

                $stmtLine->execute([
                    ':header_id' => $quoteId,
                    ':line_no' => $lineNo++,
                    ':item_id' => !empty($line['item_id']) ? $line['item_id'] : null,
                    ':quantity' => $line['quantity'],
                    ':cost_per_unit' => $line['cost_price'] ?? 0,
                    ':margin_percent' => $line['margin_percent'] ?? 0,
                    ':price_per_unit' => $line['unit_price'],
                    ':line_total' => $line['amount']
                ]);

                $lineId = $this->db->lastInsertId();

                // Create stock reservation for this line (HOLD status)
                if (!empty($line['item_id']) && $line['quantity'] > 0) {
                    $reservationModel->reserveStock($lineId, $line['item_id'], $line['quantity']);
                }
            }

            $this->db->commit();
            return $quoteId;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updateQuotation($id, $data, $lines)
    {
        try {
            $this->db->beginTransaction();

            // Update Header
            $sqlHeader = "UPDATE quotations SET
                quote_date = :quote_date,
                customer_id = :customer_id,
                currency_code = :currency_code,
                exchange_rate = :exchange_rate,
                port_of_loading = :port_of_loading,
                port_of_discharge = :port_of_discharge,
                final_destination = :final_destination,
                incoterm = :incoterm,
                payment_terms = :payment_terms,
                total_goods_value = :total_goods_value,
                other_charges = :other_charges,
                total_quote_value = :total_quote_value,
                remarks = :remarks
            WHERE id = :id";

            $stmt = $this->db->prepare($sqlHeader);
            $stmt->execute([
                ':id' => $id,
                ':quote_date' => $data['quote_date'],
                ':customer_id' => $data['customer_id'],
                ':currency_code' => $data['currency_code'] ?? 'USD',
                ':exchange_rate' => $data['exchange_rate'] ?? 1,
                ':port_of_loading' => $data['port_of_loading'] ?? null,
                ':port_of_discharge' => $data['port_of_discharge'] ?? null,
                ':final_destination' => $data['final_destination'] ?? null,
                ':incoterm' => $data['incoterm'] ?? null,
                ':payment_terms' => $data['payment_terms'] ?? null,
                ':total_goods_value' => $data['total_goods_value'] ?? 0,
                ':other_charges' => $data['other_charges'] ?? 0,
                ':total_quote_value' => $data['total_quote_value'] ?? 0,
                ':remarks' => $data['remarks'] ?? null
            ]);

            // 1. Release OLD reservations
            require_once __DIR__ . '/InventoryReservationModel.php';
            $reservationModel = new InventoryReservationModel();

            // Get old lines to release their reservations
            $stmtOldLines = $this->db->prepare("SELECT id FROM quotation_lines WHERE header_id = ?");
            $stmtOldLines->execute([$id]);
            $oldLines = $stmtOldLines->fetchAll(PDO::FETCH_COLUMN);

            foreach ($oldLines as $oldLineId) {
                // Assuming reservations are linked by reference_id = line_id and type = 'QUOTATION'
                // Or if reservationModel->releaseReservationsByLine exist? 
                // Using releaseReservationsByQuote technically releases all for this quote?
                // Yes, simpler:
            }
            $reservationModel->releaseReservationsByQuote($id); // Release all strict

            // Delete existing lines
            $this->db->prepare("DELETE FROM quotation_lines WHERE header_id = ?")->execute([$id]);

            // Insert new lines
            $sqlLine = "INSERT INTO quotation_lines (
                header_id, line_no, item_id, quantity,
                cost_per_unit, margin_percent, price_per_unit, line_total
            ) VALUES (
                :header_id, :line_no, :item_id, :quantity,
                :cost_per_unit, :margin_percent, :price_per_unit, :line_total
            )";
            $stmtLine = $this->db->prepare($sqlLine);

            $lineNo = 1;
            foreach ($lines as $line) {
                if (empty($line['item_id']) && empty($line['description']))
                    continue;

                $stmtLine->execute([
                    ':header_id' => $id,
                    ':line_no' => $lineNo++,
                    ':item_id' => !empty($line['item_id']) ? $line['item_id'] : null,
                    ':quantity' => $line['quantity'],
                    ':cost_per_unit' => $line['cost_price'] ?? 0,
                    ':margin_percent' => $line['margin_percent'] ?? 0,
                    ':price_per_unit' => $line['unit_price'],
                    ':line_total' => $line['amount']
                ]);

                $lineId = $this->db->lastInsertId();

                // Create stock reservation for this line (HOLD status)
                if (!empty($line['item_id']) && $line['quantity'] > 0) {
                    $reservationModel->reserveStock($lineId, $line['item_id'], $line['quantity']);
                }
            }

            $this->db->commit();
            return true;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updateStatus($id, $newStatus)
    {
        // Validate status transitions
        $validStatuses = ['SHARED', 'FINAL', 'WON', 'LOST'];
        if (!in_array($newStatus, $validStatuses)) {
            throw new Exception("Invalid status: $newStatus");
        }

        $stmt = $this->db->prepare("UPDATE quotations SET status = ? WHERE id = ?");
        $result = $stmt->execute([$newStatus, $id]);

        // Update stock reservations based on status
        if ($result) {
            require_once __DIR__ . '/InventoryReservationModel.php';
            $reservationModel = new InventoryReservationModel();

            if ($newStatus === 'WON') {
                // Freeze reservations when quotation is won
                $reservationModel->freezeReservationsByQuote($id);
            } elseif ($newStatus === 'LOST') {
                // Release reservations when quotation is lost
                $reservationModel->releaseReservationsByQuote($id);
            }
        }

        return $result;
    }

    /**
     * Get WON quotations that haven't been converted to invoices yet
     */
    public function getWonQuotationsWithoutInvoice()
    {
        $sql = "SELECT q.*, c.name as customer_name
                FROM quotations q
                JOIN customers c ON q.customer_id = c.id
                LEFT JOIN export_invoices ei ON ei.quotation_id = q.id
                WHERE q.status = 'WON' AND ei.id IS NULL
                ORDER BY q.quote_date DESC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function getFinalQuotations()
    {
        $sql = "SELECT q.*, c.name as customer_name
                FROM quotations q
                JOIN customers c ON q.customer_id = c.id
                WHERE q.status = 'FINAL'
                ORDER BY q.quote_date DESC, q.quote_no DESC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }
}