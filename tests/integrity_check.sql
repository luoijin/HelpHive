SELECT ah.id FROM attendance_and_hours ah WHERE ah.verification_status = 'verified' AND (ah.hours_verified IS NULL OR ah.hours_verified <= 0);
SELECT ah.id FROM attendance_and_hours ah WHERE ah.verification_status <> 'verified' AND ah.hours_verified IS NOT NULL;
SELECT o.id FROM opportunities o JOIN registrations r ON r.opportunity_id = o.id AND r.status = 'registered' GROUP BY o.id, o.capacity HAVING COUNT(*) > o.capacity;
SELECT opportunity_id, volunteer_id FROM registrations GROUP BY opportunity_id, volunteer_id HAVING COUNT(*) > 1;
SELECT ah.id FROM attendance_and_hours ah JOIN registrations r ON r.id = ah.registration_id WHERE ah.verification_status = 'verified' AND r.status <> 'registered';
