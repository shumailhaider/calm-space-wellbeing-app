<?php
/**
 * Helpers for JSON API endpoints (logic tier).
 * The browser's fetch() calls talk to files in /api/, which always answer
 * with JSON and an HTTP status code instead of an HTML page.
 */

declare(strict_types=1);

/** Send data as JSON with a status code, then stop. */
function json_response(mixed $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    exit;
}

/** Send an error as JSON: {"error": "...", "fields": {"name": "..."}}. */
function json_error(int $status, string $message, array $fields = []): never
{
    $body = ['error' => $message];
    if ($fields !== []) {
        $body['fields'] = $fields;
    }
    json_response($body, $status);
}

// Errors inside an API must come back as JSON, not as an HTML error page.
set_exception_handler(function (Throwable $e): void {
    error_log('API error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    json_error(500, APP_DEBUG ? $e->getMessage() : 'Something went wrong on the server.');
});

/**
 * The HTTP method of this request. Some shared hosts block PATCH/DELETE,
 * so a POST carrying an X-HTTP-Method-Override header is also accepted.
 */
function api_method(): string
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $override = strtoupper($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] ?? '');
    if ($method === 'POST' && in_array($override, ['PATCH', 'DELETE'], true)) {
        return $override;
    }
    return $method;
}

/** Decode the JSON request body into an array, or reply 400. */
function api_body(): array
{
    $raw = file_get_contents('php://input', false, null, 0, 20000) ?: '';
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        json_error(400, 'The request body must be a JSON object.');
    }
    return $data;
}

/** The logged-in user, or reply 401 (not logged in). */
function api_require_user(): array
{
    $user = current_user();
    if ($user === null) {
        json_error(401, 'Please log in again.');
    }
    return $user;
}

/** Reply 403 unless the X-CSRF-Token header matches the session token. */
function api_require_csrf(): void
{
    if (!csrf_is_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        json_error(403, 'Your session expired. Please refresh the page.');
    }
}
