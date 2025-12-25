-- Add seal_image_path column to company_profile table
ALTER TABLE company_profile 
ADD COLUMN seal_image_path VARCHAR(255) AFTER email;
