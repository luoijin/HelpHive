ALTER TABLE users
  ADD COLUMN location VARCHAR(160) NULL,
  ADD COLUMN language_preference ENUM('English','Español') NOT NULL DEFAULT 'English',
  ADD COLUMN volunteer_interest TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN organization_interest TINYINT(1) NOT NULL DEFAULT 0;
