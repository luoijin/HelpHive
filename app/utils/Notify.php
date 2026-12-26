<?php
declare(strict_types=1);

/** Best-effort notification facade; notifications never break a primary action. */
final class Notify
{
    /** Create a notification and log failures without throwing. */
    public static function send(int $userId, string $type, string $message, ?string $link = null): void
    {
        try {
            (new NotificationModel(Database::connection()))->notify($userId, $type, $message, $link);
        } catch (Throwable $e) {
            error_log('Notification failure: ' . $e->getMessage());
        }
    }
}
