<?php
declare(strict_types=1);

/** Opportunity search and owner-scoped management. */
final class OpportunityModel
{
    /** Share the request database connection. */
    public function __construct(private PDO $db) {}

    /** Treat wildcard characters in free text literally. */
    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    /** Return the requested page of public results in chronological order. */
    public function allPublished(
        ?string $keyword = null,
        ?string $cause = null,
        ?string $location = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        int $limit = 0,
        int $offset = 0,
        bool $includeClosed = false
    ): array {
        $sql = 'SELECT o.*, org.name AS org_name
                FROM opportunities o
                JOIN organizations org ON org.id = o.organization_id
                WHERE o.status = \'published\' AND org.is_approved = 1 AND EXISTS (SELECT 1 FROM users owner WHERE owner.id = org.user_id AND owner.is_active = 1)';
        $params = [];
        if (!$includeClosed) { $sql .= ' AND o.registration_deadline >= NOW()'; }

        if ($keyword !== null && $keyword !== '') {
            $escaped = $this->escapeLike(trim($keyword));
            $sql .= ' AND (o.title LIKE :kw1 OR o.description LIKE :kw2 OR o.skills_needed LIKE :skill OR o.short_description LIKE :summary)';
            $params['kw1'] = '%' . $escaped . '%';
            $params['skill'] = $params['summary'] = $params['kw2'] = '%' . $escaped . '%';
        }
        if (!empty($cause)) {
            $sql .= ' AND (o.cause_area = :cause OR o.cause_areas LIKE :secondary)';
            $params['cause'] = $cause;
            $params['secondary'] = '%' . json_encode($cause) . '%';
        }
        if ($location !== null && trim($location) !== '' && strtolower(trim($location)) !== 'any') {
            $sql .= ' AND o.location LIKE :loc';
            $params['loc'] = '%' . $this->escapeLike(trim($location)) . '%';
        }
        if (!empty($dateFrom)) {
            $sql .= ' AND o.start_at >= :date_from';
            $params['date_from'] = date('Y-m-d 00:00:00', strtotime($dateFrom));
        }
        if (!empty($dateTo)) {
            $sql .= ' AND o.start_at <= :date_to';
            $params['date_to'] = date('Y-m-d 23:59:59', strtotime($dateTo));
        }

        $sql .= ' ORDER BY o.start_at ASC, o.id ASC';
        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
        }

        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Count all matches before applying the page offset. */
    public function countPublished(
        ?string $keyword = null,
        ?string $cause = null,
        ?string $location = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        bool $includeClosed = false
    ): int {
        $sql = 'SELECT COUNT(*)
                FROM opportunities o
                JOIN organizations org ON org.id = o.organization_id
                WHERE o.status = \'published\' AND org.is_approved = 1 AND EXISTS (SELECT 1 FROM users owner WHERE owner.id = org.user_id AND owner.is_active = 1)';
        $params = [];
        if (!$includeClosed) { $sql .= ' AND o.registration_deadline >= NOW()'; }

        if ($keyword !== null && $keyword !== '') {
            $escaped = $this->escapeLike(trim($keyword));
            $sql .= ' AND (o.title LIKE :kw1 OR o.description LIKE :kw2 OR o.skills_needed LIKE :skill OR o.short_description LIKE :summary)';
            $params['kw1'] = '%' . $escaped . '%';
            $params['skill'] = $params['summary'] = $params['kw2'] = '%' . $escaped . '%';
        }
        if (!empty($cause)) {
            $sql .= ' AND (o.cause_area = :cause OR o.cause_areas LIKE :secondary)';
            $params['cause'] = $cause;
            $params['secondary'] = '%' . json_encode($cause) . '%';
        }
        if ($location !== null && trim($location) !== '' && strtolower(trim($location)) !== 'any') {
            $sql .= ' AND o.location LIKE :loc';
            $params['loc'] = '%' . $this->escapeLike(trim($location)) . '%';
        }
        if (!empty($dateFrom)) {
            $sql .= ' AND o.start_at >= :date_from';
            $params['date_from'] = date('Y-m-d 00:00:00', strtotime($dateFrom));
        }
        if (!empty($dateTo)) {
            $sql .= ' AND o.start_at <= :date_to';
            $params['date_to'] = date('Y-m-d 23:59:59', strtotime($dateTo));
        }

        $st = $this->db->prepare($sql);
        $st->execute($params);
        return (int) $st->fetchColumn();
    }

    /** Fetch a public listing with its remaining confirmed capacity. */
    public function findPublished(int $id): ?array
    {
        $st = $this->db->prepare(
            'SELECT o.*, o.capacity - (SELECT COUNT(*) FROM registrations r WHERE r.opportunity_id = o.id AND r.status = \'registered\') AS remaining, org.name AS org_name, org.contact_email AS org_email
             FROM opportunities o
             JOIN organizations org ON org.id = o.organization_id
             WHERE o.id = :id AND o.status = \'published\' AND org.is_approved = 1 AND EXISTS (SELECT 1 FROM users owner WHERE owner.id = org.user_id AND owner.is_active = 1) LIMIT 1'
        );
        $st->execute(['id' => $id]);
        $row = $st->fetch();
        return $row ?: null;
    }

