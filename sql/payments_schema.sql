-- Payment Tracking Schema
-- This creates the payments table and updates export_invoices table

-- Create payments table
CREATE TABLE IF NOT EXISTS payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_id INT NOT NULL,
    payment_date DATE NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    payment_method ENUM('cash', 'bank_transfer', 'cheque', 'card', 'upi', 'other') DEFAULT 'cash',
    reference_number VARCHAR(100),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_by VARCHAR(100),
    FOREIGN KEY (invoice_id) REFERENCES export_invoices(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add payment tracking fields to export_invoices
ALTER TABLE export_invoices 
ADD COLUMN IF NOT EXISTS payment_status ENUM('unpaid', 'partial', 'paid') DEFAULT 'unpaid',
ADD COLUMN IF NOT EXISTS total_paid DECIMAL(15,2) DEFAULT 0,
ADD COLUMN IF NOT EXISTS balance_due DECIMAL(15,2) DEFAULT 0;

-- Update balance_due for existing invoices
UPDATE export_invoices 
SET balance_due = total_invoice_value - COALESCE(total_paid, 0)
WHERE balance_due IS NULL OR balance_due = 0;
