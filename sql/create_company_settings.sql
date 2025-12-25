-- Create company_settings table for invoice printing
CREATE TABLE IF NOT EXISTS company_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(255) NOT NULL DEFAULT 'APSS TradeSphere LLP',
    llpin VARCHAR(50) DEFAULT 'ACR-3640',
    address TEXT,
    gstin VARCHAR(50),
    email VARCHAR(150),
    phone VARCHAR(50),
    seal_image_path VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default company settings
INSERT INTO company_settings (company_name, llpin, address, email) 
VALUES (
    'APSS TradeSphere LLP',
    'ACR-3640',
    'Registered Office: Karta, Muzaffarpur, Bihar',
    'sales@apsstradesphere.com'
) ON DUPLICATE KEY UPDATE id=id;
