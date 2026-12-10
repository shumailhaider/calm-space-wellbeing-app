<?php
/**
 * Authentication and access control (logic tier).
 *
 * Only the user's id is kept in the session. The full user row is loaded
 * from the database once per request, so a deleted account or a changed
 * role takes effect immediately.
 */

declare(strict_types=1);

/** The logged-in user (id, username, email, role) or null for guests. */
function current_user(): ?array
{
    static $loaded = false;
    static $user = null;

    if (!$loaded) {
        $loaded = true;
        if (isset($_SESSION['user_id'])) {
            $user = User::findById((int) $_SESSION['user_id']);
            if ($user === null) {
                unset($_SESSION['user_id']);   // account no longer exists
            }
        }
    }
    return $user;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? null) === 'admin';
}

function login_user(array $user): void
{
    // New session id on login stops "session fixation" attacks.
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    unset($_SESSION['csrf_token']);     // fresh CSRF token for the new session
}

function logout_user(): void
{
    unset($_SESSION['user_id'], $_SESSION['csrf_token']);
    session_regenerate_id(true);
}

/** The current page as a path inside the app, e.g. "activity.php?id=3". */
function current_app_path(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    return str_starts_with($uri, BASE_URL) ? substr($uri, strlen(BASE_URL)) : '';
}

/** Stop guests at the door: send them to log in, then back here afterwards. */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash('info', 'Please log in to continue.');
        redirect('login.php?next=' . urlencode(current_app_path()));
    }
    return $user;
}

/** Only admins may continue; logged-in non-admins get a 403 page. */
function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        error_page(403, 'Access denied', 'This area is for administrators only.');
    }
    return $user;
}
