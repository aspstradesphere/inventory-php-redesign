-- Hostinger Deployment SQL (Robust Version)
-- Consolidated Schema for Inventory Application
-- Generated on 2025-12-21

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;

-- --------------------------------------------------------
-- Drop existing tables to ensure clean state
-- --------------------------------------------------------

DROP TABLE IF EXISTS `purchase_costs`;
DROP TABLE IF EXISTS `company_profile`;
DROP TABLE IF EXISTS `stock_reservations`;
DROP TABLE IF EXISTS `shipments`;
DROP TABLE IF EXISTS `export_invoice_lines`;
DROP TABLE IF EXISTS `export_invoices`;
DROP TABLE IF EXISTS `quotation_lines`;
DROP TABLE IF EXISTS `quotations`;
DROP TABLE IF EXISTS `purchase_lines`;
DROP TABLE IF EXISTS `purchase_headers`;
DROP TABLE IF EXISTS `stock_movements`;
DROP TABLE IF EXISTS `suppliers`;
DROP TABLE IF EXISTS `customers`;
DROP TABLE IF EXISTS `items`;

-- --------------------------------------------------------

--
-- Table structure for table `items`
--

CREATE TABLE `items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hs_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `default_purchase_price` decimal(18,2) DEFAULT 0.00,
  `default_sale_price` decimal(18,2) DEFAULT 0.00,
  `gst_rate` decimal(5,2) DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `short_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address_line1` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address_line2` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `postal_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tax_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_export` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `address` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address_line1` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address_line2` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `postal_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tax_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock_movements`
--

CREATE TABLE `stock_movements` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `item_id` int(11) NOT NULL,
  `warehouse_id` int(11) DEFAULT NULL,
  `movement_date` date NOT NULL,
  `movement_type` varchar(3) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` decimal(18,3) NOT NULL,
  `unit_price` decimal(18,4) DEFAULT NULL,
  `reference_type` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` bigint(20) DEFAULT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_item` (`item_id`),
  KEY `idx_date` (`movement_date`),
  CONSTRAINT `fk_stock_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `purchase_headers`
--

