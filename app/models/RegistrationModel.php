<?php
declare(strict_types=1);

/** Opportunity enrollment, capacity and volunteer registration history. */
final class RegistrationModel
{
    public const TERMS_VERSION = 'registration-v1';

    public function __construct(private PDO $db) {}

    /**
     * Register a volunteer. Atomic: locks the opportunity row to prevent overbooking.
     * If a cancelled registration exists for this volunteer, re-activates it.
     * @return string 'ok' | 'closed' | 'deadline' | 'full' | 'duplicate'
     */
    public function register(int $opportunityId, int $volunteerId, array $details): string
    {
        [$details, $errors] = self::validateDetails($details);
        if ($errors) {
            throw new InvalidArgumentException('Invalid registration details.');
        }
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare(
                'SELECT o.capacity, o.registration_deadline, o.status FROM opportunities o
                 JOIN organizations org ON org.id = o.organization_id
                 JOIN users owner ON owner.id = org.user_id
                 JOIN users applicant ON applicant.id = :applicant
                 WHERE o.id = :id AND org.is_approved = 1 AND owner.is_active = 1
                   AND applicant.role IN (\'volunteer\',\'organization\') AND applicant.is_active = 1 AND applicant.id <> org.user_id FOR UPDATE'
            );
            $st->execute(['id' => $opportunityId, 'applicant' => $volunteerId]);
            $opp = $st->fetch();

            if (!$opp || $opp['status'] !== 'published') { $this->db->rollBack(); return 'closed'; }
            if (new DateTime() > new DateTime($opp['registration_deadline'])) { $this->db->rollBack(); return 'deadline'; }

            $count = $this->db->prepare(
                'SELECT COUNT(*) FROM registrations WHERE opportunity_id = :id AND status = \'registered\''
            );
            $count->execute(['id' => $opportunityId]);
            $registeredCount = (int) $count->fetchColumn();

            // Check if a registration already exists for this volunteer and opportunity
            $checkExisting = $this->db->prepare(
                'SELECT id, status FROM registrations WHERE opportunity_id = :o AND volunteer_id = :v LIMIT 1 FOR UPDATE'
            );
            $checkExisting->execute(['o' => $opportunityId, 'v' => $volunteerId]);
            $existing = $checkExisting->fetch();

            if ($existing && $existing['status'] === 'registered') {
                $this->db->rollBack();
                return 'duplicate';
            }
            if ($registeredCount >= (int) $opp['capacity']) {
                $this->db->rollBack();
                return 'full';
            }

            if ($existing) {
                // If previously cancelled, re-activate registration and reset attendance/hours record
                $regId = (int) $existing['id'];
                $up = $this->db->prepare(
                    'UPDATE registrations SET status = \'registered\', registered_at = CURRENT_TIMESTAMP WHERE id = :id'
                );
                $up->execute(['id' => $regId]);

                $resetAh = $this->db->prepare(
                    'INSERT INTO attendance_and_hours (registration_id, attendance_status, hours_claimed, hours_verified, verification_status, verified_by, verified_at)
                     VALUES (:r, \'pending\', 0.00, NULL, \'unverified\', NULL, NULL)
                     ON DUPLICATE KEY UPDATE
                         attendance_status = \'pending\',
                         hours_claimed = 0.00,
                         hours_verified = NULL,
                         verification_status = \'unverified\',
                         verified_by = NULL,
                         verified_at = NULL'
                );
                $resetAh->execute(['r' => $regId]);

                $this->saveDetails($regId, $details);
                $this->db->commit();
                return 'ok';
            }

            // UNIQUE(opportunity_id, volunteer_id) is the final duplicate guard.
            $ins = $this->db->prepare(
                'INSERT INTO registrations (opportunity_id, volunteer_id) VALUES (:o, :v)'
            );
            $ins->execute(['o' => $opportunityId, 'v' => $volunteerId]);
            $regId = (int) $this->db->lastInsertId();

            $this->db->prepare('INSERT INTO attendance_and_hours (registration_id) VALUES (:r)')
                     ->execute(['r' => $regId]);

            $this->saveDetails($regId, $details);
            $this->db->commit();
            return 'ok';
        } catch (Throwable $e) {
            $this->db->rollBack();
            if ($e instanceof PDOException && ($e->errorInfo[1] ?? null) === 1062) { return 'duplicate'; }
            throw $e;
        }
    }

    /** Normalize untrusted form values; consent must be explicitly submitted. */
    public static function validateDetails(array $raw): array
    {
        $input = [];
        $errors = [];
        foreach (['phone', 'reason', 'notes'] as $field) {
            $value = $raw[$field] ?? '';
            $input[$field] = is_string($value) ? trim($value) : '';
            if (!is_string($value) || !mb_check_encoding($input[$field], 'UTF-8')
                || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $input[$field])) {
                $errors[$field] = 'Enter valid text.';
            }
        }
        $digits = preg_replace('/\D/', '', $input['phone']);
        if (mb_strlen($input['phone']) > 25 || !preg_match('/^\+?[0-9 ()\-\.]+$/D', $input['phone'])
            || strlen($digits) < 7 || strlen($digits) > 15) {
            $errors['phone'] = 'Enter a contact number with 7–15 digits (maximum 25 characters).';
        }
        foreach (['reason', 'notes'] as $field) {
            if (mb_strlen($input[$field]) > 2000) {
                $errors[$field] = 'Use at most 2,000 characters.';
            }
        }
        foreach (['agree_attendance', 'agree_guidelines'] as $field) {
            $input[$field] = ($raw[$field] ?? null) === '1' ? '1' : '';
            if ($input[$field] !== '1') {
                $errors[$field] = 'Please confirm this agreement.';
            }
        }
        return [$input, $errors];
    }

