<?php
declare(strict_types=1);

/** Validates an opportunity image and stores it under a random public filename. */
final class OpportunityImage
{
    public static function save(array $upload): ?string
    {
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        if (($upload['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'] ?? '') ||
            ($upload['size'] ?? 0) < 1 || $upload['size'] > 4_000_000) {
            throw new DomainException('Choose a JPG or PNG image smaller than 4 MB.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
        $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$mime] ?? null;
        if (!$extension || @getimagesize($upload['tmp_name']) === false) {
            throw new DomainException('Choose a valid JPG or PNG image.');
        }
        $directory = BASE_PATH . '/public/uploads/opportunities';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Image directory unavailable.');
        }
        $path = 'uploads/opportunities/' . bin2hex(random_bytes(16)) . '.' . $extension;
        if (!move_uploaded_file($upload['tmp_name'], BASE_PATH . '/public/' . $path)) {
            throw new RuntimeException('Image upload failed.');
        }
        return $path;
    }

    public static function discard(?string $path): void
    {
        if ($path !== null && preg_match('~^uploads/opportunities/[a-f0-9]{32}\.(?:jpg|png)$~D', $path)) {
            @unlink(BASE_PATH . '/public/' . $path);
        }
    }
}
