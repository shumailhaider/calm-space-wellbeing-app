<?php
/**
 * Database connection (bridge between the logic tier and the data tier).
 *
 * db() returns ONE shared PDO connection per request (created on first use).
 * Every query in the app goes through this connection using prepared
 * statements, so user input is always sent separately from the SQL text.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;   // kept between calls within the same request

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

        $options = [
            // Throw exceptions on SQL errors instead of failing silently.
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Rows come back as associative arrays: $row['title'].
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Use real server-side prepared statements, not PHP emulation.
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Log the real reason; never show credentials or details to visitors.
            error_log('DB connection failed: ' . $e->getMessage());
            http_response_code(500);
            exit(APP_DEBUG
                ? 'Database connection failed: ' . htmlspecialchars($e->getMessage())
                : 'Sorry, the service is temporarily unavailable.');
        }
    }

    return $pdo;
}
