-- Additive: existing registrations keep no details row; do not invent past consent.
CREATE TABLE registration_details (
  registration_id INT UNSIGNED PRIMARY KEY,
  phone VARCHAR(25) NOT NULL,
  reason TEXT NULL,
  notes TEXT NULL,
  consented_at TIMESTAMP NOT NULL,
  terms_version VARCHAR(40) NOT NULL,
  CONSTRAINT fk_registration_details_reg FOREIGN KEY (registration_id) REFERENCES registrations(id) ON DELETE CASCADE
) ENGINE=InnoDB;
