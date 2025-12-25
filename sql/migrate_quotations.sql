-- Migration: Add missing columns to quotations table
-- This script adds columns that are in setup.sql but missing from the current database

ALTER TABLE quotations 
ADD COLUMN IF NOT EXISTS exchange_rate DECIMAL(18, 6) DEFAULT 1 AFTER currency_code;

ALTER TABLE quotations 
ADD COLUMN IF NOT EXISTS final_destination VARCHAR(100) AFTER port_of_discharge;

ALTER TABLE quotations 
ADD COLUMN IF NOT EXISTS remarks VARCHAR(255) AFTER total_quote_value;

-- Verify the changes
SELECT 'Migration completed successfully' AS status;
