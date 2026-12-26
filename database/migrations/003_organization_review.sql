-- For installations created before the organization review queue.
ALTER TABLE organizations ADD COLUMN rejected_at DATETIME NULL AFTER is_approved;
