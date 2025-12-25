-- Create shipments table for tracking shipping details
CREATE TABLE IF NOT EXISTS shipments (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    invoice_id BIGINT NOT NULL,
    shipment_date DATE NOT NULL,
    
    -- Carrier & Tracking
    carrier_name VARCHAR(100),
    tracking_number VARCHAR(100),
    awb_bl_number VARCHAR(100),
    bl_date DATE,
    
    -- Container Details (for sea freight)
    container_number VARCHAR(50),
    seal_number VARCHAR(50),
    container_type VARCHAR(50),
    
    -- Shipping Costs
    actual_freight_cost DECIMAL(18,2) DEFAULT 0,
    actual_insurance_cost DECIMAL(18,2) DEFAULT 0,
    other_shipping_charges DECIMAL(18,2) DEFAULT 0,
    
    -- Delivery Tracking
    estimated_delivery_date DATE,
    actual_delivery_date DATE,
    
    -- Status
    status ENUM('PREPARING', 'SHIPPED', 'IN_TRANSIT', 'DELIVERED', 'CANCELLED') DEFAULT 'PREPARING',
    
    -- Notes
    remarks TEXT,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (invoice_id) REFERENCES export_invoices(id) ON DELETE CASCADE,
    INDEX idx_invoice (invoice_id),
    INDEX idx_status (status),
    INDEX idx_shipment_date (shipment_date)
);

-- Update export_invoices to add SHIPPED and DELIVERED statuses
ALTER TABLE export_invoices 
MODIFY COLUMN status ENUM('OPEN', 'SHIPPED', 'DELIVERED', 'CLOSED', 'CANCELLED') NOT NULL DEFAULT 'OPEN';
