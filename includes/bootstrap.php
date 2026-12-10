<?php
/**
 * Loaded at the top of every page: the single entry into the logic tier.
 * Sets up error handling, the session, the DB connection and helpers.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';

// All dates ("today", planned dates) use UK time, where the server is.
date_default_timezone_set('Europe/London');

// --- Error handling ---------------------------------------------------------
// Show details while developing; log them and show a friendly page otherwise.
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

set_exception_handler(function (Throwable $e): void {
    error_log('Uncaught ' . get_class($e) . ': ' . $e->getMessage()
        . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo APP_DEBUG
        ? '<pre>' . e((string) $e) . '</pre>'
        : '<p>Sorry, something went wrong. Please try again later.</p>';
});

// --- Session ------------------------------------------------------------------
// Hardened cookie: not readable by JavaScript, only sent over HTTPS when
// available, and not sent on cross-site POSTs (helps against CSRF).
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL,
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// --- Models (data access) -------------------------------------------------------
require_once __DIR__ . '/../models/Category.php';
require_once __DIR__ . '/../models/Activity.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/DiaryEntry.php';
require_once __DIR__ . '/../models/BreathingPattern.php';
require_once __DIR__ . '/../models/BreathingSession.php';