CREATE TABLE `purchase_headers` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `doc_no` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `doc_date` date NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `reference_no` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `currency_code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INR',
  `total_goods_value` decimal(18,2) DEFAULT 0.00,
  `other_charges` decimal(18,2) DEFAULT 0.00,
  `total_invoice_value` decimal(18,2) DEFAULT 0.00,
  `remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('OPEN','CANCELLED') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'OPEN',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `doc_no` (`doc_no`),
  KEY `fk_purchase_supplier` (`supplier_id`),
  CONSTRAINT `fk_purchase_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `purchase_lines`
--

CREATE TABLE `purchase_lines` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `header_id` bigint(20) NOT NULL,
  `line_no` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` decimal(18,3) NOT NULL,
  `unit` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit_price` decimal(18,4) NOT NULL,
  `landed_cost` decimal(18,4) DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `fk_pl_header` (`header_id`),
  KEY `fk_pl_item` (`item_id`),
  CONSTRAINT `fk_pl_header` FOREIGN KEY (`header_id`) REFERENCES `purchase_headers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pl_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quotations`
--

CREATE TABLE `quotations` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `quote_no` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quote_date` date NOT NULL,
  `customer_id` int(11) NOT NULL,
  `currency_code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `exchange_rate` decimal(18,6) DEFAULT 1.000000,
  `port_of_loading` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `port_of_discharge` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `final_destination` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `incoterm` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_terms` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `total_goods_value` decimal(18,2) DEFAULT 0.00,
  `freight_amount` decimal(18,2) DEFAULT 0.00,
  `insurance_amount` decimal(18,2) DEFAULT 0.00,
  `other_charges` decimal(18,2) DEFAULT 0.00,
  `total_quote_value` decimal(18,2) DEFAULT 0.00,
  `remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('DRAFT','SENT','APPROVED','REJECTED','CONVERTED','SHARED','FINAL','WON','LOST') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SHARED',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `quote_no` (`quote_no`),
  KEY `fk_quote_customer` (`customer_id`),
  CONSTRAINT `fk_quote_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quotation_lines`
--

CREATE TABLE `quotation_lines` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `header_id` bigint(20) NOT NULL,
  `line_no` int(11) NOT NULL,
  `item_id` int(11) DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL, 
  `quantity` decimal(18,3) NOT NULL,
  `unit` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cost_per_unit` decimal(18,4) DEFAULT NULL,
  `margin_percent` decimal(5,2) DEFAULT 0.00,
  `price_per_unit` decimal(18,4) NOT NULL,
  `line_total` decimal(18,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_ql_header` (`header_id`),
  KEY `fk_ql_item` (`item_id`),
  CONSTRAINT `fk_ql_header` FOREIGN KEY (`header_id`) REFERENCES `quotations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ql_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `export_invoices`
--

CREATE TABLE `export_invoices` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `invoice_no` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `invoice_date` date NOT NULL,
  `customer_id` int(11) NOT NULL,
  `channel` enum('EXPORT','AMAZON','DOMESTIC') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'EXPORT',
  `marketplace` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'EXPORT',
  `marketplace_order_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quotation_id` bigint(20) DEFAULT NULL,
  `buyer_reference` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `consignee` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notify_party` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `port_of_loading` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `port_of_discharge` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `final_destination` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `incoterm` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `currency_code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `exchange_rate` decimal(18,6) DEFAULT 1.000000,
  `total_goods_value` decimal(18,2) DEFAULT 0.00,
  `freight_amount` decimal(18,2) DEFAULT 0.00,
  `insurance_amount` decimal(18,2) DEFAULT 0.00,
  `other_charges` decimal(18,2) DEFAULT 0.00,
  `total_invoice_value` decimal(18,2) DEFAULT 0.00,
  `supply_type` enum('INTRA','INTER','EXPORT_WP','EXPORT_WO') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INTRA',
  `place_of_supply` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `total_taxable_value` decimal(18,2) DEFAULT 0.00,
  `total_igst` decimal(18,2) DEFAULT 0.00,
  `total_cgst` decimal(18,2) DEFAULT 0.00,
  `total_sgst` decimal(18,2) DEFAULT 0.00,
  `total_invoice_value_with_tax` decimal(18,2) DEFAULT 0.00,
  `remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('OPEN','SHIPPED','DELIVERED','CLOSED','CANCELLED') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'OPEN',
  `pdf_generated_at` datetime DEFAULT NULL,
  `last_emailed_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_no` (`invoice_no`),
  KEY `fk_invoice_customer` (`customer_id`),
  KEY `fk_invoice_quotation` (`quotation_id`),
  CONSTRAINT `fk_invoice_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `fk_invoice_quotation` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `export_invoice_lines`
--

CREATE TABLE `export_invoice_lines` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `invoice_id` bigint(20) NOT NULL,
  `line_no` int(11) NOT NULL,
  `item_id` int(11) DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hs_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` decimal(18,3) NOT NULL,
  `unit` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit_price` decimal(18,4) NOT NULL,
  `allocated_charge` decimal(18,2) NOT NULL DEFAULT 0.00,
  `package_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `packages` int(11) DEFAULT NULL,
  `marks_numbers` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `net_weight` decimal(18,3) DEFAULT NULL,
  `gross_weight` decimal(18,3) DEFAULT NULL,
  `taxable_value` decimal(18,2) DEFAULT 0.00,
  `igst_rate` decimal(5,2) DEFAULT 0.00,
  `igst_amount` decimal(18,2) DEFAULT 0.00,
  `cgst_rate` decimal(5,2) DEFAULT 0.00,
  `cgst_amount` decimal(18,2) DEFAULT 0.00,
  `sgst_rate` decimal(5,2) DEFAULT 0.00,
  `sgst_amount` decimal(18,2) DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `fk_eil_invoice` (`invoice_id`),
  KEY `fk_eil_item` (`item_id`),
  CONSTRAINT `fk_eil_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `export_invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_eil_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shipments`
--

CREATE TABLE `shipments` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `invoice_id` bigint(20) NOT NULL,
  `shipment_date` date NOT NULL,
  `carrier_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tracking_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `awb_bl_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bl_date` date DEFAULT NULL,
  `container_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `seal_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `container_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `actual_freight_cost` decimal(18,2) DEFAULT 0.00,
  `actual_insurance_cost` decimal(18,2) DEFAULT 0.00,
  `other_shipping_charges` decimal(18,2) DEFAULT 0.00,
  `estimated_delivery_date` date DEFAULT NULL,
  `actual_delivery_date` date DEFAULT NULL,
  `status` enum('PREPARING','SHIPPED','IN_TRANSIT','DELIVERED','CANCELLED') COLLATE utf8mb4_unicode_ci DEFAULT 'PREPARING',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp DEFAULT current_timestamp(),
  `updated_at` timestamp DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_invoice` (`invoice_id`),
  KEY `idx_status` (`status`),
  KEY `idx_shipment_date` (`shipment_date`),
  CONSTRAINT `fk_shipment_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `export_invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock_reservations`
--

CREATE TABLE `stock_reservations` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `quotation_line_id` bigint(20) NOT NULL,
  `item_id` int(11) NOT NULL,
  `quantity` decimal(18,3) NOT NULL,
  `reservation_status` enum('HOLD','FREEZE','RELEASED') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'HOLD',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_item_status` (`item_id`,`reservation_status`),
  KEY `idx_quotation_line` (`quotation_line_id`),
  KEY `idx_reservation_lookup` (`item_id`,`reservation_status`,`quantity`),
  CONSTRAINT `fk_stock_res_qline` FOREIGN KEY (`quotation_line_id`) REFERENCES `quotation_lines` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_stock_res_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `company_profile`
--

CREATE TABLE `company_profile` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `company_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'APSS TradeSphere LLP',
  `llpin` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'ACR-3640',
  `address` text COLLATE utf8mb4_unicode_ci,
  `gstin` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pan` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `seal_image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT 'public/uploads/company/company_seal.png',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `company_profile`
--

INSERT INTO `company_profile` (`company_name`, `llpin`, `address`, `email`, `seal_image_path`) 
VALUES 
('APSS TradeSphere LLP', 'ACR-3640', 'Registered Office: Karta, Muzaffarpur, Bihar', 'sales@apsstradesphere.com', 'public/uploads/company/company_seal.png')
ON DUPLICATE KEY UPDATE id=id;

-- --------------------------------------------------------

--
-- Table structure for table `purchase_costs`
--

CREATE TABLE `purchase_costs` (
    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `header_id` BIGINT NOT NULL,
    `cost_name` VARCHAR(100) NOT NULL,
    `cost_type` ENUM('FIXED', 'PERCENTAGE') NOT NULL DEFAULT 'FIXED',
    `amount` DECIMAL(18, 2) NOT NULL DEFAULT 0,
    `allocation` ENUM('NONE', 'WEIGHT', 'VALUE') NOT NULL DEFAULT 'NONE',
    FOREIGN KEY (`header_id`) REFERENCES `purchase_headers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;
SET FOREIGN_KEY_CHECKS = 1;
