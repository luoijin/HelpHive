<?php
declare(strict_types=1);

/** Stores contact requests for the administrator inbox. */
final class ContactMessageModel
{
    /** Share the application database connection. */
    public function __construct(private PDO $db) {}

    /** Store a validated message and its optional signed-in sender. */
    public function create(?int $userId, string $name, string $email, string $subject, string $message): void
    {
        $query = $this->db->prepare(
            'INSERT INTO contact_messages (user_id, name, email, subject, message)
             VALUES (:user_id, :name, :email, :subject, :message)'
        );
        $query->execute([
            'user_id' => $userId, 'name' => $name, 'email' => $email,
            'subject' => $subject, 'message' => $message,
        ]);
    }

    /** Return the most recent contact requests for an administrator. */
    public function latest(int $limit = 50): array
    {
        $query = $this->db->prepare('SELECT id, name, email, subject, message, created_at
            FROM contact_messages ORDER BY created_at DESC, id DESC LIMIT ' . max(1, min(200, $limit)));
        $query->execute();
        return $query->fetchAll();
    }

    /** Export requests tied to the signed-in account. */
    public function forUser(int $userId): array
    {
        $query = $this->db->prepare(
            'SELECT subject, message, created_at FROM contact_messages WHERE user_id = :user ORDER BY created_at DESC'
        );
        $query->execute(['user' => $userId]);
        return $query->fetchAll();
    }
}
