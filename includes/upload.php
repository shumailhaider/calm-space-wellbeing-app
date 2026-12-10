<?php
/**
 * Safe image uploads for activities (logic tier).
 *
 * Checks: real upload, size limit, and that the file really IS an image
 * (getimagesize reads the file contents, not just the name). The file is
 * saved under a new random name with an extension we choose, so a user can
 * never upload a script or overwrite an existing file.
 */

declare(strict_types=1);

const UPLOAD_DIR      = __DIR__ . '/../assets/images/uploads/';
const UPLOAD_WEB_PATH = 'assets/images/uploads/';
const UPLOAD_MAX_BYTES = 2 * 1024 * 1024;   // 2 MB
const UPLOAD_TYPES = [                        // allowed MIME type => extension
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

/**
 * Save the uploaded file from <input type="file" name="$field">.
 * Returns the web path to store in the database, or null if no file was chosen.
 * Throws RuntimeException with a user-friendly message if the file is rejected.
 */
function save_uploaded_image(string $field): ?string
{
    $file = $_FILES[$field] ?? null;
    if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE
        || $file['size'] > UPLOAD_MAX_BYTES) {
        throw new RuntimeException('The image must be 2 MB or smaller.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('The image could not be uploaded. Please try again.');
    }

    $info = @getimagesize($file['tmp_name']);
    $extension = $info !== false ? (UPLOAD_TYPES[$info['mime']] ?? null) : null;
    if ($extension === null) {
        throw new RuntimeException('Please upload a JPG, PNG or WebP image.');
    }

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
        throw new RuntimeException('The upload folder is missing. Please contact the site owner.');
    }

    $name = bin2hex(random_bytes(12)) . '.' . $extension;
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        throw new RuntimeException('The image could not be saved. Check the upload folder permissions.');
    }
    return UPLOAD_WEB_PATH . $name;
}

/** Delete a previously uploaded image file, if it is one of ours. */
function delete_uploaded_image(?string $webPath): void
{
    if ($webPath === null || !str_starts_with($webPath, UPLOAD_WEB_PATH)) {
        return;
    }
    $file = UPLOAD_DIR . basename($webPath);   // basename() blocks "../" tricks
    if (is_file($file)) {
        unlink($file);
    }
}
