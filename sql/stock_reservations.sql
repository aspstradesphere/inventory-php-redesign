-- Stock Reservations Table
-- Tracks inventory reserved by quotations with status-based management

CREATE TABLE IF NOT EXISTS stock_reservations (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    quotation_line_id BIGINT NOT NULL,
    item_id INT NOT NULL,
    quantity DECIMAL(18, 3) NOT NULL,
    reservation_status ENUM('HOLD', 'FREEZE', 'RELEASED') NOT NULL DEFAULT 'HOLD',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (quotation_line_id) REFERENCES quotation_lines(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(id),
    INDEX idx_item_status (item_id, reservation_status),
    INDEX idx_quotation_line (quotation_line_id)
);

-- Add index for efficient stock availability queries
CREATE INDEX idx_reservation_lookup ON stock_reservations(item_id, reservation_status, quantity);
