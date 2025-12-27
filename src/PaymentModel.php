<?php

class PaymentModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Record a new payment
     */
    public function createPayment($data)
    {
        try {
            $this->db->beginTransaction();

            // Insert payment record
            $sql = "INSERT INTO payments (
                invoice_id, payment_date, amount, payment_method, 
                reference_number, notes, created_by
            ) VALUES (
                :invoice_id, :payment_date, :amount, :payment_method,
                :reference_number, :notes, :created_by
            )";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':invoice_id' => $data['invoice_id'],
                ':payment_date' => $data['payment_date'],
                ':amount' => $data['amount'],
                ':payment_method' => $data['payment_method'],
                ':reference_number' => $data['reference_number'] ?? null,
                ':notes' => $data['notes'] ?? null,
                ':created_by' => $data['created_by'] ?? 'admin'
            ]);

            $paymentId = $this->db->lastInsertId();

            // Update invoice payment status
            $this->updateInvoicePaymentStatus($data['invoice_id']);

            $this->db->commit();
            return $paymentId;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Get all payments for an invoice
     */
    public function getPaymentsByInvoice($invoiceId)
    {
        $sql = "SELECT * FROM payments 
                WHERE invoice_id = ? 
                ORDER BY payment_date DESC, created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$invoiceId]);
        return $stmt->fetchAll();
    }

    /**
     * Get all payments with invoice details
     */
    public function getAllPayments($limit = 100)
    {
        $sql = "SELECT p.*, 
                       ei.invoice_no, 
                       ei.invoice_date,
                       ei.total_invoice_value,
                       c.name as customer_name
                FROM payments p
                JOIN export_invoices ei ON p.invoice_id = ei.id
                JOIN customers c ON ei.customer_id = c.id
                ORDER BY p.payment_date DESC, p.created_at DESC
                LIMIT ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    /**
     * Update invoice payment status based on total payments
     */
    public function updateInvoicePaymentStatus($invoiceId)
    {
        // Calculate total paid
        $sql = "SELECT COALESCE(SUM(amount), 0) as total_paid 
                FROM payments 
                WHERE invoice_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$invoiceId]);
        $result = $stmt->fetch();
        $totalPaid = $result['total_paid'];

        // Get invoice total and quotation_id
        $sql = "SELECT total_invoice_value, quotation_id FROM export_invoices WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$invoiceId]);
        $invoice = $stmt->fetch();
        $invoiceTotal = $invoice['total_invoice_value'];
        $quotationId = $invoice['quotation_id'];

        // Calculate balance and status
        $balanceDue = $invoiceTotal - $totalPaid;


        if ($totalPaid >= $invoiceTotal) {
            $status = 'paid';
            $balanceDue = 0;
            $dealStatus = 'CLOSED';  // Deal complete - fully paid
        } elseif ($totalPaid > 0) {
            $status = 'partial';
            $dealStatus = 'PARTIAL_PAID';  // Partially paid
        } else {
            $status = 'unpaid';
            $dealStatus = 'INVOICED';  // Invoice created but not paid yet
        }

        // Update invoice
        $sql = "UPDATE export_invoices 
                SET total_paid = ?, 
                    balance_due = ?, 
                    payment_status = ?
                WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$totalPaid, $balanceDue, $status, $invoiceId]);

        // Update linked quotation deal_status if exists
        if ($quotationId) {
            $sql = "UPDATE quotations 
                    SET deal_status = ? 
                    WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$dealStatus, $quotationId]);
        }

        return true;
    }

    /**
     * Get outstanding invoices
     */
    public function getOutstandingInvoices()
    {
        $sql = "SELECT ei.*, 
                       c.name as customer_name,
                       c.email as customer_email,
                       c.phone as customer_phone
                FROM export_invoices ei
                JOIN customers c ON ei.customer_id = c.id
                WHERE ei.payment_status IN ('unpaid', 'partial')
                ORDER BY ei.invoice_date ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Get payment summary statistics
     */
    public function getPaymentSummary()
    {
        $sql = "SELECT 
                    COUNT(DISTINCT CASE WHEN payment_status = 'paid' THEN id END) as paid_count,
                    COUNT(DISTINCT CASE WHEN payment_status = 'partial' THEN id END) as partial_count,
                    COUNT(DISTINCT CASE WHEN payment_status = 'unpaid' THEN id END) as unpaid_count,
                    COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total_invoice_value ELSE 0 END), 0) as total_paid_amount,
                    COALESCE(SUM(CASE WHEN payment_status IN ('unpaid', 'partial') THEN balance_due ELSE 0 END), 0) as total_outstanding
                FROM export_invoices";
        $stmt = $this->db->query($sql);
        return $stmt->fetch();
    }

    /**
     * Delete a payment
     */
    public function deletePayment($id)
    {
        try {
            $this->db->beginTransaction();

            // Get invoice_id before deleting
            $sql = "SELECT invoice_id FROM payments WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            $payment = $stmt->fetch();

            if (!$payment) {
                throw new Exception("Payment not found");
            }

            // Delete payment
            $sql = "DELETE FROM payments WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);

            // Update invoice status
            $this->updateInvoicePaymentStatus($payment['invoice_id']);

            $this->db->commit();
            return true;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
    public function getOutstandingAmount($invoiceId)
    {
        $sql = "SELECT balance_due FROM export_invoices WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$invoiceId]);
        return $stmt->fetchColumn();
    }
}
