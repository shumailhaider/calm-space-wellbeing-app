<?php
/**
 * Admin activities JSON API - called by assets/js/admin.js with fetch().
 *
 *   PATCH  api/admin/activities.php?id=5   {"is_published": true}   (UPDATE)
 *   DELETE api/admin/activities.php?id=5                            (DELETE)
 *
 * Requires an admin session and the CSRF token.
 */

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/api.php';
require __DIR__ . '/../../includes/upload.php';

$user = api_require_user();
if ($user['role'] !== 'admin') {
    json_error(403, 'Only administrators can do this.');
}

$method = api_method();
if (!in_array($method, ['PATCH', 'DELETE'], true)) {
    header('Allow: PATCH, DELETE');
    json_error(405, 'Method not allowed.');
}
api_require_csrf();

$id = query_int('id');
$activity = $id !== null ? Activity::find($id) : null;
if ($activity === null) {
    json_error(404, 'That activity no longer exists.');
}

if ($method === 'PATCH') {
    $body = api_body();
    if (!array_key_exists('is_published', $body) || !is_bool($body['is_published'])) {
        json_error(422, 'is_published must be true or false.');
    }
    Activity::setPublished($id, $body['is_published']);
    json_response(['id' => $id, 'is_published' => $body['is_published']]);
}

// DELETE
Activity::delete($id);
delete_uploaded_image($activity['image_path']);
json_response(['deleted' => $id]);
