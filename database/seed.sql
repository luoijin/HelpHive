-- Development fixtures for an empty HelpHive MVC database.
USE helphive_mvc;
START TRANSACTION;
SET @today = CURRENT_DATE;
SET @admin_hash = '$2y$10$LONR48iKE2AcE2tlerOtIOXxCqha5u4iaCz1NAo9tr3aNHc/6ReYO';
SET @demo_hash = '$2y$10$gDUpM.iJaIQhCOCLi9J1yud6zlBwbJfYQzq888M/.pishRazjFFD6';

INSERT INTO users (id, full_name, email, password_hash, role, is_active) VALUES
(1, 'Admin User', 'admin@helphive.org', @admin_hash, 'admin', 1),
(2, 'Blue Shores Rep', 'contact@blueshores.org', @demo_hash, 'organization', 1),
(3, 'Green Shift Rep', 'hello@greenshift.org', @demo_hash, 'organization', 1),
(4, 'Paws & Care Rep', 'info@pawscare.org', @demo_hash, 'organization', 1),
(5, 'John Smith', 'johnsmith@example.com', @demo_hash, 'volunteer', 1),
(6, 'Maria Santos', 'maria@example.com', @demo_hash, 'volunteer', 1),
(7, 'Cebu Readers Rep', 'readers@example.org', @demo_hash, 'organization', 1);

-- -------------------------------------------------------------
-- Seed Organizations
-- -------------------------------------------------------------
INSERT INTO organizations (id, user_id, name, description, contact_email, location, is_approved) VALUES
(1, 2, 'Blue Shores Initiative', 'Dedicated to shoreline conservation, marine ecosystem restoration, and coastal cleanups.', 'contact@blueshores.org', 'Lapu-Lapu City, Cebu', 1),
(2, 3, 'Green Shift Media', 'Youth-led digital environmental awareness and community sustainability advocacy.', 'hello@greenshift.org', 'Lapu-Lapu City, Cebu', 1),
(3, 4, 'Paws & Care Foundation', 'Animal shelter caring for rescued animals and finding loving adoptive homes.', 'info@pawscare.org', 'Cebu City, Cebu', 1),
(4, 7, 'Cebu Readers', 'Community reading and tutoring programs.', 'readers@example.org', 'Cebu City, Cebu', 0);

