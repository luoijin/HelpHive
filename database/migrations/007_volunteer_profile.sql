ALTER TABLE users
  ADD COLUMN phone_number VARCHAR(25) NULL AFTER organization_interest,
  ADD COLUMN about_me TEXT NULL AFTER phone_number,
  ADD COLUMN cause_interests VARCHAR(255) NULL AFTER about_me,
  ADD COLUMN skills VARCHAR(255) NULL AFTER cause_interests;
