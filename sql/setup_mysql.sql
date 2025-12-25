-- MySQL version of setup.sql for Hostinger
-- Run this in phpMyAdmin after creating your database

-- Items table
CREATE TABLE IF NOT EXISTS items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(200) NOT NULL,
    description VARCHAR(500),
    unit VARCHAR(20) NOT NULL,
    hs_code VARCHAR(20),
    default_purchase_price DECIMAL(18, 2) DEFAULT 0,
    default_sale_price DECIMAL(18, 2) DEFAULT 0,
    gst_rate DECIMAL(5, 2) DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Customers table
CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    short_name VARCHAR(100),
    address_line1 VARCHAR(255),
    address_line2 VARCHAR(255),
    city VARCHAR(100),
    state VARCHAR(100),
    postal_code VARCHAR(20),
    country VARCHAR(100),
    tax_number VARCHAR(50),
    email VARCHAR(150),
    phone VARCHAR(50),
    is_export BOOLEAN NOT NULL DEFAULT TRUE,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Suppliers table
CREATE TABLE IF NOT EXISTS suppliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    address_line1 VARCHAR(255),
    address_line2 VARCHAR(255),
    city VARCHAR(100),
    state VARCHAR(100),
    postal_code VARCHAR(20),
    country VARCHAR(100),
    tax_number VARCHAR(50),
    email VARCHAR(150),
    phone VARCHAR(50),
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Stock movements table
CREATE TABLE IF NOT EXISTS stock_movements (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    warehouse_id INT,
    movement_date DATE NOT NULL,
    movement_type VARCHAR(3) NOT NULL,
    quantity DECIMAL(18, 3) NOT NULL,
    unit_price DECIMAL(18, 4),
    reference_type VARCHAR(30),
    reference_id BIGINT,
    notes VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES items(id),
    INDEX idx_item (item_id),
    INDEX idx_date (movement_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Purchase headers table
CREATE TABLE IF NOT EXISTS purchase_headers (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    doc_no VARCHAR(50) UNIQUE NOT NULL,
    doc_date DATE NOT NULL,
    supplier_id INT NOT NULL,
    reference_no VARCHAR(100),
    currency_code VARCHAR(10) NOT NULL DEFAULT 'INR',
    total_goods_value DECIMAL(18, 2) DEFAULT 0,
    other_charges DECIMAL(18, 2) DEFAULT 0,
    total_invoice_value DECIMAL(18, 2) DEFAULT 0,
    remarks VARCHAR(255),
    status ENUM('OPEN', 'CANCELLED') NOT NULL DEFAULT 'OPEN',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Purchase lines table
CREATE TABLE IF NOT EXISTS purchase_lines (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    header_id BIGINT NOT NULL,
    line_no INT NOT NULL,
    item_id INT NOT NULL,
    description VARCHAR(255),
    quantity DECIMAL(18, 3) NOT NULL,
    unit VARCHAR(20),
    unit_price DECIMAL(18, 4) NOT NULL,
    FOREIGN KEY (header_id) REFERENCES purchase_headers(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Export invoices table
CREATE TABLE IF NOT EXISTS export_invoices (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    invoice_no VARCHAR(50) UNIQUE NOT NULL,
    invoice_date DATE NOT NULL,
    customer_id INT NOT NULL,
    channel ENUM('EXPORT', 'AMAZON', 'DOMESTIC') NOT NULL DEFAULT 'EXPORT',
    marketplace VARCHAR(50),
    marketplace_order_id VARCHAR(100),
    buyer_reference VARCHAR(100),
    consignee VARCHAR(255),
    notify_party VARCHAR(255),
    port_of_loading VARCHAR(100),
    port_of_discharge VARCHAR(100),
    final_destination VARCHAR(100),
    incoterm VARCHAR(20),
    currency_code VARCHAR(10) NOT NULL DEFAULT 'USD',
    exchange_rate DECIMAL(18, 6) DEFAULT 1,
    total_goods_value DECIMAL(18, 2) DEFAULT 0,
    freight_amount DECIMAL(18, 2) DEFAULT 0,
    insurance_amount DECIMAL(18, 2) DEFAULT 0,
    other_charges DECIMAL(18, 2) DEFAULT 0,
    total_invoice_value DECIMAL(18, 2) DEFAULT 0,
    supply_type ENUM('INTRA', 'INTER', 'EXPORT_WP', 'EXPORT_WO') NOT NULL DEFAULT 'INTRA',
    place_of_supply VARCHAR(100),
    total_taxable_value DECIMAL(18, 2) DEFAULT 0,
    total_igst DECIMAL(18, 2) DEFAULT 0,
    total_cgst DECIMAL(18, 2) DEFAULT 0,
    total_sgst DECIMAL(18, 2) DEFAULT 0,
    total_invoice_value_with_tax DECIMAL(18, 2) DEFAULT 0,
    remarks VARCHAR(255),
    status ENUM('OPEN', 'SHIPPED', 'DELIVERED', 'CLOSED', 'CANCELLED') NOT NULL DEFAULT 'OPEN',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Export invoice lines table
CREATE TABLE IF NOT EXISTS export_invoice_lines (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    invoice_id BIGINT NOT NULL,
    line_no INT NOT NULL,
    item_id INT,
    description VARCHAR(255) NOT NULL,
    hs_code VARCHAR(20),
    quantity DECIMAL(18, 3) NOT NULL,
    unit VARCHAR(20),
    unit_price DECIMAL(18, 4) NOT NULL,
    allocated_charge DECIMAL(18, 2) NOT NULL DEFAULT 0,
    package_type VARCHAR(50),
    packages INT,
    marks_numbers VARCHAR(255),
    net_weight DECIMAL(18, 3),
    gross_weight DECIMAL(18, 3),
    taxable_value DECIMAL(18, 2) DEFAULT 0,
    igst_rate DECIMAL(5, 2) DEFAULT 0,
    igst_amount DECIMAL(18, 2) DEFAULT 0,
    cgst_rate DECIMAL(5, 2) DEFAULT 0,
    cgst_amount DECIMAL(18, 2) DEFAULT 0,
    sgst_rate DECIMAL(5, 2) DEFAULT 0,
    sgst_amount DECIMAL(18, 2) DEFAULT 0,
    FOREIGN KEY (invoice_id) REFERENCES export_invoices(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Quotations table
CREATE TABLE IF NOT EXISTS quotations (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    quote_no VARCHAR(50) UNIQUE NOT NULL,
    quote_date DATE NOT NULL,
    customer_id INT NOT NULL,
    currency_code VARCHAR(10) NOT NULL DEFAULT 'USD',
    exchange_rate DECIMAL(18, 6) DEFAULT 1,
    port_of_loading VARCHAR(100),
    port_of_discharge VARCHAR(100),
    final_destination VARCHAR(100),
    incoterm VARCHAR(20),
    payment_terms VARCHAR(255),
    total_goods_value DECIMAL(18, 2) DEFAULT 0,
    freight_amount DECIMAL(18, 2) DEFAULT 0,
    insurance_amount DECIMAL(18, 2) DEFAULT 0,
    other_charges DECIMAL(18, 2) DEFAULT 0,
    total_quote_value DECIMAL(18, 2) DEFAULT 0,
    remarks VARCHAR(255),
    status ENUM('DRAFT', 'SENT', 'APPROVED', 'REJECTED', 'CONVERTED') NOT NULL DEFAULT 'DRAFT',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Quotation lines table
CREATE TABLE IF NOT EXISTS quotation_lines (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    quote_id BIGINT NOT NULL,
    line_no INT NOT NULL,
    item_id INT,
    description VARCHAR(255) NOT NULL,
    quantity DECIMAL(18, 3) NOT NULL,
    unit VARCHAR(20),
    cost_price DECIMAL(18, 4),
    margin_percent DECIMAL(5, 2) DEFAULT 0,
    unit_price DECIMAL(18, 4) NOT NULL,
    amount DECIMAL(18, 2) NOT NULL,
    FOREIGN KEY (quote_id) REFERENCES quotations(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Shipments table
CREATE TABLE IF NOT EXISTS shipments (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    invoice_id BIGINT NOT NULL,
    shipment_date DATE NOT NULL,
    carrier_name VARCHAR(100),
    tracking_number VARCHAR(100),
    awb_bl_number VARCHAR(100),
    bl_date DATE,
    container_number VARCHAR(50),
    seal_number VARCHAR(50),
    container_type VARCHAR(50),
    actual_freight_cost DECIMAL(18,2) DEFAULT 0,
    actual_insurance_cost DECIMAL(18,2) DEFAULT 0,
    other_shipping_charges DECIMAL(18,2) DEFAULT 0,
    estimated_delivery_date DATE,
    actual_delivery_date DATE,
    status ENUM('PREPARING', 'SHIPPED', 'IN_TRANSIT', 'DELIVERED', 'CANCELLED') DEFAULT 'PREPARING',
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (invoice_id) REFERENCES export_invoices(id) ON DELETE CASCADE,
    INDEX idx_invoice (invoice_id),
    INDEX idx_status (status),
    INDEX idx_shipment_date (shipment_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
