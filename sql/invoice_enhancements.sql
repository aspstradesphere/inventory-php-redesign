-- Export Invoice Enhancements Schema
-- Add marketplace and quotation integration fields

-- Add new columns to export_invoices table
ALTER TABLE export_invoices 
ADD COLUMN marketplace VARCHAR(50) DEFAULT 'EXPORT' AFTER channel,
ADD COLUMN marketplace_order_id VARCHAR(100) DEFAULT NULL AFTER marketplace,
ADD COLUMN quotation_id INT DEFAULT NULL AFTER marketplace_order_id,
ADD COLUMN pdf_generated_at DATETIME DEFAULT NULL,
ADD COLUMN last_emailed_at DATETIME DEFAULT NULL;

-- Add foreign key to quotations
ALTER TABLE export_invoices
ADD CONSTRAINT fk_invoice_quotation 
FOREIGN KEY (quotation_id) REFERENCES quotations(id) ON DELETE SET NULL;

-- Create company_settings table for company seal and details
CREATE TABLE IF NOT EXISTS company_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(255) NOT NULL DEFAULT 'APSS TradeSphere LLP',
    address TEXT,
    city VARCHAR(100),
    state VARCHAR(100),
    pincode VARCHAR(10),
    gstin VARCHAR(20),
    pan VARCHAR(15),
    llpin VARCHAR(50),
    email VARCHAR(100) DEFAULT 'sales@apsstradesphere.com',
    phone VARCHAR(20),
    seal_image_path VARCHAR(255) DEFAULT 'public/uploads/company/company_seal.png',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default company settings
INSERT INTO company_settings (company_name, llpin, address, email, seal_image_path) 
VALUES (
    'APSS TradeSphere LLP',
    'ACR-3640',
    'Registered Office: Karta, Muzaffarpur, Bihar',
    'sales@apsstradesphere.com',
    'public/uploads/company/company_seal.png'
);
