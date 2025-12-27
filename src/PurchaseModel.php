<?php

class PurchaseModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAllPurchases()
    {
        $sql = "SELECT ph.*, s.name as supplier_name,
                       GROUP_CONCAT(CONCAT(i.name, ' (', pl.quantity, ')') SEPARATOR ', ') as item_summary,
                       SUM(pl.quantity) as total_quantity
                FROM purchase_headers ph 
                JOIN suppliers s ON ph.supplier_id = s.id 
                LEFT JOIN purchase_lines pl ON ph.id = pl.header_id
                LEFT JOIN items i ON pl.item_id = i.id
                GROUP BY ph.id
                ORDER BY ph.created_at DESC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function getNextDocNo()
    {
        $stmt = $this->db->query("SELECT doc_no FROM purchase_headers ORDER BY id DESC LIMIT 1");
        $last = $stmt->fetch();

        if ($last && preg_match('/PO-(\d+)/', $last['doc_no'], $matches)) {
            $nextNum = intval($matches[1]) + 1;
            return 'PO-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
        }

        return 'PO-0001';
    }

    public function getPurchaseById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM purchase_headers WHERE id = ?");
        $stmt->execute([$id]);
        $header = $stmt->fetch();

        if ($header) {
            $stmtLines = $this->db->prepare("SELECT pl.*, i.name as item_name, i.code as item_code 
                                             FROM purchase_lines pl 
                                             JOIN items i ON pl.item_id = i.id 
                                             WHERE header_id = ?");
            $stmtLines->execute([$id]);
            $header['lines'] = $stmtLines->fetchAll();
        }
        return $header;
    }

    public function getPurchaseCosts($headerId)
    {
        $stmt = $this->db->prepare("SELECT * FROM purchase_costs WHERE header_id = ?");
        $stmt->execute([$headerId]);
        return $stmt->fetchAll();
    }

    public function updatePurchase($id, $header, $lines)
    {
        try {
            $this->db->beginTransaction();

            // 1. Update Header
            $sqlHeader = "UPDATE purchase_headers SET 
                          doc_no = :doc_no, 
                          doc_date = :doc_date, 
                          supplier_id = :supplier_id, 
                          reference_no = :reference_no, 
                          currency_code = :currency_code, 
                          total_invoice_value = :total_invoice_value,
                          total_goods_value = :total_goods_value,
                          other_charges = :other_charges,
                          status = :status
                          WHERE id = :id";
            $stmt = $this->db->prepare($sqlHeader);
            $stmt->execute([
                ':doc_no' => $header['doc_no'],
                ':doc_date' => $header['doc_date'],
                ':supplier_id' => $header['supplier_id'],
                ':reference_no' => $header['reference_no'],
                ':currency_code' => $header['currency_code'] ?? 'INR',
                ':total_invoice_value' => $header['total_invoice_value'],
                ':total_goods_value' => $header['total_goods_value'] ?? 0,
                ':other_charges' => $header['other_charges'] ?? 0,
                ':status' => $header['status'] ?? 'OPEN',
                ':id' => $id
            ]);

            // 2. Delete Existing Lines & Costs (Simplest strategy for update)
            // Note: In a real ERP, we might want to reverse stock movements first. 
            // For now, we will simply DELETE the old stock movements associated with this PO and re-create them.

            // Revert Stock
            $this->revertStock($id);

            $this->db->prepare("DELETE FROM purchase_lines WHERE header_id = ?")->execute([$id]);
            $this->db->prepare("DELETE FROM purchase_costs WHERE header_id = ?")->execute([$id]);

            // 3. Insert New Lines & Update Stock
            $sqlLine = "INSERT INTO purchase_lines (header_id, line_no, item_id, description, quantity, unit, unit_price) 
                        VALUES (:header_id, :line_no, :item_id, :description, :quantity, :unit, :unit_price)";
            $stmtLine = $this->db->prepare($sqlLine);

            $sqlStock = "INSERT INTO stock_movements (item_id, movement_date, movement_type, quantity, unit_price, reference_type, reference_id, notes) 
                         VALUES (:item_id, :movement_date, 'IN', :quantity, :unit_price, 'PURCHASE', :reference_id, :notes)";
            $stmtStock = $this->db->prepare($sqlStock);

            $lineNo = 1;
            foreach ($lines as $line) {
                if (empty($line['item_id']))
                    continue;

                // Create Line
                $stmtLine->execute([
                    ':header_id' => $id,
                    ':line_no' => $lineNo++,
                    ':item_id' => $line['item_id'],
                    ':description' => $line['description'] ?? '',
                    ':quantity' => $line['quantity'],
                    ':unit' => $line['unit'] ?? 'PCS',
                    ':unit_price' => $line['unit_price']
                ]);

                // Update Stock
                $stmtStock->execute([
                    ':item_id' => $line['item_id'],
                    ':movement_date' => $header['doc_date'],
                    ':quantity' => $line['quantity'],
                    ':unit_price' => $line['unit_price'],
                    ':reference_id' => $id,
                    ':notes' => "PO: " . $header['doc_no']
                ]);
            }

            // 4. Insert Purchase Costs
            if (!empty($header['costs'])) {
                $sqlCost = "INSERT INTO purchase_costs (header_id, cost_name, cost_type, amount, allocation) 
                            VALUES (:header_id, :cost_name, :cost_type, :amount, :allocation)";
                $stmtCost = $this->db->prepare($sqlCost);

                foreach ($header['costs'] as $cost) {
                    $stmtCost->execute([
                        ':header_id' => $id,
                        ':cost_name' => $cost['cost_name'],
                        ':cost_type' => $cost['cost_type'],
                        ':amount' => $cost['amount'],
                        ':allocation' => $cost['allocation'] ?? 'NONE'
                    ]);
                }
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function revertStock($headerId)
    {
        // Delete stock movements related to this PO
        $stmt = $this->db->prepare("DELETE FROM stock_movements WHERE reference_type = 'PURCHASE' AND reference_id = ?");
        $stmt->execute([$headerId]);
    }

    public function createPurchase($header, $lines)
    {
        try {
            $this->db->beginTransaction();

            // 1. Insert Header
            $sqlHeader = "INSERT INTO purchase_headers (doc_no, doc_date, supplier_id, reference_no, currency_code, total_invoice_value, status) 
                          VALUES (:doc_no, :doc_date, :supplier_id, :reference_no, :currency_code, :total_invoice_value, 'OPEN')";
            $stmt = $this->db->prepare($sqlHeader);
            $params = [
                ':doc_no' => $header['doc_no'],
                ':doc_date' => $header['doc_date'],
                ':supplier_id' => $header['supplier_id'],
                ':reference_no' => $header['reference_no'] ?? null,
                ':currency_code' => $header['currency_code'] ?? 'INR',
                ':total_invoice_value' => $header['total_invoice_value']
            ];
            $stmt->execute($params);
            $headerId = $this->db->lastInsertId();

            // 2. Insert Lines & Update Stock
            $sqlLine = "INSERT INTO purchase_lines (header_id, line_no, item_id, description, quantity, unit, unit_price) 
                        VALUES (:header_id, :line_no, :item_id, :description, :quantity, :unit, :unit_price)";
            $stmtLine = $this->db->prepare($sqlLine);

            $sqlStock = "INSERT INTO stock_movements (item_id, movement_date, movement_type, quantity, unit_price, reference_type, reference_id, notes) 
                         VALUES (:item_id, :movement_date, 'IN', :quantity, :unit_price, 'PURCHASE', :reference_id, :notes)";
            $stmtStock = $this->db->prepare($sqlStock);

            $lineNo = 1;
            foreach ($lines as $line) {
                if (empty($line['item_id']))
                    continue;

                // Create Line
                $stmtLine->execute([
                    ':header_id' => $headerId,
                    ':line_no' => $lineNo++,
                    ':item_id' => $line['item_id'],
                    ':description' => $line['description'] ?? '',
                    ':quantity' => $line['quantity'],
                    ':unit' => $line['unit'] ?? 'PCS',
                    ':unit_price' => $line['unit_price']
                ]);

                // Update Stock
                $stmtStock->execute([
                    ':item_id' => $line['item_id'],
                    ':movement_date' => $header['doc_date'],
                    ':quantity' => $line['quantity'],
                    ':unit_price' => $line['unit_price'],
                    ':reference_id' => $headerId,
                    ':notes' => "PO: " . $header['doc_no']
                ]);
            }

            // 3. Insert Purchase Costs
            if (!empty($header['costs'])) {
                $sqlCost = "INSERT INTO purchase_costs (header_id, cost_name, cost_type, amount, allocation) 
                            VALUES (:header_id, :cost_name, :cost_type, :amount, :allocation)";
                $stmtCost = $this->db->prepare($sqlCost);

                foreach ($header['costs'] as $cost) {
                    $stmtCost->execute([
                        ':header_id' => $headerId,
                        ':cost_name' => $cost['cost_name'],
                        ':cost_type' => $cost['cost_type'],
                        ':amount' => $cost['amount'],
                        ':allocation' => $cost['allocation'] ?? 'NONE'
                    ]);
                }
            }

            // Calculate totals
            $this->recalculateTotals($headerId);

            $this->db->commit();
            return $headerId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
    public function getSupplierName($id)
    {
        $stmt = $this->db->prepare("SELECT name FROM suppliers WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetchColumn();
    }

    public function recalculateTotals($headerId)
    {
        // 1. Get Purchase Lines
        $stmtLines = $this->db->prepare("SELECT id, quantity, unit_price FROM purchase_lines WHERE header_id = ?");
        $stmtLines->execute([$headerId]);
        $lines = $stmtLines->fetchAll();

        // 2. Get Costs
        $stmtCosts = $this->db->prepare("SELECT * FROM purchase_costs WHERE header_id = ?");
        $stmtCosts->execute([$headerId]);
        $costs = $stmtCosts->fetchAll();

        // 3. Calculate Base Totals
        $totalGoods = 0;
        $totalQty = 0;
        foreach ($lines as $line) {
            $totalGoods += $line['quantity'] * $line['unit_price'];
            $totalQty += $line['quantity'];
        }

        $totalCosts = 0;
        foreach ($costs as $c) {
            $totalCosts += $c['amount'];
        }

        // 4. Distribute Costs to Lines (Calculate Landed Cost)
        $stmtUpdateLine = $this->db->prepare("UPDATE purchase_lines SET landed_cost = ? WHERE id = ?");

        foreach ($lines as $line) {
            $baseLineTotal = $line['quantity'] * $line['unit_price'];
            $allocatedCost = 0;

            foreach ($costs as $cost) {
                $costAmount = 0;
                if ($cost['allocation'] == 'BY_VALUE' && $totalGoods > 0) {
                    $ratio = $baseLineTotal / $totalGoods;
                    $costAmount = $cost['amount'] * $ratio;
                } elseif ($cost['allocation'] == 'BY_QTY' && $totalQty > 0) {
                    $ratio = $line['quantity'] / $totalQty;
                    $costAmount = $cost['amount'] * $ratio;
                }
                $allocatedCost += $costAmount;
            }

            // If no costs are allocated, landed cost is just unit price
            // However, we still might want to call update to ensure it's set

            $totalLineLanded = $baseLineTotal + $allocatedCost;
            $unitLandedCost = $line['quantity'] > 0 ? ($totalLineLanded / $line['quantity']) : 0;

            $stmtUpdateLine->execute([$unitLandedCost, $line['id']]);
        }

        // 5. Update Header
        $totalInvoice = $totalGoods + $totalCosts;

        $stmtUpdate = $this->db->prepare("UPDATE purchase_headers SET 
            total_goods_value = ?, 
            other_charges = ?, 
            total_invoice_value = ? 
            WHERE id = ?");
        $stmtUpdate->execute([$totalGoods, $totalCosts, $totalInvoice, $headerId]);
    }
    public function deletePurchase($id)
    {
        try {
            $this->db->beginTransaction();

            // 1. Revert Stock
            $this->revertStock($id);

            // 2. Delete Details
            $this->db->prepare("DELETE FROM purchase_lines WHERE header_id = ?")->execute([$id]);
            $this->db->prepare("DELETE FROM purchase_costs WHERE header_id = ?")->execute([$id]);

            // 3. Delete Header
            $stmt = $this->db->prepare("DELETE FROM purchase_headers WHERE id = ?");
            $success = $stmt->execute([$id]);

            $this->db->commit();
            return $success;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
