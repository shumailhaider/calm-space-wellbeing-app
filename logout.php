<?php
/**
 * Logout. Only accepts POST with a valid CSRF token (sent by the header's
 * "Log out" button), so another site cannot log users out with a link.
 */

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

if (is_post() && csrf_form_is_valid()) {
    logout_user();
    flash('success', 'You have been logged out.');
}

redirect('');
