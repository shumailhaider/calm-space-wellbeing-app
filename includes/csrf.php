<?php
/**
 * CSRF protection (logic tier).
 *
 * Every session gets a random secret token. Forms send it in a hidden field
 * and fetch() calls send it in an X-CSRF-Token header. A request that changes
 * data is only accepted if the token matches, so another website cannot
 * trick a logged-in user's browser into submitting a request.
 */

declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input to place inside every POST form. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Compare in constant time (hash_equals) so the token cannot be guessed by timing. */
function csrf_is_valid(mixed $token): bool
{
    return is_string($token) && hash_equals(csrf_token(), $token);
}

/** True if the submitted form carries the correct token. */
function csrf_form_is_valid(): bool
{
    return csrf_is_valid($_POST['csrf_token'] ?? null);
}
