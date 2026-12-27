<?php
declare(strict_types=1);

/** Account persistence and administrative access controls. */
final class UserModel
{
    public function __construct(private PDO $db) {}

    public function findByEmail(string $email): ?array
    {
        $normalized = strtolower(trim($email));
        $st = $this->db->prepare('SELECT * FROM users WHERE LOWER(email) = :email LIMIT 1');
        $st->execute(['email' => $normalized]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $st->execute(['id' => $id]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public function updateVolunteerProfile(int $id, string $phone, string $about, array $causes, array $skills): void
    {
        $st = $this->db->prepare('UPDATE users SET phone_number = :phone, about_me = :about, cause_interests = :causes, skills = :skills WHERE id = :id AND is_active = 1');
        $st->execute(['id' => $id, 'phone' => $phone, 'about' => $about,
            'causes' => json_encode($causes), 'skills' => json_encode($skills)]);
    }

    /** Change the signed-in account's personal information and interests. */
    public function updateSettings(int $id, string $name, string $email, string $location, string $language, bool $volunteer, bool $organization): void
    {
        $statement = $this->db->prepare(
            'UPDATE users SET full_name = :name, email = :email, location = :location,
             language_preference = :language, volunteer_interest = :volunteer,
             organization_interest = :organization WHERE id = :id AND is_active = 1'
        );
        $statement->execute([
            'id' => $id, 'name' => $name, 'email' => $email, 'location' => $location,
            'language' => $language, 'volunteer' => (int) $volunteer, 'organization' => (int) $organization,
        ]);
    }

    /** Change the signed-in account's password after reauthentication. */
    public function updatePassword(int $id, string $hash): void
    {
        $statement = $this->db->prepare('UPDATE users SET password_hash = :hash WHERE id = :id AND is_active = 1');
        $statement->execute(['id' => $id, 'hash' => $hash]);
    }

    /** Remove the owner's account and rows covered by foreign-key cascades. */
    public function deleteOwnAccount(int $id): void
    {
        $statement = $this->db->prepare("DELETE FROM users WHERE id = :id AND role <> 'admin'");
        $statement->execute(['id' => $id]);
    }

    public function create(string $fullName, string $email, string $passwordHash, string $role = 'volunteer', ?string $location = null): int
    {
        $normalized = strtolower(trim($email));
        $st = $this->db->prepare(
            'INSERT INTO users (full_name, email, password_hash, role, location) VALUES (:name, :email, :hash, :role, :location)'
        );
        $st->execute([
            'name' => trim($fullName),
            'email' => $normalized,
            'hash' => $passwordHash,
            'role' => $role,
            'location' => $location,
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** Search the admin directory by literal name or email and optional role. */
    public function all(string $search = '', string $role = ''): array
    {
        $sql = 'SELECT id, full_name, email, role, is_active, created_at FROM users WHERE 1=1';
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (LOCATE(:name, full_name) > 0 OR LOCATE(:email, email) > 0)';
            $params = ['name' => $search, 'email' => $search];
        }
        if ($role !== '') {
            $sql .= ' AND role = :role';
            $params['role'] = $role;
        }
        $st = $this->db->prepare($sql . ' ORDER BY id DESC');
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Keep the acting administrator active even for a direct form submission. */
    public function setActive(int $id, int $actorId, int $active): bool
    {
        $st = $this->db->prepare('UPDATE users SET is_active = :active WHERE id = :id AND id <> :actor AND is_active <> :desired');
        $st->execute(['id' => $id, 'actor' => $actorId, 'active' => $active, 'desired' => $active]);
        return $st->rowCount() === 1;
    }

    /** Counts for the admin role dial. */
    public function roleCounts(): array
    {
        $st = $this->db->prepare('SELECT role, COUNT(*) FROM users GROUP BY role');
        $st->execute();
        return $st->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /** New accounts used by the weekly activity calendar. */
    public function signupsForWeek(DateTimeImmutable $week): array
    {
        $st = $this->db->prepare(
            'SELECT full_name, email, created_at FROM users WHERE created_at >= :start AND created_at < :end'
        );
        $st->execute(['start' => $week->format('Y-m-d'), 'end' => $week->modify('+7 days')->format('Y-m-d')]);
        return $st->fetchAll();
    }

    /** Five most recently created accounts, with a stable tie-breaker. */
    public function recentSignups(): array
    {
        $st = $this->db->prepare('SELECT full_name, email, role, is_active, created_at FROM users ORDER BY created_at DESC, id DESC LIMIT 5');
        $st->execute();
        return $st->fetchAll();
    }

    /** Count accounts. */
    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    public function updateRole(int $id, string $role): bool
    {
        $st = $this->db->prepare('UPDATE users SET role = :role WHERE id = :id AND role = \'volunteer\' AND is_active = 1');
        $st->execute(['role' => $role, 'id' => $id]);
        return $st->rowCount() === 1;
    }

    /** Record a failed login attempt for throttle enforcement. */
    public function recordLoginAttempt(string $email, string $ip): void
    {
        $st = $this->db->prepare('INSERT INTO login_attempts (email, ip) VALUES (:email, :ip)');
        $st->execute(['email' => strtolower(trim($email)), 'ip' => $ip]);
    }

    /** Count recent failed login attempts for an email and IP. */
    public function recentLoginAttempts(string $email, string $ip): int
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = :email AND ip = :ip AND attempted_at >= (NOW() - INTERVAL 15 MINUTE)');
        $st->execute(['email' => strtolower(trim($email)), 'ip' => $ip]);
        return (int) $st->fetchColumn();
    }
}
