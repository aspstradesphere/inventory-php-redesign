<?php

class ShippingModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Get all shipments with invoice and customer details
     */
    public function getAllShipments()
    {
        $sql = "SELECT s.*, 
                       ei.invoice_no, ei.invoice_date, ei.total_invoice_value, ei.currency_code,
                       c.name as customer_name
                FROM shipments s
                JOIN export_invoices ei ON s.invoice_id = ei.id
                JOIN customers c ON ei.customer_id = c.id
                ORDER BY s.shipment_date DESC, s.id DESC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Get shipment by ID
     */
    public function getShipmentById($id)
    {
        $stmt = $this->db->prepare("SELECT s.*, 
                                            ei.invoice_no, ei.invoice_date, ei.customer_id,
                                            ei.total_invoice_value, ei.currency_code,
                                            c.name as customer_name
                                     FROM shipments s
                                     JOIN export_invoices ei ON s.invoice_id = ei.id
                                     JOIN customers c ON ei.customer_id = c.id
                                     WHERE s.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Get shipment by invoice ID
     */
    public function getShipmentByInvoiceId($invoiceId)
    {
        $stmt = $this->db->prepare("SELECT * FROM shipments WHERE invoice_id = ?");
        $stmt->execute([$invoiceId]);
        return $stmt->fetch();
    }

    /**
     * Get invoices that don't have shipments yet
     */
    public function getInvoicesWithoutShipments()
    {
        $sql = "SELECT ei.*, c.name as customer_name
                FROM export_invoices ei
                JOIN customers c ON ei.customer_id = c.id
                LEFT JOIN shipments s ON ei.id = s.invoice_id
                WHERE s.id IS NULL 
                  AND ei.status NOT IN ('CANCELLED', 'CLOSED')
                ORDER BY ei.invoice_date DESC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Create new shipment
     */
    public function createShipment($data)
    {
        try {
            $this->db->beginTransaction();

            $sql = "INSERT INTO shipments (
                invoice_id, shipment_date, carrier_name, tracking_number, awb_bl_number, bl_date,
                container_number, seal_number, container_type,
                actual_freight_cost, actual_insurance_cost, other_shipping_charges,
                estimated_delivery_date, actual_delivery_date, status, remarks
            ) VALUES (
                :invoice_id, :shipment_date, :carrier_name, :tracking_number, :awb_bl_number, :bl_date,
                :container_number, :seal_number, :container_type,
                :actual_freight_cost, :actual_insurance_cost, :other_shipping_charges,
                :estimated_delivery_date, :actual_delivery_date, :status, :remarks
            )";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':invoice_id' => $data['invoice_id'],
                ':shipment_date' => $data['shipment_date'],
                ':carrier_name' => $data['carrier_name'] ?? null,
                ':tracking_number' => $data['tracking_number'] ?? null,
                ':awb_bl_number' => $data['awb_bl_number'] ?? null,
                ':bl_date' => $data['bl_date'] ?? null,
                ':container_number' => $data['container_number'] ?? null,
                ':seal_number' => $data['seal_number'] ?? null,
                ':container_type' => $data['container_type'] ?? null,
                ':actual_freight_cost' => $data['actual_freight_cost'] ?? 0,
                ':actual_insurance_cost' => $data['actual_insurance_cost'] ?? 0,
                ':other_shipping_charges' => $data['other_shipping_charges'] ?? 0,
                ':estimated_delivery_date' => $data['estimated_delivery_date'] ?? null,
                ':actual_delivery_date' => $data['actual_delivery_date'] ?? null,
                ':status' => $data['status'] ?? 'PREPARING',
                ':remarks' => $data['remarks'] ?? null
            ]);

            $shipmentId = $this->db->lastInsertId();

            // Update invoice status to SHIPPED if shipment status is SHIPPED or higher
            if (in_array($data['status'] ?? 'PREPARING', ['SHIPPED', 'IN_TRANSIT', 'DELIVERED'])) {
                $this->updateInvoiceStatus($data['invoice_id'], 'SHIPPED');
            }

            $this->db->commit();
            return $shipmentId;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Update existing shipment
     */
    public function updateShipment($id, $data)
    {
        try {
            $this->db->beginTransaction();

            $sql = "UPDATE shipments SET
                shipment_date = :shipment_date,
                carrier_name = :carrier_name,
                tracking_number = :tracking_number,
                awb_bl_number = :awb_bl_number,
                bl_date = :bl_date,
                container_number = :container_number,
                seal_number = :seal_number,
                container_type = :container_type,
                actual_freight_cost = :actual_freight_cost,
                actual_insurance_cost = :actual_insurance_cost,
                other_shipping_charges = :other_shipping_charges,
                estimated_delivery_date = :estimated_delivery_date,
                actual_delivery_date = :actual_delivery_date,
                status = :status,
                remarks = :remarks
            WHERE id = :id";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id' => $id,
                ':shipment_date' => $data['shipment_date'],
                ':carrier_name' => $data['carrier_name'] ?? null,
                ':tracking_number' => $data['tracking_number'] ?? null,
                ':awb_bl_number' => $data['awb_bl_number'] ?? null,
                ':bl_date' => $data['bl_date'] ?? null,
                ':container_number' => $data['container_number'] ?? null,
                ':seal_number' => $data['seal_number'] ?? null,
                ':container_type' => $data['container_type'] ?? null,
                ':actual_freight_cost' => $data['actual_freight_cost'] ?? 0,
                ':actual_insurance_cost' => $data['actual_insurance_cost'] ?? 0,
                ':other_shipping_charges' => $data['other_shipping_charges'] ?? 0,
                ':estimated_delivery_date' => $data['estimated_delivery_date'] ?? null,
                ':actual_delivery_date' => $data['actual_delivery_date'] ?? null,
                ':status' => $data['status'] ?? 'PREPARING',
                ':remarks' => $data['remarks'] ?? null
            ]);

            // Get invoice_id for this shipment
            $shipment = $this->getShipmentById($id);

            // Update invoice status based on shipment status
            if ($data['status'] === 'DELIVERED') {
                $this->updateInvoiceStatus($shipment['invoice_id'], 'DELIVERED');
            } elseif (in_array($data['status'], ['SHIPPED', 'IN_TRANSIT'])) {
                $this->updateInvoiceStatus($shipment['invoice_id'], 'SHIPPED');
            }

            $this->db->commit();
            return true;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Close deal - mark invoice as CLOSED
     */
    public function closeDeal($shipmentId)
    {
        try {
            $this->db->beginTransaction();

            // Get shipment to find invoice
            $shipment = $this->getShipmentById($shipmentId);

            if (!$shipment) {
                throw new Exception("Shipment not found");
            }

            // Update invoice status to CLOSED
            $this->updateInvoiceStatus($shipment['invoice_id'], 'CLOSED');

            // Update shipment status to DELIVERED if not already
            if ($shipment['status'] !== 'DELIVERED') {
                $stmt = $this->db->prepare("UPDATE shipments SET status = 'DELIVERED' WHERE id = ?");
                $stmt->execute([$shipmentId]);
            }

            $this->db->commit();
            return true;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Update invoice status
     */
    private function updateInvoiceStatus($invoiceId, $status)
    {
        $stmt = $this->db->prepare("UPDATE export_invoices SET status = ? WHERE id = ?");
        $stmt->execute([$status, $invoiceId]);
    }

    /**
     * Get shipment statistics
     */
    public function getShipmentStats()
    {
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'PREPARING' THEN 1 ELSE 0 END) as preparing,
                    SUM(CASE WHEN status = 'SHIPPED' THEN 1 ELSE 0 END) as shipped,
                    SUM(CASE WHEN status = 'IN_TRANSIT' THEN 1 ELSE 0 END) as in_transit,
                    SUM(CASE WHEN status = 'DELIVERED' THEN 1 ELSE 0 END) as delivered
                FROM shipments";

        $stmt = $this->db->query($sql);
        return $stmt->fetch();
    }
}
