<?php
declare(strict_types=1);

/** Bookmarks are private to the volunteer who saved them. */
final class SavedOpportunityModel
{
    /** Use the application connection for all bookmark operations. */
    public function __construct(private PDO $db) {}

    /** Lock visibility during the idempotent insert and reject unpublished targets. */
    public function save(int $userId, int $opportunityId): bool
    {
        $this->db->beginTransaction();
        try {
            $check = $this->db->prepare(
                "SELECT o.id FROM opportunities o
                 JOIN organizations org ON org.id = o.organization_id
                 JOIN users owner ON owner.id = org.user_id
                 JOIN users v ON v.id = :user AND v.role = 'volunteer' AND v.is_active = 1
                 WHERE o.id = :opp AND o.status = 'published' AND org.is_approved = 1
                   AND owner.is_active = 1 FOR SHARE"
            );
            $check->execute(['user' => $userId, 'opp' => $opportunityId]);
            if (!$check->fetchColumn()) {
                $this->db->rollBack();
                return false;
            }
            $st = $this->db->prepare(
                'INSERT INTO saved_opportunities (user_id, opportunity_id) VALUES (:user, :opp)
                 ON DUPLICATE KEY UPDATE opportunity_id = saved_opportunities.opportunity_id'
            );
            $st->execute(['user' => $userId, 'opp' => $opportunityId]);
            $this->db->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    /** Removal remains available after the listing closes. */
    public function unsave(int $userId, int $opportunityId): bool
    {
        $st = $this->db->prepare('DELETE FROM saved_opportunities WHERE user_id = :uid AND opportunity_id = :oid');
        return $st->execute(['uid' => $userId, 'oid' => $opportunityId]);
    }

    /** Determine the initial state on the opportunity detail page. */
    public function isSaved(int $userId, int $opportunityId): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM saved_opportunities WHERE user_id = :uid AND opportunity_id = :oid');
        $st->execute(['uid' => $userId, 'oid' => $opportunityId]);
        return (bool) $st->fetchColumn();
    }

    /** @return list<int> IDs across all pages, including unavailable bookmarks. */
    public function idsForUser(int $userId): array
    {
        $st = $this->db->prepare('SELECT opportunity_id FROM saved_opportunities WHERE user_id = :uid');
        $st->execute(['uid' => $userId]);
        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Return saved rows newest first, withholding private draft content. */
    public function listForUser(int $userId): array
    {
        $st = $this->db->prepare(
            "SELECT s.opportunity_id AS id, s.created_at AS saved_at, o.title,
                    org.name AS org_name, o.description, o.location, o.cause_area, o.start_at, o.capacity,
                    o.short_description, o.image_path, o.location_type, o.cause_areas, o.good_for, o.duration,
                    CASE WHEN o.status <> 'published' OR org.is_approved = 0 OR owner.is_active = 0 THEN 'Unavailable'
                         WHEN o.registration_deadline < NOW() THEN 'Closed'
                         WHEN (SELECT COUNT(*) FROM registrations r WHERE r.opportunity_id = o.id AND r.status = 'registered') >= o.capacity THEN 'Full'
                         ELSE 'Open' END AS availability
             FROM saved_opportunities s JOIN opportunities o ON o.id = s.opportunity_id
             JOIN organizations org ON org.id = o.organization_id JOIN users owner ON owner.id = org.user_id
             WHERE s.user_id = :uid ORDER BY s.created_at DESC, s.opportunity_id DESC"
        );
        $st->execute(['uid' => $userId]);
        $rows = $st->fetchAll();
        foreach ($rows as &$row) {
            if ($row['availability'] === 'Unavailable') {
                $row = ['id' => $row['id'], 'saved_at' => $row['saved_at'], 'availability' => 'Unavailable',
                        'title' => 'Unavailable opportunity', 'org_name' => $row['org_name']];
            }
        }
        unset($row);
        return $rows;
    }

    /** Total saved items, including closed opportunities. */
    public function countForUser(int $userId): int
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM saved_opportunities WHERE user_id = :uid');
        $st->execute(['uid' => $userId]);
        return (int) $st->fetchColumn();
    }
}
