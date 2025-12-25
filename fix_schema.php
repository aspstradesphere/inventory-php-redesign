<?php
require_once 'src/Database.php';

try {
    $db = Database::getInstance()->getConnection();

    // Explicitly Drop to ensure clean state (Since it's a new feature under dev)
    $db->exec("DROP TABLE IF EXISTS quotation_lines");
    $db->exec("DROP TABLE IF EXISTS quotations");

    $sql = "
    CREATE TABLE quotations (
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
    );

    CREATE TABLE quotation_lines (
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
    );
    ";

    // Split and Execute
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    foreach ($statements as $stmt) {
        if (!empty($stmt)) {
            $db->exec($stmt);
        }
    }

    echo "Quotations tables recreated successfully.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
