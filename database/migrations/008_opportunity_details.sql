ALTER TABLE opportunities
  ADD COLUMN short_description VARCHAR(500) NULL AFTER description,
  ADD COLUMN tasks TEXT NULL AFTER short_description,
  ADD COLUMN cause_areas VARCHAR(255) NULL AFTER cause_area,
  ADD COLUMN location_type ENUM('On-site','Remote') NOT NULL DEFAULT 'On-site' AFTER location,
  ADD COLUMN good_for VARCHAR(255) NULL AFTER requirements,
  ADD COLUMN duration ENUM('One day','A few days','Ongoing') NOT NULL DEFAULT 'One day' AFTER good_for,
  ADD COLUMN skills_needed VARCHAR(255) NULL AFTER duration,
  ADD COLUMN additional_instructions TEXT NULL AFTER skills_needed,
  ADD COLUMN image_path VARCHAR(255) NULL AFTER additional_instructions;

ALTER TABLE attendance_and_hours
  ADD COLUMN organizer_notes TEXT NULL AFTER hours_verified;
