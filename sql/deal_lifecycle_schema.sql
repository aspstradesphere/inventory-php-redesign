-- Deal Lifecycle Enhancement
-- Add deal_status column to quotations table to track complete lifecycle

-- Add deal_status to quotations
ALTER TABLE quotations 
ADD COLUMN IF NOT EXISTS deal_status ENUM(
    'DRAFT',           -- Initial quotation being prepared
    'SHARED',          -- Quotation sent to customer
    'FINAL',           -- Quotation finalized, awaiting decision
    'WON',             -- Customer accepted, invoice created
    'INVOICED',        -- Invoice generated from quotation
    'PARTIAL_PAID',    -- Invoice partially paid
    'CLOSED',          -- Deal complete - fully paid
    'LOST'             -- Customer rejected/deal lost
) DEFAULT 'DRAFT' AFTER status;

-- Add invoice_id to track which invoice was created from this quotation
ALTER TABLE quotations
ADD COLUMN IF NOT EXISTS invoice_id INT NULL AFTER deal_status,
ADD FOREIGN KEY (invoice_id) REFERENCES export_invoices(id) ON DELETE SET NULL;

-- Add quotation_id to export_invoices to link back
ALTER TABLE export_invoices
ADD COLUMN IF NOT EXISTS quotation_id INT NULL,
ADD FOREIGN KEY (quotation_id) REFERENCES quotations(id) ON DELETE SET NULL;
