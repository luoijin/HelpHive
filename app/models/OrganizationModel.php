<?php
declare(strict_types=1);

/** Organization profiles and review transitions. */
final class OrganizationModel
{
    public function __construct(private PDO $db) {}

    public function idForUser(int $userId): int
    {
        $st = $this->db->prepare('SELECT id FROM organizations WHERE user_id = :uid LIMIT 1');
        $st->execute(['uid' => $userId]);
        $id = $st->fetchColumn();
        if ($id === false) {
            throw new RuntimeException("No organization profile found for user ID {$userId}");
        }
        return (int) $id;
    }

    public function findByUserId(int $userId): ?array
    {
        $st = $this->db->prepare('SELECT * FROM organizations WHERE user_id = :uid LIMIT 1');
        $st->execute(['uid' => $userId]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM organizations WHERE id = :id LIMIT 1');
        $st->execute(['id' => $id]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public function create(int $userId, string $name, ?string $description = null, ?string $contactEmail = null, ?string $location = null, int $isApproved = 0): int
    {
        $st = $this->db->prepare(
            'INSERT INTO organizations (user_id, name, description, contact_email, location, is_approved)
             VALUES (:uid, :name, :desc, :email, :loc, :appr)'
        );
        $st->execute([
            'uid' => $userId,
            'name' => $name,
            'desc' => $description,
            'email' => $contactEmail,
            'loc' => $location,
            'appr' => $isApproved,
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** Persist the additional organization fields for an owned application. */
    public function updateDetails(int $id, int $ownerId, array $details): void
    {
        $statement = $this->db->prepare(
            'UPDATE organizations SET organization_type = :type, cause_areas = :causes,
             street_address = :street, contact_number = :phone, website = :website,
             contact_person = :person, representative_position = :position,
             logo_path = COALESCE(:logo, logo_path)
             WHERE id = :id AND user_id = :owner'
        );
        $statement->execute([
            'id' => $id, 'owner' => $ownerId, 'type' => $details['type'],
            'causes' => json_encode($details['causes']), 'street' => $details['street'],
            'phone' => $details['phone'], 'website' => $details['website'],
            'person' => $details['person'], 'position' => $details['position'],
            'logo' => $details['logo'],
        ]);
    }

    /** Save an owner's profile, returning a revised rejected application to the queue. */
    public function update(int $id, int $ownerId, string $name, string $description, string $contactEmail, string $location): bool
    {
        $st = $this->db->prepare(
            'UPDATE organizations SET name = :name, description = :description, contact_email = :email,
                location = :location, rejected_at = NULL
             WHERE id = :id AND user_id = :owner'
        );
        $st->execute([
            'id' => $id, 'owner' => $ownerId, 'name' => $name, 'description' => $description,
            'email' => $contactEmail, 'location' => $location,
        ]);
        return $st->rowCount() === 1;
    }

    /** Review queue with the account details needed to validate an application. */
    public function all(): array
    {
        $st = $this->db->prepare(
            "SELECT o.*, u.full_name, u.email, u.role, u.is_active,
                    CASE WHEN o.is_approved THEN 'approved'
                         WHEN o.rejected_at IS NOT NULL THEN 'rejected' ELSE 'pending' END AS review_status
             FROM organizations o JOIN users u ON u.id = o.user_id
             ORDER BY o.is_approved, o.rejected_at IS NOT NULL, o.created_at, o.id"
        );
        $st->execute();
        return $st->fetchAll();
    }

    /** Identify the submitted details displayed in the review form. */
    public static function snapshot(array $org): string
    {
        return hash('sha256', serialize([
            $org['name'], $org['description'], $org['location'], $org['contact_email'], $org['rejected_at'],
        ]));
    }

    /** Lock the application and owner so concurrent decisions cannot overwrite each other. */
    public function review(int $id, string $expected, string $snapshot, bool $approve): array
    {
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare(
                'SELECT o.*, u.role, u.is_active FROM organizations o JOIN users u ON u.id = o.user_id
                 WHERE o.id = :id FOR UPDATE'
            );
            $st->execute(['id' => $id]);
            $org = $st->fetch();
            if (!$org) {
                throw new DomainException('Organization not found.');
            }
            $status = $org['is_approved'] ? 'approved' : ($org['rejected_at'] ? 'rejected' : 'pending');
            if (!hash_equals(self::snapshot($org), $snapshot) || $expected !== $status || ($approve ? $status === 'approved' : $status === 'rejected')) {
                throw new DomainException('This application has changed. Review its current status before deciding again.');
            }
            if ($org['role'] !== Auth::ORGANIZATION) {
                throw new DomainException('The owner must have an organization account.');
            }
            if ($approve && !$org['is_active']) {
                throw new DomainException('Activate the owner account before approval.');
            }
            if ($approve && (trim($org['name']) === '' || trim((string) $org['description']) === ''
                || trim((string) $org['location']) === '' || !filter_var($org['contact_email'], FILTER_VALIDATE_EMAIL))) {
                throw new DomainException('The application needs a name, description, location and valid contact email.');
            }
            $sql = $approve
                ? 'UPDATE organizations SET is_approved = 1, rejected_at = NULL WHERE id = :id AND user_id = :owner AND is_approved = 0'
                : 'UPDATE organizations SET is_approved = 0, rejected_at = NOW() WHERE id = :id AND user_id = :owner AND rejected_at IS NULL';
            $update = $this->db->prepare($sql);
            $update->execute(['id' => $id, 'owner' => $org['user_id']]);
            if ($update->rowCount() !== 1) {
                throw new DomainException('Unable to apply this decision. Refresh the queue.');
            }
            $this->db->commit();
            return $org;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

}
