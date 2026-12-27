ALTER TABLE organizations
  ADD COLUMN organization_type VARCHAR(80) NULL,
  ADD COLUMN cause_areas VARCHAR(255) NULL,
  ADD COLUMN street_address VARCHAR(160) NULL,
  ADD COLUMN contact_number VARCHAR(25) NULL,
  ADD COLUMN website VARCHAR(2048) NULL,
  ADD COLUMN contact_person VARCHAR(120) NULL,
  ADD COLUMN representative_position VARCHAR(120) NULL,
  ADD COLUMN logo_path VARCHAR(255) NULL;