    /** Look up a listing for subsequent permission checks. */
    public function find(int $id): ?array
    {
        $st = $this->db->prepare(
            'SELECT o.*, org.name AS org_name, org.contact_email AS org_email
             FROM opportunities o
             JOIN organizations org ON org.id = o.organization_id
             WHERE o.id = :id LIMIT 1'
        );
        $st->execute(['id' => $id]);
        $row = $st->fetch();
        return $row ?: null;
    }

    /** List opportunities belonging to one organization. */
    public function forOrganization(int $orgId): array
    {
        $st = $this->db->prepare('SELECT * FROM opportunities WHERE organization_id = :oid ORDER BY id DESC');
        $st->execute(['oid' => $orgId]);
        return $st->fetchAll();
    }

    /** Insert a validated opportunity for its owner. */
    public function create(array $data): int
    {
        $st = $this->db->prepare(
            'INSERT INTO opportunities (organization_id, title, description, short_description, tasks, cause_area, cause_areas, location, location_type, start_at, end_at, registration_deadline, capacity, requirements, good_for, duration, skills_needed, additional_instructions, image_path, status)
             SELECT org.id, :title, :desc, :short_desc, :tasks, :cause, :causes, :loc, :loc_type, :start, :end, :deadline, :cap, :req, :good_for, :duration, :skills, :instructions, :image, :status
             FROM organizations org WHERE org.id = :oid AND (:requested <> \'published\' OR org.is_approved = 1)'
        );
        $st->execute([
            'oid' => $data['organization_id'],
            'requested' => $data['status'] ?? 'draft',
            'title' => $data['title'],
            'desc' => $data['description'],
            'short_desc' => $data['short_description'] ?? null,
            'tasks' => $data['tasks'] ?? null,
            'cause' => $data['cause_area'],
            'causes' => $data['cause_areas'] ?? '[]',
            'loc' => $data['location'],
            'loc_type' => $data['location_type'] ?? 'On-site',
            'start' => $data['start_at'],
            'end' => $data['end_at'],
            'deadline' => $data['registration_deadline'],
            'cap' => $data['capacity'],
            'req' => $data['requirements'] ?? null,
            'good_for' => $data['good_for'] ?? '[]',
            'duration' => $data['duration'] ?? 'One day',
            'skills' => $data['skills_needed'] ?? null,
            'instructions' => $data['additional_instructions'] ?? null,
            'image' => $data['image_path'] ?? null,
            'status' => $data['status'] ?? 'draft',
        ]);
        if ($st->rowCount() !== 1) {
            throw new PDOException('Organization approval changed during creation.');
        }
        return (int) $this->db->lastInsertId();
    }

    /** Update an opportunity within the owning organization. */
    public function update(int $id, int $orgId, array $data): bool
    {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->prepare('SELECT status FROM opportunities WHERE id = :id AND organization_id = :org FOR UPDATE');
            $lock->execute(['id' => $id, 'org' => $orgId]);
            $current = $lock->fetch();
            if (!$current || !in_array($current['status'], ['draft', 'published'], true)) {
                $this->db->rollBack();
                return false;
            }
            $registrations = $this->db->prepare("SELECT id FROM registrations WHERE opportunity_id = :id AND status = 'registered' FOR UPDATE");
            $registrations->execute(['id' => $id]);
            $count = count($registrations->fetchAll());
            if ((int) $data['capacity'] < $count || ($data['status'] === 'draft' && $count > 0)) {
                $this->db->rollBack();
                return false;
            }
        $st = $this->db->prepare(
            'UPDATE opportunities SET title = :title, description = :desc, short_description = :short_desc,
                    tasks = :tasks, cause_area = :cause, cause_areas = :causes, location = :loc, location_type = :loc_type,
                    start_at = :start, end_at = :end, registration_deadline = :deadline, capacity = :cap,
                    requirements = :req, good_for = :good_for, duration = :duration, skills_needed = :skills,
                    additional_instructions = :instructions, image_path = :image, status = :status
             WHERE id = :id AND organization_id = :oid AND status IN (\'draft\',\'published\')
               AND (:requested <> \'published\' OR EXISTS (SELECT 1 FROM organizations org
                    WHERE org.id = opportunities.organization_id AND org.is_approved = 1))'
        );
        $st->execute([
            'requested' => $data['status'] ?? 'draft',
            'title' => $data['title'],
            'desc' => $data['description'],
            'short_desc' => $data['short_description'] ?? null,
            'tasks' => $data['tasks'] ?? null,
            'cause' => $data['cause_area'],
            'causes' => $data['cause_areas'] ?? '[]',
            'loc' => $data['location'],
            'loc_type' => $data['location_type'] ?? 'On-site',
            'start' => $data['start_at'],
            'end' => $data['end_at'],
            'deadline' => $data['registration_deadline'],
            'cap' => $data['capacity'],
            'req' => $data['requirements'] ?? null,
            'good_for' => $data['good_for'] ?? '[]',
            'duration' => $data['duration'] ?? 'One day',
            'skills' => $data['skills_needed'] ?? null,
            'instructions' => $data['additional_instructions'] ?? null,
            'image' => $data['image_path'] ?? null,
            'status' => $data['status'] ?? 'draft',
            'id' => $id,
            'oid' => $orgId,
        ]);
        if ($st->rowCount() === 1) {
            $this->db->commit();
            return true;
        }
        // MySQL also reports zero for an unchanged edit.
        $check = $this->db->prepare(
            "SELECT 1 FROM opportunities o JOIN organizations org ON org.id = o.organization_id
             WHERE o.id = :id AND o.organization_id = :oid AND o.status = :status
               AND (o.status = 'draft' OR (o.status = 'published' AND org.is_approved = 1))"
        );
        $check->execute(['id' => $id, 'oid' => $orgId, 'status' => $data['status']]);
        $result = (bool) $check->fetchColumn();
        $this->db->commit();
        return $result;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    /** Publish only an owned draft with a current deadline and an approved owner. */
    public function publish(int $id, int $orgId): bool
    {
        $st = $this->db->prepare(
            "UPDATE opportunities o JOIN organizations org ON org.id = o.organization_id
             SET o.status = 'published'
             WHERE o.id = :id AND o.organization_id = :oid AND o.status = 'draft'
               AND org.is_approved = 1 AND o.registration_deadline >= NOW()"
        );
        $st->execute(['id' => $id, 'oid' => $orgId]);
        return $st->rowCount() === 1;
    }

    /** Cancel a listing and return the affected registrations. */
    public function cancelOpportunity(int $id, int $orgId): ?array
    {
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare('UPDATE opportunities SET status = \'cancelled\' WHERE id = :id AND organization_id = :oid AND status = \'published\'');
            $st->execute(['id' => $id, 'oid' => $orgId]);
            if ($st->rowCount() === 0) {
                $this->db->rollBack();
                return null;
            }

            $volQuery = $this->db->prepare(
                'SELECT r.volunteer_id, o.title
                 FROM registrations r
                 JOIN opportunities o ON o.id = r.opportunity_id
                 LEFT JOIN attendance_and_hours ah ON ah.registration_id = r.id
                 WHERE r.opportunity_id = :id AND o.organization_id = :oid
                   AND r.status = \'registered\'
                   AND (ah.verification_status IS NULL OR ah.verification_status <> \'verified\')
                 FOR UPDATE'
            );
            $volQuery->execute(['id' => $id, 'oid' => $orgId]);
            $volunteers = $volQuery->fetchAll();

            $upReg = $this->db->prepare(
                'UPDATE registrations r
                 JOIN opportunities o ON o.id = r.opportunity_id
                 LEFT JOIN attendance_and_hours ah ON ah.registration_id = r.id
                 SET r.status = \'cancelled\'
                 WHERE r.opportunity_id = :id AND o.organization_id = :oid
                   AND r.status = \'registered\'
                   AND (ah.verification_status IS NULL OR ah.verification_status <> \'verified\')'
            );
            $upReg->execute(['id' => $id, 'oid' => $orgId]);

            $this->db->commit();
            return $volunteers;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** Remove an unpublished draft owned by this organization. */
    public function deleteDraft(int $id, int $orgId): bool
    {
        $st = $this->db->prepare('DELETE FROM opportunities WHERE id = :id AND organization_id = :oid AND status = \'draft\'');
        $st->execute(['id' => $id, 'oid' => $orgId]);
        return $st->rowCount() === 1;
    }

    /** Return registration and attendance rows for an owned listing. */
    public function registrationsWithAttendance(int $oppId, int $orgId): array
    {
        $sql = 'SELECT r.id AS registration_id, r.status AS registration_status, u.full_name AS volunteer_name, u.email,
                       ah.attendance_status, ah.hours_claimed, ah.hours_verified, ah.verification_status, ah.verified_at
                FROM registrations r
                JOIN opportunities o ON o.id = r.opportunity_id
                JOIN users u ON u.id = r.volunteer_id
                LEFT JOIN attendance_and_hours ah ON ah.registration_id = r.id
                WHERE o.id = :opp_id AND o.organization_id = :oid
                ORDER BY r.registered_at ASC';
        $st = $this->db->prepare($sql);
        $st->execute(['opp_id' => $oppId, 'oid' => $orgId]);
        return $st->fetchAll();
    }
}