-- Two completed events and six open opportunities relative to the import date.
INSERT INTO opportunities (id, organization_id, title, description, cause_area, location, start_at, end_at, registration_deadline, capacity, requirements, status) VALUES
(1, 1, 'Coastal Cleanup Drive', 'Collect litter along the coast to protect marine life and keep local beaches clean. Help keep our shorelines pristine and ensure aquatic biodiversity thrives.', 'Environment', 'Lapu-Lapu City, Cebu', TIMESTAMP(DATE_ADD(@today, INTERVAL -7 DAY), '07:00:00'), TIMESTAMP(DATE_ADD(@today, INTERVAL -7 DAY), '10:00:00'), TIMESTAMP(DATE_ADD(@today, INTERVAL -8 DAY), '18:00:00'), 50, 'Wear comfortable clothes, bring drinking water and hat. Trash bags and gloves provided.', 'completed'),
(2, 2, 'Environmental Awareness Creator', 'Create digital infographics or awareness posts about recycling, plastic pollution, and environmental conservation.', 'Environment', 'Lapu-Lapu City, Cebu', TIMESTAMP(DATE_ADD(@today, INTERVAL 7 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(@today, INTERVAL 7 DAY), '12:00:00'), TIMESTAMP(DATE_ADD(@today, INTERVAL 6 DAY), '18:00:00'), 15, 'Proficiency in Canva or Adobe Express, stable internet connection.', 'published'),
(3, 3, 'Animal Shelter Assistant', 'Help care for rescued animals by preparing food, cleaning their spaces, and giving them attention and love.', 'Animal Welfare', 'Cebu City, Cebu', TIMESTAMP(DATE_ADD(@today, INTERVAL -3 DAY), '08:00:00'), TIMESTAMP(DATE_ADD(@today, INTERVAL -3 DAY), '12:00:00'), TIMESTAMP(DATE_ADD(@today, INTERVAL -4 DAY), '18:00:00'), 20, 'Comfortable around cats and dogs, wear closed shoes.', 'completed'),
(4, 1, 'Mangrove Tree Planting', 'Plant mangrove seedlings along the intertidal zone to restore natural coastal protection barriers.', 'Environment', 'Olango Island, Cebu', TIMESTAMP(DATE_ADD(@today, INTERVAL 14 DAY), '07:30:00'), TIMESTAMP(DATE_ADD(@today, INTERVAL 14 DAY), '11:30:00'), TIMESTAMP(DATE_ADD(@today, INTERVAL 13 DAY), '12:00:00'), 40, 'Ready to walk in mud and shallow water, sunscreen recommended.', 'published'),
(5, 3, 'Weekend Reading Buddies', 'Help children build reading comprehension and confidence through engaging storytelling sessions.', 'Education', 'Cebu City, Cebu', TIMESTAMP(DATE_ADD(@today, INTERVAL 15 DAY), '08:30:00'), TIMESTAMP(DATE_ADD(@today, INTERVAL 15 DAY), '11:30:00'), TIMESTAMP(DATE_ADD(@today, INTERVAL 14 DAY), '17:00:00'), 12, 'Patience and enthusiasm for teaching elementary kids.', 'published'),
(6, 1, 'Manila Bay Shoreline Restoration', 'Assist in shoreline cleanups and sorting collected recyclable debris along Roxas Boulevard.', 'Environment', 'Manila', TIMESTAMP(DATE_ADD(@today, INTERVAL 21 DAY), '07:00:00'), TIMESTAMP(DATE_ADD(@today, INTERVAL 21 DAY), '11:00:00'), TIMESTAMP(DATE_ADD(@today, INTERVAL 20 DAY), '18:00:00'), 60, 'Comfortable shoes, hydration bottle, sun protection.', 'published'),
(7, 2, 'Youth Digital Literacy Mentors', 'Facilitate introductory digital skills and safe internet usage workshops for community youth.', 'Education', 'Quezon City', TIMESTAMP(DATE_ADD(@today, INTERVAL 22 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(@today, INTERVAL 22 DAY), '13:00:00'), TIMESTAMP(DATE_ADD(@today, INTERVAL 21 DAY), '18:00:00'), 25, 'Basic computer literacy and enthusiasm for sharing knowledge.', 'published'),
(8, 3, 'Davao Community Food Hub & Relief', 'Help organize community food pantry packs and assist in relief meal preparation for local families.', 'Community Support', 'Davao City', TIMESTAMP(DATE_ADD(@today, INTERVAL 28 DAY), '08:00:00'), TIMESTAMP(DATE_ADD(@today, INTERVAL 28 DAY), '12:00:00'), TIMESTAMP(DATE_ADD(@today, INTERVAL 27 DAY), '18:00:00'), 30, 'Closed shoes, comfortable clothes, team spirit.', 'published');

-- -------------------------------------------------------------
-- Seed Registrations
-- -------------------------------------------------------------
INSERT INTO registrations (id, opportunity_id, volunteer_id, status, registered_at) VALUES
(1, 1, 5, 'registered', TIMESTAMP(DATE_ADD(@today, INTERVAL -12 DAY), '09:00:00')),
(2, 3, 5, 'registered', TIMESTAMP(DATE_ADD(@today, INTERVAL -10 DAY), '10:30:00')),
(3, 1, 6, 'registered', TIMESTAMP(DATE_ADD(@today, INTERVAL -12 DAY), '11:00:00'));

-- Legacy registrations intentionally have no registration_details row: no consent is fabricated.
-- New submissions create private details and explicit consent in the registration transaction.

-- Only verified hours count toward the dashboard total.
INSERT INTO attendance_and_hours (id, registration_id, attendance_status, hours_claimed, hours_verified, verification_status, verified_by, verified_at) VALUES
(1, 1, 'present', 3.00, 3.00, 'verified', 2, TIMESTAMP(DATE_ADD(@today, INTERVAL -7 DAY), '14:00:00')),
(2, 2, 'present', 4.00, NULL, 'pending', NULL, NULL),
(3, 3, 'present', 3.00, 3.00, 'verified', 2, TIMESTAMP(DATE_ADD(@today, INTERVAL -7 DAY), '14:00:00'));

-- -------------------------------------------------------------
-- Seed Notifications
-- -------------------------------------------------------------
INSERT INTO notifications (id, user_id, type, message, link, is_read) VALUES
(1, 5, 'hours_verified', 'Blue Shores Initiative verified 3.00 service hours for Coastal Cleanup Drive.', '/volunteer/hours', 0),
(2, 5, 'registration_approved', 'Your registration for Coastal Cleanup Drive was confirmed!', '/volunteer/registrations', 1),
(3, 2, 'new_registration', 'John Smith registered for Coastal Cleanup Drive.', '/org/opportunities/1/attendance', 1);

INSERT INTO saved_opportunities (user_id, opportunity_id) VALUES (5, 4), (6, 2);
COMMIT;
