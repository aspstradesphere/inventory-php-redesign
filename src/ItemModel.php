<?php

class ItemModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAllItems()
    {
        $stmt = $this->db->query("SELECT * FROM items ORDER BY created_at DESC");
        return $stmt->fetchAll();
    }

    public function getItemById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM items WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function createItem($data)
    {
        try {
            $sql = "INSERT INTO items (code, name, description, unit, hs_code, default_purchase_price, default_sale_price, gst_rate) 
                VALUES (:code, :name, :description, :unit, :hs_code, :default_purchase_price, :default_sale_price, :gst_rate)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':code' => $data['code'],
                ':name' => $data['name'],
                ':description' => $data['description'] ?? null,
                ':unit' => $data['unit'],
                ':hs_code' => $data['hs_code'] ?? null,
                ':default_purchase_price' => $data['default_purchase_price'] ?? 0,
                ':default_sale_price' => $data['default_sale_price'] ?? 0,
                ':gst_rate' => $data['gst_rate'] ?? 0
            ]);
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function getNextCode()
    {
        $stmt = $this->db->query("SELECT code FROM items WHERE code LIKE 'ITEM-%' ORDER BY length(code) DESC, code DESC LIMIT 1");
        $lastItem = $stmt->fetch();

        if ($lastItem && preg_match('/ITEM-(\d+)/', $lastItem['code'], $matches)) {
            $nextNum = intval($matches[1]) + 1;
            return 'ITEM-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
        }

        return 'ITEM-0001';
    }

    public function updateItem($id, $data)
    {
        $sql = "UPDATE items SET 
                code = :code, 
                name = :name, 
                description = :description, 
                unit = :unit, 
                hs_code = :hs_code, 
                default_purchase_price = :default_purchase_price, 
                default_sale_price = :default_sale_price, 
                gst_rate = :gst_rate 
                WHERE id = :id";

        $data['id'] = $id;
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id' => $id,
            ':code' => $data['code'],
            ':name' => $data['name'],
            ':description' => $data['description'],
            ':unit' => $data['unit'],
            ':hs_code' => $data['hs_code'] ?? null,
            ':default_purchase_price' => $data['default_purchase_price'] ?? 0,
            ':default_sale_price' => $data['default_sale_price'] ?? 0,
            ':gst_rate' => $data['gst_rate'] ?? 0
        ]);
    }

    public function deleteItem($id)
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM items WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            // Check for foreign key integrity constraint violation
            if ($e->getCode() == '23000') {
                return "Cannot delete item: it is used in existing transactions (purchases, invoices, etc.).";
            }
            // Return generic error for other issues
            return "Error deleting item: " . $e->getMessage();
        }
    }

    public function getAverageCost($id)
    {
        // Calculate weighted average from IN movements
        // Total Value IN / Total Qty IN
        $sql = "SELECT SUM(quantity * unit_price) as total_val, SUM(quantity) as total_qty 
                FROM stock_movements 
                WHERE item_id = ? AND movement_type = 'IN'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if ($row && $row['total_qty'] > 0) {
            return round($row['total_val'] / $row['total_qty'], 2);
        }

        // Fallback to default purchase price
        return $item['default_purchase_price'] ?? 0;
    }

    public function getAverageLandedCost($id)
    {
        // Calculate weighted average from Purchase Lines where landed_cost > 0
        // We use purchase_lines directly because stock_movements doesn't store the extra cost components
        // Formula: Sum(quantity * landed_cost) / Sum(quantity)

        $sql = "SELECT SUM(quantity * landed_cost) as total_val, SUM(quantity) as total_qty 
                FROM purchase_lines 
                WHERE item_id = ? AND landed_cost > 0";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if ($row && $row['total_qty'] > 0) {
            return round($row['total_val'] / $row['total_qty'], 2);
        }

        // Fallback: Try standard average cost
        $avgCost = $this->getAverageCost($id);
        if ($avgCost > 0)
            return $avgCost;

        // Final Fallback
        $item = $this->getItemById($id);
        return $item['default_purchase_price'] ?? 0;
    }
}
