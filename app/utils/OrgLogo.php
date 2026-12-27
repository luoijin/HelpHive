<?php
declare(strict_types=1);

/** Validates and stores organization logos in the public uploads directory. */
final class OrgLogo
{
    /** Return a relative asset path, or null when no upload was supplied. */
    public static function save(array $upload): ?string
    {
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($upload['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'] ?? '') ||
            ($upload['size'] ?? 0) < 1 || $upload['size'] > 2_000_000) {
            throw new DomainException('Choose a JPG or PNG logo smaller than 2 MB.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
        $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$mime] ?? null;
        if (!$extension || @getimagesize($upload['tmp_name']) === false) {
            throw new DomainException('Choose a valid JPG or PNG image.');
        }
        $directory = BASE_PATH . '/public/uploads/organizations';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Logo directory unavailable.');
        }
        $file = bin2hex(random_bytes(16)) . '.' . $extension;
        if (!move_uploaded_file($upload['tmp_name'], $directory . '/' . $file)) {
            throw new RuntimeException('Logo upload failed.');
        }
        return 'uploads/organizations/' . $file;
    }

    /** Delete a newly uploaded logo after a database rollback. */
    public static function discard(?string $path): void
    {
        if ($path !== null && str_starts_with($path, 'uploads/organizations/')) {
            @unlink(BASE_PATH . '/public/' . $path);
        }
    }
}
