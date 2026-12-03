<?php
declare(strict_types=1);

/**
 * Upload — validated storage of student photographs.
 *
 * Only real JPEG / PNG / WebP images are accepted. The file type is decided
 * from the image content (never from the name the browser sent) and the
 * stored name is random, so an upload can never be executed as a script.
 */
final class Upload
{
    /**
     * Stores one uploaded photo and returns its file name.
     *
     * @param array<string, mixed> $file One entry of $_FILES.
     * @throws RuntimeException with a message that is safe to show the user.
     */
    public static function photo(array $file, string $prefix = 'stu'): string
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException(self::errorMessage($error));
        }

        $temporary = (string) ($file['tmp_name'] ?? '');
        if ($temporary === '' || !is_uploaded_file($temporary)) {
            throw new RuntimeException('The photo did not arrive intact. Please try again.');
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0) {
            throw new RuntimeException('The uploaded photo is empty.');
        }
        if ($size > UPLOAD_MAX_BYTES) {
            throw new RuntimeException('The photo must be ' . (int) (UPLOAD_MAX_BYTES / 1048576) . ' MB or smaller.');
        }

        $mime = self::detectMimeType($temporary);
        if (!isset(UPLOAD_ALLOWED_TYPES[$mime])) {
            throw new RuntimeException('Only JPG, PNG and WebP photos are accepted.');
        }

        $image = @getimagesize($temporary);
        if ($image === false || $image[0] < 1 || $image[1] < 1 || $image[0] > 6000 || $image[1] > 6000) {
            throw new RuntimeException('That file is not a readable image.');
        }

        if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true) && !is_dir(UPLOAD_DIR)) {
            throw new RuntimeException('The upload folder could not be created.');
        }

        $name = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . UPLOAD_ALLOWED_TYPES[$mime];
        $destination = UPLOAD_DIR . '/' . $name;

        if (!move_uploaded_file($temporary, $destination)) {
            throw new RuntimeException('The photo could not be stored. Check that the uploads folder is writable.');
        }

        @chmod($destination, 0644);

        return $name;
    }

    /** Deletes a stored photo. Anything that is not one of our own file names is ignored. */
    public static function delete(?string $filename): void
    {
        if ($filename === null || $filename === '') {
            return;
        }

        $name = basename($filename);
        if (preg_match('/^[A-Za-z0-9]+_[a-f0-9]{16}\.(jpg|png|webp)$/', $name) !== 1) {
            return;
        }

        $path = UPLOAD_DIR . '/' . $name;
        if (is_file($path)) {
            @unlink($path);
        }
    }

    private static function detectMimeType(string $path): string
    {
        if (class_exists('finfo')) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($path);
            if (is_string($mime) && $mime !== '') {
                return $mime;
            }
        }

        $image = @getimagesize($path);

        return is_array($image) && isset($image['mime']) ? (string) $image['mime'] : '';
    }

    private static function errorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The photo is larger than the server allows.',
            UPLOAD_ERR_PARTIAL                        => 'The photo was only partly uploaded. Please try again.',
            UPLOAD_ERR_NO_FILE                        => 'No photo was selected.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'The server could not store the photo.',
            default                                   => 'The photo could not be uploaded.',
        };
    }
}
