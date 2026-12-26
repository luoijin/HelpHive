<?php
declare(strict_types=1);

/**
 * Singleton PDO wrapper. Always use prepared statements.
 */
final class Database
{
    private static ?PDO $pdo = null;

    /** @return PDO Shared connection configured for safe use. */
    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $password = (string) env('DB_PASS', '');
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                env('DB_HOST', '127.0.0.1'), env('DB_PORT', '3306'), env('DB_NAME', 'helphive_mvc')
            );
            try {
                self::$pdo = new PDO($dsn, env('DB_USER', 'root'), $password, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                error_log('Database connection failed: ' . $e->getMessage());
                throw new PDOException(
                    'Database connection failed. Check DB_HOST, DB_PORT, DB_NAME, DB_USER, and DB_PASS in .env.',
                    (int) $e->getCode(),
                    $e
                );
            }
        }
        return self::$pdo;
    }
}