    private function saveDetails(int $registrationId, array $details): void
    {
        $st = $this->db->prepare(
            'INSERT INTO registration_details (registration_id, phone, reason, notes, consented_at, terms_version)
             VALUES (:id, :phone, :reason, :notes, CURRENT_TIMESTAMP, :version)
             ON DUPLICATE KEY UPDATE phone = VALUES(phone), reason = VALUES(reason), notes = VALUES(notes),
                 consented_at = CURRENT_TIMESTAMP, terms_version = VALUES(terms_version)'
        );
        $st->execute(['id' => $registrationId, 'phone' => $details['phone'],
            'reason' => $details['reason'] === '' ? null : $details['reason'],
            'notes' => $details['notes'] === '' ? null : $details['notes'], 'version' => self::TERMS_VERSION]);
    }

    /** Private page-only data. Never merge into general registration or export queries. */
    public function privateDetailsForViewer(int $viewerId, ?int $opportunityId = null): array
    {
        $st = $this->db->prepare(
            'SELECT d.* FROM registration_details d
             JOIN registrations r ON r.id = d.registration_id
             JOIN opportunities o ON o.id = r.opportunity_id
             JOIN organizations org ON org.id = o.organization_id
             JOIN users viewer ON viewer.id = :viewer AND viewer.is_active = 1
             WHERE viewer.role IN (\'volunteer\', \'organization\')
               AND (r.volunteer_id = viewer.id OR (viewer.role = \'organization\' AND org.user_id = viewer.id))'
             . ($opportunityId === null ? '' : ' AND o.id = :opportunity')
        );
        $params = ['viewer' => $viewerId];
        if ($opportunityId !== null) { $params['opportunity'] = $opportunityId; }
        $st->execute($params);
        return array_column($st->fetchAll(), null, 'registration_id');
    }

    public function findById(int $id): ?array
    {
        $sql = 'SELECT r.*, o.title AS opportunity_title, o.organization_id, org.name AS org_name, org.user_id AS org_user_id,
                       ah.hours_claimed, ah.hours_verified, ah.attendance_status, ah.verification_status
                FROM registrations r
                JOIN opportunities o ON o.id = r.opportunity_id
                JOIN organizations org ON org.id = o.organization_id
                LEFT JOIN attendance_and_hours ah ON ah.registration_id = r.id
                WHERE r.id = :id LIMIT 1';
        $st = $this->db->prepare($sql);
        $st->execute(['id' => $id]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public function forVolunteer(int $volunteerId): array
    {
        $sql = 'SELECT r.*, o.title, o.cause_area, o.location, o.start_at, o.end_at, org.name AS org_name
                FROM registrations r
                JOIN opportunities o ON o.id = r.opportunity_id
                JOIN organizations org ON org.id = o.organization_id
                WHERE r.volunteer_id = :vid
                ORDER BY r.registered_at DESC';
        $st = $this->db->prepare($sql);
        $st->execute(['vid' => $volunteerId]);
        return $st->fetchAll();
    }

    public function cancel(int $registrationId, int $volunteerId): bool
    {
        $st = $this->db->prepare(
            'UPDATE registrations r
             LEFT JOIN attendance_and_hours ah ON ah.registration_id = r.id
             SET r.status = \'cancelled\'
             WHERE r.id = :id AND r.volunteer_id = :vid
               AND (ah.verification_status IS NULL OR ah.verification_status <> \'verified\')'
        );
        $st->execute(['id' => $registrationId, 'vid' => $volunteerId]);
        return $st->rowCount() === 1;
    }

    public function attendanceHistoryForVolunteer(int $volunteerId): array
    {
        $sql = 'SELECT r.id AS registration_id, r.opportunity_id, o.title, o.start_at,
                       ah.attendance_status, ah.hours_claimed, ah.hours_verified, ah.verification_status, ah.verified_at
                FROM registrations r
                JOIN opportunities o ON o.id = r.opportunity_id
                LEFT JOIN attendance_and_hours ah ON ah.registration_id = r.id
                WHERE r.volunteer_id = :vid AND r.status = \'registered\'
                ORDER BY o.start_at DESC';
        $st = $this->db->prepare($sql);
        $st->execute(['vid' => $volunteerId]);
        return $st->fetchAll();
    }

    /**
     * Count active ('registered') registrations for a specific opportunity.
     */
    public function countRegisteredForOpportunity(int $opportunityId): int
    {
        $st = $this->db->prepare(
            'SELECT COUNT(*) FROM registrations WHERE opportunity_id = :id AND status = \'registered\''
        );
        $st->execute(['id' => $opportunityId]);
        return (int) $st->fetchColumn();
    }

    /**
     * Count active ('registered') registrations across all opportunities owned by an organization.
     */
    public function totalRegisteredForOrg(int $orgId): int
    {
        $sql = 'SELECT COUNT(*)
                FROM registrations r
                JOIN opportunities o ON o.id = r.opportunity_id
                WHERE o.organization_id = :oid AND r.status = \'registered\'';
        $st = $this->db->prepare($sql);
        $st->execute(['oid' => $orgId]);
        return (int) $st->fetchColumn();
    }
}
